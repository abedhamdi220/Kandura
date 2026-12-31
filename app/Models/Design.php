<?php

namespace App\\Models;

use Illuminate\\Database\\Eloquent\\Builder;
use Illuminate\\Database\\Eloquent\\Factories\\HasFactory;
use Illuminate\\Database\\Eloquent\\Model;
use Illuminate\\Database\\Eloquent\\SoftDeletes;
use Spatie\\Translatable\\HasTranslations;

class Design extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    public $translatable = [
        'name', 'description', 'title', 'subtitle', 'eyebrow', 'badge',
        'meta_title', 'meta_description',
    ];

    protected $fillable = [
        'customer_id', 'size_id', 'name', 'description', 'total_price',
        'is_active', 'is_public', 'measurements', 'slug', 'sku', 'title',
        'subtitle', 'eyebrow', 'collection', 'badge', 'meta_title',
        'meta_description', 'sort_order', 'created_by_admin_id',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_public' => 'boolean',
        'total_price' => 'decimal:2',
        'measurements' => 'array',
        'sort_order' => 'integer',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function size()
    {
        return $this->belongsTo(Size::class);
    }

    public function options()
    {
        return $this->belongsToMany(DesignOption::class, 'design_design_option');
    }

    public function media()
    {
        return $this->morphMany(Media::class, 'mediable');
    }

    public function reviews()
    {
        return $this->morphMany(Review::class, 'reviewable');
    }

    public function creator()
    {
        return $this->belongsTo(Admin::class, 'created_by_admin_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOwnedBy(Builder $query, $customerId): Builder
    {
        return $query->where('customer_id', $customerId);
    }

    public function scopeNotOwnedBy(Builder $query, $customerId): Builder
    {
        return $query->where('customer_id', '!=', $customerId);
    }

    public function scopePubliclyVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_public', true);
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (isset($filters['min_price'])) {
            $query->where('total_price', '>=', $filters['min_price']);
        }

        if (isset($filters['max_price'])) {
            $query->where('total_price', '<=', $filters['max_price']);
        }

        if (isset($filters['size_id'])) {
            $query->where('size_id', $filters['size_id']);
        }

        if (! empty($filters['option_id'])) {
            $query->whereHas('options', fn ($q) => $q->where('design_options.id', $filters['option_id']));
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $locale = app()->getLocale();

            $query->where(function ($q) use ($search, $locale) {
                $q->where("name->{$locale}", 'like', "%{$search}%")
                    ->orWhere("description->{$locale}", 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhereHas('customer.profile', function ($profileQuery) use ($search, $locale) {
                        $profileQuery
                            ->where("name->{$locale}", 'like', "%{$search}%")
                            ->orWhere('name', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($filters['collection'])) {
            $query->where('collection', $filters['collection']);
        }

        return $query;
    }
}
