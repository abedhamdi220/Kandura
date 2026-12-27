<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class DesignResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $averageRating = $this->reviews_avg_rating;

        if ($averageRating === null && $this->relationLoaded('reviews')) {
            $averageRating = $this->reviews->avg('rating');
        }

        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'total_price' => (float) $this->total_price,
            'average_rating' => round((float) ($averageRating ?? 0), 2),
            'reviews_avg_rating' => round((float) ($averageRating ?? 0), 2),
            // Keep the old nested price shape for existing API consumers.
            'price' => [
                'amount' => (float) $this->total_price,
                'currency' => 'AED',
            ],
            'is_active' => (bool) $this->is_active,
            'is_public' => (bool) $this->is_public,
            'measurements' => $this->measurements,
            'size' => $this->whenLoaded('size', function () {
                return $this->size?->type ?? $this->size?->name;
            }),
            'size_id' => $this->size_id,
            'customer' => new CustomerPublicResource($this->whenLoaded('customer')),
            'options' => DesignOptionResource::collection($this->whenLoaded('options')),
            'media' => MediaResource::collection($this->whenLoaded('media')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
