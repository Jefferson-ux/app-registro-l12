<?php

namespace App\Pulse;

use App\Models\User;
use Illuminate\Support\Collection;
use Laravel\Pulse\Users as PulseUsers;

class TenantAwarePulseUsers extends PulseUsers
{
    /**
     * Load Pulse users across tenant boundaries for its global usage metrics.
     *
     * @param  Collection<int, int|string|null>  $keys
     */
    public function load(Collection $keys): self
    {
        $this->resolvedUsers = User::withoutGlobalScope('tenant_id')->findMany($keys);

        return $this;
    }
}
