<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSearchLogRequest;
use App\Services\SearchLogService;
use Illuminate\Http\JsonResponse;

class SearchLogController extends Controller
{
    public function __construct(private readonly SearchLogService $searchLogs) {}

    public function store(StoreSearchLogRequest $request): JsonResponse
    {
        $log = $this->searchLogs->record($request->validated());

        return response()->json([
            'status' => 'success',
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
