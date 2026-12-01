<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;

use App\Traits\Auditable;
use App\Traits\BelongsToTenant;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Permission\PermissionRegistrar;
use Spatie\Permission\Traits\HasRoles;
use Laravel\Sanctum\HasApiTokens;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;

class User extends Authenticatable implements CanResetPassword, FilamentUser
{
    use HasFactory, Notifiable, SoftDeletes, HasRoles, BelongsToTenant, HasApiTokens, Auditable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'status',
        'last_login_at',
        'tenant_id',
        'is_super_admin',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'last_login_at' => 'datetime',
            'is_super_admin' => 'boolean',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    public function resolvedAttendanceIncidents(): HasMany
    {
        return $this->hasMany(AttendanceIncident::class, 'resolved_by');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }



    /**
     * Inyecta el tenant_id en Spatie automáticamente antes de evaluar cualquier permiso
     */
    public function can($method, $arguments = []): bool
    {

        if ($this->isSuperAdmin()) {
            return true;
        }
        $tenantId = $this->tenant_id ?? 0;
        app(PermissionRegistrar::class)->setPermissionsTeamId($tenantId);

        return parent::can($method, $arguments);
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isSuperAdmin(),
            'app' => $this->tenant_id !== null,
            default => false,
        };
    }

    public function isSuperAdmin(): bool
    {
        return $this->is_super_admin === true;
    }
}
