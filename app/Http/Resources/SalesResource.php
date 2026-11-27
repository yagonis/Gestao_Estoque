<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SalesResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'items' => SalesItemResource::collection($this->whenLoaded('items')),
            'total_price' => $this->total_price,
            'sale_date' => $this->sale_date,
            'status' => $this->status,
        ];
    }
}
