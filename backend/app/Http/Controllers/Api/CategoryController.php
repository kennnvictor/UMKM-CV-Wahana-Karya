<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    private const DEFAULT_CATEGORIES = [
        'laptop' => 'Laptop & Notebook',
        'desktop' => 'PC Desktop & AIO',
        'networking' => 'Jaringan & Networking',
        'printer' => 'Printer & Scanner',
        'server' => 'Server & Storage',
        'accessories' => 'Aksesoris & Periferal',
    ];

    public function index(): JsonResponse
    {
        $stored = Category::query()->get()->keyBy('slug');
        $categories = collect(self::DEFAULT_CATEGORIES)->map(function (string $name, string $slug) use ($stored): array {
            $category = $stored->get($slug);

            return CategoryResource::make((object) [
                'slug' => $slug,
                'name' => $category?->name ?? $name,
            ])->resolve();
        })->values()->all();

        return response()->json([
            'success' => true,
            'data' => [['id' => 'all', 'name' => 'Semua Kategori'], ...$categories],
        ]);
    }
}
