<?php

namespace App\Services;

use App\Models\MemberScheduleBooking;
use App\Models\MembershipRegistration;
use App\Support\WhatsApp;
use Illuminate\Support\Collection;

class MemberWhatsAppService
{
    /** Paket per bulan yang perlu diingatkan jika belum pilih jadwal. */
    public const MONTHLY_PACKAGE_SLUGS = [
        'gym-monthly',
        'gym-monthly-pt',
        'workout-monthly',
    ];

    public const OVERDUE_DAYS = 7;

    public function memberPhone(MembershipRegistration|MemberScheduleBooking $record): ?string
    {
        if ($record instanceof MembershipRegistration) {
            return $record->phone ?: $record->whatsapp;
        }

        $registration = $record->user?->membershipRegistration;

        return $registration?->phone ?: $registration?->whatsapp;
    }

    public function hasPhone(MembershipRegistration|MemberScheduleBooking $record): bool
    {
        return WhatsApp::digits($this->memberPhone($record)) !== null;
    }

    public function schedulePortalUrl(): string
    {
        return url('/member/browse-schedules');
    }

    public function memberLoginUrl(): string
    {
        return url('/member/login');
    }

    public function paymentVerifiedMessage(MembershipRegistration $registration): string
    {
        $name = trim((string) ($registration->first_name ?: $registration->name)) ?: 'Member';
        $package = $registration->package_name ?: 'paket membership';
        $portal = $this->schedulePortalUrl();

        return <<<TXT
Assalamualaikum {$name},

Alhamdulillah, pembayaran membership IBF Muslimah Anda sudah *terverifikasi*.
Paket: {$package}

Silakan login ke panel member lalu pilih jadwal latihan Anda di sini:
{$portal}

Jika ada pertanyaan, balas pesan ini saja ya.
Barakallahu fiikum.
- Tim IBF Muslimah
TXT;
    }

    public function paymentVerifiedUrl(MembershipRegistration $registration): ?string
    {
        return WhatsApp::chatUrl(
            $this->memberPhone($registration),
            $this->paymentVerifiedMessage($registration)
        );
    }

    public function trainingReminderMessage(MemberScheduleBooking $booking): string
    {
        $booking->loadMissing(['user.membershipRegistration', 'session.trainer', 'selectedTrainer']);

        $name = trim((string) (
            $booking->user?->membershipRegistration?->first_name
            ?: $booking->user?->name
        )) ?: 'Member';

        if ($booking->isOpenGym()) {
            $when = $booking->open_date?->translatedFormat('l, d M Y') ?? 'besok';
            $time = $booking->open_time_range;
            $class = 'Kunjungan Gym';
        } else {
            $session = $booking->session;
            $when = $session?->session_date?->translatedFormat('l, d M Y') ?? 'besok';
            $time = $session?->time_range ?? '—';
            $class = $session?->class_name ?? 'Latihan';
        }

        $pt = $booking->selectedTrainer?->name
            ?? $booking->session?->trainer?->name;
        $ptLine = $pt ? "\nPT: {$pt}" : '';
        $quotaLine = $booking->uses_pt_quota ? "\n(Memakai jatah pertemuan PT)" : '';

        return <<<TXT
Assalamualaikum {$name},

Pengingat dari IBF Muslimah.
Besok Anda ada jadwal latihan:

{$class}
{$when}
Jam: {$time}{$ptLine}{$quotaLine}

Mohon datang tepat waktu ya.
Jika berhalangan, segera hubungi admin / ajukan izin sesuai ketentuan.

Semangat latihan!
- Tim IBF Muslimah
TXT;
    }

    public function trainingReminderUrl(MemberScheduleBooking $booking): ?string
    {
        return WhatsApp::chatUrl(
            $this->memberPhone($booking),
            $this->trainingReminderMessage($booking)
        );
    }

    public function chooseScheduleReminderMessage(MembershipRegistration $registration): string
    {
        $name = trim((string) ($registration->first_name ?: $registration->name)) ?: 'Member';
        $package = $registration->package_name ?: 'paket per bulan';
        $portal = $this->schedulePortalUrl();
        $days = self::OVERDUE_DAYS;

        return <<<TXT
Assalamualaikum {$name},

Ini pengingat dari IBF Muslimah.
Pembayaran paket *{$package}* Anda sudah terverifikasi lebih dari {$days} hari, namun kami belum melihat jadwal latihan yang dipilih.

Yuk pilih jadwal latihan Anda di panel member:
{$portal}

Kami tunggu kehadiran Anda. Jika butuh bantuan, balas pesan ini saja.
Barakallahu fiikum.
- Tim IBF Muslimah
TXT;
    }

    public function chooseScheduleReminderUrl(MembershipRegistration $registration): ?string
    {
        return WhatsApp::chatUrl(
            $this->memberPhone($registration),
            $this->chooseScheduleReminderMessage($registration)
        );
    }

    /**
     * Booking aktif untuk latihan besok (H-1).
     *
     * @return Collection<int, MemberScheduleBooking>
     */
    public function tomorrowTrainingBookings(): Collection
    {
        $tomorrow = now()->addDay()->toDateString();

        return MemberScheduleBooking::query()
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->with(['user.membershipRegistration', 'session.trainer', 'session.schedule'])
            ->where(function ($query) use ($tomorrow): void {
                $query->where(function ($sessionQ) use ($tomorrow): void {
                    $sessionQ->where(function ($kind): void {
                        $kind->where('booking_kind', MemberScheduleBooking::KIND_SESSION)
                            ->orWhereNull('booking_kind');
                    })->whereHas('session', fn ($s) => $s->whereDate('session_date', $tomorrow));
                })->orWhere(function ($openQ) use ($tomorrow): void {
                    $openQ->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
                        ->whereDate('open_date', $tomorrow);
                });
            })
            ->orderBy('class_schedule_session_id')
            ->get()
            ->sortBy(function (MemberScheduleBooking $booking) {
                if ($booking->isOpenGym()) {
                    return ($booking->open_date?->format('Y-m-d') ?? '').' '.($booking->open_start_time ?? '');
                }

                return ($booking->session?->session_date?->format('Y-m-d') ?? '').' '.($booking->session?->start_time ?? '');
            })
            ->values();
    }

    /**
     * Member paket per bulan / per bulan + PT, verified ≥7 hari, belum pernah pilih jadwal.
     *
     * @return Collection<int, MembershipRegistration>
     */
    public function overdueMonthlyWithoutSchedule(): Collection
    {
        $deadline = now()->subDays(self::OVERDUE_DAYS);

        return MembershipRegistration::query()
            ->where('payment_status', MembershipRegistration::PAYMENT_VERIFIED)
            ->whereNotNull('payment_verified_at')
            ->where('payment_verified_at', '<=', $deadline)
            ->where(function ($query): void {
                $query->whereIn('package_slug', self::MONTHLY_PACKAGE_SLUGS)
                    ->orWhereHas('activeMemberPackages', fn ($packages) => $packages
                        ->whereIn('package_slug', self::MONTHLY_PACKAGE_SLUGS));
            })
            ->whereNotNull('user_id')
            ->whereDoesntHave('user.scheduleBookings', function ($bookings): void {
                $bookings->whereIn('status', [
                    MemberScheduleBooking::STATUS_BOOKED,
                    MemberScheduleBooking::STATUS_EXCUSED,
                    MemberScheduleBooking::STATUS_NO_SHOW,
                ]);
            })
            ->with(['user', 'activeMemberPackages'])
            ->orderBy('payment_verified_at')
            ->get();
    }

    public function navigationBadgeCount(): int
    {
        return $this->tomorrowTrainingBookings()->count()
            + $this->overdueMonthlyWithoutSchedule()->count();
    }
}
