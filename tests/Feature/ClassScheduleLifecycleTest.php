<?php

namespace Tests\Feature;

use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Services\ClassScheduleLifecycleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassScheduleLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_cannot_create_when_schedule_already_exists(): void
    {
        ClassSchedule::query()->create([
            'type' => 'gym',
            'package_slug' => 'all',
            'package_name' => 'Semua Paket',
            'week_start_date' => now()->toDateString(),
            'week_end_date' => now()->addDays(6)->toDateString(),
            'title' => 'Gym lama',
            'default_capacity' => 15,
            'is_published' => true,
        ]);

        $lifecycle = app(ClassScheduleLifecycleService::class);

        $this->assertTrue($lifecycle->existsForType('gym'));
        $this->assertArrayNotHasKey('gym', $lifecycle->creatableTypeOptions());
        $this->assertTrue($lifecycle->canCreateAny()); // workout masih kosong

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        $lifecycle->assertCanCreate('gym');
    }

    public function test_can_create_when_no_schedule(): void
    {
        $lifecycle = app(ClassScheduleLifecycleService::class);

        $lifecycle->assertCanCreate('gym');
        $this->assertArrayHasKey('gym', $lifecycle->creatableTypeOptions());
        $this->assertTrue($lifecycle->canCreateAny());
    }

    public function test_purge_expired_deletes_and_keeps_active(): void
    {
        $expired = ClassSchedule::query()->create([
            'type' => 'gym',
            'package_slug' => 'all',
            'package_name' => 'Semua Paket',
            'week_start_date' => now()->subDays(10)->toDateString(),
            'week_end_date' => now()->subDay()->toDateString(),
            'title' => 'Gym lama',
            'default_capacity' => 15,
            'is_published' => true,
        ]);

        $expired->sessions()->create([
            'day_of_week' => 1,
            'session_date' => now()->subDays(10)->toDateString(),
            'start_time' => '08:00',
            'end_time' => '16:00',
            'class_name' => 'Sesi Gym',
            'capacity' => 15,
        ]);

        $active = ClassSchedule::query()->create([
            'type' => 'workout',
            'package_slug' => 'all',
            'package_name' => 'Semua Paket',
            'week_start_date' => now()->toDateString(),
            'week_end_date' => now()->addDays(6)->toDateString(),
            'title' => 'Workout aktif',
            'default_capacity' => 15,
            'is_published' => true,
        ]);

        $result = app(ClassScheduleLifecycleService::class)->purgeExpiredAndNotify();

        $this->assertSame(1, $result['purged']);
        $this->assertContains('gym', $result['types']);
        $this->assertDatabaseMissing('class_schedules', ['id' => $expired->id]);
        $this->assertDatabaseHas('class_schedules', ['id' => $active->id]);
        $this->assertSame(0, ClassScheduleSession::query()->count());
    }

    public function test_enforce_single_keeps_newest_even_if_both_active(): void
    {
        $older = ClassSchedule::query()->create([
            'type' => 'gym',
            'package_slug' => 'all',
            'package_name' => 'Semua Paket',
            'week_start_date' => now()->toDateString(),
            'week_end_date' => now()->addDays(6)->toDateString(),
            'title' => 'Gym lama',
            'default_capacity' => 15,
            'is_published' => true,
        ]);

        $newer = ClassSchedule::query()->create([
            'type' => 'gym',
            'package_slug' => 'all',
            'package_name' => 'Semua Paket',
            'week_start_date' => now()->addDay()->toDateString(),
            'week_end_date' => now()->addDays(7)->toDateString(),
            'title' => 'Gym baru',
            'default_capacity' => 15,
            'is_published' => true,
        ]);

        $removed = app(ClassScheduleLifecycleService::class)->enforceSingleActivePerType();

        $this->assertSame(1, $removed);
        $this->assertDatabaseMissing('class_schedules', ['id' => $older->id]);
        $this->assertDatabaseHas('class_schedules', ['id' => $newer->id]);
    }
}
