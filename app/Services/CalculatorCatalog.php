<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Route;

/**
 * Looks up calculators across every calculator section (Conversions, Biology & Nature, Chemistry, Construction, Ecology, Everyday Life, Finance, Food and Cooking, Health, Math, Physics, Sports).
 * Also builds the section summaries and the search index used by the home page and the site search.
 */
class CalculatorCatalog
{
    /**
     * Calculator sections: config file, display title and index route.
     *
     * @var array<string, array{config: string, title: string, index: string}>
     */
    public const SECTIONS = [
        'conversion' => ['config' => 'conversion', 'title' => 'Conversion Tools', 'index' => 'conversion.index'],
        'biology' => ['config' => 'biology', 'title' => 'Biology & Nature', 'index' => 'biology.index'],
        'chemistry' => ['config' => 'chemistry', 'title' => 'Chemistry', 'index' => 'chemistry.index'],
        'construction' => ['config' => 'construction', 'title' => 'Construction', 'index' => 'construction.index'],
        'ecology' => ['config' => 'ecology', 'title' => 'Ecology', 'index' => 'ecology.index'],
        'everyday' => ['config' => 'everyday', 'title' => 'Everyday Life', 'index' => 'everyday.index'],
        'finance' => ['config' => 'finance', 'title' => 'Finance', 'index' => 'finance.index'],
        'food' => ['config' => 'food', 'title' => 'Food and Cooking', 'index' => 'food.index'],
        'health' => ['config' => 'health', 'title' => 'Health', 'index' => 'health.index'],
        'math' => ['config' => 'math', 'title' => 'Math', 'index' => 'math.index'],
        'physics' => ['config' => 'physics', 'title' => 'Physics', 'index' => 'physics.index'],
        'sports' => ['config' => 'sports', 'title' => 'Sports', 'index' => 'sports.index'],
        'statistics' => ['config' => 'statistics', 'title' => 'Statistics', 'index' => 'statistics.index'],
        'technology' => ['config' => 'technology', 'title' => 'Technology', 'index' => 'technology.index'],
        'other' => ['config' => 'other', 'title' => 'Other', 'index' => 'other.index'],
    ];

    /**
     * Finds the calculator served by a route, with its section and category.
     *
     * @return array{section: array{config: string, title: string, index: string}, tool: array<string, mixed>, category: array<string, mixed>|null}|null
     */
    public function forRoute(?string $routeName): ?array
    {
        foreach (self::SECTIONS as $section) {
            $tool = collect(config("{$section['config']}.calculators", []))
                ->first(fn (array $tool) => ($tool['route_name'] ?? null) === $routeName);

            if ($tool) {
                $category = collect(config("{$section['config']}.categories", []))->firstWhere('slug', $tool['category_slug'] ?? null);

                return ['section' => $section, 'tool' => $tool, 'category' => $category];
            }
        }

        return null;
    }

    /**
     * Other calculators in the same category, for the Related tools card.
     *
     * @param  array<string, mixed>  $tool
     * @return Collection<int, array<string, mixed>>
     */
    public function related(array $section, array $tool, int $limit = 4): Collection
    {
        return collect(config("{$section['config']}.calculators", []))
            ->filter(fn (array $other) => ($other['category_slug'] ?? null) === ($tool['category_slug'] ?? false)
                && ($other['route_name'] ?? null) !== ($tool['route_name'] ?? null)
                && Route::has($other['route_name'] ?? ''))
            ->take($limit)
            ->values();
    }

    /**
     * Every section with its tools index URL, calculator count and non-empty categories.
     *
     * @return Collection<string, array{key: string, title: string, url: string, count: int, categories: list<array{title: string, url: string, count: int}>}>
     */
    public function sections(): Collection
    {
        return collect(self::SECTIONS)
            ->filter(fn (array $section) => Route::has($section['index']))
            ->map(function (array $section, string $key) {
                $url = route($section['index']);

                $categories = collect(config("{$section['config']}.categories", []))
                    ->filter(fn ($category) => is_array($category) && filled($category['slug'] ?? null) && ! empty($category['tools']))
                    ->map(fn (array $category) => [
                        'title' => (string) ($category['title'] ?? ''),
                        'url' => $url.'#'.$category['slug'],
                        'count' => count($category['tools']),
                    ])
                    ->values()
                    ->all();

                return [
                    'key' => $key,
                    'title' => $section['title'],
                    'url' => $url,
                    'count' => count(config("{$section['config']}.calculators", [])),
                    'categories' => $categories,
                ];
            });
    }

    /**
     * Number of calculators across every section.
     */
    public function total(): int
    {
        return (int) $this->sections()->sum('count');
    }

    /**
     * Calculators by route name, in the order given; names that are not registered are skipped.
     *
     * @param  list<string>  $routeNames
     * @return Collection<int, array{title: string, description: string, url: string, section: string}>
     */
    public function tools(array $routeNames): Collection
    {
        // Read from the categories: every section lists a tool's description there.
        $byRoute = collect(self::SECTIONS)->flatMap(fn (array $section) => collect(config("{$section['config']}.categories", []))
            ->flatMap(fn ($category) => is_array($category) ? ($category['tools'] ?? []) : [])
            ->mapWithKeys(fn (array $tool) => [(string) ($tool['route_name'] ?? '') => $tool + ['section_title' => $section['title']]]));

        return collect($routeNames)
            ->filter(fn (string $routeName) => $byRoute->has($routeName) && Route::has($routeName))
            ->map(fn (string $routeName) => [
                'title' => (string) $byRoute[$routeName]['title'],
                'description' => (string) ($byRoute[$routeName]['description'] ?? ''),
                'url' => route($routeName),
                'section' => (string) $byRoute[$routeName]['section_title'],
            ])
            ->values();
    }

    /**
     * Compact index of every calculator for the in-browser search.
     *
     * A category is [title, section index, base path]; a tool is [title, description, slug, category index]
     * and lives at "{base path}/{slug}". Paths are not repeated for each tool, which keeps the download small.
     *
     * @return array{sections: list<string>, categories: list<array{0: string, 1: int, 2: string}>, tools: list<array{0: string, 1: string, 2: string, 3: int}>}
     */
    public function searchIndex(): array
    {
        $sections = [];
        $categories = [];
        $tools = [];

        foreach (self::SECTIONS as $section) {
            $sectionIndex = count($sections);
            $sections[] = $section['title'];

            foreach (config("{$section['config']}.categories", []) as $category) {
                if (! is_array($category)) {
                    continue;
                }

                $byBasePath = collect($category['tools'] ?? [])
                    ->filter(fn ($tool) => is_array($tool) && is_string($tool['route_name'] ?? null) && Route::has($tool['route_name']))
                    ->groupBy(fn (array $tool) => dirname(route($tool['route_name'], [], false)));

                // One entry per base path, so a tool's URL is always exactly the one its route generates.
                foreach ($byBasePath as $basePath => $categoryTools) {
                    $categoryIndex = count($categories);
                    $categories[] = [(string) ($category['title'] ?? ''), $sectionIndex, (string) $basePath];

                    foreach ($categoryTools as $tool) {
                        $tools[] = [
                            (string) ($tool['title'] ?? ''),
                            (string) ($tool['description'] ?? ''),
                            basename(route($tool['route_name'], [], false)),
                            $categoryIndex,
                        ];
                    }
                }
            }
        }

        return ['sections' => $sections, 'categories' => $categories, 'tools' => $tools];
    }
}
