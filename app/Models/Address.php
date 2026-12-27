<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Translatable\HasTranslations;

class Address extends Model
{
    use SoftDeletes, HasFactory, HasTranslations;

    public $translatable = ['details', 'street'];

    protected $fillable = [
        'customer_id',
        'country_id',
        'city_id',
        'house_number',
        'street',
        'details',
        'is_default',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'latitude' => 'float',
        'longitude' => 'float',
        'is_default' => 'boolean',
    ];

    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function scopeFilter(Builder $q, array $filters): Builder
    {
        $locale = app()->getLocale();
        $search = $filters['search'] ?? $filters['q'] ?? null;
        $cityId = $filters['city_id'] ?? $filters['city'] ?? null;

        if ($search !== null && $search !== '') {
            $q->where(function ($sub) use ($search, $locale) {
                $sub->where("street->{$locale}", 'like', '%' . $search . '%')
                    ->orWhere("details->{$locale}", 'like', '%' . $search . '%')
                    ->orWhere('house_number', 'like', '%' . $search . '%')
                    ->orWhereHas('customer.profile', function ($userQuery) use ($search, $locale) {
                        $userQuery->where("name->{$locale}", 'like', '%' . $search . '%')
                            ->orWhere('name', 'like', '%' . $search . '%');
                    });
            });
        }

        if ($cityId !== null && $cityId !== '') {
            $q->where('city_id', $cityId);
        }

        if (!empty($filters['street'])) {
            $q->where("street->{$locale}", 'like', '%' . $filters['street'] . '%');
        }

        if (!empty($filters['customer_id'])) {
            $q->where('customer_id', $filters['customer_id']);
        }

        return $q;
    }

    public function scopeSort(Builder $q, ?string $sortBy, ?string $sortDir = 'asc'): Builder
    {
        if (!$sortBy) return $q->orderBy('created_at', 'desc');
        return $q->orderBy($sortBy, $sortDir);
    }
}
