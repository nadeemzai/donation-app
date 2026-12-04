<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\BloodDonor;
use App\Models\User;

/**
 * Blood donor register (area: blood). Health data: Super Admin and Manager manage it, Field
 * Officers can see it to call donors; nobody else. Removing a donor deletes their entry.
 */
class BloodDonorPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('blood.view_any');
    }

    public function view(User $user, BloodDonor $entry): bool
    {
        return $user->can('blood.view');
    }

    public function create(User $user): bool
    {
        return $user->can('blood.create');
    }

    public function update(User $user, BloodDonor $entry): bool
    {
        return $user->can('blood.update');
    }

    /** Record that the donor was asked to give blood. */
    public function contact(User $user, BloodDonor $entry): bool
    {
        return $user->can('blood.update');
    }

    /** "Remove from register" deletes the entry (and the blood group with it). */
    public function delete(User $user, BloodDonor $entry): bool
    {
        return $user->can('blood.update');
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
