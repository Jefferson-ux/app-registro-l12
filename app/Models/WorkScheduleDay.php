<?php

namespace App\Models;

use App\Traits\Auditable;
use App\Traits\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class WorkScheduleDay extends Model
{
    use BelongsToTenant, HasFactory, Auditable;

    protected $fillable = [
        'tenant_id',
        'work_schedule_id',
        'day_of_week',
        'is_working_day',
        'check_in_time',
        'check_out_time',
        'break_start_time',
        'break_end_time',
        'check_in_tolerance_minutes',
        'check_out_tolerance_minutes',
        'auto_close_after_minutes',
    ];

    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
            'is_working_day' => 'boolean',
            'check_in_time' => 'datetime:H:i:s',
            'check_out_time' => 'datetime:H:i:s',
            'break_start_time' => 'datetime:H:i:s',
            'break_end_time' => 'datetime:H:i:s',
            'check_in_tolerance_minutes' => 'integer',
            'check_out_tolerance_minutes' => 'integer',
            'auto_close_after_minutes' => 'integer',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    protected static function booted(): void
    {
        static::saving(function (self $day): void {
            $day->validateTimes();
        });
    }

    private function validateTimes(): void
    {
        $errors = [];

        foreach (['check_in_tolerance_minutes', 'check_out_tolerance_minutes', 'auto_close_after_minutes'] as $field) {
            if ((int) ($this->{$field} ?? 0) < 0) {
                $errors[$field] = 'El valor no puede ser negativo.';
            }
        }

        if (! $this->is_working_day) {
            if ($this->break_start_time !== null || $this->break_end_time !== null) {
                $errors['break_start_time'] = 'Un día no laborable no puede tener horas de descanso.';
            }

            $this->throwIfInvalid($errors);

            return;
        }

        if ($this->check_in_time === null || $this->check_out_time === null) {
            $errors['check_in_time'] = 'Debe configurar la hora de entrada y de salida del día laborable.';
            $this->throwIfInvalid($errors);

            return;
        }

        $start = $this->minutesOfDay($this->check_in_time);
        $end = $this->normalizeWithinShift($this->minutesOfDay($this->check_out_time), $start);

        if ($end === $start) {
            $errors['check_out_time'] = 'La hora de salida no puede ser igual a la hora de entrada.';
        }

        $hasBreakStart = $this->break_start_time !== null;
        $hasBreakEnd = $this->break_end_time !== null;

        if ($hasBreakStart !== $hasBreakEnd) {
            $errors['break_start_time'] = 'Debe configurar el inicio y el fin del descanso.';
        } elseif ($hasBreakStart) {
            $breakStart = $this->normalizeWithinShift($this->minutesOfDay($this->break_start_time), $start);
            $breakEnd = $this->normalizeWithinShift($this->minutesOfDay($this->break_end_time), $start);

            if ($breakStart >= $breakEnd) {
                $errors['break_end_time'] = 'El fin del descanso debe ser posterior al inicio.';
            } elseif ($breakStart < $start || $breakEnd > $end) {
                $errors['break_start_time'] = 'El descanso debe estar dentro del horario de la jornada.';
            }
        }

        $this->throwIfInvalid($errors);
    }

    private function throwIfInvalid(array $errors): void
    {
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    private function normalizeWithinShift(int $minutes, int $start): int
    {
        while ($minutes < $start) {
            $minutes += 1440;
        }

        return $minutes;
    }

    private function minutesOfDay(\DateTimeInterface|string $time): int
    {
        $value = $time instanceof \DateTimeInterface
            ? $time->format('H:i:s')
            : $time;

        [$hour, $minute] = array_map('intval', explode(':', $value));

        return $hour * 60 + $minute;
    }
}
