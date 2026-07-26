<?php

namespace App\Policies;

use App\Models\Tenant;
use App\Models\User;

class TenantPolicy
{
    public function viewChannelSettings(User $user, Tenant $tenant): bool
    {
        return $this->managesTenantChannels($user, $tenant);
    }

    public function updateChannelSettings(User $user, Tenant $tenant): bool
    {
        return $this->managesTenantChannels($user, $tenant);
    }

    private function managesTenantChannels(User $user, Tenant $tenant): bool
    {
        if (! in_array($user->role, ['admin', 'manager'], true)) {
            return false;
        }

        return (string) $user->tenant_id === (string) $tenant->id;
    }
}
