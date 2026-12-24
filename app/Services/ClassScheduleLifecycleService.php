<?php

namespace App\Services;

use App\Models\ClassSchedule;
use App\Support\MembershipPackage;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ClassScheduleLifecycleService
{
    /**
     * Jadwal aktif = periode belum berakhir (week_end_date >= hari ini).
     */
    public function activeForType(string $type): ?ClassSchedule
    {
        return ClassSchedule::query()
            ->where('type', $type)
            ->whereDate('week_end_date', '>=', now()->toDateString())
            ->orderByDesc('week_start_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Apakah sudah ada jadwal untuk program ini (aktif atau belum dihapus).
     */
    public function existsForType(string $type): bool
    {
        return ClassSchedule::query()->where('type', $type)->exists();
    }

    /**
     * Program yang masih boleh dibuatkan jadwal baru.
     *
     * @return array<string, string> type => label
     */
    public function creatableTypeOptions(): array
    {
        $options = [];

        foreach (MembershipPackage::types() as $type => $config) {
            if (! $this->existsForType($type)) {
                $options[$type] = $config['label'] ?? $type;
            }
        }

        return $options;
    }

    public function canCreateAny(): bool
    {
        return $this->creatableTypeOptions() !== [];
    }

    /**
     * Blokir create jika program sudah punya jadwal — admin harus Edit.
     */
    public function assertCanCreate(string $type): void
    {
        if (! $this->existsForType($type)) {
            return;
        }

        $label = MembershipPackage::types()[$type]['label'] ?? $type;

        throw ValidationException::withMessages([
            'type' => "Jadwal {$label} sudah ada. Ubah lewat tombol Edit, jangan buat jadwal baru.",
        ]);
    }

    /**
     * Hapus semua jadwal program ini (dipakai pembersihan duplikat / purge).
     */
    public function replaceAllForType(string $type, ?int $exceptId = null): int
    {
        $query = ClassSchedule::query()->where('type', $type);

        if ($exceptId) {
            $query->whereKeyNot($exceptId);
        }

        $removed = 0;

        foreach ($query->get() as $schedule) {
            $this->deleteSchedule($schedule);
            $removed++;
        }

        return $removed;
    }

    /**
     * Hapus jadwal yang periodenya sudah lewat, lalu beri tahu admin.
     *
     * @return array{purged: int, duplicates_removed: int, types: list<string>}
     */
    public function purgeExpiredAndNotify(): array
    {
        $today = now()->toDateString();

        $expired = ClassSchedule::query()
            ->whereDate('week_end_date', '<', $today)
            ->orderBy('type')
            ->orderBy('week_end_date')
            ->get();

        $types = $expired->pluck('type')->unique()->values()->all();
        $purged = 0;

        foreach ($expired as $schedule) {
            $this->deleteSchedule($schedule);
            $purged++;
        }

        $duplicatesRemoved = $this->enforceSingleActivePerType();

        if ($types !== []) {
            $labels = collect($types)
                ->map(fn (string $type) => MembershipPackage::types()[$type]['label'] ?? $type)
                ->implode(', ');

            app(RealtimeNotifier::class)->notifyAdmins(
                'Jadwal periode berakhir',
                "Jadwal {$labels} sudah dihapus karena periodenya habis. Silakan buat jadwal 7 hari baru.",
                'warning',
            );
            app(RealtimeNotifier::class)->notifyOwners(
                'Jadwal periode berakhir',
                "Jadwal {$labels} sudah dihapus karena periodenya habis.",
                'warning',
            );
        }

        return [
            'purged' => $purged,
            'duplicates_removed' => $duplicatesRemoved,
            'types' => $types,
        ];
    }

    /**
     * @return int jumlah jadwal duplikat yang dihapus
     */
    public function enforceSingleActivePerType(): int
    {
        $removed = 0;

        foreach (array_keys(MembershipPackage::types()) as $type) {
            $schedules = ClassSchedule::query()
                ->where('type', $type)
                ->orderByDesc('week_start_date')
                ->orderByDesc('id')
                ->get();

            if ($schedules->count() <= 1) {
                continue;
            }

            foreach ($schedules->slice(1) as $duplicate) {
                $this->deleteSchedule($duplicate);
                $removed++;
            }
        }

        return $removed;
    }

    public function deleteSchedule(ClassSchedule $schedule): void
    {
        DB::transaction(function () use ($schedule): void {
            $schedule->delete();
        });
    }

    /**
     * @return Collection<string, ClassSchedule|null>
     */
    public function activeByType(): Collection
    {
        return collect(array_keys(MembershipPackage::types()))
            ->mapWithKeys(fn (string $type) => [$type => $this->activeForType($type)]);
    }

    public function isExpired(ClassSchedule $schedule, ?Carbon $on = null): bool
    {
        $on ??= now()->startOfDay();

        return $schedule->week_end_date->lt($on);
    }
}
