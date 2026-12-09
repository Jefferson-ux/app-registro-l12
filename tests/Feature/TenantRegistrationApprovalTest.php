<?php

use App\Actions\ApproveTenantAction;
use App\Actions\RegisterTenantAction;
use App\Actions\RejectTenantAction;
use App\Mail\NewTenantReviewMail;
use App\Mail\RegisterMail;
use App\Mail\TenantRejectedMail;
use App\Models\Tenant;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

uses(RefreshDatabase::class);

function superAdminFixture(array $attributes = []): User
{
    return User::create(array_merge([
        'tenant_id' => null,
        'name' => 'Super Admin',
        'email' => 'super-'.uniqid().'@example.com',
        'password' => 'password',
        'status' => 'active',
        'is_super_admin' => true,
    ], $attributes));
}

function registrationPayload(array $attributes = []): array
{
    return array_merge([
        'name' => 'Empresa Nueva',
        'business_name' => 'Empresa Nueva S.A.C.',
        'tax_id' => '20123456789',
        'email' => 'nuevo-'.uniqid().'@empresa.pe',
        'phone' => '+51 999 888 777',
        'country' => 'Perú',
        'timezone' => 'America/Lima',
        'logo' => null,
        'terms_accepted' => true,
    ], $attributes);
}

it('registra la empresa en revisión y al administrador inactivo sin enviarle correo', function (): void {
    Mail::fake();

    $superAdmin = superAdminFixture();

    $tenant = app(RegisterTenantAction::class)->execute(registrationPayload());

    $admin = $tenant->users()->withoutGlobalScopes()->first();

    expect($tenant->status)->toBe(Tenant::STATUS_PENDING_REVIEW)
        ->and($tenant->trial_ends_at)->toBeNull()
        ->and($admin->status)->toBe('inactive');

    Mail::assertNotQueued(RegisterMail::class);
    Mail::assertNotQueued(NewTenantReviewMail::class, fn (NewTenantReviewMail $mail): bool => $mail->hasTo($tenant->email));
    Mail::assertQueued(NewTenantReviewMail::class, function (NewTenantReviewMail $mail) use ($superAdmin, $tenant): bool {
        return $mail->hasTo($superAdmin->email)
            && $mail->tenant->id === $tenant->id;
    });
});

it('no notifica a usuarios que no son superadministradores', function (): void {
    Mail::fake();

    $superAdmin = superAdminFixture();
    $otherTenant = tenantFixture();
    userFixture($otherTenant);

    app(RegisterTenantAction::class)->execute(registrationPayload());

    Mail::assertQueued(NewTenantReviewMail::class, 1);
    Mail::assertQueued(NewTenantReviewMail::class, fn (NewTenantReviewMail $mail): bool => $mail->hasTo($superAdmin->email));
});

it('bloquea el acceso al panel app hasta que la empresa y el usuario estén activos', function (): void {
    $panel = Filament::getPanel('app');

    $tenant = tenantFixture(['status' => Tenant::STATUS_PENDING_REVIEW]);
    $user = userFixture($tenant, ['status' => 'inactive']);

    expect($user->canAccessPanel($panel))->toBeFalse();

    $user->update(['status' => 'active']);
    expect($user->fresh()->canAccessPanel($panel))->toBeFalse();

    $tenant->update(['status' => Tenant::STATUS_REJECTED]);
    expect($user->fresh()->canAccessPanel($panel))->toBeFalse();

    $tenant->update(['status' => Tenant::STATUS_TRIAL]);
    expect($user->fresh()->canAccessPanel($panel))->toBeTrue();
});

it('aprueba la empresa, activa al administrador y envía credenciales nuevas', function (): void {
    Mail::fake();

    $tenant = tenantFixture(['status' => Tenant::STATUS_PENDING_REVIEW]);
    $admin = userFixture($tenant, [
        'email' => 'admin-'.uniqid().'@empresa.pe',
        'status' => 'inactive',
    ]);

    app(ApproveTenantAction::class)->execute($tenant);

    $tenant->refresh();
    $admin->refresh();

    expect($tenant->status)->toBe(Tenant::STATUS_TRIAL)
        ->and($tenant->trial_ends_at)->not->toBeNull()
        ->and($admin->status)->toBe('active');

    Mail::assertQueued(RegisterMail::class, function (RegisterMail $mail) use ($admin): bool {
        return $mail->hasTo($admin->email)
            && Hash::check($mail->plainPassword, $admin->password);
    });
});

it('rechaza la empresa, bloquea al administrador y envía el correo de rechazo', function (): void {
    Mail::fake();

    $tenant = tenantFixture(['status' => Tenant::STATUS_PENDING_REVIEW]);
    $admin = userFixture($tenant, [
        'email' => 'rechazo-'.uniqid().'@empresa.pe',
        'status' => 'inactive',
    ]);

    app(RejectTenantAction::class)->execute($tenant, 'Datos incompletos');

    $tenant->refresh();
    $admin->refresh();

    expect($tenant->status)->toBe(Tenant::STATUS_REJECTED)
        ->and($admin->status)->toBe('blocked');

    Mail::assertQueued(TenantRejectedMail::class, function (TenantRejectedMail $mail) use ($admin): bool {
        return $mail->hasTo($admin->email)
            && $mail->reason === 'Datos incompletos';
    });
});
