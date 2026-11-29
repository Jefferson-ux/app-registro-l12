<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('work_schedule_days')
            ->select('work_schedule_id', 'day_of_week')
            ->groupBy('work_schedule_id', 'day_of_week')
            ->havingRaw('COUNT(*) > 1')
            ->get()
            ->each(function (object $duplicate): void {
                $ids = DB::table('work_schedule_days')
                    ->where('work_schedule_id', $duplicate->work_schedule_id)
                    ->where('day_of_week', $duplicate->day_of_week)
                    ->orderByDesc('id')
                    ->pluck('id');

                $obsoleteIds = $ids->slice(1)->all();

                if ($obsoleteIds !== []) {
                    DB::table('work_schedule_days')->whereIn('id', $obsoleteIds)->delete();
                }
            });

        Schema::table('work_schedule_days', function (Blueprint $table) {
            $table->unique(['work_schedule_id', 'day_of_week']);
        });
    }

    public function down(): void
    {
        Schema::table('work_schedule_days', function (Blueprint $table) {
            $table->dropUnique(['work_schedule_id', 'day_of_week']);
        });
    }
};
