<?php

namespace App\Services;

use App\Models\ClassScheduleSession;
use App\Models\MemberPackage;
use App\Models\MemberScheduleBooking;
use App\Models\MembershipRegistration;
use App\Models\User;
use App\Support\MembershipPackage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class ScheduleBookingService
{
    public const CANCEL_DEADLINE_MINUTES = 15;

    /**
     * Batas atas opsional (null = semua jadwal dari hari ini ke depan boleh dipilih).
     * Hari yang sudah lewat tetap ditolak.
     */
    public const MAX_BOOK_AHEAD_DAYS = null;

    public function book(User $user, ClassScheduleSession $session, bool $usePtQuota = false, ?int $selectedTrainerId = null): MemberScheduleBooking
    {
        $registration = $user->membershipRegistration;

        if (! $registration) {
            throw ValidationException::withMessages([
                'session' => 'Akun Anda belum terhubung ke data keanggotaan.',
            ]);
        }

        app(PackageChangeService::class)->ensureInitialPackage($registration);

        $schedule = $session->schedule;

        if (! $schedule || ! $schedule->is_published) {
            throw ValidationException::withMessages([
                'session' => 'Jadwal ini belum dipublikasikan.',
            ]);
        }

        $package = app(PackageChangeService::class)->activePackageForType($user, $schedule->type);

        if (! $package) {
            throw ValidationException::withMessages([
                'session' => 'Jadwal ini tidak sesuai dengan program keanggotaan aktif Anda.',
            ]);
        }

        if ($session->session_date->isPast() && ! $session->session_date->isToday()) {
            throw ValidationException::withMessages([
                'session' => 'Tidak dapat memilih jadwal yang sudah lewat.',
            ]);
        }

        if (! $this->isWithinBookingWindow($session)) {
            $message = $this->bookingWindowClosedReason($session)
                ?? 'Jadwal ini tidak dapat dipilih.';

            throw ValidationException::withMessages([
                'session' => $message,
            ]);
        }

        if ($usePtQuota && ! MembershipPackage::hasPtMeetingQuota($package->package_slug)) {
            $usePtQuota = false;
        }

        $this->assertWithinBookingLimit($user, $package);

        if ($usePtQuota) {
            $this->assertWithinPtMeetingLimit($user, $package);
        }

        $selectedTrainerId = $this->resolveSelectedTrainerId($session, $usePtQuota, $selectedTrainerId);

        return DB::transaction(function () use ($user, $session, $package, $usePtQuota, $selectedTrainerId) {
            $session = ClassScheduleSession::query()
                ->whereKey($session->id)
                ->with(['schedule', 'trainer.user', 'secondaryTrainer.user'])
                ->lockForUpdate()
                ->firstOrFail();

            $this->assertWithinBookingLimit($user, $package);

            if ($usePtQuota) {
                $this->assertWithinPtMeetingLimit($user, $package);
            }

            $existing = MemberScheduleBooking::query()
                ->where('user_id', $user->id)
                ->where('class_schedule_session_id', $session->id)
                ->lockForUpdate()
                ->first();

            if ($existing && $existing->status === MemberScheduleBooking::STATUS_BOOKED) {
                throw ValidationException::withMessages([
                    'session' => 'Anda sudah memilih jadwal ini.',
                ]);
            }

            if (! $session->hasAvailableSlot()) {
                throw ValidationException::withMessages([
                    'session' => 'Kuota jam ini sudah penuh. Silakan pilih jam lain.',
                ]);
            }

            $payload = [
                'status' => MemberScheduleBooking::STATUS_BOOKED,
                'uses_pt_quota' => $usePtQuota,
                'selected_trainer_id' => $usePtQuota ? $selectedTrainerId : null,
                'booked_at' => now(),
                'cancelled_at' => null,
            ];

            if ($existing) {
                $existing->update($payload);

                $booking = $existing->fresh(['session.trainer.user', 'session.secondaryTrainer.user', 'selectedTrainer', 'user']);
            } else {
                $booking = MemberScheduleBooking::create([
                    'user_id' => $user->id,
                    'booking_kind' => MemberScheduleBooking::KIND_SESSION,
                    'class_schedule_session_id' => $session->id,
                    ...$payload,
                ])->load(['session.trainer.user', 'session.secondaryTrainer.user', 'selectedTrainer', 'user']);
            }

            $this->notifySessionBooked($booking);

            if ($package instanceof MemberPackage) {
                $this->syncVisitPackageAfterBooking($package, $session);
            }

            return $booking;
        });
    }

    private function syncVisitPackageAfterBooking(MemberPackage $package, ClassScheduleSession $session): void
    {
        $time = substr((string) ($session->end_time ?: $session->start_time), 0, 8) ?: '23:59:59';
        $endsAt = Carbon::parse($session->session_date->format('Y-m-d').' '.$time);

        app(PackageExpiryService::class)->markVisitPackageUsed($package, $endsAt);
    }

    /**
     * Member ber-PT harus memilih salah satu PT yang tersedia di sesi.
     */
    protected function resolveSelectedTrainerId(
        ClassScheduleSession $session,
        bool $usePtQuota,
        ?int $selectedTrainerId
    ): ?int {
        if (! $usePtQuota) {
            return null;
        }

        $session->loadMissing(['trainer', 'secondaryTrainer']);
        $available = $session->assignedTrainerIds();

        if ($available === []) {
            throw ValidationException::withMessages([
                'selected_trainer_id' => 'Jadwal ini belum memiliki personal trainer. Pilih jam lain atau hubungi admin.',
            ]);
        }

        if ($selectedTrainerId === null && count($available) === 1) {
            return $available[0];
        }

        if ($selectedTrainerId === null || ! in_array($selectedTrainerId, $available, true)) {
            throw ValidationException::withMessages([
                'selected_trainer_id' => count($available) > 1
                    ? 'Pilih salah satu personal trainer yang tersedia untuk jadwal ini.'
                    : 'Personal trainer yang dipilih tidak valid untuk jadwal ini.',
            ]);
        }

        return $selectedTrainerId;
    }

    public function bookOpenGym(
        User $user,
        string $date,
        string $startTime,
        string $endTime,
    ): MemberScheduleBooking {
        $registration = $user->membershipRegistration;

        if (! $registration) {
            throw ValidationException::withMessages([
                'open_date' => 'Akun Anda belum terhubung ke data keanggotaan.',
            ]);
        }

        app(PackageChangeService::class)->ensureInitialPackage($registration);

        $package = app(PackageChangeService::class)->activePackageForType($user, 'gym');

        if (! $package) {
            throw ValidationException::withMessages([
                'open_date' => 'Kunjungan Gym hanya untuk member dengan paket Gym aktif.',
            ]);
        }

        $day = Carbon::parse($date)->startOfDay();
        $start = $this->combineDateAndTime($day, $startTime);
        $end = $this->combineDateAndTime($day, $endTime);

        if ($day->isPast() && ! $day->isToday()) {
            throw ValidationException::withMessages([
                'open_date' => 'Tidak dapat memilih tanggal yang sudah lewat.',
            ]);
        }

        if (! $this->isOpenDateWithinBookingWindow($day)) {
            throw ValidationException::withMessages([
                'open_date' => 'Kunjungan hanya bisa dipilih untuk hari ini dan seterusnya (bukan tanggal yang sudah lewat).',
            ]);
        }

        if ($end->lte($start)) {
            throw ValidationException::withMessages([
                'open_end_time' => 'Jam selesai harus setelah jam mulai.',
            ]);
        }

        $duration = $start->diffInMinutes($end);
        $minDuration = (int) config('schedule.gym_hours.min_duration_minutes', 30);
        $maxDuration = (int) config('schedule.gym_hours.max_duration_minutes', 240);

        if ($duration < $minDuration) {
            throw ValidationException::withMessages([
                'open_end_time' => "Durasi minimal {$minDuration} menit.",
            ]);
        }

        if ($duration > $maxDuration) {
            throw ValidationException::withMessages([
                'open_end_time' => 'Durasi maksimal '.($maxDuration / 60).' jam.',
            ]);
        }

        if (! $this->isWithinGymOperatingHours($day, $start, $end)) {
            throw ValidationException::withMessages([
                'open_start_time' => 'Jam yang dipilih di luar jam operasional Gym (08:00–16:00).',
            ]);
        }

        $this->assertWithinBookingLimit($user, $package);
        $this->assertOpenGymCapacity($day, $start, $end);

        $booking = DB::transaction(function () use ($user, $day, $start, $end, $package) {
            $this->assertWithinBookingLimit($user, $package);
            $this->assertOpenGymCapacity($day, $start, $end);

            $duplicate = MemberScheduleBooking::query()
                ->where('user_id', $user->id)
                ->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
                ->where('status', MemberScheduleBooking::STATUS_BOOKED)
                ->whereDate('open_date', $day->toDateString())
                ->where('open_start_time', $start->format('H:i:s'))
                ->where('open_end_time', $end->format('H:i:s'))
                ->lockForUpdate()
                ->exists();

            if ($duplicate) {
                throw ValidationException::withMessages([
                    'open_date' => 'Anda sudah punya kunjungan Gym di jam yang sama.',
                ]);
            }

            return MemberScheduleBooking::create([
                'user_id' => $user->id,
                'booking_kind' => MemberScheduleBooking::KIND_OPEN_GYM,
                'class_schedule_session_id' => null,
                'open_date' => $day->toDateString(),
                'open_start_time' => $start->format('H:i:s'),
                'open_end_time' => $end->format('H:i:s'),
                'status' => MemberScheduleBooking::STATUS_BOOKED,
                'uses_pt_quota' => false,
                'booked_at' => now(),
            ]);
        });

        if ($package instanceof MemberPackage) {
            app(PackageExpiryService::class)->markVisitPackageUsed($package, $end->copy());
        }

        return $booking;
    }

    public function isWithinGymOperatingHours(Carbon $day, Carbon $start, Carbon $end): bool
    {
        $open = (string) config('schedule.gym_hours.open', '08:00');
        $close = (string) config('schedule.gym_hours.close', '16:00');
        $windowStart = $this->combineDateAndTime($day, $open);
        $windowEnd = $this->combineDateAndTime($day, $close);

        return $start->gte($windowStart) && $end->lte($windowEnd);
    }

    public function openGymCapacityRemaining(Carbon $day, Carbon $start, Carbon $end): int
    {
        $limit = (int) config('schedule.gym_hours.daily_capacity', 15);
        $overlapping = $this->overlappingOpenGymCount($day, $start, $end);

        return max(0, $limit - $overlapping);
    }

    public function overlappingOpenGymCount(Carbon $day, Carbon $start, Carbon $end, ?int $excludeBookingId = null): int
    {
        $query = MemberScheduleBooking::query()
            ->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->whereDate('open_date', $day->toDateString());

        if ($excludeBookingId) {
            $query->whereKeyNot($excludeBookingId);
        }

        return $query->get()->filter(function (MemberScheduleBooking $booking) use ($start, $end) {
            $existingStart = $booking->openStartsAt();
            $existingEnd = $booking->openEndsAt();

            if (! $existingStart || ! $existingEnd) {
                return false;
            }

            return $start->lt($existingEnd) && $end->gt($existingStart);
        })->count();
    }

    private function assertOpenGymCapacity(Carbon $day, Carbon $start, Carbon $end): void
    {
        $limit = (int) config('schedule.gym_hours.daily_capacity', 15);

        if ($this->overlappingOpenGymCount($day, $start, $end) >= $limit) {
            throw ValidationException::withMessages([
                'open_start_time' => 'Kuota kunjungan Gym pada jam tersebut sudah penuh. Silakan pilih jam lain.',
            ]);
        }
    }

    private function combineDateAndTime(Carbon $day, string $time): Carbon
    {
        $normalized = strlen($time) === 5 ? $time.':00' : substr($time, 0, 8);

        return Carbon::parse($day->format('Y-m-d').' '.$normalized);
    }

    private function isOpenDateWithinBookingWindow(Carbon $day): bool
    {
        $date = $day->copy()->startOfDay();
        $from = $this->bookableFromDate();

        if ($date->lt($from)) {
            return false;
        }

        $until = $this->bookableUntilDate();

        return $until === null || $date->lte($until);
    }

    public function cancel(User $user, MemberScheduleBooking $booking): void
    {
        $check = $this->cancelAvailability($user, $booking);

        if (! $check['allowed']) {
            throw ValidationException::withMessages([
                'booking' => $check['reason'],
            ]);
        }

        $booking->update([
            'status' => MemberScheduleBooking::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $booking->loadMissing(['session.trainer.user', 'session.schedule', 'user']);
        $this->notifySessionCancelled($booking, byMember: true);

        $type = $booking->isOpenGym()
            ? 'gym'
            : ($booking->session?->schedule?->type ?? 'gym');

        $package = app(PackageChangeService::class)->activePackageForType($user, $type);

        if ($package) {
            app(PackageExpiryService::class)->clearVisitPackageEndsAtIfUnused($package);
        }
    }

    /**
     * @return array{allowed: bool, reason: ?string, deadline: ?\Illuminate\Support\Carbon}
     */
    public function cancelAvailability(User $user, MemberScheduleBooking $booking): array
    {
        if ($booking->user_id !== $user->id) {
            return [
                'allowed' => false,
                'reason' => 'Booking tidak ditemukan.',
                'deadline' => null,
            ];
        }

        if ($booking->status !== MemberScheduleBooking::STATUS_BOOKED) {
            return [
                'allowed' => false,
                'reason' => 'Booking ini sudah tidak aktif.',
                'deadline' => null,
            ];
        }

        if ($this->hasUsedCancelOpportunity($user)) {
            return [
                'allowed' => false,
                'reason' => 'Kesempatan membatalkan jadwal hanya 1 kali dan sudah digunakan.',
                'deadline' => null,
            ];
        }

        if ($booking->isOpenGym()) {
            $startsAt = $booking->openStartsAt();

            if (! $startsAt) {
                return [
                    'allowed' => false,
                    'reason' => 'Data kunjungan Gym tidak lengkap.',
                    'deadline' => null,
                ];
            }

            $deadline = $startsAt->copy()->subMinutes(self::CANCEL_DEADLINE_MINUTES);

            if (now()->greaterThan($deadline)) {
                return [
                    'allowed' => false,
                    'reason' => 'Pembatalan hanya bisa dilakukan minimal '.self::CANCEL_DEADLINE_MINUTES.' menit sebelum kunjungan dimulai (paling lambat '.$deadline->format('d M Y H:i').').',
                    'deadline' => $deadline,
                ];
            }

            return [
                'allowed' => true,
                'reason' => null,
                'deadline' => $deadline,
            ];
        }

        $booking->loadMissing('session');
        $session = $booking->session;

        if (! $session) {
            return [
                'allowed' => false,
                'reason' => 'Sesi jadwal tidak ditemukan.',
                'deadline' => null,
            ];
        }

        $startsAt = $this->sessionStartsAt($session);
        $deadline = $startsAt->copy()->subMinutes(self::CANCEL_DEADLINE_MINUTES);

        if (now()->greaterThan($deadline)) {
            return [
                'allowed' => false,
                'reason' => 'Pembatalan hanya bisa dilakukan minimal '.self::CANCEL_DEADLINE_MINUTES.' menit sebelum latihan dimulai (paling lambat '.$deadline->format('d M Y H:i').').',
                'deadline' => $deadline,
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
            'deadline' => $deadline,
        ];
    }

    /**
     * @return array{allowed: bool, reason: ?string}
     */
    public function excuseAvailability(User $user, MemberScheduleBooking $booking): array
    {
        if ($booking->user_id !== $user->id) {
            return [
                'allowed' => false,
                'reason' => 'Booking tidak ditemukan.',
            ];
        }

        if ($booking->status !== MemberScheduleBooking::STATUS_BOOKED) {
            return [
                'allowed' => false,
                'reason' => 'Booking ini sudah tidak aktif.',
            ];
        }

        if (! $booking->uses_pt_quota) {
            return [
                'allowed' => false,
                'reason' => 'Izin tidak hadir hanya untuk pertemuan yang memakai jatah PT.',
            ];
        }

        $booking->loadMissing('session');
        $session = $booking->session;

        if (! $session) {
            return [
                'allowed' => false,
                'reason' => 'Sesi jadwal tidak ditemukan.',
            ];
        }

        if (! $session->session_date->isToday()) {
            return [
                'allowed' => false,
                'reason' => 'Izin tidak hadir hanya bisa diajukan pada hari H (hari latihan).',
            ];
        }

        if ($booking->isFinished()) {
            return [
                'allowed' => false,
                'reason' => 'Latihan sudah selesai, izin tidak dapat diajukan.',
            ];
        }

        return [
            'allowed' => true,
            'reason' => null,
        ];
    }

    public function submitExcuse(
        User $user,
        MemberScheduleBooking $booking,
        string $reason,
        UploadedFile|string|null $proof = null,
    ): MemberScheduleBooking {
        $check = $this->excuseAvailability($user, $booking);

        if (! $check['allowed']) {
            throw ValidationException::withMessages([
                'excuse' => $check['reason'],
            ]);
        }

        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages([
                'excuse_reason' => 'Isi alasan tidak hadir.',
            ]);
        }

        if (mb_strlen($reason) > 1000) {
            throw ValidationException::withMessages([
                'excuse_reason' => 'Alasan maksimal 1000 karakter.',
            ]);
        }

        $proofPath = $this->storeExcuseProof($proof);

        $booking->update([
            'status' => MemberScheduleBooking::STATUS_EXCUSED,
            'excuse_reason' => $reason,
            'excuse_status' => MemberScheduleBooking::EXCUSE_PENDING,
            'excuse_proof_path' => $proofPath,
            'excused_at' => now(),
            'excuse_reviewed_by' => null,
            'excuse_reviewed_at' => null,
            'excuse_admin_note' => null,
        ]);

        $booking = $booking->fresh(['session.trainer.user', 'user']);

        $sessionLabel = $booking->session
            ? $booking->session->class_name.' · '.$booking->session->session_date->translatedFormat('d M Y')
            : 'sesi latihan';

        app(RealtimeNotifier::class)->notifyAdmins(
            'Izin tidak hadir diajukan',
            ($booking->user?->name ?? 'Member').' mengajukan izin untuk '.$sessionLabel.'.',
            'warning'
        );

        $trainerUser = $booking->session?->trainer?->user;
        if ($trainerUser) {
            app(RealtimeNotifier::class)->notifyUser(
                $trainerUser,
                'Member izin tidak hadir',
                ($booking->user?->name ?? 'Member').' izin di sesi Anda: '.$sessionLabel.'.',
                'warning'
            );
        }

        return $booking;
    }

    public function approveExcuse(User $admin, MemberScheduleBooking $booking, ?string $adminNote = null): MemberScheduleBooking
    {
        if (! $booking->isExcusePending()) {
            throw ValidationException::withMessages([
                'excuse' => 'Izin ini sudah diproses atau tidak menunggu konfirmasi.',
            ]);
        }

        $booking->update([
            'excuse_status' => MemberScheduleBooking::EXCUSE_APPROVED,
            'excuse_reviewed_by' => $admin->id,
            'excuse_reviewed_at' => now(),
            'excuse_admin_note' => $adminNote,
        ]);

        $booking = $booking->fresh(['session', 'user']);

        app(RealtimeNotifier::class)->notifyUser(
            $booking->user,
            'Izin disetujui',
            'Izin tidak hadir Anda disetujui. Jatah pertemuan PT tidak dikurangi.',
            'success'
        );

        return $booking;
    }

    public function rejectExcuse(User $admin, MemberScheduleBooking $booking, ?string $adminNote = null): MemberScheduleBooking
    {
        if (! $booking->isExcusePending()) {
            throw ValidationException::withMessages([
                'excuse' => 'Izin ini sudah diproses atau tidak menunggu konfirmasi.',
            ]);
        }

        $booking->update([
            'excuse_status' => MemberScheduleBooking::EXCUSE_REJECTED,
            'excuse_reviewed_by' => $admin->id,
            'excuse_reviewed_at' => now(),
            'excuse_admin_note' => $adminNote,
        ]);

        $booking = $booking->fresh(['session', 'user']);

        app(RealtimeNotifier::class)->notifyUser(
            $booking->user,
            'Izin ditolak',
            'Izin tidak hadir Anda ditolak. Jatah pertemuan PT tetap terhitung terpakai.',
            'danger'
        );

        return $booking;
    }

    private function storeExcuseProof(UploadedFile|string|null $proof): ?string
    {
        if ($proof === null || $proof === '') {
            return null;
        }

        $filename = 'excuse-'.now()->format('YmdHis').'-'.uniqid();

        if ($proof instanceof UploadedFile) {
            $extension = $proof->getClientOriginalExtension() ?: 'jpg';
            $path = 'excuse-proofs/'.$filename.'.'.$extension;
            Storage::disk('public')->put($path, file_get_contents($proof->getRealPath()));

            return $path;
        }

        $tempPath = ltrim($proof, '/');

        if (Storage::disk('public')->exists($tempPath)) {
            return $tempPath;
        }

        if (! Storage::disk('local')->exists($tempPath)) {
            throw ValidationException::withMessages([
                'excuse_proof' => 'Bukti gambar tidak ditemukan. Unggah ulang.',
            ]);
        }

        $extension = pathinfo($tempPath, PATHINFO_EXTENSION) ?: 'jpg';
        $path = 'excuse-proofs/'.$filename.'.'.$extension;
        Storage::disk('public')->put($path, Storage::disk('local')->get($tempPath));
        Storage::disk('local')->delete($tempPath);

        return $path;
    }

    public function hasUsedCancelOpportunity(User $user): bool
    {
        return MemberScheduleBooking::query()
            ->where('user_id', $user->id)
            ->where('status', MemberScheduleBooking::STATUS_CANCELLED)
            ->exists();
    }

    public function sessionStartsAt(ClassScheduleSession $session): Carbon
    {
        $time = substr((string) $session->start_time, 0, 8);

        return Carbon::parse($session->session_date->format('Y-m-d').' '.$time);
    }

    public function activeBookingCount(User $user, MembershipRegistration|MemberPackage $package): int
    {
        $query = MemberScheduleBooking::query()
            ->where('user_id', $user->id)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where(function ($q) use ($package) {
                $q->where(function ($sessionBookings) use ($package) {
                    $sessionBookings->where(function ($kind) {
                        $kind->where('booking_kind', MemberScheduleBooking::KIND_SESSION)
                            ->orWhereNull('booking_kind');
                    })->whereHas('session.schedule', fn ($s) => $s->where('type', $package->type));
                });

                if ($package->type === 'gym') {
                    $q->orWhere('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM);
                }
            });

        if (MembershipPackage::bookingLimitPeriod($package->package_slug) === 'month'
            && MembershipPackage::bookingLimit($package->type, $package->package_slug) !== null) {
            $query->whereMonth('booked_at', now()->month)
                ->whereYear('booked_at', now()->year);
        }

        return $query->count();
    }

    public function activePtMeetingCount(User $user, MembershipRegistration|MemberPackage $package): int
    {
        if (! MembershipPackage::hasPtMeetingQuota($package->package_slug)) {
            return 0;
        }

        return MemberScheduleBooking::query()
            ->where('user_id', $user->id)
            ->where('uses_pt_quota', true)
            ->whereMonth('booked_at', now()->month)
            ->whereYear('booked_at', now()->year)
            ->where(function ($query): void {
                $query->where('status', MemberScheduleBooking::STATUS_BOOKED)
                    ->orWhere('status', MemberScheduleBooking::STATUS_NO_SHOW)
                    ->orWhere(function ($excused): void {
                        $excused->where('status', MemberScheduleBooking::STATUS_EXCUSED)
                            ->whereIn('excuse_status', [
                                MemberScheduleBooking::EXCUSE_PENDING,
                                MemberScheduleBooking::EXCUSE_REJECTED,
                            ]);
                    });
            })
            ->count();
    }

    public function remainingBookings(User $user, MembershipRegistration|MemberPackage $package): ?int
    {
        $limit = MembershipPackage::bookingLimit($package->type, $package->package_slug);

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - $this->activeBookingCount($user, $package));
    }

    public function remainingPtMeetings(User $user, MembershipRegistration|MemberPackage $package): ?int
    {
        $limit = MembershipPackage::ptMeetingLimit($package->package_slug);

        if ($limit === null) {
            return null;
        }

        return max(0, $limit - $this->activePtMeetingCount($user, $package));
    }

    public function canBookMore(User $user, MembershipRegistration|MemberPackage $package): bool
    {
        $remaining = $this->remainingBookings($user, $package);

        return $remaining === null || $remaining > 0;
    }

    public function canUsePtMeeting(User $user, MembershipRegistration|MemberPackage $package): bool
    {
        $remaining = $this->remainingPtMeetings($user, $package);

        return $remaining === null || $remaining > 0;
    }

    public function isWithinBookingWindow(ClassScheduleSession $session): bool
    {
        $date = $session->session_date->copy()->startOfDay();
        $today = now()->startOfDay();

        // Hari kemarin dan sebelumnya tidak bisa dipilih.
        if ($date->lt($today)) {
            return false;
        }

        if (self::MAX_BOOK_AHEAD_DAYS !== null) {
            $latest = $today->copy()->addDays((int) self::MAX_BOOK_AHEAD_DAYS);
            if ($date->gt($latest)) {
                return false;
            }
        }

        // Hari ini: setelah jam tutup operasional (16:00) → tidak bisa booking hari ini.
        if ($date->equalTo($today)) {
            if ($this->isTodayOperationalClosed()) {
                return false;
            }

            // Atau sesi sudah lewat jam selesainya.
            if ($session->hasEnded()) {
                return false;
            }
        }

        return true;
    }

    /**
     * Apakah jam operasional hari ini sudah tutup (melewati batas 16:00).
     */
    public function isTodayOperationalClosed(?Carbon $at = null): bool
    {
        $at ??= now();
        $close = $this->operationalCloseToday($at);

        return $at->greaterThanOrEqualTo($close);
    }

    public function operationalCloseToday(?Carbon $at = null): Carbon
    {
        $at ??= now();
        $close = (string) config('schedule.gym_hours.close', '16:00');

        return $at->copy()->startOfDay()->setTimeFromTimeString(substr($close, 0, 5));
    }

    public function bookingWindowClosedReason(ClassScheduleSession $session): ?string
    {
        $date = $session->session_date->copy()->startOfDay();
        $today = now()->startOfDay();

        if ($date->lt($today)) {
            return 'Tidak dapat memilih jadwal yang sudah lewat.';
        }

        if (self::MAX_BOOK_AHEAD_DAYS !== null) {
            $latest = $today->copy()->addDays((int) self::MAX_BOOK_AHEAD_DAYS);
            if ($date->gt($latest)) {
                return 'Jadwal di luar jendela pemesanan.';
            }
        }

        if ($date->equalTo($today) && $this->isTodayOperationalClosed()) {
            $close = substr((string) config('schedule.gym_hours.close', '16:00'), 0, 5);

            return "Jam operasional hari ini sudah tutup (batas {$close}). Silakan pilih jadwal berikutnya.";
        }

        if ($date->equalTo($today) && $session->hasEnded()) {
            return 'Sesi hari ini sudah selesai. Silakan pilih jadwal berikutnya.';
        }

        return null;
    }

    public function bookableFromDate(): Carbon
    {
        // Setelah jam tutup, booking hari ini ditutup → mulai dari besok.
        if ($this->isTodayOperationalClosed()) {
            return now()->startOfDay()->addDay();
        }

        return now()->startOfDay();
    }

    /**
     * Batas akhir jendela booking (null = tanpa batas atas).
     */
    public function bookableUntilDate(): ?Carbon
    {
        if (self::MAX_BOOK_AHEAD_DAYS === null) {
            return null;
        }

        return now()->startOfDay()->addDays((int) self::MAX_BOOK_AHEAD_DAYS);
    }

    private function assertWithinBookingLimit(User $user, MembershipRegistration|MemberPackage $package): void
    {
        if ($this->canBookMore($user, $package)) {
            return;
        }

        $limit = MembershipPackage::bookingLimit($package->type, $package->package_slug);
        $canStillCancel = ! $this->hasUsedCancelOpportunity($user);

        $message = match ($limit) {
            1 => $canStillCancel
                ? 'Paket Per Visit hanya boleh 1 jadwal. Batalkan (1× kesempatan, min. 15 menit sebelum mulai) jika ingin mengganti.'
                : 'Paket Per Visit hanya boleh 1 jadwal dan kesempatan batalkan sudah digunakan.',
            default => 'Kuota pemilihan jadwal Anda sudah habis.',
        };

        throw ValidationException::withMessages([
            'session' => $message,
        ]);
    }

    private function assertWithinPtMeetingLimit(User $user, MembershipRegistration|MemberPackage $package): void
    {
        if ($this->canUsePtMeeting($user, $package)) {
            return;
        }

        $limit = MembershipPackage::ptMeetingLimit($package->package_slug);

        throw ValidationException::withMessages([
            'use_pt_quota' => "Kuota {$limit} pertemuan PT bulan ini sudah habis. Anda tetap bisa memilih jadwal tanpa memakai jatah PT.",
        ]);
    }

    public function cancelByAdmin(MemberScheduleBooking $booking): MemberScheduleBooking
    {
        $booking->update([
            'status' => MemberScheduleBooking::STATUS_CANCELLED,
            'cancelled_at' => now(),
        ]);

        $booking->loadMissing(['session.trainer.user', 'user']);
        $this->notifySessionCancelled($booking, byMember: false);

        return $booking->fresh();
    }

    private function notifySessionBooked(MemberScheduleBooking $booking): void
    {
        $booking->loadMissing(['session.trainer.user', 'session.secondaryTrainer.user', 'selectedTrainer.user', 'user']);
        $session = $booking->session;

        $trainerUser = $booking->selectedTrainer?->user
            ?? $session?->trainer?->user;

        if (! $session || ! $trainerUser) {
            return;
        }

        $when = $session->session_date->translatedFormat('d M Y').' · '.$session->time_range;
        $quota = $booking->uses_pt_quota ? ' (jatah PT)' : '';

        app(RealtimeNotifier::class)->notifyUser(
            $trainerUser,
            'Member memilih sesi Anda',
            ($booking->user?->name ?? 'Member').' memilih '.$session->class_name.' — '.$when.$quota.'.',
            'info'
        );
    }

    private function notifySessionCancelled(MemberScheduleBooking $booking, bool $byMember): void
    {
        $booking->loadMissing(['session.trainer.user', 'selectedTrainer.user', 'user']);
        $session = $booking->session;
        $notifier = app(RealtimeNotifier::class);

        if ($byMember) {
            $trainerUser = $booking->selectedTrainer?->user
                ?? $session?->trainer?->user;
            if ($session && $trainerUser) {
                $when = $session->session_date->translatedFormat('d M Y').' · '.$session->time_range;
                $notifier->notifyUser(
                    $trainerUser,
                    'Member membatalkan sesi',
                    ($booking->user?->name ?? 'Member').' membatalkan '.$session->class_name.' — '.$when.'.',
                    'warning'
                );
            }

            return;
        }

        // Dibatalkan admin → beri tahu member (+ PT jika ada).
        $detail = $session
            ? $session->class_name.' · '.$session->session_date->translatedFormat('d M Y')
            : 'jadwal latihan';

        $notifier->notifyUser(
            $booking->user,
            'Jadwal dibatalkan admin',
            'Booking Anda untuk '.$detail.' telah dibatalkan oleh admin.',
            'warning'
        );

        $trainerUser = $booking->selectedTrainer?->user
            ?? $session?->trainer?->user;
        if ($trainerUser) {
            $notifier->notifyUser(
                $trainerUser,
                'Booking dibatalkan admin',
                ($booking->user?->name ?? 'Member').' — '.$detail.' dibatalkan admin.',
                'warning'
            );
        }
    }
}
