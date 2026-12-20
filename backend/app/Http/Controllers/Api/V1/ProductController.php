<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\IndexProductsRequest;
use App\Http\Resources\V1\ProductResource;
use App\Services\ProductCatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;

class ProductController extends Controller
{
    public function __construct(private readonly ProductCatalogService $catalog) {}

    public function index(IndexProductsRequest $request): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'data' => ProductResource::collection($this->catalog->search($request->validated()))->resolve($request),
        ]);
    }

    public function show(string $id): JsonResponse
    {
        Validator::make(['id' => $id], ['id' => ['required', 'integer', 'min:1']])->validate();

        return response()->json([
            'status' => 'success',
            'data' => (new ProductResource($this->catalog->findPublicById((int) $id)))->resolve(request()),
        ]);
    }
}
