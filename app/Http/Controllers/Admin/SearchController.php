<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\AdminSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Resultados da busca rápida (Ctrl+K) em JSON, lidos pelo app.js. */
class SearchController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $term = mb_substr((string) $request->query('q'), 0, 60);

        return response()->json(['groups' => AdminSearch::run($request->user(), $term)]);
    }
}
