<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->timestamp('no_show_marked_at')->nullable()->after('excuse_admin_note');
            $table->foreignId('no_show_marked_by')
                ->nullable()
                ->after('no_show_marked_at')
                ->constrained('users')
                ->nullOnDelete();
            $table->text('no_show_note')->nullable()->after('no_show_marked_by');
        });
    }

    public function down(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('no_show_marked_by');
            $table->dropColumn(['no_show_marked_at', 'no_show_note']);
        });
    }
};
