<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DesignOptionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type?->value ?? $this->type,
            'price_adjustment' => (float) ($this->price_adjustment ?? 0),
            'image_url' => $this->image_url,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
