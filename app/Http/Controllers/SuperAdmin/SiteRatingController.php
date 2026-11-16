<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\SiteRating;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SiteRatingController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('view site ratings'), 403);

        $stars = $request->integer('stars');
        $withComment = $request->boolean('with_comment');

        $ratings = SiteRating::query()
            ->when($stars >= 1 && $stars <= 5, fn ($query) => $query->where('rating', $stars))
            ->when($withComment, fn ($query) => $query->whereNotNull('comment'))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        $distribution = SiteRating::query()->selectRaw('rating, count(*) as total')->groupBy('rating')->pluck('total', 'rating');
        $total = (int) $distribution->sum();

        return view('superadmin.site-ratings.index', [
            'ratings' => $ratings,
            'total' => $total,
            'average' => $total > 0 ? round((float) SiteRating::query()->avg('rating'), 2) : null,
            'distribution' => collect(range(5, 1))->mapWithKeys(fn (int $value) => [$value => (int) ($distribution[$value] ?? 0)]),
            'lastThirtyDays' => SiteRating::query()->where('created_at', '>=', now()->subDays(30))->count(),
            'stars' => $stars,
            'withComment' => $withComment,
        ]);
    }
}
