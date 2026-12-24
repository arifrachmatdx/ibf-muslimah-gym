<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_schedule_sessions', function (Blueprint $table) {
            $table->string('workout_status', 20)->default('scheduled')->after('notes');
            $table->timestamp('workout_started_at')->nullable()->after('workout_status');
            $table->timestamp('workout_ended_at')->nullable()->after('workout_started_at');
        });
    }

    public function down(): void
    {
        Schema::table('class_schedule_sessions', function (Blueprint $table) {
            $table->dropColumn(['workout_status', 'workout_started_at', 'workout_ended_at']);
        });
    }
};
