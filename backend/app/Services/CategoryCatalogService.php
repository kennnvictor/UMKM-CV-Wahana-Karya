<?php

namespace App\Services;

use App\Http\Resources\CategoryResource;
use App\Models\Category;

class CategoryCatalogService
{
    private const DEFAULT_CATEGORIES = [
        'laptop' => 'Laptop & Notebook',
        'desktop' => 'PC Desktop & AIO',
        'networking' => 'Jaringan & Networking',
        'printer' => 'Printer & Scanner',
        'server' => 'Server & Storage',
        'accessories' => 'Aksesoris & Periferal',
    ];

    public function categories(): array
    {
        $stored = Category::query()->get()->keyBy('slug');

        return collect(self::DEFAULT_CATEGORIES)->map(function (string $name, string $slug) use ($stored): array {
            $category = $stored->get($slug);

            return CategoryResource::make((object) [
                'slug' => $slug,
                'name' => $category?->name ?? $name,
            ])->resolve();
        })->values()->all();
    }
}
