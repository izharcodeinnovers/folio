<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'slug' => $this->slug, 'type' => $this->type, 'status' => $this->status, 'description' => $this->description, 'variants' => $this->whenLoaded('variants', fn () => $this->variants->map(fn ($v) => ['id' => $v->id, 'sku' => $v->sku, 'name' => $v->name, 'price_minor' => $v->price_minor, 'available' => $v->on_hand - $v->reserved, 'weight_grams' => $v->weight_grams]))];
    }
}
