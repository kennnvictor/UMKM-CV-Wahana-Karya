<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\CategoryCatalogService;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(CategoryCatalogService $categories): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => [['id' => 'all', 'name' => 'Semua Kategori'], ...$categories->categories()],
        ]);
    }
}
