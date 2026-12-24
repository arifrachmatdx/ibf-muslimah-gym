<?php

namespace App\Services;

use App\Models\ClassScheduleSession;
use App\Models\MemberScheduleBooking;
use App\Models\SessionFeedback;
use App\Models\Trainer;
use App\Models\User;
use App\Support\MembershipPackage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class TrainerFeedbackService
{
    public function resolveTrainer(?User $user = null): ?Trainer
    {
        $user ??= auth()->user();

        if (! $user) {
            return null;
        }

        return $user->trainer;
    }

    public function requireTrainer(?User $user = null): Trainer
    {
        $trainer = $this->resolveTrainer($user);

        if (! $trainer || ! $trainer->is_active) {
            throw ValidationException::withMessages([
                'trainer' => 'Akun personal trainer tidak ditemukan atau tidak aktif.',
            ]);
        }

        return $trainer;
    }

    public function ownsSession(Trainer $trainer, ClassScheduleSession $session): bool
    {
        return $session->hasAssignedTrainer((int) $trainer->id);
    }

    /**
     * Mulai/akhiri sesi otomatis berdasarkan jam jadwal, lalu tandai no-show
     * untuk member jatah PT tanpa feedback/progress setelah masa tenggang.
     */
    public function syncSessionLifecycle(ClassScheduleSession $session): ClassScheduleSession
    {
        $session->refresh();

        if ($session->isWorkoutCompleted()) {
            $this->autoMarkAbsentMembers($session);

            return $session->fresh();
        }

        $now = now();
        $startsAt = $session->startsAt();
        $endsAt = $session->endsAt();

        if ($session->isWorkoutScheduled() && $now->greaterThanOrEqualTo($startsAt)) {
            if ($now->greaterThanOrEqualTo($endsAt)) {
                $session->update([
                    'workout_status' => ClassScheduleSession::WORKOUT_COMPLETED,
                    'workout_started_at' => $session->workout_started_at ?? $startsAt,
                    'workout_ended_at' => $endsAt,
                ]);
            } else {
                $session->update([
                    'workout_status' => ClassScheduleSession::WORKOUT_IN_PROGRESS,
                    'workout_started_at' => $session->workout_started_at ?? $startsAt,
                    'workout_ended_at' => null,
                ]);
            }

            $session = $session->fresh();
        }

        if ($session->isWorkoutInProgress() && $now->greaterThanOrEqualTo($endsAt)) {
            $session->update([
                'workout_status' => ClassScheduleSession::WORKOUT_COMPLETED,
                'workout_ended_at' => $session->workout_ended_at ?? $endsAt,
            ]);

            $session = $session->fresh();
        }

        if ($session->isWorkoutCompleted()) {
            $this->autoMarkAbsentMembers($session);
        }

        return $session->fresh();
    }

    /**
     * Sinkronkan semua sesi yang perlu update status (hari ini / belum completed).
     */
    public function syncDueSessions(): int
    {
        $today = now()->toDateString();

        $sessions = ClassScheduleSession::query()
            ->where(function ($query) use ($today): void {
                $query->whereDate('session_date', '<=', $today)
                    ->where(function ($status): void {
                        $status->whereNull('workout_status')
                            ->orWhere('workout_status', '!=', ClassScheduleSession::WORKOUT_COMPLETED);
                    });
            })
            ->orWhere(function ($query) use ($today): void {
                $query->where('workout_status', ClassScheduleSession::WORKOUT_COMPLETED)
                    ->whereDate('session_date', '>=', now()->subDays(2)->toDateString())
                    ->whereDate('session_date', '<=', $today)
                    ->whereHas('bookings', function ($bookings): void {
                        $bookings->where('status', MemberScheduleBooking::STATUS_BOOKED)
                            ->where('uses_pt_quota', true)
                            ->whereDoesntHave('feedback')
                            ->whereDoesntHave('progressEntry');
                    });
            })
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        foreach ($sessions as $session) {
            $this->syncSessionLifecycle($session);
        }

        return $sessions->count();
    }

    /**
     * Setelah sesi selesai + masa tenggang: member jatah PT tanpa feedback & progress → tidak latihan.
     */
    public function autoMarkAbsentMembers(ClassScheduleSession $session): int
    {
        if (! $session->isWorkoutCompleted()) {
            return 0;
        }

        if (! $session->hasRecordingWindowClosed()) {
            return 0;
        }

        $bookings = MemberScheduleBooking::query()
            ->where('class_schedule_session_id', $session->id)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where('uses_pt_quota', true)
            ->with(['feedback', 'progressEntry', 'user', 'session', 'selectedTrainer.user'])
            ->get();

        $marked = 0;
        $session->loadMissing(['trainer', 'secondaryTrainer']);

        foreach ($bookings as $booking) {
            if ($booking->feedback || $booking->progressEntry) {
                continue;
            }

            $trainerUserId = $booking->selectedTrainer?->user_id
                ?? $session->trainer?->user_id;

            $booking->update([
                'status' => MemberScheduleBooking::STATUS_NO_SHOW,
                'no_show_marked_at' => now(),
                'no_show_marked_by' => $trainerUserId,
                'no_show_note' => $booking->no_show_note
                    ?: 'Otomatis: lewat '.ClassScheduleSession::feedbackGraceMinutes().' menit setelah sesi selesai tanpa feedback/progress dari PT.',
            ]);

            $detail = $session->class_name.' · '.$session->session_date->translatedFormat('d M Y');
            app(RealtimeNotifier::class)->notifyUser(
                $booking->user,
                'Ditandai tidak latihan',
                'Anda ditandai tidak hadir pada '.$detail.' karena tidak ada feedback/progress dari PT. Jatah PT tetap terpakai.',
                'warning'
            );

            $marked++;
        }

        return $marked;
    }

    public function hasBookedMembers(ClassScheduleSession $session): bool
    {
        if ($session->relationLoaded('bookings')) {
            return $session->bookings
                ->where('status', MemberScheduleBooking::STATUS_BOOKED)
                ->isNotEmpty();
        }

        return $session->bookings()
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->exists();
    }

    /** @deprecated Latihan dimulai otomatis berdasarkan jam sesi. */
    public function canStartWorkout(Trainer $trainer, ClassScheduleSession $session): bool
    {
        return false;
    }

    /** @deprecated Latihan diakhiri otomatis berdasarkan jam sesi. */
    public function canEndWorkout(Trainer $trainer, ClassScheduleSession $session): bool
    {
        return false;
    }

    /** @deprecated Gunakan syncSessionLifecycle(). */
    public function startWorkout(Trainer $trainer, ClassScheduleSession $session): ClassScheduleSession
    {
        return $this->syncSessionLifecycle($session);
    }

    /** @deprecated Gunakan syncSessionLifecycle(). */
    public function endWorkout(Trainer $trainer, ClassScheduleSession $session): ClassScheduleSession
    {
        return $this->syncSessionLifecycle($session);
    }

    public function bookingsForTrainer(Trainer $trainer): Collection
    {
        $sessionIds = $trainer->assignedSessions()
            ->whereDate('session_date', '<=', now()->toDateString())
            ->whereDate('session_date', '>=', now()->subDays(14)->toDateString())
            ->pluck('id');

        ClassScheduleSession::query()
            ->whereIn('id', $sessionIds)
            ->get()
            ->each(fn (ClassScheduleSession $session) => $this->syncSessionLifecycle($session));

        return MemberScheduleBooking::query()
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where(function ($query) use ($trainer): void {
                $query->where('selected_trainer_id', $trainer->id)
                    ->orWhere(function ($legacy) use ($trainer): void {
                        $legacy->whereNull('selected_trainer_id')
                            ->whereHas('session', fn ($s) => $s->where('trainer_id', $trainer->id));
                    });
            })
            ->with(['user.membershipRegistration', 'session.schedule', 'feedback', 'progressEntry', 'selectedTrainer'])
            ->latest('booked_at')
            ->get();
    }

    public function pendingFeedbackBookings(Trainer $trainer): Collection
    {
        return $this->bookingsForTrainer($trainer)
            ->filter(fn (MemberScheduleBooking $booking) => $this->canCreateFeedback($trainer, $booking));
    }

    public function canCreateFeedback(Trainer $trainer, MemberScheduleBooking $booking): bool
    {
        $booking->loadMissing(['session', 'feedback']);

        $session = $booking->session;

        return $this->ownsBooking($trainer, $booking)
            && $booking->status === MemberScheduleBooking::STATUS_BOOKED
            && $session
            && ($session->isWorkoutInProgress() || $session->isWorkoutCompleted())
            && $session->isWithinRecordingWindow()
            && ! $booking->feedback;
    }

    /**
     * PT boleh menandai member tidak latihan (no-show) untuk booking jatah PT
     * setelah sesi dimulai/selesai atau jam sesi sudah lewat, tanpa izin member.
     */
    public function canMarkNoShow(Trainer $trainer, MemberScheduleBooking $booking): bool
    {
        $booking->loadMissing(['session', 'feedback', 'progressEntry']);

        if (! $this->ownsBooking($trainer, $booking)) {
            return false;
        }

        if ($booking->status !== MemberScheduleBooking::STATUS_BOOKED) {
            return false;
        }

        if (! $booking->uses_pt_quota) {
            return false;
        }

        if ($booking->feedback || $booking->progressEntry) {
            return false;
        }

        $session = $booking->session;

        if (! $session) {
            return false;
        }

        if ($session->session_date->isFuture()) {
            return false;
        }

        return $session->isWorkoutInProgress()
            || $session->isWorkoutCompleted()
            || $session->hasEnded();
    }

    public function markNoShow(
        Trainer $trainer,
        MemberScheduleBooking $booking,
        ?string $note = null
    ): MemberScheduleBooking {
        if (! $this->canMarkNoShow($trainer, $booking)) {
            throw ValidationException::withMessages([
                'booking' => 'Member ini tidak bisa ditandai tidak latihan. Pastikan jadwal memakai jatah PT dan sesi sudah berlangsung/selesai.',
            ]);
        }

        $note = filled($note) ? trim($note) : null;

        if ($note !== null && mb_strlen($note) > 1000) {
            throw ValidationException::withMessages([
                'no_show_note' => 'Catatan maksimal 1000 karakter.',
            ]);
        }

        $booking->update([
            'status' => MemberScheduleBooking::STATUS_NO_SHOW,
            'no_show_marked_at' => now(),
            'no_show_marked_by' => $trainer->user_id,
            'no_show_note' => $note,
        ]);

        $booking = $booking->fresh(['session', 'user', 'noShowMarker']);

        $session = $booking->session;
        $detail = $session
            ? $session->class_name.' · '.$session->session_date->translatedFormat('d M Y')
            : 'sesi latihan';

        app(RealtimeNotifier::class)->notifyUser(
            $booking->user,
            'Ditandai tidak latihan',
            'PT menandai Anda tidak hadir pada '.$detail.'. Jatah pertemuan PT tetap terhitung terpakai.',
            'warning'
        );

        return $booking;
    }

    public function canEditFeedback(Trainer $trainer, SessionFeedback $feedback): bool
    {
        return $feedback->trainer_id === $trainer->id && $feedback->isEditable();
    }

    public function ownsBooking(Trainer $trainer, MemberScheduleBooking $booking): bool
    {
        $booking->loadMissing(['session', 'selectedTrainer']);

        if (! $booking->session) {
            return false;
        }

        if ($booking->selected_trainer_id) {
            return (int) $booking->selected_trainer_id === (int) $trainer->id;
        }

        // Legacy booking tanpa pilihan PT: milik PT utama sesi.
        return (int) $booking->session->trainer_id === (int) $trainer->id;
    }

    public function submit(
        Trainer $trainer,
        MemberScheduleBooking $booking,
        string $body,
        ?int $rating = null
    ): SessionFeedback {
        $booking->loadMissing(['session', 'feedback']);

        if ($booking->feedback) {
            return $this->updateFeedback($trainer, $booking->feedback, $body, $rating);
        }

        if (! $this->canCreateFeedback($trainer, $booking)) {
            throw ValidationException::withMessages([
                'feedback' => 'Feedback hanya bisa diisi selama sesi atau '.ClassScheduleSession::feedbackGraceMinutes().' menit setelah jam selesai.',
            ]);
        }

        $feedback = SessionFeedback::create([
            'member_schedule_booking_id' => $booking->id,
            'trainer_id' => $trainer->id,
            'user_id' => $booking->user_id,
            'class_schedule_session_id' => $booking->class_schedule_session_id,
            'rating' => $rating,
            'body' => $body,
            'submitted_at' => now(),
        ]);

        $booking->loadMissing(['user', 'session']);
        $session = $booking->session;
        $detail = $session
            ? $session->class_name.' · '.$session->session_date->translatedFormat('d M Y')
            : 'sesi latihan';

        app(RealtimeNotifier::class)->notifyUser(
            $booking->user,
            'Feedback dari PT',
            ($trainer->name ?? 'PT').' memberi feedback untuk '.$detail.'.',
            'info'
        );

        return $feedback;
    }

    public function updateFeedback(
        Trainer $trainer,
        SessionFeedback $feedback,
        string $body,
        ?int $rating = null
    ): SessionFeedback {
        if (! $this->canEditFeedback($trainer, $feedback)) {
            throw ValidationException::withMessages([
                'feedback' => 'Feedback hanya bisa diubah dalam 24 jam setelah dikirim.',
            ]);
        }

        $feedback->update([
            'rating' => $rating,
            'body' => $body,
            'submitted_at' => now(),
        ]);

        return $feedback->fresh();
    }

    public function todaySessions(Trainer $trainer): Collection
    {
        $sessions = $trainer->assignedSessions()
            ->with(['schedule', 'bookings' => fn ($q) => $q
                ->whereIn('status', [
                    MemberScheduleBooking::STATUS_BOOKED,
                    MemberScheduleBooking::STATUS_NO_SHOW,
                ])
                ->with('user')])
            ->whereDate('session_date', now()->toDateString())
            ->orderBy('start_time')
            ->get();

        return $sessions->map(function (ClassScheduleSession $session) {
            $this->syncSessionLifecycle($session);

            return $session->fresh([
                'schedule',
                'bookings' => fn ($q) => $q
                    ->whereIn('status', [
                        MemberScheduleBooking::STATUS_BOOKED,
                        MemberScheduleBooking::STATUS_NO_SHOW,
                    ])
                    ->with('user'),
            ]);
        });
    }

    /**
     * Member aktif di portal PT (bukan arsip riwayat).
     *
     * Ditampilkan jika paket saat ini masih include PT, dan:
     * - masih ada booking yang belum selesai dengan PT ini, atau
     * - paket Per Bulan + PT dan pernah memakai jatah PT di sesi PT ini.
     *
     * Booking/feedback lama tetap terlihat di Jadwal Saya & Feedback.
     */
    public function uniqueMembers(Trainer $trainer): Collection
    {
        $candidates = User::query()
            ->whereHas('scheduleBookings', function ($q) use ($trainer) {
                $q->where('status', MemberScheduleBooking::STATUS_BOOKED)
                    ->where(function ($owned) use ($trainer): void {
                        $owned->where('selected_trainer_id', $trainer->id)
                            ->orWhere(function ($legacy) use ($trainer): void {
                                $legacy->whereNull('selected_trainer_id')
                                    ->whereHas('session', fn ($s) => $s->where('trainer_id', $trainer->id));
                            });
                    });
            })
            ->with([
                'membershipRegistration',
                'scheduleBookings' => function ($q) use ($trainer) {
                    $q->where('status', MemberScheduleBooking::STATUS_BOOKED)
                        ->where(function ($owned) use ($trainer): void {
                            $owned->where('selected_trainer_id', $trainer->id)
                                ->orWhere(function ($legacy) use ($trainer): void {
                                    $legacy->whereNull('selected_trainer_id')
                                        ->whereHas('session', fn ($s) => $s->where('trainer_id', $trainer->id));
                                });
                        })
                        ->with('session');
                },
            ])
            ->orderBy('name')
            ->get();

        return $candidates
            ->filter(function (User $member) {
                $registration = $member->membershipRegistration;
                $hasPtPackage = ($registration && $registration->includesPersonalTrainer())
                    || $member->hasActivePackageSlug('gym-monthly-pt')
                    || $member->hasActivePackageSlug('workout-monthly')
                    || $member->activeMemberPackages()->get()->contains(
                        fn ($pkg) => MembershipPackage::includesPersonalTrainer($pkg->type, $pkg->package_slug, (bool) $pkg->with_pt)
                    );

                if (! $hasPtPackage) {
                    return false;
                }

                $bookings = $member->scheduleBookings;

                if ($bookings->contains(fn (MemberScheduleBooking $booking) => ! $booking->isFinished())) {
                    return true;
                }

                $hasPtQuotaPackage = $member->hasActivePackageSlug('gym-monthly-pt')
                    || $member->hasActivePackageSlug('workout-monthly')
                    || ($registration && MembershipPackage::hasPtMeetingQuota($registration->package_slug));

                return $hasPtQuotaPackage
                    && $bookings->contains(fn (MemberScheduleBooking $booking) => (bool) $booking->uses_pt_quota);
            })
            ->values();
    }

    public function sessionEndsAt($session): Carbon
    {
        $time = substr((string) $session->end_time, 0, 8);

        return Carbon::parse($session->session_date->format('Y-m-d').' '.$time);
    }
}
