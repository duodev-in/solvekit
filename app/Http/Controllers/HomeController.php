<?php

namespace App\Http\Controllers;

use App\Services\Blog\Blog;
use App\Services\CalculatorCatalog;
use Illuminate\Support\Facades\Route;
use Illuminate\View\View;

class HomeController extends Controller
{
    /**
     * The landing page. Counts, sections and featured tools all come from the calculator configs,
     * so the page stays correct as calculators are added.
     */
    public function __invoke(CalculatorCatalog $catalog, Blog $blog): View
    {
        $presentation = config('home.sections', []);

        $sections = $catalog->sections()
            ->map(fn (array $section) => $section + ($presentation[$section['key']] ?? ['description' => '', 'icon' => '', 'tint' => 'text-primary-600']))
            ->values();

        $featured = collect(config('home.featured', []))
            ->map(fn (array $group) => ['title' => $group['title'], 'tools' => $catalog->tools($group['tools'])])
            ->filter(fn (array $group) => $group['tools']->isNotEmpty())
            ->values();

        $converter = collect(config('home.converter', []))
            ->filter(fn (array $quantity) => is_array(config("units.{$quantity['table']}")))
            ->map(fn (array $quantity) => [
                'key' => $quantity['table'],
                'label' => $quantity['label'],
                'value' => $quantity['value'],
                'from' => $quantity['from'],
                'to' => $quantity['to'],
                'url' => Route::has($quantity['route']) ? route($quantity['route']) : null,
                'units' => config("units.{$quantity['table']}"),
            ])
            ->values();

        return view('welcome', [
            'sections' => $sections,
            'featured' => $featured,
            'converter' => $converter,
            'searchExamples' => config('home.search_examples', []),
            'totalCalculators' => $catalog->total(),
            'totalCategories' => (int) $sections->sum(fn (array $section) => count($section['categories'])),
            'currencyCount' => count(config('currencies', [])),
            'latestPosts' => $blog->latest(3),
        ]);
    }
}
