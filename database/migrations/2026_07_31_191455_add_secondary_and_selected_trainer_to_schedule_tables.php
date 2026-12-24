<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('class_schedule_sessions', function (Blueprint $table) {
            $table->foreignId('secondary_trainer_id')
                ->nullable()
                ->after('trainer_id')
                ->constrained('trainers')
                ->nullOnDelete();
        });

        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->foreignId('selected_trainer_id')
                ->nullable()
                ->after('uses_pt_quota')
                ->constrained('trainers')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selected_trainer_id');
        });

        Schema::table('class_schedule_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('secondary_trainer_id');
        });
    }
};
