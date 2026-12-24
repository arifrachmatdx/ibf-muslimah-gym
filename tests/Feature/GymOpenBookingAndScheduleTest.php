<?php

namespace Tests\Feature;

use App\Filament\Resources\ClassScheduleResource;
use App\Models\MemberPackage;
use App\Models\MemberScheduleBooking;
use App\Models\User;
use App\Services\ScheduleBookingService;
use App\Support\MembershipPackage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesTestAccounts;
use Tests\TestCase;

class GymOpenBookingAndScheduleTest extends TestCase
{
    use CreatesTestAccounts;
    use RefreshDatabase;

    private function seedGymMember(): User
    {
        $user = $this->makeMemberUser();
        $registration = $user->membershipRegistration;
        $this->assertNotNull($registration);

        MemberPackage::query()->where('user_id', $user->id)->delete();
        MemberScheduleBooking::query()
            ->where('user_id', $user->id)
            ->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
            ->delete();

        MemberPackage::create([
            'user_id' => $user->id,
            'membership_registration_id' => $registration->id,
            'type' => 'gym',
            'package_slug' => 'gym-monthly',
            'package_name' => 'Per Bulan',
            'package_price' => 249000,
            'with_pt' => false,
            'status' => MemberPackage::STATUS_ACTIVE,
            'starts_at' => now(),
        ]);

        return $user->fresh();
    }

    public function test_open_gym_booking_within_hours_succeeds(): void
    {
        $user = $this->seedGymMember();
        $service = app(ScheduleBookingService::class);

        $booking = $service->bookOpenGym(
            $user,
            now()->toDateString(),
            '09:00',
            '10:00'
        );

        $this->assertTrue($booking->isOpenGym());
        $this->assertSame('09:00:00', substr((string) $booking->open_start_time, 0, 8));
    }

    public function test_open_gym_booking_outside_hours_fails(): void
    {
        $user = $this->seedGymMember();

        $this->expectException(ValidationException::class);

        app(ScheduleBookingService::class)->bookOpenGym(
            $user,
            now()->toDateString(),
            '06:00',
            '07:00'
        );
    }

    public function test_open_gym_capacity_blocks_overlap(): void
    {
        $user = $this->seedGymMember();
        $service = app(ScheduleBookingService::class);
        $date = now()->toDateString();

        config(['schedule.gym_hours.daily_capacity' => 1]);

        $service->bookOpenGym($user, $date, '10:00', '11:00');

        $this->expectException(ValidationException::class);
        $service->bookOpenGym($user, $date, '10:30', '11:30');
    }

    public function test_workout_template_days_match_config(): void
    {
        $days = ClassScheduleResource::workoutTemplateDays();

        $this->assertTrue($days['1']['enabled']);
        $this->assertSame('Kelas Sendi', $days['1']['slots'][0]['class_name']);
        $this->assertFalse($days['7']['enabled']);
    }

    public function test_flatten_gym_sessions_defaults_class_name(): void
    {
        $sessions = ClassScheduleResource::flattenDaysToSessions([
            '1' => [
                'enabled' => true,
                'slots' => [
                    [
                        'class_name' => null,
                        'trainer_ids' => [1],
                        'capacity' => 10,
                    ],
                ],
            ],
        ], 'gym');

        $this->assertCount(8, $sessions);
        $this->assertSame('Sesi Gym', $sessions[0]['class_name']);
        $this->assertSame(1, $sessions[0]['trainer_id']);
        $this->assertNull($sessions[0]['secondary_trainer_id']);
        $this->assertSame('08:00', substr((string) $sessions[0]['start_time'], 0, 5));
        $this->assertSame('09:00', substr((string) $sessions[0]['end_time'], 0, 5));
        $this->assertSame('15:00', substr((string) $sessions[7]['start_time'], 0, 5));
        $this->assertSame('16:00', substr((string) $sessions[7]['end_time'], 0, 5));
        $this->assertSame(10, $sessions[0]['capacity']);
    }

    public function test_gym_slot_can_have_two_trainers(): void
    {
        $sessions = ClassScheduleResource::flattenDaysToSessions([
            '1' => [
                'enabled' => true,
                'slots' => [[
                    'start_time' => '08:00',
                    'end_time' => '09:00',
                    'trainer_ids' => [3, 5, 9],
                    'capacity' => 12,
                ]],
            ],
        ], 'gym');

        $this->assertCount(1, $sessions);
        $this->assertSame(3, $sessions[0]['trainer_id']);
        $this->assertSame(5, $sessions[0]['secondary_trainer_id']);
    }

    public function test_gym_hourly_slots_cover_open_to_close(): void
    {
        $slots = ClassScheduleResource::gymHourlySlots();

        $this->assertCount(8, $slots);
        $this->assertSame('08:00', $slots[0]['start_time']);
        $this->assertSame('09:00', $slots[0]['end_time']);
        $this->assertSame('15:00', $slots[7]['start_time']);
        $this->assertSame('16:00', $slots[7]['end_time']);
    }

    public function test_workout_monthly_has_pt_quota(): void
    {
        $this->assertTrue(MembershipPackage::hasPtMeetingQuota('workout-monthly'));
        $this->assertSame(8, MembershipPackage::ptMeetingLimit('workout-monthly'));
        $this->assertTrue(MembershipPackage::hasPtMeetingQuota('gym-monthly-pt'));
        $this->assertFalse(MembershipPackage::hasPtMeetingQuota('gym-monthly'));
    }
}
