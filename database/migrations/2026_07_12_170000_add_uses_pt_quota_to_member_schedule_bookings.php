<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->boolean('uses_pt_quota')->default(false)->after('status');
        });

        // Booking lama paket Per Bulan + PT sudah dihitung ke kuota 8 — tandai sebagai jatah PT.
        $monthlyPtUserIds = DB::table('membership_registrations')
            ->where('package_slug', 'gym-monthly-pt')
            ->whereNotNull('user_id')
            ->pluck('user_id');

        if ($monthlyPtUserIds->isNotEmpty()) {
            DB::table('member_schedule_bookings')
                ->whereIn('user_id', $monthlyPtUserIds)
                ->where('status', 'booked')
                ->update(['uses_pt_quota' => true]);
        }
    }

    public function down(): void
    {
        Schema::table('member_schedule_bookings', function (Blueprint $table) {
            $table->dropColumn('uses_pt_quota');
        });
    }
};
