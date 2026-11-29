<?php

namespace App\Services\Attendance;

use App\Models\Employee;
use App\Services\Attendance\Contracts\SchedulePolicy;
use App\Services\Attendance\Policies\FixedSchedulePolicy;
use App\Services\Attendance\Policies\FlexibleSchedulePolicy;
use App\Services\Attendance\Policies\UnsupportedSchedulePolicy;
use Carbon\Carbon;

class SchedulePolicyResolver
{
    public function for(?string $scheduleType): SchedulePolicy
    {
        return match ($scheduleType) {
            null, 'fixed' => new FixedSchedulePolicy(),
            'flexible' => new FlexibleSchedulePolicy(),
            default => new UnsupportedSchedulePolicy($scheduleType),
        };
    }

    public function forEmployee(Employee $employee, ?Carbon $date = null): SchedulePolicy
    {
        return $this->for($employee->activeSchedule($date)?->workSchedule?->schedule_type);
    }
}
