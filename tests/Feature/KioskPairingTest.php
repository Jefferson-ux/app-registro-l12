<?php

use App\Models\Device;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function pairingDeviceFixture(): Device
{
    $tenant = tenantFixture();
    $branch = branchFixture($tenant);

    [$device] = kioskDeviceFixture($tenant, $branch);

    return $device;
}

it('empareja el kiosco con un PIN válido y devuelve un token usable', function () {
    $device = pairingDeviceFixture();
    $pin = $device->issuePairingPin();

    $response = $this->postJson('/api/v1/kiosk/pair', [
        'pin' => $pin,
        'device_identifier' => 'tablet-001',
        'latitude' => -12.046374,
        'longitude' => -77.042793,
    ]);

    $response->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.device.is_active', true)
        ->assertJsonPath('data.device.name', $device->name);

    $token = $response->json('data.token');

    expect($token)->toStartWith('kiosk_');

    expect($device->fresh())
        ->is_active->toBeTrue()
        ->device_identifier->toBe('tablet-001')
        ->latitude->toBe('-12.0463740')
        ->longitude->toBe('-77.0427930');

    $this->withToken($token)
        ->getJson('/api/v1/kiosk/info')
        ->assertOk()
        ->assertJsonPath('data.id', $device->id);
});

it('invalida el PIN después de usarlo una sola vez', function () {
    $device = pairingDeviceFixture();
    $pin = $device->issuePairingPin();

    $this->postJson('/api/v1/kiosk/pair', [
        'pin' => $pin,
        'device_identifier' => 'tablet-001',
    ])->assertOk();

    $this->postJson('/api/v1/kiosk/pair', [
        'pin' => $pin,
        'device_identifier' => 'tablet-001',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

it('rechaza un PIN inválido o expirado', function () {
    pairingDeviceFixture();

    $this->postJson('/api/v1/kiosk/pair', [
        'pin' => '00000000',
        'device_identifier' => 'tablet-001',
    ])
        ->assertStatus(422)
        ->assertJsonPath('success', false);
});

it('valida el formato del PIN y el identificador del dispositivo', function () {
    $this->postJson('/api/v1/kiosk/pair', [])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['pin', 'device_identifier']);

    $this->postJson('/api/v1/kiosk/pair', [
        'pin' => '123',
        'device_identifier' => 'tablet-001',
    ])
        ->assertStatus(422)
        ->assertJsonValidationErrors(['pin']);
});

it('revoca el token anterior al emparejar de nuevo', function () {
    $device = pairingDeviceFixture();
    $oldToken = $device->issueToken();
    $pin = $device->issuePairingPin();

    $this->postJson('/api/v1/kiosk/pair', [
        'pin' => $pin,
        'device_identifier' => 'tablet-001',
    ])->assertOk();

    auth()->forgetGuards();

    $this->withToken($oldToken)
        ->getJson('/api/v1/kiosk/info')
        ->assertStatus(401);
});

it('rechaza el emparejamiento con otro identificador sin consumir el PIN', function () {
    $device = pairingDeviceFixture();
    $device->forceFill([
        'is_active' => true,
        'device_identifier' => 'tablet-001',
    ])->save();

    $pin = $device->issuePairingPin();

    $this->postJson('/api/v1/kiosk/pair', [
        'pin' => $pin,
        'device_identifier' => 'tablet-002',
    ])->assertStatus(409);

    $this->postJson('/api/v1/kiosk/pair', [
        'pin' => $pin,
        'device_identifier' => 'tablet-001',
    ])->assertOk();
});
