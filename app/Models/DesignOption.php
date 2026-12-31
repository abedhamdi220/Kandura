<?php

namespace App\Models;

use App\Enums\DesignOptionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Spatie\Translatable\HasTranslations;

class DesignOption extends Model
{
    use HasFactory, HasTranslations;

    protected $fillable = [
        'type', 'name', 'price_adjustment', 'is_active', 'slug', 'title',
        'subtitle', 'description', 'value', 'is_featured', 'sort_order',
    ];

    public $translatable = ['name', 'title', 'subtitle', 'description'];

    protected $casts = [
        'type' => DesignOptionType::class,
        'is_active' => 'boolean',
        'is_featured' => 'boolean',
        'price_adjustment' => 'decimal:2',
        'value' => 'array',
        'sort_order' => 'integer',
    ];

    public function media(): MorphOne
    {
        return $this->morphOne(Media::class, 'mediable');
    }

    public function designs()
    {
        return $this->belongsToMany(Design::class, 'design_design_option');
    }

    public function getImageUrlAttribute(): ?string
    {
        return $this->media?->file_url ?? asset('assets/kandura-mark.svg');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        return $query
            ->when($filters['type'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    foreach (['ar', 'en'] as $locale) {
                        $sub->orWhere("name->{$locale}", 'like', "%{$search}%")
                            ->orWhere("title->{$locale}", 'like', "%{$search}%");
                    }
                });
            });
    }
}
