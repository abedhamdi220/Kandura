<?php

namespace App\Policies;

use App\Models\Design;
use App\Models\Customer;

class DesignPolicy
{
    public function review(Customer $customer, Design $design, ?string $orderNumber = null): bool
    {
        return $design->is_active === true
            && $design->is_public === true
            && $design->customer_id !== $customer->id;
    }

    public function viewAny(Customer $customer): bool
    {
        return true;
    }

    public function view(Customer $customer, Design $design): bool
    {
        return ($design->is_active && $design->is_public)
            || $customer->id === $design->customer_id;
    }

    public function create(Customer $customer): bool
    {
        return true;
    }

    public function update(Customer $customer, Design $design): bool
    {
        return $customer->id === $design->customer_id;
    }

    public function delete(Customer $customer, Design $design): bool
    {
        return $customer->id === $design->customer_id;
    }

    public function restore(Customer $customer, Design $design): bool
    {
        return false;
    }

    public function forceDelete(Customer $customer, Design $design): bool
    {
        return false;
    }
}
