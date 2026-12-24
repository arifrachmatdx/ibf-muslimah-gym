<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('gym_special_hours', function (Blueprint $table) {
            $table->id();
            $table->date('date');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('label')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['date', 'is_active']);
        });

        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->string('booking_kind')->default('session')->after('user_id');
            $table->date('open_date')->nullable()->after('class_schedule_session_id');
            $table->time('open_start_time')->nullable()->after('open_date');
            $table->time('open_end_time')->nullable()->after('open_start_time');
        });

        // MySQL/Postgres: relax session FK for open-gym bookings.
        // SQLite cannot drop foreign keys in-place; fresh installs already create
        // class_schedule_session_id as nullable (see create_member_schedule_bookings).
        if (Schema::getConnection()->getDriverName() !== 'sqlite') {
            Schema::table('member_schedule_bookings', function (Blueprint $table) {
                $table->dropForeign(['class_schedule_session_id']);
            });

            Schema::table('member_schedule_bookings', function (Blueprint $table) {
                $table->unsignedBigInteger('class_schedule_session_id')->nullable()->change();
                $table->foreign('class_schedule_session_id')
                    ->references('id')
                    ->on('class_schedule_sessions')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            Schema::table('member_schedule_bookings', function (Blueprint $table) {
                $table->dropColumn(['booking_kind', 'open_date', 'open_start_time', 'open_end_time']);
            });
            Schema::dropIfExists('gym_special_hours');

            return;
        }

        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->dropForeign(['class_schedule_session_id']);
        });

        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->dropColumn(['booking_kind', 'open_date', 'open_start_time', 'open_end_time']);
            $table->unsignedBigInteger('class_schedule_session_id')->nullable(false)->change();
            $table->foreign('class_schedule_session_id')
                ->references('id')
                ->on('class_schedule_sessions')
                ->cascadeOnDelete();
        });

        Schema::dropIfExists('gym_special_hours');
    }
};
