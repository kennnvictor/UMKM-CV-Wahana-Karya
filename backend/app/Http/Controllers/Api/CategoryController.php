<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\CategoryCatalogService;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    public function index(CategoryCatalogService $categories): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [['id' => 'all', 'name' => 'Semua Kategori'], ...$categories->categories()],
        ]);
    }
}
