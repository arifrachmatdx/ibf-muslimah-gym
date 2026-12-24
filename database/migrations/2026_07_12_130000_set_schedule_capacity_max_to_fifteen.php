<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->unsignedSmallInteger('default_capacity')->default(15)->change();
        });

        DB::table('class_schedules')->update(['default_capacity' => 15]);

        DB::table('class_schedule_sessions')->update(['capacity' => 15]);
    }

    public function down(): void
    {
        Schema::table('class_schedules', function (Blueprint $table) {
            $table->unsignedSmallInteger('default_capacity')->default(10)->change();
        });
    }
};
