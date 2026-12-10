<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'product_code' => $this->product_code,
            'name' => $this->name,
            'category' => $this->category->slug,
            'category_name' => $this->category->name,
            'brand' => $this->brand,
            'sku' => $this->sku,
            'price' => $this->price,
            'price_formatted' => $this->price === null ? null : 'Rp '.number_format($this->price, 0, ',', '.'),
            'stock' => $this->stock,
            'stock_status' => $this->stock_status,
            'tkdn_status' => $this->tkdn_status,
            'image' => $this->image,
            'short_desc' => $this->short_desc,
            'description' => $this->description,
            'specifications' => $this->specifications ?? (object) [],
            'features' => $this->features ?? [],
            'tags' => $this->tags ?? [],
        ];
    }
}
