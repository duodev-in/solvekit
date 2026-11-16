<?php

namespace App\Http\Controllers;

use App\Services\CalculatorCatalog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SearchIndexController extends Controller
{
    /**
     * The calculator index the site search downloads the first time someone uses it.
     * Browsers keep it for an hour and revalidate with the ETag afterwards.
     */
    public function __invoke(Request $request, CalculatorCatalog $catalog): JsonResponse
    {
        $response = response()->json($catalog->searchIndex(), 200, [
            'Cache-Control' => 'public, max-age=3600',
            'X-Robots-Tag' => 'noindex',
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $response->setEtag(md5((string) $response->getContent()));
        $response->isNotModified($request);

        return $response;
    }
}
