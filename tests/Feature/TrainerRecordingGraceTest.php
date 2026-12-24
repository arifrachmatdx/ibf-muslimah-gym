<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Models\MemberScheduleBooking;
use App\Models\Trainer;
use App\Models\User;
use App\Services\TrainerFeedbackService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesTestAccounts;
use Tests\TestCase;

class TrainerRecordingGraceTest extends TestCase
{
    use CreatesTestAccounts;
    use RefreshDatabase;

    public function test_pt_can_fill_feedback_during_15_minute_grace(): void
    {
        [$trainer, $booking, $service] = $this->makeEndedPtBooking();

        $this->travelTo(now()->startOfDay()->setTime(10, 10));
        $service->syncSessionLifecycle($booking->session->fresh());

        $booking->refresh();
        $this->assertSame(MemberScheduleBooking::STATUS_BOOKED, $booking->status);
        $this->assertTrue($service->canCreateFeedback($trainer, $booking->fresh(['session', 'feedback'])));
    }

    public function test_member_is_auto_absent_after_15_minute_grace(): void
    {
        [$trainer, $booking, $service] = $this->makeEndedPtBooking();

        $this->travelTo(now()->startOfDay()->setTime(10, 15));
        $service->syncSessionLifecycle($booking->session->fresh());

        $booking->refresh();
        $this->assertSame(MemberScheduleBooking::STATUS_NO_SHOW, $booking->status);
        $this->assertFalse($service->canCreateFeedback($trainer, $booking->fresh(['session', 'feedback'])));
    }

    /**
     * @return array{0: Trainer, 1: MemberScheduleBooking, 2: TrainerFeedbackService}
     */
    private function makeEndedPtBooking(): array
    {
        $this->seedRoles();

        $member = $this->makeMemberUser([
            'package_slug' => 'gym-monthly-pt',
            'package_name' => 'Per Bulan + PT',
            'package_price' => 800000,
        ]);

        $ptUser = User::factory()->create([
            'name' => 'Coach Test',
            'email' => 'pt@example.com',
            'code' => \App\Support\CodeGenerator::next(User::class, null, 'TRN'),
        ]);
        $ptUser->assignRole('trainer');

        $trainer = Trainer::query()->create([
            'user_id' => $ptUser->id,
            'name' => 'Coach Test',
            'specialty' => 'Strength',
            'is_active' => true,
        ]);

        $schedule = ClassSchedule::query()->create([
            'type' => 'gym',
            'package_slug' => 'all',
            'package_name' => 'Semua Paket',
            'week_start_date' => now()->toDateString(),
            'week_end_date' => now()->addDays(6)->toDateString(),
            'title' => 'Gym tes',
            'default_capacity' => 15,
            'is_published' => true,
        ]);

        $session = ClassScheduleSession::query()->create([
            'class_schedule_id' => $schedule->id,
            'session_date' => now()->toDateString(),
            'day_of_week' => (int) now()->dayOfWeekIso,
            'start_time' => '09:00:00',
            'end_time' => '10:00:00',
            'class_name' => 'PT Session',
            'trainer_id' => $trainer->id,
            'capacity' => 15,
            'workout_status' => ClassScheduleSession::WORKOUT_IN_PROGRESS,
            'workout_started_at' => now()->startOfDay()->setTime(9, 0),
        ]);

        $booking = MemberScheduleBooking::query()->create([
            'user_id' => $member->id,
            'class_schedule_session_id' => $session->id,
            'booking_kind' => MemberScheduleBooking::KIND_SESSION,
            'status' => MemberScheduleBooking::STATUS_BOOKED,
            'uses_pt_quota' => true,
            'selected_trainer_id' => $trainer->id,
            'booked_at' => now()->subDay(),
        ]);

        return [$trainer, $booking->fresh(['session', 'feedback']), app(TrainerFeedbackService::class)];
    }
}
