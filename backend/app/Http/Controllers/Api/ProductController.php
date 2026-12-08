<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexProductsRequest;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    public function index(IndexProductsRequest $request): JsonResponse
    {
        $filters = $request->validated();
        $products = Product::query()->public()->with('category')
            ->matchingSearch($filters['search'] ?? null)
            ->when(isset($filters['category']) && $filters['category'] !== 'all', function ($query) use ($filters): void {
                $query->whereHas('category', fn ($category) => $category->where('slug', $filters['category']));
            });

        match ($filters['sort_by'] ?? 'default') {
            'price_asc' => $products->orderByRaw('price IS NULL')->orderBy('price')->orderBy('id'),
            'price_desc' => $products->orderByRaw('price IS NULL')->orderByDesc('price')->orderBy('id'),
            'name_asc' => $products->orderBy('name')->orderBy('id'),
            default => $products->orderBy('id'),
        };

        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($products->get())->resolve($request),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        Validator::make(['id' => $id], ['id' => ['required', 'integer', 'min:1']])->validate();

        $product = Product::query()->public()->with('category')->findOrFail($id);

        return response()->json((new ProductResource($product))->resolve(request()));
    }
}
