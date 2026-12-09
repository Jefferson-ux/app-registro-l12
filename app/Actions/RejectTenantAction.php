<?php

namespace App\Actions;

use App\Mail\TenantRejectedMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class RejectTenantAction
{
    public function execute(Tenant $tenant, ?string $reason = null): void
    {
        $user = DB::transaction(function () use ($tenant) {
            $tenant->update([
                'status' => Tenant::STATUS_REJECTED,
            ]);

            $user = $this->adminUser($tenant);
            $user->update([
                'status' => 'blocked',
            ]);

            return $user;
        });

        Mail::to($user->email)->queue(new TenantRejectedMail($user, $tenant, $reason));
    }

    private function adminUser(Tenant $tenant): User
    {
        return $tenant->users()
            ->withoutGlobalScopes()
            ->orderBy('id')
            ->firstOrFail();
    }
}
