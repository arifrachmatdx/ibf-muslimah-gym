<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Models\Concerns\LogsPanelActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class ClassScheduleSession extends Model
{
    use HasAutoCode;
    use LogsPanelActivity;

    public static function autoCodePrefix(): string
    {
        return 'SES';
    }

    public const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public const WORKOUT_SCHEDULED = 'scheduled';

    public const WORKOUT_IN_PROGRESS = 'in_progress';

    public const WORKOUT_COMPLETED = 'completed';

    public const MAX_CAPACITY = 15;

    protected $fillable = [
        'code',
        'class_schedule_id',
        'session_date',
        'day_of_week',
        'start_time',
        'end_time',
        'class_name',
        'trainer_id',
        'secondary_trainer_id',
        'capacity',
        'notes',
        'workout_status',
        'workout_started_at',
        'workout_ended_at',
    ];

    protected $casts = [
        'session_date' => 'date',
        'day_of_week' => 'integer',
        'capacity' => 'integer',
        'workout_started_at' => 'datetime',
        'workout_ended_at' => 'datetime',
    ];

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(ClassSchedule::class, 'class_schedule_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class);
    }

    public function secondaryTrainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class, 'secondary_trainer_id');
    }

    /**
     * PT yang di-assign ke sesi ini (maks. 2 untuk Gym).
     *
     * @return \Illuminate\Support\Collection<int, Trainer>
     */
    public function assignedTrainers(): \Illuminate\Support\Collection
    {
        $this->loadMissing(['trainer', 'secondaryTrainer']);

        return collect([$this->trainer, $this->secondaryTrainer])
            ->filter()
            ->unique('id')
            ->values();
    }

    /**
     * @return list<int>
     */
    public function assignedTrainerIds(): array
    {
        return $this->assignedTrainers()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function hasAssignedTrainer(int $trainerId): bool
    {
        return in_array($trainerId, $this->assignedTrainerIds(), true);
    }

    public function trainersLabel(): string
    {
        $names = $this->assignedTrainers()->pluck('name')->filter()->values();

        if ($names->isEmpty()) {
            return '';
        }

        return $names->implode(' · ');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(MemberScheduleBooking::class);
    }

    public function activeBookings(): HasMany
    {
        return $this->bookings()->where('status', MemberScheduleBooking::STATUS_BOOKED);
    }

    public function getDayLabelAttribute(): string
    {
        return self::DAYS[$this->day_of_week] ?? (string) $this->day_of_week;
    }

    public function getTimeRangeAttribute(): string
    {
        return substr((string) $this->start_time, 0, 5).' – '.substr((string) $this->end_time, 0, 5);
    }

    public function getEffectiveCapacityAttribute(): int
    {
        $raw = (int) ($this->capacity ?? $this->schedule?->default_capacity ?? self::MAX_CAPACITY);

        return max(1, min(self::MAX_CAPACITY, $raw));
    }

    public function setCapacityAttribute(mixed $value): void
    {
        if ($value === null || $value === '') {
            $this->attributes['capacity'] = null;

            return;
        }

        $this->attributes['capacity'] = max(1, min(self::MAX_CAPACITY, (int) $value));
    }

    /**
     * Normalize capacity input for admin forms (null = pakai default jadwal, max 15).
     */
    public static function normalizeCapacity(mixed $value): ?int
    {
        if ($value === null || $value === '') {
            return null;
        }

        return max(1, min(self::MAX_CAPACITY, (int) $value));
    }

    public function getBookedCountAttribute(): int
    {
        if (array_key_exists('active_bookings_count', $this->attributes)) {
            return (int) $this->attributes['active_bookings_count'];
        }

        if ($this->relationLoaded('activeBookings')) {
            return $this->activeBookings->count();
        }

        return (int) $this->activeBookings()->count();
    }

    public function getRemainingSlotsAttribute(): int
    {
        return max(0, $this->effective_capacity - $this->booked_count);
    }

    public function isFull(): bool
    {
        return $this->remaining_slots <= 0;
    }

    public function startsAt(): Carbon
    {
        $time = substr((string) $this->start_time, 0, 8);

        return Carbon::parse($this->session_date->format('Y-m-d').' '.$time);
    }

    public function endsAt(): Carbon
    {
        $time = substr((string) $this->end_time, 0, 8);

        return Carbon::parse($this->session_date->format('Y-m-d').' '.$time);
    }

    public static function feedbackGraceMinutes(): int
    {
        return max(0, (int) config('schedule.feedback_grace_minutes', 15));
    }

    public function recordingDeadlineAt(): Carbon
    {
        return $this->endsAt()->copy()->addMinutes(self::feedbackGraceMinutes());
    }

    /**
     * PT boleh isi feedback/progress: dari jam mulai sampai deadline (jam selesai + grace).
     */
    public function isWithinRecordingWindow(?Carbon $at = null): bool
    {
        $at ??= now();

        return $at->greaterThanOrEqualTo($this->startsAt())
            && $at->lt($this->recordingDeadlineAt());
    }

    public function hasRecordingWindowClosed(?Carbon $at = null): bool
    {
        $at ??= now();

        return $at->greaterThanOrEqualTo($this->recordingDeadlineAt());
    }

    public function hasStarted(): bool
    {
        return now()->greaterThanOrEqualTo($this->startsAt());
    }

    public function hasEnded(): bool
    {
        return now()->greaterThanOrEqualTo($this->endsAt());
    }

    public function isWorkoutScheduled(): bool
    {
        return ($this->workout_status ?: self::WORKOUT_SCHEDULED) === self::WORKOUT_SCHEDULED;
    }

    public function isWorkoutInProgress(): bool
    {
        return $this->workout_status === self::WORKOUT_IN_PROGRESS;
    }

    public function isWorkoutCompleted(): bool
    {
        return $this->workout_status === self::WORKOUT_COMPLETED;
    }

    public function workoutStatusLabel(): string
    {
        return match ($this->workout_status ?: self::WORKOUT_SCHEDULED) {
            self::WORKOUT_IN_PROGRESS => 'Sedang berlangsung',
            self::WORKOUT_COMPLETED => 'Selesai',
            default => $this->hasStarted() ? 'Menunggu sinkronisasi' : 'Menunggu jadwal',
        };
    }

    /**
     * Human-friendly availability text for members.
     */
    public function availabilityLabel(): string
    {
        $capacity = $this->effective_capacity;
        $remaining = $this->remaining_slots;
        $booked = $this->booked_count;

        if ($remaining <= 0) {
            return 'Kuota penuh';
        }

        if ($booked === 0) {
            return $capacity.' kursi tersedia';
        }

        return 'Tersedia '.$remaining.' dari '.$capacity.' kursi';
    }

    /**
     * Fresh capacity check (safe inside DB transactions / locks).
     */
    public function hasAvailableSlot(): bool
    {
        $capacity = $this->effective_capacity;

        $booked = MemberScheduleBooking::query()
            ->where('class_schedule_session_id', $this->id)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->count();

        return $booked < $capacity;
    }
}
