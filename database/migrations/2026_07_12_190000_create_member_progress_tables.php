<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_progress_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('membership_registration_id')->constrained()->cascadeOnDelete();
            $table->decimal('baseline_weight_kg', 5, 1)->nullable();
            $table->text('baseline_note')->nullable();
            $table->foreignId('baseline_updated_by_trainer_id')
                ->nullable()
                ->constrained('trainers')
                ->nullOnDelete();
            $table->timestamp('baseline_updated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('member_progress_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_schedule_booking_id')
                ->unique('mpe_booking_unique')
                ->constrained('member_schedule_bookings')
                ->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->foreignId('class_schedule_session_id')
                ->constrained('class_schedule_sessions')
                ->cascadeOnDelete();
            $table->json('metrics');
            $table->text('note')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->index(['user_id', 'submitted_at']);
            $table->index(['trainer_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_progress_entries');
        Schema::dropIfExists('member_progress_profiles');
    }
};
