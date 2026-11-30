<?php

use App\Models\AttendanceSession;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\Tenant;
use App\Models\WorkSchedule;
use App\Models\WorkScheduleDay;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Carbon::setTestNow(Carbon::create(2026, 11, 23, 8, 0, 0, 'America/Lima'));
});

afterEach(function (): void {
    Carbon::setTestNow();
});

function closeDailyFixture(array $dayAttributes = []): array
{
    $tenant = tenantFixture();
    $employee = employeeFixture($tenant);
    scheduleFixture($employee, withBreak: false, attributes: $dayAttributes);

    return [$tenant, $employee];
}

function closeDailyNightFixture(Tenant $tenant, Employee $employee, int $dayOfWeek = 1, array $dayAttributes = []): void
{
    $schedule = WorkSchedule::create([
        'tenant_id' => $tenant->id,
        'name' => 'Nocturno '.Str::random(6),
        'schedule_type' => 'fixed',
    ]);

    WorkScheduleDay::create(array_merge([
        'tenant_id' => $tenant->id,
        'work_schedule_id' => $schedule->id,
        'day_of_week' => $dayOfWeek,
        'is_working_day' => true,
        'check_in_time' => '22:00:00',
        'check_out_time' => '06:00:00',
        'break_start_time' => null,
        'break_end_time' => null,
        'check_in_tolerance_minutes' => 0,
        'check_out_tolerance_minutes' => 0,
        'auto_close_after_minutes' => 30,
    ], $dayAttributes));

    EmployeeSchedule::create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'work_schedule_id' => $schedule->id,
        'start_date' => '2026-11-01',
        'end_date' => null,
        'status' => true,
    ]);
}

it('cierra como incomplete una sesión fija al cumplirse el auto cierre', function (): void {
    [$tenant, $employee] = closeDailyFixture(['auto_close_after_minutes' => 30]);

    $session = AttendanceSession::create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-23',
        'check_in_at' => Carbon::create(2026, 11, 23, 8, 0, 0, 'America/Lima'),
        'status' => 'present',
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 23, 17, 31, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', [
        '--date' => '23/11/26',
        '--tenant-id' => $tenant->id,
    ])->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe('incomplete')
        ->and($session->check_out_at)->not->toBeNull()
        ->and($session->check_out_at->format('H:i'))->toBe('17:00');
});

it('no cierra una sesión fija antes del auto cierre', function (): void {
    [$tenant, $employee] = closeDailyFixture(['auto_close_after_minutes' => 30]);

    $session = AttendanceSession::create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-23',
        'check_in_at' => Carbon::create(2026, 11, 23, 8, 0, 0, 'America/Lima'),
        'status' => 'present',
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 23, 17, 29, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', [
        '--date' => '23/11/26',
        '--tenant-id' => $tenant->id,
    ])->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe('present')
        ->and($session->check_out_at)->toBeNull();
});

it('crea absent en un día laborable sin entrada solo después del auto cierre', function (): void {
    [$tenant, $employee] = closeDailyFixture(['auto_close_after_minutes' => 30]);

    Carbon::setTestNow(Carbon::create(2026, 11, 23, 17, 29, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', [
        '--date' => '23/11/26',
        '--tenant-id' => $tenant->id,
    ])->assertSuccessful();

    expect(AttendanceSession::withoutGlobalScopes()->where('employee_id', $employee->id)->count())->toBe(0);

    Carbon::setTestNow(Carbon::create(2026, 11, 23, 17, 31, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', [
        '--date' => '23/11/26',
        '--tenant-id' => $tenant->id,
    ])->assertSuccessful();

    $sessions = AttendanceSession::withoutGlobalScopes()
        ->where('employee_id', $employee->id)
        ->get();

    expect($sessions)->toHaveCount(1)
        ->and($sessions->first()->status)->toBe('absent')
        ->and($sessions->first()->check_in_at)->toBeNull()
        ->and($sessions->first()->scheduled_minutes)->toBe(540);
});

it('respeta turnos fijos que cruzan medianoche al auto cerrar', function (): void {
    [$tenant, $employee] = closeDailyFixture([
        'check_in_time' => '22:00:00',
        'check_out_time' => '06:00:00',
        'auto_close_after_minutes' => 30,
    ]);

    $session = AttendanceSession::create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-23',
        'check_in_at' => Carbon::create(2026, 11, 23, 22, 0, 0, 'America/Lima'),
        'status' => 'present',
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 24, 6, 0, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', [
        '--date' => '23/11/26',
        '--tenant-id' => $tenant->id,
    ])->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe('present')
        ->and($session->check_out_at)->toBeNull();

    Carbon::setTestNow(Carbon::create(2026, 11, 24, 6, 31, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', [
        '--date' => '23/11/26',
        '--tenant-id' => $tenant->id,
    ])->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe('incomplete')
        ->and($session->check_out_at->format('Y-m-d H:i'))->toBe('2026-11-24 06:00');
});

it('procesa ayer por defecto para marcar absent en turnos nocturnos', function (): void {
    $tenant = tenantFixture();
    $employee = employeeFixture($tenant);
    closeDailyNightFixture($tenant, $employee);

    Carbon::setTestNow(Carbon::create(2026, 11, 24, 6, 31, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', ['--tenant-id' => $tenant->id])->assertSuccessful();

    $sessions = AttendanceSession::withoutGlobalScopes()
        ->where('employee_id', $employee->id)
        ->get();

    expect($sessions)->toHaveCount(1)
        ->and($sessions->first()->attendance_date->toDateString())->toBe('2026-11-23')
        ->and($sessions->first()->status)->toBe('absent');
});

it('no marca falta de ayer cuando el horario del empleado inicia hoy', function (): void {
    $tenant = tenantFixture();
    $employee = employeeFixture($tenant);
    scheduleFixture($employee, withBreak: false, attributes: [
        'day_of_week' => 7,
        'auto_close_after_minutes' => 30,
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 24, 8, 0, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', ['--tenant-id' => $tenant->id])->assertSuccessful();

    expect(AttendanceSession::withoutGlobalScopes()->where('employee_id', $employee->id)->count())->toBe(0);
});

it('cierra sesiones abiertas de empleados no activos', function (): void {
    $tenant = tenantFixture();
    $employee = employeeFixture($tenant, ['employment_status' => 'terminated']);
    scheduleFixture($employee, withBreak: false);

    $session = AttendanceSession::create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-23',
        'check_in_at' => Carbon::create(2026, 11, 23, 8, 0, 0, 'America/Lima'),
        'status' => 'present',
    ]);

    $this->artisan('attendance:close-daily', ['--tenant-id' => $tenant->id])->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe('incomplete')
        ->and($session->check_out_at)->toBeNull();
});

it('cierra como incomplete cuando hay entrada y descanso pero no salida', function (): void {
    [$tenant, $employee] = closeDailyFixture(['auto_close_after_minutes' => 30]);

    $session = AttendanceSession::create([
        'tenant_id' => $tenant->id,
        'employee_id' => $employee->id,
        'attendance_date' => '2026-11-23',
        'check_in_at' => Carbon::create(2026, 11, 23, 8, 0, 0, 'America/Lima'),
        'break_start_at' => Carbon::create(2026, 11, 23, 13, 0, 0, 'America/Lima'),
        'break_end_at' => Carbon::create(2026, 11, 23, 14, 0, 0, 'America/Lima'),
        'status' => 'present',
    ]);

    Carbon::setTestNow(Carbon::create(2026, 11, 23, 17, 31, 0, 'America/Lima'));

    $this->artisan('attendance:close-daily', [
        '--date' => '23/11/26',
        '--tenant-id' => $tenant->id,
    ])->assertSuccessful();

    $session->refresh();

    expect($session->status)->toBe('incomplete')
        ->and($session->check_out_at)->not->toBeNull();
});
