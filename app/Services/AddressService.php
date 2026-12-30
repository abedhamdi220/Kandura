<?php

namespace App\Services;

use App\Models\Address;
use App\Models\City;
use App\Models\Customer;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class AddressService
{
    public function list(array $filters = [], ?int $perPageOverride = null): LengthAwarePaginator
    {
        $perPage = $perPageOverride ?? $filters['per_page'] ?? $filters['perPage'] ?? 15;

        return $this->buildListQuery($filters)
            ->sort($filters['sort_by'] ?? null, $filters['sort_dir'] ?? 'desc')
            ->paginate($perPage);
    }

    public function listForCustomer(array $filters, int $customerId): LengthAwarePaginator
    {
        $perPage = $filters['per_page'] ?? $filters['perPage'] ?? 15;

        return $this->buildListQuery($filters)
            ->where('customer_id', $customerId)
            ->sort($filters['sort_by'] ?? null, $filters['sort_dir'] ?? 'desc')
            ->paginate($perPage);
    }

    private function buildListQuery(array $filters)
    {
        return Address::with(['customer', 'city', 'country'])->filter($filters);
    }

    public function createAddress(array $data): Address
    {
        return DB::transaction(function () use ($data) {
            $customerId = auth('customer')->id();

            // Serialize address mutations per customer so concurrent create,
            // update and delete requests share the same lock order.
            Customer::query()->lockForUpdate()->findOrFail($customerId);

            $data['customer_id'] = $customerId;

            if (!empty($data['city_id'])) {
                $city = City::find($data['city_id']);
                if ($city) {
                    $data['country_id'] = $city->country_id;
                }
            }

            $hasAddresses = Address::where('customer_id', $customerId)->exists();
            if (!$hasAddresses) {
                $data['is_default'] = true;
            }

            $address = Address::create($data);

            $this->ensureSingleDefaultAddress(
                $customerId,
                !empty($data['is_default']) ? $address->id : null
            );

            return $address->fresh(['country', 'city']);
        }, 3);
    }

    public function updateAddress(array $data, Address $address): Address
    {
        return DB::transaction(function () use ($data, $address) {
            // Use the same lock order as createAddress and deleteAddress:
            // lock the owner row before locking the address row.
            Customer::query()->lockForUpdate()->findOrFail($address->customer_id);

            $lockedAddress = Address::query()
                ->where('customer_id', $address->customer_id)
                ->lockForUpdate()
                ->findOrFail($address->id);

            if (!empty($data['city_id']) && $data['city_id'] != $lockedAddress->city_id) {
                $city = City::find($data['city_id']);
                if ($city) {
                    $data['country_id'] = $city->country_id;
                }
            }

            $wasDefault = (bool) $lockedAddress->is_default;
            $lockedAddress->update($data);

            $isUnsettingCurrentDefault = $wasDefault
                && array_key_exists('is_default', $data)
                && !$data['is_default'];

            $this->ensureSingleDefaultAddress(
                $lockedAddress->customer_id,
                !empty($data['is_default']) ? $lockedAddress->id : null,
                $isUnsettingCurrentDefault ? $lockedAddress->id : null
            );

            return $lockedAddress->fresh(['country', 'city']);
        }, 3);
    }

    public function deleteAddress(Address $address): bool
    {
        return DB::transaction(function () use ($address) {
            Customer::query()->lockForUpdate()->findOrFail($address->customer_id);

            $lockedAddress = Address::query()
                ->where('customer_id', $address->customer_id)
                ->lockForUpdate()
                ->findOrFail($address->id);

            $deleted = (bool) $lockedAddress->delete();

            // If the deleted row was the only default, promote another active
            // address. If none remain, there is intentionally no default.
            $this->ensureSingleDefaultAddress($lockedAddress->customer_id);

            return $deleted;
        }, 3);
    }

    /**
     * Maintain exactly one default address while active addresses exist.
     *
     * A preferred ID is used when a customer explicitly creates/selects a
     * default. Otherwise preserve the current default, or select the oldest
     * active address when legacy data has none.
     */
    protected function ensureSingleDefaultAddress($customerId, ?int $preferredAddressId = null, ?int $excludedAddressId = null): void
    {
        $addresses = Address::query()
            ->where('customer_id', $customerId)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($addresses->isEmpty()) {
            return;
        }

        $defaultAddress = $preferredAddressId
            ? $addresses->firstWhere('id', $preferredAddressId)
            : null;

        $defaultAddress ??= $addresses->firstWhere('is_default', true);

        if (!$defaultAddress && $excludedAddressId !== null) {
            $defaultAddress = $addresses->first(
                fn (Address $candidate) => $candidate->id !== $excludedAddressId
            );
        }

        $defaultAddress ??= $addresses->first();

        $defaultCount = $addresses->where('is_default', true)->count();

        if ($defaultCount === 1 && $defaultAddress->is_default) {
            return;
        }

        Address::query()
            ->where('customer_id', $customerId)
            ->update(['is_default' => false]);

        Address::query()
            ->where('customer_id', $customerId)
            ->whereKey($defaultAddress->id)
            ->update(['is_default' => true]);
    }
}
