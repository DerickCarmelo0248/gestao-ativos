<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Asset;

class AssetPolicy
{
    public function delete(User $user, Asset $asset): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Asset $asset): bool
    {
        return $user->isAdmin() && ! in_array($asset->status, ['maintenance', 'in_container', 'disposed'], true);
    }

    public function create(User $user): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'operator'], true);
    }

    public function viewAny(User $user): bool
    {
    return in_array($user->role, ['admin', 'super_admin', 'operator'], true);
    }

    public function view(User $user, Asset $asset): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'operator'], true);
    }  

    public function recordExit(User $user): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'operator'], true);
    }

    public function recordReturn(User $user): bool
    {
        return in_array($user->role, ['admin', 'super_admin', 'operator'], true);
    }
}
