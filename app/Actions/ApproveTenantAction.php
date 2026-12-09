<?php

namespace App\Actions;

use App\Mail\RegisterMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class ApproveTenantAction
{
    public function execute(Tenant $tenant): void
    {
        [$user, $plainPassword] = DB::transaction(function () use ($tenant) {
            $tenant->update([
                'status' => Tenant::STATUS_TRIAL,
                'trial_ends_at' => now()->addDays(Tenant::TRIAL_DURATION_DAYS),
            ]);

            $user = $this->adminUser($tenant);
            $plainPassword = Str::random(12);

            $user->update([
                'status' => 'active',
                'password' => $plainPassword,
            ]);

            return [$user, $plainPassword];
        });

        Mail::to($user->email)->queue(new RegisterMail($user, $plainPassword));
    }

    private function adminUser(Tenant $tenant): User
    {
        return $tenant->users()
            ->withoutGlobalScopes()
            ->orderBy('id')
            ->firstOrFail();
    }
}
