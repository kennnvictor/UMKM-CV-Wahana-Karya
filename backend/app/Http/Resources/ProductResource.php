<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'category' => $this->category->slug,
            'categoryName' => $this->category->name,
            'brand' => $this->brand,
            'sku' => $this->sku,
            'price' => $this->price,
            'priceFormatted' => $this->price === null ? null : 'Rp '.number_format($this->price, 0, ',', '.'),
            'stock' => $this->stock,
            'stockStatus' => $this->stock_status,
            'tkdnStatus' => $this->tkdn_status,
            'image' => $this->image,
            'shortDesc' => $this->short_desc,
            'description' => $this->description,
            'specifications' => $this->specifications ?? (object) [],
            'features' => $this->features ?? [],
            'tags' => $this->tags ?? [],
        ];
    }
}
