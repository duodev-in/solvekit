<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSiteRatingRequest;
use App\Models\SiteRating;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * The star rating prompt (resources/js/site/rating.js): a rating, then an optional comment on it.
 * A filled honeypot gets the normal answer but nothing is stored.
 */
class SiteRatingController extends Controller
{
    public function store(StoreSiteRatingRequest $request): JsonResponse
    {
        $token = Str::random(40);

        if (filled($request->input('website'))) {
            return response()->json(['status' => 'ok', 'id' => 0, 'token' => $token], 201);
        }

        $rating = SiteRating::create([
            'rating' => (int) $request->integer('rating'),
            'tool_path' => $request->input('tool_path'),
            'calculators_used' => (int) $request->integer('calculators_used'),
            'edit_token_hash' => hash('sha256', $token),
        ]);

        return response()->json(['status' => 'ok', 'id' => $rating->id, 'token' => $token], 201);
    }

    public function comment(Request $request, SiteRating $rating): JsonResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'size:40'],
            'comment' => ['required', 'string', 'max:500'],
        ]);

        abort_unless(hash_equals($rating->edit_token_hash, hash('sha256', $validated['token'])) && $rating->commented_at === null, 404);

        $rating->update(['comment' => trim($validated['comment']), 'commented_at' => now()]);

        return response()->json(['status' => 'ok']);
    }
}
