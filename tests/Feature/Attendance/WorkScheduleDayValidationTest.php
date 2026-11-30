<?php

use App\Models\Tenant;
use App\Models\WorkSchedule;
use App\Models\WorkScheduleDay;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function workScheduleDayAttributes(Tenant $tenant, array $attributes = []): array
{
    $schedule = WorkSchedule::create([
        'tenant_id' => $tenant->id,
        'name' => 'Horario '.uniqid(),
        'schedule_type' => 'fixed',
    ]);

    return array_merge([
        'tenant_id' => $tenant->id,
        'work_schedule_id' => $schedule->id,
        'day_of_week' => 1,
        'is_working_day' => true,
        'check_in_time' => '08:00:00',
        'check_out_time' => '17:00:00',
        'break_start_time' => '13:00:00',
        'break_end_time' => '14:00:00',
        'check_in_tolerance_minutes' => 0,
        'check_out_tolerance_minutes' => 0,
        'auto_close_after_minutes' => 10,
    ], $attributes);
}

it('rechaza un descanso sin hora de fin', function (): void {
    $tenant = tenantFixture();

    expect(fn () => WorkScheduleDay::create(workScheduleDayAttributes($tenant, [
        'break_end_time' => null,
    ])))->toThrow(ValidationException::class);
});

it('rechaza un descanso fuera del horario de la jornada', function (): void {
    $tenant = tenantFixture();

    expect(fn () => WorkScheduleDay::create(workScheduleDayAttributes($tenant, [
        'break_start_time' => '18:00:00',
        'break_end_time' => '19:00:00',
    ])))->toThrow(ValidationException::class);
});

it('acepta un descanso nocturno que cruza medianoche', function (): void {
    $tenant = tenantFixture();

    $day = WorkScheduleDay::create(workScheduleDayAttributes($tenant, [
        'check_in_time' => '20:00:00',
        'check_out_time' => '04:00:00',
        'break_start_time' => '00:00:00',
        'break_end_time' => '00:30:00',
    ]));

    expect($day->exists)->toBeTrue();
});

it('rechaza horas de descanso en un día no laborable', function (): void {
    $tenant = tenantFixture();

    expect(fn () => WorkScheduleDay::create(workScheduleDayAttributes($tenant, [
        'is_working_day' => false,
        'check_in_time' => null,
        'check_out_time' => null,
    ])))->toThrow(ValidationException::class);
});

it('rechaza una salida igual a la entrada', function (): void {
    $tenant = tenantFixture();

    expect(fn () => WorkScheduleDay::create(workScheduleDayAttributes($tenant, [
        'check_out_time' => '08:00:00',
        'break_start_time' => null,
        'break_end_time' => null,
    ])))->toThrow(ValidationException::class);
});
