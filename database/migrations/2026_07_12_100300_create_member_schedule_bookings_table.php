<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_schedule_bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            // Nullable so open-gym bookings (no session) work on fresh installs / SQLite tests.
            $table->foreignId('class_schedule_session_id')
                ->nullable()
                ->constrained()
                ->nullOnDelete();
            $table->string('status')->default('booked'); // booked | cancelled
            $table->timestamp('booked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'class_schedule_session_id'], 'msb_user_session_unique');
            $table->index(['user_id', 'status'], 'msb_user_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_schedule_bookings');
    }
};
