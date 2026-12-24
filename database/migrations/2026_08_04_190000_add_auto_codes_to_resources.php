<?php

use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Models\MemberPackage;
use App\Models\MemberProgressEntry;
use App\Models\MemberProgressProfile;
use App\Models\MemberScheduleBooking;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use App\Models\SessionFeedback;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** @var array<class-string, string> */
    private array $models = [
        MembershipRegistration::class => 'membership_registrations',
        User::class => 'users',
        Trainer::class => 'trainers',
        ClassSchedule::class => 'class_schedules',
        ClassScheduleSession::class => 'class_schedule_sessions',
        MemberScheduleBooking::class => 'member_schedule_bookings',
        MembershipPackageChange::class => 'membership_package_changes',
        SessionFeedback::class => 'session_feedbacks',
        MemberPackage::class => 'member_packages',
        MemberProgressProfile::class => 'member_progress_profiles',
        MemberProgressEntry::class => 'member_progress_entries',
    ];

    public function up(): void
    {
        foreach ($this->models as $table) {
            if (! Schema::hasTable($table)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($table): void {
                if (! Schema::hasColumn($table, 'code')) {
                    $blueprint->string('code', 32)->nullable()->unique()->after('id');
                }
            });
        }

        // Backfill after all models have the HasAutoCode trait + prefix method.
        // Run via a second pass in the same migration using prefixes map.
        $prefixes = [
            'membership_registrations' => 'REG',
            'users' => 'USR',
            'trainers' => 'PT',
            'class_schedules' => 'SCH',
            'class_schedule_sessions' => 'SES',
            'member_schedule_bookings' => 'BKG',
            'membership_package_changes' => 'PKG',
            'session_feedbacks' => 'FBK',
            'member_packages' => 'MPK',
            'member_progress_profiles' => 'MPP',
            'member_progress_entries' => 'MPE',
        ];

        foreach ($prefixes as $table => $prefix) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'code')) {
                continue;
            }

            $rows = \DB::table($table)->orderBy('id')->get(['id', 'created_at', 'code']);
            $counters = [];

            foreach ($rows as $row) {
                if (filled($row->code ?? null)) {
                    continue;
                }

                $dateKey = $row->created_at
                    ? \Carbon\Carbon::parse($row->created_at)->timezone(config('app.timezone'))->format('Ymd')
                    : now()->format('Ymd');

                $counters[$dateKey] = ($counters[$dateKey] ?? 0) + 1;
                $code = sprintf('%s-%s-%03d', $prefix, $dateKey, $counters[$dateKey]);

                \DB::table($table)->where('id', $row->id)->update(['code' => $code]);
            }
        }
    }

    public function down(): void
    {
        foreach ($this->models as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'code')) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->dropUnique(['code']);
                $blueprint->dropColumn('code');
            });
        }
    }
};
