<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'price' => (float) $this->price,
            'image_url' => $this->image ? asset('storage/' . $this->image) : null,
            'category_id' => $this->category_id,
            'is_available' => (bool) $this->is_available,
            'track_stock' => (bool) $this->track_stock,
            'stock' => $this->when($this->track_stock, $this->stock),
            'min_stock' => $this->when($this->track_stock, $this->min_stock),
            'category' => CategoryResource::make($this->whenLoaded('category')),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
