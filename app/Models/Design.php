<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Design extends Model
{
    use HasFactory, HasTranslations, SoftDeletes;

    public $translatable = ['name', 'description'];

    protected $fillable = [
        'customer_id',
        'size_id',
        'name',
        'description',
        'total_price',
        'is_active',
        'is_public',
        'measurements',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_public' => 'boolean',
        'total_price' => 'decimal:2',
        'measurements' => 'array',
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

        if (!empty($filters['option_id'])) {
            $query->whereHas('options', function ($optionsQuery) use ($filters) {
                $optionsQuery->where('design_options.id', $filters['option_id']);
            });
        }

        if (!empty($filters['search'])) {
            $query->where(function ($searchQuery) use ($filters) {
                $locale = app()->getLocale();

                $searchQuery
                    ->where("name->{$locale}", 'like', '%' . $filters['search'] . '%')
                    ->orWhere("description->{$locale}", 'like', '%' . $filters['search'] . '%')
                    ->orWhereHas('customer.profile', function ($profileQuery) use ($filters, $locale) {
                        $profileQuery
                            ->where("name->{$locale}", 'like', '%' . $filters['search'] . '%')
                            ->orWhere('name', 'like', '%' . $filters['search'] . '%');
                    });
            });
        }

        return $query;
    }
}
