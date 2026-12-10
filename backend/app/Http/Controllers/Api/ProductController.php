<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexProductsRequest;
use App\Http\Resources\ProductResource;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    public function __construct(private readonly ProductCatalogService $catalog) {}

    public function index(IndexProductsRequest $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ProductResource::collection($this->catalog->search($request->validated()))->resolve($request),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        Validator::make(['id' => $id], ['id' => ['required', 'integer', 'min:1']])->validate();

        $product = $this->catalog->findPublicById((int) $id);

        return response()->json((new ProductResource($product))->resolve(request()));
    }
}
