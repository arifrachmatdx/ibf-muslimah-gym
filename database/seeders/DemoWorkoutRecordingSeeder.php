<?php

namespace Database\Seeders;

use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Models\MemberPackage;
use App\Models\MemberProgressEntry;
use App\Models\MemberProgressProfile;
use App\Models\MemberScheduleBooking;
use App\Models\MembershipRegistration;
use App\Models\SessionFeedback;
use App\Models\Trainer;
use App\Models\User;
use App\Services\MemberProgressService;
use App\Support\MembershipPackage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class DemoWorkoutRecordingSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoAccountsSeeder::class);

        $member = User::query()->where('email', 'perbulanpt@gmail.com')->first();
        $trainerUser = User::query()->where('email', 'pt1@ibf.test')->first();
        $trainer = $trainerUser?->trainer ?? Trainer::query()->where('name', 'Coach Aisyah')->first();

        if (! $member || ! $trainer) {
            $this->command?->error('Member perbulanpt@gmail.com atau PT pt1@ibf.test belum ada. Jalankan DemoMemberAccountsSeeder dulu.');

            return;
        }

        $this->ensureActiveMonthlyPtPackage($member);

        $weekStart = ClassSchedule::periodStartOf(now());
        $weekEnd = ClassSchedule::periodEndOf($weekStart);

        $schedule = ClassSchedule::query()->updateOrCreate(
            [
                'type' => 'gym',
                'week_start_date' => $weekStart->toDateString(),
                'title' => 'Demo Jadwal Gym — Pencatatan Latihan',
            ],
            [
                'week_end_date' => $weekEnd->toDateString(),
                'package_slug' => 'gym-monthly-pt',
                'package_name' => 'Per Bulan + PT',
                'default_capacity' => 15,
                'is_published' => true,
                'notes' => 'Jadwal demo untuk uji pencatatan latihan / feedback / progress.',
            ]
        );

        $yesterday = now()->subDay()->startOfDay();
        $today = now()->startOfDay();
        $tomorrow = now()->addDay()->startOfDay();

        // Jendela waktu dinamis agar sesi tetap in_progress saat seeder dijalankan
        // (hindari slot tetap 10:00–11:00 yang sudah lewat → auto no-show).
        $inProgressStart = now()->subMinutes(15)->seconds(0);
        $inProgressEnd = now()->addMinutes(45)->seconds(0);
        $inProgressStartTime = $inProgressStart->format('H:i:s');
        $inProgressEndTime = $inProgressEnd->format('H:i:s');

        $this->purgeStalePtSessionDemos($schedule, $today, $member);

        $completedSession = $this->upsertSession($schedule, $yesterday, '09:00:00', '10:00:00', 'Strength Demo', $trainer->id, ClassScheduleSession::WORKOUT_COMPLETED);
        $inProgressSession = $this->upsertSession($schedule, $today, $inProgressStartTime, $inProgressEndTime, 'PT Session Demo', $trainer->id, ClassScheduleSession::WORKOUT_IN_PROGRESS);
        $upcomingSession = $this->upsertSession($schedule, $tomorrow, '09:00:00', '10:00:00', 'Full Body Demo', $trainer->id, ClassScheduleSession::WORKOUT_SCHEDULED);

        $completedBooking = $this->upsertBooking($member, $completedSession, $trainer->id, true);
        $inProgressBooking = $this->upsertBooking($member, $inProgressSession, $trainer->id, true);
        $this->upsertBooking($member, $upcomingSession, $trainer->id, true);

        $this->ensureFeedback($completedBooking, $trainer, $completedSession, [
            'rating' => 5,
            'body' => 'Performa bagus. Postur squat sudah lebih stabil. Lanjutkan progres beban secara bertahap.',
            'submitted_at' => $yesterday->copy()->setTime(10, 15),
        ]);

        $this->ensureProgress($completedBooking, $member, $trainer, $completedSession, [
            ['label' => 'Berat badan', 'value' => '55 kg'],
            ['label' => 'Squat', 'value' => '40 kg x 8'],
            ['label' => 'Deadlift', 'value' => '45 kg x 6'],
        ], 'Sesi pertama demo — member konsisten mengikuti instruksi.');

        app(MemberProgressService::class)->ensureProfile($member);
        MemberProgressProfile::query()->where('user_id', $member->id)->update([
            'baseline_weight_kg' => 55,
            'baseline_note' => 'Baseline demo dari seeder pencatatan latihan.',
            'baseline_updated_by_trainer_id' => $trainer->id,
            'baseline_updated_at' => now()->subDays(3),
        ]);

        // In-progress: biarkan tanpa feedback/progress agar PT masih bisa isi manual.
        SessionFeedback::query()->where('member_schedule_booking_id', $inProgressBooking->id)->delete();
        MemberProgressEntry::query()->where('member_schedule_booking_id', $inProgressBooking->id)->delete();

        $this->command?->info('Data demo pencatatan latihan siap.');
        $this->command?->line('Member : perbulanpt@gmail.com / password123');
        $this->command?->line('PT     : pt1@ibf.test / password123');
        $this->command?->line('- Riwayat + Progress: sesi kemarin (sudah ada feedback & metrik)');
        $this->command?->line('- PT masih bisa isi feedback/progress: sesi hari ini (in progress '.$inProgressStart->format('H:i').'–'.$inProgressEnd->format('H:i').')');
        $this->command?->line('Buka: /pt/login → Feedbacks atau Jadwal Latihan Saya');
    }

    private function purgeStalePtSessionDemos(ClassSchedule $schedule, Carbon $today, User $member): void
    {
        $staleSessions = ClassScheduleSession::query()
            ->where('class_schedule_id', $schedule->id)
            ->whereDate('session_date', $today->toDateString())
            ->where('class_name', 'PT Session Demo')
            ->get();

        foreach ($staleSessions as $session) {
            SessionFeedback::query()->where('class_schedule_session_id', $session->id)->delete();
            MemberProgressEntry::query()->where('class_schedule_session_id', $session->id)->delete();
            MemberScheduleBooking::query()
                ->where('class_schedule_session_id', $session->id)
                ->where('user_id', $member->id)
                ->delete();
            $session->delete();
        }
    }

    private function ensureActiveMonthlyPtPackage(User $member): void
    {
        $registration = $member->membershipRegistration;

        if (! $registration) {
            $this->command?->error('Registrasi member perbulanpt tidak ditemukan.');

            return;
        }

        $registration->update([
            'type' => 'gym',
            'package_slug' => 'gym-monthly-pt',
            'package_name' => 'Per Bulan + PT',
            'package_price' => MembershipPackage::find('gym', 'gym-monthly-pt')['price'] ?? 800000,
            'with_pt' => false,
            'status' => MembershipRegistration::STATUS_APPROVED,
            'payment_status' => MembershipRegistration::PAYMENT_VERIFIED,
            'payment_verified_at' => $registration->payment_verified_at ?? now()->subDays(5),
        ]);

        MemberPackage::query()
            ->where('user_id', $member->id)
            ->where('status', MemberPackage::STATUS_ACTIVE)
            ->update([
                'status' => MemberPackage::STATUS_EXPIRED,
                'ends_at' => now()->subDay(),
            ]);

        $startsAt = now()->subDays(5);
        MemberPackage::query()->updateOrCreate(
            [
                'user_id' => $member->id,
                'type' => 'gym',
                'package_slug' => 'gym-monthly-pt',
                'status' => MemberPackage::STATUS_ACTIVE,
            ],
            [
                'membership_registration_id' => $registration->id,
                'package_name' => 'Per Bulan + PT',
                'package_price' => MembershipPackage::find('gym', 'gym-monthly-pt')['price'] ?? 800000,
                'with_pt' => false,
                'starts_at' => $startsAt,
                'ends_at' => MembershipPackage::resolveEndsAt('gym-monthly-pt', $startsAt),
            ]
        );
    }

    private function upsertSession(
        ClassSchedule $schedule,
        Carbon $date,
        string $start,
        string $end,
        string $className,
        int $trainerId,
        string $workoutStatus,
    ): ClassScheduleSession {
        $session = ClassScheduleSession::query()->updateOrCreate(
            [
                'class_schedule_id' => $schedule->id,
                'session_date' => $date->toDateString(),
                'start_time' => $start,
                'class_name' => $className,
            ],
            [
                'day_of_week' => (int) $date->dayOfWeekIso,
                'end_time' => $end,
                'trainer_id' => $trainerId,
                'secondary_trainer_id' => null,
                'capacity' => 15,
                'notes' => 'Sesi demo pencatatan latihan',
                'workout_status' => $workoutStatus,
                'workout_started_at' => in_array($workoutStatus, [
                    ClassScheduleSession::WORKOUT_IN_PROGRESS,
                    ClassScheduleSession::WORKOUT_COMPLETED,
                ], true) ? $date->copy()->setTimeFromTimeString($start) : null,
                'workout_ended_at' => $workoutStatus === ClassScheduleSession::WORKOUT_COMPLETED
                    ? $date->copy()->setTimeFromTimeString($end)
                    : null,
            ]
        );

        return $session;
    }

    private function upsertBooking(
        User $member,
        ClassScheduleSession $session,
        int $trainerId,
        bool $usesPtQuota,
    ): MemberScheduleBooking {
        return MemberScheduleBooking::query()->updateOrCreate(
            [
                'user_id' => $member->id,
                'class_schedule_session_id' => $session->id,
            ],
            [
                'booking_kind' => MemberScheduleBooking::KIND_SESSION,
                'status' => MemberScheduleBooking::STATUS_BOOKED,
                'uses_pt_quota' => $usesPtQuota,
                'selected_trainer_id' => $trainerId,
                'booked_at' => $session->session_date?->copy()->subHours(6) ?? now()->subDay(),
                'cancelled_at' => null,
            ]
        );
    }

    /**
     * @param  array{rating: int, body: string, submitted_at: Carbon}  $data
     */
    private function ensureFeedback(
        MemberScheduleBooking $booking,
        Trainer $trainer,
        ClassScheduleSession $session,
        array $data,
    ): void {
        SessionFeedback::query()->updateOrCreate(
            ['member_schedule_booking_id' => $booking->id],
            [
                'trainer_id' => $trainer->id,
                'user_id' => $booking->user_id,
                'class_schedule_session_id' => $session->id,
                'rating' => $data['rating'],
                'body' => $data['body'],
                'submitted_at' => $data['submitted_at'],
            ]
        );
    }

    /**
     * @param  list<array{label: string, value: string}>  $metrics
     */
    private function ensureProgress(
        MemberScheduleBooking $booking,
        User $member,
        Trainer $trainer,
        ClassScheduleSession $session,
        array $metrics,
        string $note,
    ): void {
        MemberProgressEntry::query()->updateOrCreate(
            ['member_schedule_booking_id' => $booking->id],
            [
                'user_id' => $member->id,
                'trainer_id' => $trainer->id,
                'class_schedule_session_id' => $session->id,
                'metrics' => $metrics,
                'note' => $note,
                'submitted_at' => $session->workout_ended_at ?? now()->subDay(),
            ]
        );
    }
}
