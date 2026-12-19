<?php

namespace App\Services;

use App\Models\SearchLog;

class SearchLogService
{
    public function __construct(private readonly ProductCatalogService $catalog) {}

    public function record(array $data): SearchLog
    {
        $category = $data['category_filter'] ?? 'all';

        return SearchLog::query()->create([
            'query' => $data['query'],
            'category_filter' => $category,
            'results_count' => $this->catalog->countMatches($data['query'], $category),
        ]);
    }
}
