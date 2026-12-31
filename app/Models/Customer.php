<?php

namespace App\\Models;

use App\\Traits\\HasDeviceTokens;
use App\\Traits\\HasProfileSearch;
use Illuminate\\Database\\Eloquent\\Builder;
use Illuminate\\Database\\Eloquent\\Relations\\HasMany;
use Illuminate\\Database\\Eloquent\\Relations\\HasOne;
use Illuminate\\Database\\Eloquent\\Relations\\MorphOne;
use Illuminate\\Foundation\\Auth\\User as Authenticatable;
use Illuminate\\Notifications\\Notifiable;
use Laravel\\Passport\\HasApiTokens;
use Spatie\\Permission\\Traits\\HasRoles;

class Customer extends Authenticatable
{
    use Notifiable, HasRoles, HasApiTokens, HasDeviceTokens, HasProfileSearch;

    protected $guard_name = 'customer';

    protected $fillable = ['phone', 'password', 'is_system'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = [
        'password' => 'hashed',
        'is_system' => 'boolean',
    ];

    public function profile(): MorphOne
    {
        return $this->morphOne(Profile::class, 'profileable');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(Address::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function scopeRealCustomers(Builder $query): Builder
    {
        return $query->where('is_system', false);
    }

    public function scopeFilterCustomers(Builder $query, ?string $q = null): Builder
    {
        $query->realCustomers()->with(['profile.media', 'permissions']);

        if ($q) {
            $query->search($q);
        }

        return $query->latest();
    }

    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $query->realCustomers()
            ->when($filters['search'] ?? null, function ($q, $search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('phone', 'like', "%{$search}%")
                        ->orWhereHas('profile', function ($q) use ($search) {
                            $locale = app()->getLocale();
                            $q->where("name->{$locale}", 'like', "%{$search}%")
                                ->orWhere('name', 'like', "%{$search}%");
                        });
                });
            })
            ->when($filters['role'] ?? null, fn ($q, $role) => $q->role($role))
            ->when($filters['permission'] ?? null, fn ($q, $permission) => $q->permission($permission))
            ->when(
                isset($filters['min_balance']) || isset($filters['max_balance']),
                fn ($q) => $q->whereHas('wallet', fn ($w) => $w->filter($filters))
            );

        return $query;
    }
}
