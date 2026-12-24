<?php

namespace App\Services;

use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class OwnerReportService
{
    public const PAYMENT_PRESETS = [
        'today' => 'Hari ini',
        'this_week' => 'Minggu ini',
        'this_month' => 'Bulan ini',
        'this_year' => 'Tahun ini',
        'last_3_months' => '3 bulan terakhir',
        'last_6_months' => '6 bulan terakhir',
        'last_year' => '1 tahun terakhir',
        'custom' => 'Pilih tanggal sendiri',
    ];

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    public function resolvePaymentPeriod(string $preset, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $now = now();

        [$from, $to] = match ($preset) {
            'today' => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'this_week' => [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()],
            'this_month' => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
            'this_year' => [$now->copy()->startOfYear(), $now->copy()->endOfYear()],
            'last_3_months' => [$now->copy()->subMonths(3)->startOfDay(), $now->copy()->endOfDay()],
            'last_6_months' => [$now->copy()->subMonths(6)->startOfDay(), $now->copy()->endOfDay()],
            'last_year' => [$now->copy()->subYear()->startOfDay(), $now->copy()->endOfDay()],
            'custom' => [
                $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : $now->copy()->startOfMonth(),
                $dateTo ? Carbon::parse($dateTo)->endOfDay() : $now->copy()->endOfDay(),
            ],
            default => [$now->copy()->startOfMonth(), $now->copy()->endOfMonth()],
        };

        if ($from->gt($to)) {
            throw ValidationException::withMessages([
                'date_to' => 'Tanggal akhir harus setelah tanggal mulai.',
            ]);
        }

        if ($from->diffInDays($to) > 366) {
            throw ValidationException::withMessages([
                'date_to' => 'Rentang tanggal maksimal 1 tahun.',
            ]);
        }

        return [$from, $to];
    }

    public function reservations(?string $dateFrom = null, ?string $dateTo = null, ?string $status = null, ?string $paymentStatus = null, ?string $type = null): Collection
    {
        $query = MembershipRegistration::query()->latest();

        if ($dateFrom) {
            $query->whereDate('created_at', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('created_at', '<=', $dateTo);
        }
        if ($status) {
            $query->where('status', $status);
        }
        if ($paymentStatus) {
            $query->where('payment_status', $paymentStatus);
        }
        if ($type) {
            $query->where('type', $type);
        }

        return $query->get();
    }

    public function schedules(?string $dateFrom = null, ?string $dateTo = null, ?string $type = null, ?int $trainerId = null, ?bool $published = null): Collection
    {
        $query = ClassScheduleSession::query()
            ->with(['schedule', 'trainer', 'activeBookings'])
            ->orderByDesc('session_date')
            ->orderBy('start_time');

        if ($dateFrom) {
            $query->whereDate('session_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('session_date', '<=', $dateTo);
        }
        if ($type) {
            $query->whereHas('schedule', fn ($q) => $q->where('type', $type));
        }
        if ($trainerId) {
            $query->where('trainer_id', $trainerId);
        }
        if ($published !== null) {
            $query->whereHas('schedule', fn ($q) => $q->where('is_published', $published));
        }

        return $query->get();
    }

    public function payments(string $preset = 'this_month', ?string $dateFrom = null, ?string $dateTo = null, ?string $paymentStatus = null, ?string $source = null): Collection
    {
        [$from, $to] = $this->resolvePaymentPeriod($preset, $dateFrom, $dateTo);
        $rows = collect();

        if (! $source || $source === 'registration') {
            $registrations = MembershipRegistration::query()
                ->where(function ($q) use ($from, $to) {
                    $q->whereBetween('payment_submitted_at', [$from, $to])
                        ->orWhere(function ($q2) use ($from, $to) {
                            $q2->whereNull('payment_submitted_at')
                                ->whereBetween('created_at', [$from, $to]);
                        });
                })
                ->when($paymentStatus, fn ($q) => $q->where('payment_status', $paymentStatus))
                ->latest('payment_submitted_at')
                ->get()
                ->map(fn (MembershipRegistration $item) => [
                    'source' => 'Pendaftaran',
                    'name' => $item->name,
                    'email' => $item->email,
                    'package' => $item->package_name,
                    'amount' => (int) $item->package_price,
                    'payment_status' => $item->payment_status,
                    'payment_status_label' => $item->payment_status_label,
                    'submitted_at' => $item->payment_submitted_at ?? $item->created_at,
                    'verified_at' => $item->payment_verified_at,
                ]);

            $rows = $rows->concat($registrations);
        }

        if (! $source || $source === 'package_change') {
            $changes = MembershipPackageChange::query()
                ->with('user')
                ->where(function ($q) use ($from, $to) {
                    $q->whereBetween('payment_submitted_at', [$from, $to])
                        ->orWhere(function ($q2) use ($from, $to) {
                            $q2->whereNull('payment_submitted_at')
                                ->whereBetween('created_at', [$from, $to]);
                        });
                })
                ->when($paymentStatus, fn ($q) => $q->where('payment_status', $paymentStatus))
                ->latest('payment_submitted_at')
                ->get()
                ->map(fn (MembershipPackageChange $item) => [
                    'source' => 'Pengajuan Paket',
                    'name' => $item->user?->name ?? '—',
                    'email' => $item->user?->email ?? '—',
                    'package' => $item->to_package_name,
                    'amount' => (int) $item->to_package_price,
                    'payment_status' => $item->payment_status,
                    'payment_status_label' => $item->payment_status_label ?? ($item->payment_status ?? '—'),
                    'submitted_at' => $item->payment_submitted_at ?? $item->created_at,
                    'verified_at' => $item->payment_verified_at,
                ]);

            $rows = $rows->concat($changes);
        }

        return $rows->sortByDesc(fn ($row) => $row['submitted_at'])->values();
    }

    public function scheduleWeeks(?string $dateFrom = null, ?string $dateTo = null): Collection
    {
        $query = ClassSchedule::query()->withCount('sessions')->latest('week_start_date');

        if ($dateFrom) {
            $query->whereDate('week_end_date', '>=', $dateFrom);
        }
        if ($dateTo) {
            $query->whereDate('week_start_date', '<=', $dateTo);
        }

        return $query->get();
    }
}
