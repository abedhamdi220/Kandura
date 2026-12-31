<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class ShowcaseCatalogOwner
{
    public const PHONE = 'SYSTEM-KANDURA-STUDIO';

    public function getOrCreate(): Customer
    {
        return DB::transaction(function (): Customer {
            $customer = Customer::query()
                ->where('phone', self::PHONE)
                ->lockForUpdate()
                ->first();

            if ($customer && ! $customer->is_system) {
                throw new RuntimeException(
                    'The reserved Kandura Studio phone is already used by a non-system customer.'
                );
            }

            if (! $customer) {
                $customer = new Customer([
                    'phone' => self::PHONE,
                    'password' => Str::random(80),
                ]);
                $customer->forceFill(['is_system' => true])->save();
            }

            $customer->profile()->firstOrCreate([], [
                'name' => [
                    'ar' => 'استوديو كندورة',
                    'en' => 'Kandura Studio',
                ],
                'is_active' => true,
            ]);

            return $customer->loadMissing('profile');
        });
    }
}
