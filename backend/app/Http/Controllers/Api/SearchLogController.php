<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSearchLogRequest;
use App\Models\Product;
use App\Models\SearchLog;
use Illuminate\Http\JsonResponse;

class SearchLogController extends Controller
{
    public function store(StoreSearchLogRequest $request): JsonResponse
    {
        $data = $request->validated();
        $category = $data['category_filter'] ?? 'all';
        $resultsCount = Product::query()->public()->matchingSearch($data['query'])
            ->when($category !== 'all', fn ($query) => $query->whereHas('category', fn ($categories) => $categories->where('slug', $category)))
            ->count();

        $log = SearchLog::query()->create([
            'query' => $data['query'],
            'category_filter' => $category,
            'results_count' => $resultsCount,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $log->id,
                'query' => $log->query,
                'category_filter' => $log->category_filter,
                'results_count' => $log->results_count,
                'created_at' => $log->created_at->toISOString(),
            ],
        ], 201);
    }
}
