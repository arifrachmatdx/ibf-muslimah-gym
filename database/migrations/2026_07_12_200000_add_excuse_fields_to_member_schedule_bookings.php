<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->text('excuse_reason')->nullable()->after('cancelled_at');
            $table->string('excuse_proof_path')->nullable()->after('excuse_reason');
            $table->timestamp('excused_at')->nullable()->after('excuse_proof_path');
        });
    }

    public function down(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->dropColumn(['excuse_reason', 'excuse_proof_path', 'excused_at']);
        });
    }
};
