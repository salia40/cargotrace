<?php

namespace App\Policies;

use App\Models\Shipment;
use App\Models\User;

class ShipmentPolicy
{
    private function role(User $user): string
    {
        return $user->role instanceof \BackedEnum ? $user->role->value : (string) $user->role;
    }

    /** Fail-closed: anything that is not admin/operator is treated as a customer. */
    private function isStaff(User $user): bool
    {
        return in_array($this->role($user), ['admin', 'operator'], true);
    }

    public function viewAny(User $user): bool
    {
        return true; // the list itself is filtered with Shipment::visibleTo()
    }

    public function view(User $user, Shipment $shipment): bool
    {
        return $this->isStaff($user) || (int) $shipment->customer_id === (int) $user->id;
    }

    public function create(User $user): bool
    {
        return $this->isStaff($user);
    }

    public function update(User $user, Shipment $shipment): bool
    {
        return $this->isStaff($user);
    }

    public function delete(User $user, Shipment $shipment): bool
    {
        return $this->role($user) === 'admin';
    }

    /** Add tracking points / change status. */
    public function manageTracking(User $user, Shipment $shipment): bool
    {
        return $this->isStaff($user);
    }

    /** Report or update exceptions. */
    public function manageExceptions(User $user, Shipment $shipment): bool
    {
        return $this->isStaff($user);
    }
}