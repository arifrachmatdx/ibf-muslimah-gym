<?php

namespace App\Services;

use App\Models\MemberPackage;
use App\Models\MemberScheduleBooking;
use App\Models\User;
use App\Support\MembershipPackage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class PackageExpiryService
{
    /**
     * Nonaktifkan semua paket yang masa aktifnya sudah lewat.
     *
     * @return int jumlah paket yang di-expire
     */
    public function expireDuePackages(?Carbon $at = null): int
    {
        $at ??= now();
        $count = 0;

        MemberPackage::query()
            ->active()
            ->whereNotNull('ends_at')
            ->where('ends_at', '<=', $at)
            ->orderBy('id')
            ->chunkById(100, function (Collection $packages) use (&$count, $at): void {
                foreach ($packages as $package) {
                    $package->markExpired($package->ends_at ?? $at);
                    $count++;
                }
            });

        // Per visit: kuota 1 sudah terpakai & sesi/kunjungan sudah lewat → expire.
        MemberPackage::query()
            ->active()
            ->whereIn('package_slug', ['gym-visit', 'workout-visit'])
            ->orderBy('id')
            ->chunkById(100, function (Collection $packages) use (&$count, $at): void {
                foreach ($packages as $package) {
                    if ($this->expireVisitPackageIfConsumed($package, $at)) {
                        $count++;
                    }
                }
            });

        return $count;
    }

    public function expireDuePackagesFor(User $user, ?Carbon $at = null): int
    {
        $at ??= now();
        $count = 0;

        $packages = MemberPackage::query()
            ->where('user_id', $user->id)
            ->active()
            ->get();

        foreach ($packages as $package) {
            if ($package->isDueForExpiry($at)) {
                $package->markExpired($package->ends_at ?? $at);
                $count++;

                continue;
            }

            if (MembershipPackage::isVisitPackage($package->package_slug)
                && $this->expireVisitPackageIfConsumed($package, $at)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Backfill ends_at untuk paket bulanan lama yang masih aktif tanpa tanggal akhir.
     */
    public function backfillMissingEndsAt(): int
    {
        $count = 0;

        MemberPackage::query()
            ->active()
            ->whereNull('ends_at')
            ->whereIn('package_slug', ['gym-monthly', 'gym-monthly-pt', 'workout-monthly'])
            ->whereNotNull('starts_at')
            ->orderBy('id')
            ->chunkById(100, function (Collection $packages) use (&$count): void {
                foreach ($packages as $package) {
                    $endsAt = MembershipPackage::resolveEndsAt($package->package_slug, $package->starts_at);

                    if (! $endsAt) {
                        continue;
                    }

                    $package->update(['ends_at' => $endsAt]);
                    $count++;
                }
            });

        return $count;
    }

    /**
     * Setelah booking per visit, tandai akhir masa aktif = akhir sesi/kunjungan.
     */
    public function markVisitPackageUsed(MemberPackage $package, Carbon $endsAt): void
    {
        if (! $package->isActive() || ! MembershipPackage::isVisitPackage($package->package_slug)) {
            return;
        }

        // Jangan perpanjang ends_at jika sudah ada yang lebih awal.
        if ($package->ends_at && $package->ends_at->lte($endsAt)) {
            return;
        }

        $package->update(['ends_at' => $endsAt]);
    }

    /**
     * Jika booking per visit dibatalkan dan kuota kembali kosong, hapus ends_at.
     */
    public function clearVisitPackageEndsAtIfUnused(MemberPackage $package): void
    {
        if (! $package->isActive() || ! MembershipPackage::isVisitPackage($package->package_slug)) {
            return;
        }

        $remaining = app(ScheduleBookingService::class)->remainingBookings($package->user, $package);

        if ($remaining !== null && $remaining > 0) {
            $package->update(['ends_at' => null]);
        }
    }

    private function expireVisitPackageIfConsumed(MemberPackage $package, Carbon $at): bool
    {
        if (! MembershipPackage::isVisitPackage($package->package_slug) || ! $package->user) {
            return false;
        }

        $bookingService = app(ScheduleBookingService::class);

        if ($bookingService->canBookMore($package->user, $package)) {
            return false;
        }

        // Masih ada booking aktif di masa depan → jangan expire dulu.
        $hasUpcoming = MemberScheduleBooking::query()
            ->where('user_id', $package->user_id)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where(function ($q) use ($at): void {
                $q->whereHas('session', function ($session) use ($at): void {
                    $session->whereRaw(
                        "TIMESTAMP(session_date, COALESCE(end_time, start_time, '23:59:59')) > ?",
                        [$at->toDateTimeString()]
                    );
                })->orWhere(function ($open) use ($at): void {
                    $open->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
                        ->whereRaw(
                            "TIMESTAMP(open_date, COALESCE(open_end_time, '23:59:59')) > ?",
                            [$at->toDateTimeString()]
                        );
                });
            })
            ->exists();

        if ($hasUpcoming) {
            // Pastikan ends_at terisi dari booking terakhir.
            if (! $package->ends_at) {
                $end = $this->latestBookedEndsAt($package);
                if ($end) {
                    $package->update(['ends_at' => $end]);
                }
            }

            return false;
        }

        $package->markExpired($package->ends_at ?? $at);

        return true;
    }

    private function latestBookedEndsAt(MemberPackage $package): ?Carbon
    {
        $sessionBooking = MemberScheduleBooking::query()
            ->where('user_id', $package->user_id)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where(function ($kind): void {
                $kind->where('booking_kind', MemberScheduleBooking::KIND_SESSION)
                    ->orWhereNull('booking_kind');
            })
            ->whereHas('session.schedule', fn ($s) => $s->where('type', $package->type))
            ->with('session')
            ->latest('booked_at')
            ->first();

        if ($sessionBooking?->session) {
            $session = $sessionBooking->session;
            $time = substr((string) ($session->end_time ?: $session->start_time), 0, 8) ?: '23:59:59';

            return Carbon::parse($session->session_date->format('Y-m-d').' '.$time);
        }

        $open = MemberScheduleBooking::query()
            ->where('user_id', $package->user_id)
            ->where('status', MemberScheduleBooking::STATUS_BOOKED)
            ->where('booking_kind', MemberScheduleBooking::KIND_OPEN_GYM)
            ->latest('booked_at')
            ->first();

        if ($open?->open_date) {
            $time = substr((string) ($open->open_end_time ?: '23:59:59'), 0, 8);

            return Carbon::parse($open->open_date->format('Y-m-d').' '.$time);
        }

        return null;
    }
}
