<?php

namespace App\Services;

use App\Models\ClassScheduleSession;
use App\Models\MemberProgressEntry;
use App\Models\MemberProgressProfile;
use App\Models\MemberScheduleBooking;
use App\Models\Trainer;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class MemberProgressService
{
    public const ELIGIBLE_PACKAGE = 'gym-monthly-pt';

    public function isEligibleMember(User $user): bool
    {
        return $user->hasActivePackageSlug(self::ELIGIBLE_PACKAGE)
            || optional($user->membershipRegistration)->package_slug === self::ELIGIBLE_PACKAGE;
    }

    public function ensureProfile(User $user): MemberProgressProfile
    {
        $registration = $user->membershipRegistration;

        if (! $registration) {
            throw ValidationException::withMessages([
                'member' => 'Data keanggotaan member tidak ditemukan.',
            ]);
        }

        $existing = MemberProgressProfile::query()->where('user_id', $user->id)->first();

        if ($existing) {
            return $existing;
        }

        return MemberProgressProfile::create([
            'user_id' => $user->id,
            'membership_registration_id' => $registration->id,
            'baseline_weight_kg' => $registration->weight_kg,
            'baseline_note' => null,
            'baseline_updated_at' => now(),
        ]);
    }

    public function profileForMember(User $user): ?MemberProgressProfile
    {
        if (! $this->isEligibleMember($user)) {
            return null;
        }

        return $this->ensureProfile($user)->loadMissing('updatedByTrainer');
    }

    public function updateBaseline(
        Trainer $trainer,
        User $member,
        ?float $weightKg,
        ?string $note = null
    ): MemberProgressProfile {
        if (! $this->isEligibleMember($member)) {
            throw ValidationException::withMessages([
                'member' => 'Progress hanya untuk member paket Gym Per Bulan + PT.',
            ]);
        }

        $profile = $this->ensureProfile($member);

        $profile->update([
            'baseline_weight_kg' => $weightKg,
            'baseline_note' => $note,
            'baseline_updated_by_trainer_id' => $trainer->id,
            'baseline_updated_at' => now(),
        ]);

        return $profile->fresh(['updatedByTrainer']);
    }

    public function canCreateEntry(Trainer $trainer, MemberScheduleBooking $booking): bool
    {
        $booking->loadMissing(['session', 'user.membershipRegistration', 'progressEntry']);

        if ($booking->progressEntry) {
            return false;
        }

        return $this->canManageEntry($trainer, $booking);
    }

    public function canEditEntry(Trainer $trainer, MemberProgressEntry $entry): bool
    {
        return (int) $entry->trainer_id === (int) $trainer->id
            && $entry->isEditable();
    }

    public function submitEntry(
        Trainer $trainer,
        MemberScheduleBooking $booking,
        array $metrics,
        ?string $note = null
    ): MemberProgressEntry {
        $booking->loadMissing(['session', 'progressEntry', 'user.membershipRegistration']);

        if ($booking->progressEntry) {
            return $this->updateEntry($trainer, $booking->progressEntry, $metrics, $note);
        }

        if (! $this->canCreateEntry($trainer, $booking)) {
            throw ValidationException::withMessages([
                'progress' => 'Progress hanya bisa dicatat selama sesi atau '.ClassScheduleSession::feedbackGraceMinutes().' menit setelah jam selesai.',
            ]);
        }

        $normalized = $this->normalizeMetrics($metrics);

        $this->ensureProfile($booking->user);

        return MemberProgressEntry::create([
            'member_schedule_booking_id' => $booking->id,
            'user_id' => $booking->user_id,
            'trainer_id' => $trainer->id,
            'class_schedule_session_id' => $booking->class_schedule_session_id,
            'metrics' => $normalized,
            'note' => $note,
            'submitted_at' => now(),
        ]);
    }

    public function updateEntry(
        Trainer $trainer,
        MemberProgressEntry $entry,
        array $metrics,
        ?string $note = null
    ): MemberProgressEntry {
        if (! $this->canEditEntry($trainer, $entry)) {
            throw ValidationException::withMessages([
                'progress' => 'Progress hanya bisa diubah dalam 24 jam setelah dikirim.',
            ]);
        }

        $entry->update([
            'metrics' => $this->normalizeMetrics($metrics),
            'note' => $note,
            'submitted_at' => now(),
        ]);

        return $entry->fresh();
    }

    public function entriesForMember(User $user): Collection
    {
        return MemberProgressEntry::query()
            ->where('user_id', $user->id)
            ->with(['trainer', 'session', 'booking'])
            ->latest('submitted_at')
            ->get();
    }

    public function pendingProgressBookings(Trainer $trainer): Collection
    {
        return MemberScheduleBooking::query()
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where('uses_pt_quota', true)
            ->where(function ($query) use ($trainer): void {
                $query->where('selected_trainer_id', $trainer->id)
                    ->orWhere(function ($legacy) use ($trainer): void {
                        $legacy->whereNull('selected_trainer_id')
                            ->whereHas('session', fn ($q) => $q->where('trainer_id', $trainer->id));
                    });
            })
            ->whereHas('session', fn ($q) => $q
                ->whereIn('workout_status', [
                    \App\Models\ClassScheduleSession::WORKOUT_IN_PROGRESS,
                    \App\Models\ClassScheduleSession::WORKOUT_COMPLETED,
                ]))
            ->where(function ($query): void {
                $query->whereHas('user.membershipRegistration', fn ($q) => $q
                    ->where('package_slug', self::ELIGIBLE_PACKAGE))
                    ->orWhereHas('user.memberPackages', fn ($q) => $q
                        ->where('status', \App\Models\MemberPackage::STATUS_ACTIVE)
                        ->where('package_slug', self::ELIGIBLE_PACKAGE));
            })
            ->whereDoesntHave('progressEntry')
            ->with(['user.membershipRegistration', 'user.memberPackages', 'session', 'progressEntry'])
            ->latest('booked_at')
            ->get()
            ->filter(fn (MemberScheduleBooking $booking) => $booking->session?->isWithinRecordingWindow())
            ->values();
    }

    private function canManageEntry(Trainer $trainer, MemberScheduleBooking $booking): bool
    {
        $booking->loadMissing(['session', 'user.membershipRegistration']);

        $member = $booking->user;

        return $member
            && $this->isEligibleMember($member)
            && (bool) $booking->uses_pt_quota
            && $booking->status === MemberScheduleBooking::STATUS_BOOKED
            && $booking->session
            && (
                ((int) $booking->selected_trainer_id === (int) $trainer->id)
                || (
                    $booking->selected_trainer_id === null
                    && (int) $booking->session->trainer_id === (int) $trainer->id
                )
            )
            && (
                $booking->session->isWorkoutInProgress()
                || $booking->session->isWorkoutCompleted()
            )
            && $booking->session->isWithinRecordingWindow();
    }

    /**
     * @param  array<int, array{label?: string, value?: string}|mixed>  $metrics
     * @return array<int, array{label: string, value: string}>
     */
    private function normalizeMetrics(array $metrics): array
    {
        $normalized = [];

        foreach ($metrics as $metric) {
            if (! is_array($metric)) {
                continue;
            }

            $label = trim((string) ($metric['label'] ?? ''));
            $value = trim((string) ($metric['value'] ?? ''));

            if ($label === '' || $value === '') {
                continue;
            }

            $normalized[] = [
                'label' => mb_substr($label, 0, 80),
                'value' => mb_substr($value, 0, 120),
            ];
        }

        if ($normalized === []) {
            throw ValidationException::withMessages([
                'metrics' => 'Isi minimal satu metrik (label dan nilai).',
            ]);
        }

        return $normalized;
    }
}
