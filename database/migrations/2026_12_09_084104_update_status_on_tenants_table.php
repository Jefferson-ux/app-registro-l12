<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tenants', function (Blueprint $table) {
            $table->enum('status', [
                'trial',
                'active',
                'suspended',
                'inactive',
                'pending_review',
                'rejected',
            ])->default('trial')->change();
        });
    }

    public function down(): void
    {
        DB::table('tenants')
            ->whereIn('status', ['pending_review', 'rejected'])
            ->update(['status' => 'inactive']);

        Schema::table('tenants', function (Blueprint $table) {
            $table->enum('status', [
                'trial',
                'active',
                'suspended',
                'inactive',
            ])->default('trial')->change();
        });
    }
};
