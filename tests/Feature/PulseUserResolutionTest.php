<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Pulse\Facades\Pulse;

uses(RefreshDatabase::class);

it('resolves Pulse users outside the viewer tenant', function (): void {
    $viewerTenant = tenantFixture();
    $trackedTenant = tenantFixture();
    $viewer = userFixture($viewerTenant);
    $trackedUser = userFixture($trackedTenant);

    $this->actingAs($viewer);

    expect(User::whereKey($trackedUser->id)->exists())->toBeFalse();

    $resolvedUser = Pulse::resolveUsers(collect([$trackedUser->id]))->find($trackedUser->id);

    expect($resolvedUser->name)->toBe($trackedUser->name)
        ->and($resolvedUser->extra)->toBe($trackedUser->email)
        ->and($resolvedUser->avatar)->toBeNull();
});
