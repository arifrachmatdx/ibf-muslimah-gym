<?php

namespace App\Support;

use InvalidArgumentException;

class MembershipPackage
{
    public static function types(): array
    {
        return config('membership.types', []);
    }

    public static function packages(string $type): array
    {
        self::validateType($type);

        return config("membership.packages.{$type}", []);
    }

    public static function find(string $type, string $slug): ?array
    {
        foreach (self::packages($type) as $package) {
            if ($package['slug'] === $slug) {
                return $package;
            }
        }

        return null;
    }

    public static function validateType(string $type): void
    {
        if (! array_key_exists($type, self::types())) {
            throw new InvalidArgumentException("Invalid membership type: {$type}");
        }
    }

    public static function formatPrice(int $price): string
    {
        return 'Rp '.number_format($price, 0, ',', '.');
    }

    public static function allowsPtAddon(array $package): bool
    {
        return (bool) ($package['allows_pt_addon'] ?? false);
    }

    public static function ptAddon(): array
    {
        return config('membership.addons.gym_pt_visit', [
            'label' => 'Personal Trainer (PT)',
            'description' => 'Tambah sesi personal trainer.',
            'price' => 80000,
        ]);
    }

    public static function ptAddonPrice(): int
    {
        return (int) self::ptAddon()['price'];
    }

    public static function resolvePrice(array $package, bool $withPt = false): int
    {
        $price = (int) $package['price'];

        if ($withPt && self::allowsPtAddon($package)) {
            $price += self::ptAddonPrice();
        }

        return $price;
    }

    public static function displayName(array $package, bool $withPt = false): string
    {
        $name = $package['name'];

        if (! empty($package['subtitle'])) {
            $name .= ' — '.$package['subtitle'];
        }

        if ($withPt && self::allowsPtAddon($package)) {
            $name .= ' + PT';
        }

        return $name;
    }

    /** @return array<string, string> value format: "type|slug" => label */
    public static function allPackageOptions(): array
    {
        $options = [];

        foreach (self::types() as $type => $typeConfig) {
            foreach (self::packages($type) as $package) {
                $key = $type.'|'.$package['slug'];
                $options[$key] = ($typeConfig['short_label'] ?? $type).' — '.self::displayName($package);
            }
        }

        return $options;
    }

    public static function parsePackageKey(string $key): ?array
    {
        if (! str_contains($key, '|')) {
            return null;
        }

        [$type, $slug] = explode('|', $key, 2);
        $package = self::find($type, $slug);

        if (! $package) {
            return null;
        }

        return [
            'type' => $type,
            'package' => $package,
        ];
    }

    /**
     * Max active bookings allowed for a package.
     * null = tanpa batas.
     * Catatan: gym-monthly-pt bebas memilih jadwal; kuota 8 hanya untuk pertemuan PT.
     */
    public static function bookingLimit(?string $type, ?string $slug): ?int
    {
        return match ($slug) {
            'gym-visit', 'workout-visit' => 1,
            'gym-monthly', 'gym-monthly-pt', 'workout-monthly' => null,
            default => null,
        };
    }

    /**
     * Max PT meeting slots per period (null = tidak ada kuota pertemuan PT terpisah).
     */
    public static function ptMeetingLimit(?string $slug): ?int
    {
        return match ($slug) {
            'gym-monthly-pt', 'workout-monthly' => 8,
            default => null,
        };
    }

    public static function hasPtMeetingQuota(?string $slug): bool
    {
        return self::ptMeetingLimit($slug) !== null;
    }

    public static function bookingLimitPeriod(?string $slug): string
    {
        return match ($slug) {
            'gym-monthly-pt', 'workout-monthly' => 'month',
            default => 'all',
        };
    }

    /**
     * Whether the member package includes personal trainer visibility/access.
     */
    public static function includesPersonalTrainer(?string $type, ?string $slug, bool $withPt = false): bool
    {
        if ($type === 'workout') {
            return true;
        }

        if ($slug === 'gym-monthly-pt') {
            return true;
        }

        return $withPt && $slug === 'gym-visit';
    }

    public static function bookingLimitLabel(?string $type, ?string $slug): string
    {
        $limit = self::bookingLimit($type, $slug);

        return match (true) {
            $slug === 'gym-monthly-pt' => 'Paket Per Bulan + PT — kunjungan Gym bebas; pertemuan PT maksimal 8× / bulan',
            $slug === 'workout-monthly' => 'Paket Workout bulanan — kelas terjadwal; pertemuan PT maksimal 8× / bulan',
            $limit === 1 => 'Paket Per Visit — maksimal 1 jadwal / 1 kali latihan',
            $limit === null => 'Paket bulanan — jadwal tanpa batas kuota booking',
            default => "Maksimal {$limit} jadwal",
        };
    }

    public static function isVisitPackage(?string $slug): bool
    {
        return in_array($slug, ['gym-visit', 'workout-visit'], true);
    }

    public static function isMonthlyPackage(?string $slug): bool
    {
        return in_array($slug, ['gym-monthly', 'gym-monthly-pt', 'workout-monthly'], true);
    }

    /**
     * Hitung tanggal berakhir paket dari tanggal mulai.
     * Per visit: null (berakhir setelah 1 jadwal dipakai / sesi selesai).
     * Per bulan: +1 bulan.
     */
    public static function resolveEndsAt(?string $slug, \Illuminate\Support\Carbon|\DateTimeInterface $startsAt): ?\Illuminate\Support\Carbon
    {
        $startsAt = \Illuminate\Support\Carbon::instance($startsAt);

        if (self::isMonthlyPackage($slug)) {
            return $startsAt->copy()->addMonth();
        }

        return null;
    }

    public static function validityLabel(?string $slug): string
    {
        return match (true) {
            self::isVisitPackage($slug) => 'Berlaku untuk 1 kali kunjungan/jadwal',
            self::isMonthlyPackage($slug) => 'Berlaku 1 bulan sejak aktivasi',
            default => 'Masa aktif mengikuti ketentuan paket',
        };
    }
}
