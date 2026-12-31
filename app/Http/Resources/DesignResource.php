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

        $optionAdjustment = $this->relationLoaded('options')
            ? $this->options->where('is_active', true)->sum('price_adjustment')
            : 0;

        $displayTotalPrice = round((float) $this->total_price + (float) $optionAdjustment, 2);

        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'sku' => $this->sku,
            'name' => $this->name,
            'title' => $this->title ?? $this->name,
            'subtitle' => $this->subtitle,
            'eyebrow' => $this->eyebrow,
            'description' => $this->description,
            'collection' => $this->collection,
            'badge' => $this->badge,
            'base_price' => (float) $this->total_price,
            'total_price' => $displayTotalPrice,
            'average_rating' => round((float) ($averageRating ?? 0), 2),
            'reviews_avg_rating' => round((float) ($averageRating ?? 0), 2),
            'price' => ['amount' => $displayTotalPrice, 'currency' => 'AED'],
            'is_active' => (bool) $this->is_active,
            'is_public' => (bool) $this->is_public,
            'measurements' => $this->measurements,
            'size' => $this->whenLoaded('size', fn () => $this->size?->type ?? $this->size?->name),
            'size_id' => $this->size_id,
            'size_code' => $this->whenLoaded('size', fn () => $this->size?->code),
            'customer' => new CustomerPublicResource($this->whenLoaded('customer')),
            'options' => DesignOptionResource::collection($this->whenLoaded('options')),
            'media' => MediaResource::collection($this->whenLoaded('media')),
            'reviews' => ReviewResource::collection($this->whenLoaded('reviews')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
            'updated_at' => $this->updated_at?->format('Y-m-d H:i:s'),
        ];
    }
}
