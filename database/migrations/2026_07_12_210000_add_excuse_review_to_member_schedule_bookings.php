<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->string('excuse_status')->nullable()->after('excuse_reason');
            $table->foreignId('excuse_reviewed_by')->nullable()->after('excused_at')->constrained('users')->nullOnDelete();
            $table->timestamp('excuse_reviewed_at')->nullable()->after('excuse_reviewed_by');
            $table->text('excuse_admin_note')->nullable()->after('excuse_reviewed_at');
        });
    }

    public function down(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('excuse_reviewed_by');
            $table->dropColumn(['excuse_status', 'excuse_reviewed_at', 'excuse_admin_note']);
        });
    }
};
