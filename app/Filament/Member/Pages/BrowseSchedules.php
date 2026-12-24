<?php

namespace App\Filament\Member\Pages;

use App\Filament\Concerns\RefreshesOnRealtimeEvent;
use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Models\MemberPackage;
use App\Models\MemberScheduleBooking;
use App\Services\PackageChangeService;
use App\Services\ScheduleBookingService;
use App\Support\MembershipPackage;
use App\Support\PhpUploadLimit;
use Filament\Actions\Action;
use Filament\Forms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class BrowseSchedules extends Page
{
    use RefreshesOnRealtimeEvent;
    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static string $view = 'filament.member.pages.browse-schedules';

    protected static ?string $navigationLabel = 'Pilih Jadwal Latihan';

    protected static ?string $title = 'Pilih Jadwal Latihan';

    protected static ?string $navigationGroup = 'Latihan Saya';

    protected static ?int $navigationSort = 1;

    /** Refresh data jadwal otomatis. */
    protected static ?string $pollingInterval = '5s';

    public static function shouldRegisterNavigation(): bool
    {
        return (bool) auth()->user()?->hasVerifiedMembership();
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    public function getSubheading(): ?string
    {
        return 'Menampilkan semua jadwal tersedia dari hari ini ke depan.';
    }

    public function getRegistration()
    {
        return auth()->user()?->membershipRegistration;
    }

    /**
     * @return \Illuminate\Support\Collection<int, MemberPackage>
     */
    public function getActivePackagesProperty()
    {
        $user = auth()->user();

        if (! $user) {
            return collect();
        }

        $service = app(PackageChangeService::class);

        if ($user->membershipRegistration) {
            $service->ensureInitialPackage($user->membershipRegistration);
        }

        return $service->activePackagesFor($user);
    }

    /**
     * Jadwal terpublikasi dari hari ini ke depan (hari yang sudah lewat disembunyikan).
     *
     * @return \Illuminate\Support\Collection<int, ClassSchedule>
     */
    public function getSchedulesProperty(): Collection
    {
        $packages = $this->activePackages;

        if ($packages->isEmpty()) {
            return collect();
        }

        $types = $packages->pluck('type')->unique()->values()->all();
        $booking = app(ScheduleBookingService::class);
        $from = now()->startOfDay()->toDateString();
        $until = $booking->bookableUntilDate()?->toDateString();

        return ClassSchedule::query()
            ->where('is_published', true)
            ->whereIn('type', $types)
            ->whereDate('week_end_date', '>=', $from)
            ->with([
                'sessions' => function ($q) use ($from, $until) {
                    $q->with(['trainer', 'secondaryTrainer', 'schedule'])
                        ->withCount([
                            'activeBookings as active_bookings_count',
                        ])
                        ->whereDate('session_date', '>=', $from);

                    if ($until !== null) {
                        $q->whereDate('session_date', '<=', $until);
                    }

                    $q->orderBy('session_date')->orderBy('start_time');
                },
            ])
            ->orderBy('type')
            ->orderBy('week_start_date')
            ->get()
            ->filter(fn (ClassSchedule $schedule) => $schedule->sessions->isNotEmpty())
            ->each(function (ClassSchedule $schedule): void {
                if ($schedule->relationLoaded('sessions')) {
                    $schedule->setRelation(
                        'sessions',
                        $schedule->sessions->sortBy([
                            ['session_date', 'asc'],
                            ['start_time', 'asc'],
                        ])->values()
                    );
                }
            })
            ->values();
    }

    public function canBookSession(ClassScheduleSession $session): bool
    {
        return app(ScheduleBookingService::class)->isWithinBookingWindow($session);
    }

    public function isTodayOperationalClosed(): bool
    {
        return app(ScheduleBookingService::class)->isTodayOperationalClosed();
    }

    public function bookingClosedLabel(ClassScheduleSession $session): string
    {
        return app(ScheduleBookingService::class)->bookingWindowClosedReason($session)
            ?? 'Tidak dapat dipilih';
    }

    public function getMyBookingsProperty(): Collection
    {
        return MemberScheduleBooking::query()
            ->where('user_id', auth()->id())
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->with(['session.trainer', 'session.secondaryTrainer', 'session.schedule', 'feedback.trainer', 'selectedTrainer'])
            ->where(function ($q) {
                $q->where(function ($sessionQ) {
                    $sessionQ->where(function ($kind) {
                        $kind->where('booking_kind', MemberScheduleBooking::KIND_SESSION)
                            ->orWhereNull('booking_kind');
                    })->whereHas('session', fn ($s) => $s->whereDate('session_date', '>=', now()->subDays(2)->toDateString()));
                })->orWhere(function ($openQ) {
                    $openQ->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
                        ->whereDate('open_date', '>=', now()->subDays(2)->toDateString());
                });
            })
            ->get()
            ->filter(fn (MemberScheduleBooking $booking) => ! $booking->isFinished())
            ->sortBy([
                fn (MemberScheduleBooking $booking) => $booking->isOpenGym()
                    ? ($booking->open_date?->timestamp ?? 0)
                    : (optional($booking->session)->session_date?->timestamp ?? 0),
                fn (MemberScheduleBooking $booking) => $booking->isOpenGym()
                    ? (string) ($booking->open_start_time ?? '')
                    : (string) (optional($booking->session)->start_time ?? ''),
            ])
            ->values();
    }

    public function getMyBookingsBySessionProperty(): Collection
    {
        return MemberScheduleBooking::query()
            ->where('user_id', auth()->id())
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->with('session')
            ->get()
            ->keyBy('class_schedule_session_id');
    }

    public function bookingForSession(int $sessionId): ?MemberScheduleBooking
    {
        return $this->myBookingsBySession->get($sessionId);
    }

    public function isBooked(int $sessionId): bool
    {
        return $this->myBookingsBySession->has($sessionId);
    }

    public function getBookingQuotaProperty(): array
    {
        $packages = $this->activePackages;
        $user = auth()->user();

        if ($packages->isEmpty() || ! $user) {
            return [
                'label' => null,
                'limit' => null,
                'used' => 0,
                'remaining' => null,
                'can_book' => false,
                'cancel_used' => false,
                'has_pt_quota' => false,
                'pt_limit' => null,
                'pt_used' => 0,
                'pt_remaining' => null,
                'can_use_pt' => false,
                'packages' => [],
            ];
        }

        $service = app(ScheduleBookingService::class);
        $ptPackage = $packages->first(
            fn (MemberPackage $pkg) => MembershipPackage::hasPtMeetingQuota($pkg->package_slug)
        );
        $ptLimit = $ptPackage
            ? MembershipPackage::ptMeetingLimit($ptPackage->package_slug)
            : null;

        $labels = $packages->map(
            fn (MemberPackage $pkg) => MembershipPackage::bookingLimitLabel($pkg->type, $pkg->package_slug)
        )->filter()->unique()->values();

        $limitedPackage = $packages->first(
            fn (MemberPackage $pkg) => MembershipPackage::bookingLimit($pkg->type, $pkg->package_slug) !== null
        );
        $quotaPackage = $limitedPackage ?? $packages->first();

        return [
            'label' => $labels->implode(' · ') ?: null,
            'limit' => MembershipPackage::bookingLimit($quotaPackage->type, $quotaPackage->package_slug),
            'used' => $service->activeBookingCount($user, $quotaPackage),
            'remaining' => $service->remainingBookings($user, $quotaPackage),
            'can_book' => $packages->contains(
                fn (MemberPackage $pkg) => $service->canBookMore($user, $pkg)
            ),
            'cancel_used' => $service->hasUsedCancelOpportunity($user),
            'has_pt_quota' => $ptLimit !== null,
            'pt_limit' => $ptLimit,
            'pt_used' => $ptPackage ? $service->activePtMeetingCount($user, $ptPackage) : 0,
            'pt_remaining' => $ptPackage ? $service->remainingPtMeetings($user, $ptPackage) : null,
            'can_use_pt' => $ptPackage ? $service->canUsePtMeeting($user, $ptPackage) : false,
            'packages' => $packages->map(fn (MemberPackage $pkg) => [
                'type' => $pkg->type,
                'type_label' => $pkg->type_label,
                'package_name' => $pkg->package_name,
                'includes_pt' => $pkg->includesPersonalTrainer(),
            ])->all(),
        ];
    }

    public function cancelAvailabilityFor(int $bookingId): array
    {
        $booking = MemberScheduleBooking::query()
            ->where('user_id', auth()->id())
            ->with('session')
            ->find($bookingId);

        if (! $booking) {
            return [
                'allowed' => false,
                'reason' => 'Booking tidak ditemukan.',
                'deadline' => null,
            ];
        }

        return app(ScheduleBookingService::class)->cancelAvailability(auth()->user(), $booking);
    }

    public function excuseAvailabilityFor(int $bookingId): array
    {
        $booking = MemberScheduleBooking::query()
            ->where('user_id', auth()->id())
            ->with('session')
            ->find($bookingId);

        if (! $booking) {
            return [
                'allowed' => false,
                'reason' => 'Booking tidak ditemukan.',
            ];
        }

        return app(ScheduleBookingService::class)->excuseAvailability(auth()->user(), $booking);
    }

    public function bookSessionAction(): Action
    {
        return Action::make('bookSession')
            ->label('Pilih Jadwal')
            ->icon('heroicon-o-check-circle')
            ->color('primary')
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-calendar-days')
            ->modalHeading('Pilih jadwal ini?')
            ->modalDescription(function (array $arguments): string {
                $session = ClassScheduleSession::query()
                    ->with('schedule')
                    ->find($arguments['sessionId'] ?? null);

                if (! $session) {
                    return 'Konfirmasi pemilihan jadwal latihan Anda.';
                }

                if ($session->isFull()) {
                    return 'Kuota jam ini sudah penuh. Silakan pilih jam lain.';
                }

                $base = sprintf(
                    'Anda akan memilih “%s” pada %s, %s · %s. %s.',
                    $session->class_name,
                    $session->day_label,
                    $session->session_date->translatedFormat('d M Y'),
                    $session->time_range,
                    $session->availabilityLabel()
                );

                $packages = $this->activePackages;
                $scheduleType = $session->schedule?->type;
                $typePackage = $scheduleType
                    ? $packages->first(fn (MemberPackage $pkg) => $pkg->type === $scheduleType)
                    : null;
                $hasPtQuota = $typePackage
                    ? MembershipPackage::hasPtMeetingQuota($typePackage->package_slug)
                    : $packages->contains(
                        fn (MemberPackage $pkg) => MembershipPackage::hasPtMeetingQuota($pkg->package_slug)
                    );

                if ($hasPtQuota) {
                    return $base.' Pilih apakah jadwal ini memakai jatah pertemuan PT (maks. 8× / bulan) atau hanya latihan tanpa jatah PT.';
                }

                return $base;
            })
            ->form(function (array $arguments): array {
                $session = ClassScheduleSession::query()
                    ->with(['schedule', 'trainer', 'secondaryTrainer'])
                    ->find($arguments['sessionId'] ?? null);
                $packages = $this->activePackages;
                $scheduleType = $session?->schedule?->type;
                $typePackage = $scheduleType
                    ? $packages->first(fn (MemberPackage $pkg) => $pkg->type === $scheduleType)
                    : null;
                $hasPtQuota = $typePackage
                    ? MembershipPackage::hasPtMeetingQuota($typePackage->package_slug)
                    : false;

                if (! $hasPtQuota) {
                    return [];
                }

                $quota = $this->bookingQuota;
                $ptRemaining = (int) ($quota['pt_remaining'] ?? 0);
                $ptLimit = (int) ($quota['pt_limit'] ?? 8);
                $ptUsed = (int) ($quota['pt_used'] ?? 0);
                $canUsePt = (bool) ($quota['can_use_pt'] ?? false);

                return [
                    Forms\Components\Radio::make('use_pt_quota')
                        ->label('Apakah jadwal ini memakai jatah pertemuan PT?')
                        ->options([
                            'yes' => "Ya — gunakan 1 jatah PT (terpakai {$ptUsed}/{$ptLimit}, sisa {$ptRemaining})",
                            'no' => 'Tidak — hanya latihan, tanpa memakai jatah PT',
                        ])
                        ->descriptions([
                            'yes' => $canUsePt
                                ? 'Pertemuan dengan personal trainer dihitung dari kuota 8× per bulan.'
                                : 'Kuota pertemuan PT bulan ini sudah habis. Pilih opsi “Tidak” untuk tetap berolahraga.',
                            'no' => 'Anda tetap bisa latihan sebulan penuh; jatah PT tidak berkurang.',
                        ])
                        ->required()
                        ->default('no')
                        ->live()
                        ->disableOptionWhen(fn (string $value): bool => $value === 'yes' && ! $canUsePt),
                    Forms\Components\Select::make('selected_trainer_id')
                        ->label('Pilih Personal Trainer')
                        ->options(fn () => $session?->assignedTrainers()->pluck('name', 'id')->all() ?? [])
                        ->required(fn (Forms\Get $get): bool => ($get('use_pt_quota') ?? 'no') === 'yes')
                        ->visible(fn (Forms\Get $get): bool => ($get('use_pt_quota') ?? 'no') === 'yes'
                            && ($session?->assignedTrainers()->count() ?? 0) > 0)
                        ->default(fn () => ($session?->assignedTrainerIds()[0] ?? null))
                        ->helperText(fn (): ?string => ($session?->assignedTrainers()->count() ?? 0) > 1
                            ? 'Ada lebih dari satu PT di jam ini. Pilih PT yang akan mendampingi Anda.'
                            : null)
                        ->native(false),
                ];
            })
            ->modalSubmitActionLabel('Ya, pilih jadwal')
            ->modalCancelActionLabel('Batal')
            ->action(function (array $arguments, array $data): void {
                $sessionId = (int) ($arguments['sessionId'] ?? 0);
                $session = ClassScheduleSession::query()->with(['schedule', 'trainer', 'secondaryTrainer'])->find($sessionId);

                if (! $session) {
                    Notification::make()
                        ->title('Jadwal tidak ditemukan')
                        ->danger()
                        ->send();

                    return;
                }

                if ($session->isFull()) {
                    Notification::make()
                        ->title('Kuota jam ini sudah penuh')
                        ->body('Silakan pilih jam lain yang masih tersedia.')
                        ->danger()
                        ->send();

                    return;
                }

                $usePtQuota = ($data['use_pt_quota'] ?? 'no') === 'yes';
                $selectedTrainerId = filled($data['selected_trainer_id'] ?? null)
                    ? (int) $data['selected_trainer_id']
                    : null;

                $this->bookSession($sessionId, $usePtQuota, $selectedTrainerId);
            });
    }

    public function cancelBookingAction(): Action
    {
        return Action::make('cancelBooking')
            ->label('Batalkan')
            ->icon('heroicon-o-x-mark')
            ->color('danger')
            ->outlined()
            ->requiresConfirmation()
            ->modalIcon('heroicon-o-exclamation-triangle')
            ->modalHeading('Batalkan jadwal?')
            ->modalDescription(function (array $arguments): string {
                $booking = MemberScheduleBooking::query()
                    ->with('session')
                    ->where('user_id', auth()->id())
                    ->find($arguments['bookingId'] ?? null);

                $detail = $booking?->session
                    ? sprintf(
                        '“%s” — %s, %s · %s. ',
                        $booking->session->class_name,
                        $booking->session->day_label,
                        $booking->session->session_date->translatedFormat('d M Y'),
                        $booking->session->time_range
                    )
                    : '';

                return $detail.'Kesempatan batalkan hanya 1 kali. Setelah ini, Anda tidak bisa membatalkan booking lain.';
            })
            ->modalSubmitActionLabel('Ya, batalkan')
            ->modalCancelActionLabel('Tidak')
            ->action(function (array $arguments): void {
                $this->cancelBooking((int) ($arguments['bookingId'] ?? 0));
            });
    }

    public function submitExcuseAction(): Action
    {
        return Action::make('submitExcuse')
            ->label('Ajukan Izin')
            ->icon('heroicon-o-document-text')
            ->color('warning')
            ->outlined()
            ->modalHeading('Izin Tidak Hadir (Jatah PT)')
            ->modalDescription('Untuk pertemuan jatah PT di hari H. Admin mengonfirmasi; jika ditolak, jatah PT tetap berkurang. Bukti gambar opsional.')
            ->modalSubmitActionLabel('Kirim Izin')
            ->modalCancelActionLabel('Batal')
            ->form([
                Forms\Components\Textarea::make('excuse_reason')
                    ->label('Alasan tidak hadir')
                    ->required()
                    ->rows(4)
                    ->maxLength(1000),
                Forms\Components\FileUpload::make('excuse_proof')
                    ->label('Bukti gambar (opsional)')
                    ->image()
                    ->disk('public')
                    ->directory('excuse-proofs')
                    ->visibility('public')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(PhpUploadLimit::maxKilobytes())
                    ->helperText('JPG/PNG/WebP, maks. '.PhpUploadLimit::maxMegabytes().' MB.'),
            ])
            ->action(function (array $data, array $arguments): void {
                $this->submitExcuse(
                    (int) ($arguments['bookingId'] ?? 0),
                    (string) ($data['excuse_reason'] ?? ''),
                    $data['excuse_proof'] ?? null
                );
            });
    }

    public function bookSession(int $sessionId, bool $usePtQuota = false, ?int $selectedTrainerId = null): void
    {
        if ($sessionId <= 0) {
            return;
        }

        $session = ClassScheduleSession::query()->with('schedule')->findOrFail($sessionId);

        try {
            app(ScheduleBookingService::class)->book(auth()->user(), $session, $usePtQuota, $selectedTrainerId);

            $body = $session->class_name.' · '.$session->day_label.' '.$session->session_date->format('d M Y').' · '.$session->time_range;

            if ($usePtQuota) {
                $body .= ' · Memakai jatah pertemuan PT';
            }

            Notification::make()
                ->title('Jadwal berhasil dipilih')
                ->body($body)
                ->success()
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Tidak dapat memilih jadwal')
                ->body(collect($exception->errors())->flatten()->first() ?? 'Terjadi kesalahan.')
                ->danger()
                ->send();
        }
    }

    public function cancelBooking(int $bookingId): void
    {
        if ($bookingId <= 0) {
            return;
        }

        $booking = MemberScheduleBooking::query()
            ->where('user_id', auth()->id())
            ->findOrFail($bookingId);

        try {
            app(ScheduleBookingService::class)->cancel(auth()->user(), $booking);

            Notification::make()
                ->title('Jadwal dibatalkan')
                ->body('Kesempatan batalkan Anda sudah terpakai.')
                ->success()
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Gagal membatalkan')
                ->body(collect($exception->errors())->flatten()->first() ?? 'Terjadi kesalahan.')
                ->danger()
                ->send();
        }
    }

    public function submitExcuse(int $bookingId, string $reason, mixed $proof = null): void
    {
        if ($bookingId <= 0) {
            return;
        }

        $booking = MemberScheduleBooking::query()
            ->where('user_id', auth()->id())
            ->with('session')
            ->findOrFail($bookingId);

        if (is_array($proof)) {
            $proof = $proof[0] ?? null;
        }

        try {
            app(ScheduleBookingService::class)->submitExcuse(
                auth()->user(),
                $booking,
                $reason,
                $proof
            );

            Notification::make()
                ->title('Izin terkirim')
                ->body('Menunggu konfirmasi admin. Jika ditolak, jatah pertemuan PT tetap terhitung.')
                ->success()
                ->send();
        } catch (ValidationException $exception) {
            Notification::make()
                ->title('Gagal mengajukan izin')
                ->body(collect($exception->errors())->flatten()->first() ?? 'Terjadi kesalahan.')
                ->danger()
                ->send();
        }
    }
}
