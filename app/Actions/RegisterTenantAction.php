<?php

namespace App\Actions;

use App\Mail\NewTenantReviewMail;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class RegisterTenantAction
{
    public function __construct(
        private CreateTenantAdminRoleAction $createAdminRole,
        private AssignRoleToUserAction $assignRole,
        private CreateDefaultWorkScheduleAction $createDefaultSchedule,
    ) {}

    public function execute(array $data): Tenant
    {
        [$tenant, $user] = DB::transaction(function () use ($data) {
            $tenant = Tenant::create([
                'name' => $data['name'],
                'business_name' => $data['business_name'] ?? null,
                'tax_id' => $data['tax_id'] ?? null,
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
                'country' => $data['country'] ?? null,
                'timezone' => $data['timezone'] ?? null,
                'logo' => $data['logo'] ?? null,
                'status' => Tenant::STATUS_PENDING_REVIEW,
                'terms_accepted_at' => now(),
                'terms_version' => config('terms.version'),
            ]);

            $user = User::create([
                'tenant_id' => $tenant->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'password' => Str::random(40),
                'status' => 'inactive',
            ]);

            $this->createAdminRole->execute($tenant->id);
            $this->assignRole->execute($user, 'admin');
            $this->createDefaultSchedule->execute($tenant->id);

            return [$tenant, $user];
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->notifySuperAdmins($tenant, $user);

        return $tenant;
    }

    private function notifySuperAdmins(Tenant $tenant, User $requester): void
    {
        User::withoutGlobalScopes()
            ->where('is_super_admin', true)
            ->get()
            ->each(fn (User $superAdmin) => Mail::to($superAdmin->email)
                ->queue(new NewTenantReviewMail($tenant, $requester)));
    }
}
