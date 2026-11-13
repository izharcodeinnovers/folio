<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['id' => $this->id, 'number' => $this->number, 'status' => $this->status, 'payment_status' => $this->payment_status, 'fulfillment_status' => $this->fulfillment_status, 'currency' => $this->currency, 'subtotal_minor' => $this->subtotal_minor, 'total_minor' => $this->total_minor, 'placed_at' => $this->created_at->toIso8601String(), 'lines' => $this->whenLoaded('lines', fn () => $this->lines->map(fn ($l) => ['sku' => $l->sku, 'name' => $l->name, 'quantity' => $l->quantity, 'price_minor' => $l->price_minor]))];
    }
}
