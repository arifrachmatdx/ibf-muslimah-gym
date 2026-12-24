<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('session_feedbacks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('member_schedule_booking_id')
                ->constrained('member_schedule_bookings')
                ->cascadeOnDelete();
            $table->foreignId('trainer_id')->constrained('trainers')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('class_schedule_session_id')
                ->constrained('class_schedule_sessions')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('body');
            $table->timestamp('submitted_at');
            $table->timestamps();

            $table->unique('member_schedule_booking_id', 'sf_booking_unique');
            $table->index(['trainer_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('session_feedbacks');
    }
};
