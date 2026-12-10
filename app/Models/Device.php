<?php

namespace App\Models;

use App\Enums\DeviceType;
use App\Traits\Auditable;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

class Device extends Model
{
    use Auditable, BelongsToTenant, HasApiTokens, HasFactory;

    public const ONLINE_THRESHOLD_SECONDS = 180;

    /**
     * Minutos de vigencia del PIN de emparejamiento del kiosco.
     */
    public const PAIRING_PIN_TTL_MINUTES = 10;

    private const PAIRING_PIN_INDEX_PREFIX = 'kiosk:pairing:pin:';

    private const PAIRING_DEVICE_INDEX_PREFIX = 'kiosk:pairing:device:';

    protected $fillable = [
        'tenant_id',
        'branch_id',
        'name',
        'type',
        'latitude',
        'longitude',
        'device_identifier',
    ];

    protected $hidden = [
        'device_identifier',
        'last_ip',
    ];

    protected function casts(): array
    {
        return [
            'type' => DeviceType::class,
            'is_active' => 'boolean',
            'last_used_at' => 'datetime',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function getIsOnlineAttribute(): bool
    {
        return $this->is_active
            && $this->last_used_at !== null
            && $this->last_used_at->gt(now()->subSeconds(self::ONLINE_THRESHOLD_SECONDS));
    }

    public function issueToken(): string
    {
        $this->tokens()->delete();

        $plain = 'kiosk_'.Str::random(40);

        $this->tokens()->create([
            'name' => 'kiosk',
            'token' => hash('sha256', $plain),
            'abilities' => ['kiosk'],
        ]);

        return $plain;
    }

    /**
     * Genera un PIN numérico de 8 dígitos de un solo uso para emparejar el kiosco.
     */
    public function issuePairingPin(): string
    {
        $this->forgetPairingPin();

        $pin = str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
        $hash = hash('sha256', $pin);
        $expiresAt = now()->addMinutes(self::PAIRING_PIN_TTL_MINUTES);

        Cache::put(self::PAIRING_PIN_INDEX_PREFIX.$hash, $this->getKey(), $expiresAt);
        Cache::put(self::PAIRING_DEVICE_INDEX_PREFIX.$this->getKey(), $hash, $expiresAt);

        return $pin;
    }

    /**
     * Invalida el PIN de emparejamiento vigente del dispositivo.
     */
    public function forgetPairingPin(): void
    {
        $hash = Cache::pull(self::PAIRING_DEVICE_INDEX_PREFIX.$this->getKey());

        if (is_string($hash)) {
            Cache::forget(self::PAIRING_PIN_INDEX_PREFIX.$hash);
        }
    }

    /**
     * Resuelve el dispositivo asociado a un PIN vigente sin consumirlo.
     */
    public static function findByPairingPin(string $pin): ?self
    {
        $deviceId = Cache::get(self::PAIRING_PIN_INDEX_PREFIX.hash('sha256', $pin));

        if ($deviceId === null) {
            return null;
        }

        return static::withoutGlobalScopes()->find($deviceId);
    }

    public function disconnect(): void
    {
        $this->is_active = false;
        $this->latitude = null;
        $this->longitude = null;
        $this->device_identifier = null;
        $this->last_ip = null;
        $this->save();

        $this->forgetPairingPin();
        $this->tokens()->delete();
    }

    protected static function booted(): void
    {
        static::deleting(function (Device $device) {
            $device->forgetPairingPin();
            $device->tokens()->delete();
        });
    }

    public function activate(): void
    {
        $this->is_active = true;
        $this->save();
    }
}
