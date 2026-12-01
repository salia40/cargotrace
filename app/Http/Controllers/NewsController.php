<?php

namespace App\Http\Controllers;

use App\Services\ExternalApiService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    public function search(Request $request, ExternalApiService $news): JsonResponse
    {
        $data = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:80'],
        ]);

        $items = $news->searchNews($data['q']);

        return response()->json([
            'query' => $data['q'],
            'count' => count($items),
            'items' => $items,
        ]);
    }
}
