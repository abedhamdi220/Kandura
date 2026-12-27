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

            // Serialize address mutations per customer. Locking the owner row
            // prevents concurrent first-address/default-address requests from
            // both observing the same previous default state.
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
            if (!empty($data['is_default']) && $data['is_default']) {
                $this->resetDefaultAddress($customerId);
            }

            $address = Address::create($data);

            return $address->load(['country', 'city']);
        });
    }

    public function updateAddress(array $data, Address $address): Address
    {
        return DB::transaction(function () use ($data, $address) {
            // Use the same lock order as createAddress: owner first, address second.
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

            if (!empty($data['is_default']) && $data['is_default']) {
                $this->resetDefaultAddress($lockedAddress->customer_id, $lockedAddress->id);
            }

            $lockedAddress->update($data);
            return $lockedAddress->fresh(['country', 'city']);
        });
    }

    public function deleteAddress(Address $address)
    {
        return $address->delete();
    }

    protected function resetDefaultAddress($customerId, $exceptAddressId = null)
    {
        $query = Address::where('customer_id', $customerId)->where('is_default', true);

        if ($exceptAddressId) {
            $query->where('id', '!=', $exceptAddressId);
        }

        $query->update(['is_default' => false]);
    }
}
