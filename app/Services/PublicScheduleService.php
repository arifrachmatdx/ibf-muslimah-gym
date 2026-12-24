<?php

namespace App\Services;

use App\Models\ClassSchedule;
use App\Models\ClassScheduleSession;
use Illuminate\Support\Carbon;

class PublicScheduleService
{
    private const DAY_KEYS = [
        1 => 'senin',
        2 => 'selasa',
        3 => 'rabu',
        4 => 'kamis',
        5 => 'jumat',
        6 => 'sabtu',
        7 => 'minggu',
    ];

    /**
     * Build public schedule page data from published class schedules.
     *
     * @return array{
     *     days: array<string, string>,
     *     has_any: bool,
     *     week_label: ?string,
     *     programs: array<string, array{schedule: array<string, list<array>>, week_label: ?string, has_sessions: bool}>
     * }
     */
    public function forPublicPage(): array
    {
        $days = config('schedule.days', []);
        $programs = [];
        $hasAny = false;
        $weekLabels = [];

        foreach (array_keys(config('membership.types', ['gym' => [], 'workout' => []])) as $type) {
            $week = $this->resolveDisplayWeek($type);
            $schedule = $this->emptyDayBuckets($days);

            if ($week !== null) {
                $sessions = ClassScheduleSession::query()
                    ->whereHas('schedule', function ($query) use ($type, $week) {
                        $query->where('is_published', true)
                            ->where('type', $type)
                            ->whereDate('week_start_date', $week['start'])
                            ->whereDate('week_end_date', $week['end']);
                    })
                    ->with(['trainer', 'secondaryTrainer', 'schedule'])
                    ->whereDate('session_date', '>=', $week['start'])
                    ->whereDate('session_date', '<=', $week['end'])
                    ->orderBy('session_date')
                    ->orderBy('start_time')
                    ->get();

                foreach ($sessions as $session) {
                    $dayKey = self::DAY_KEYS[(int) $session->day_of_week] ?? null;

                    if ($dayKey === null || ! array_key_exists($dayKey, $schedule)) {
                        continue;
                    }

                    $schedule[$dayKey][] = [
                        'time' => $session->time_range,
                        'class' => $session->class_name,
                        'trainer' => $session->trainersLabel() ?: null,
                        'mode' => $session->schedule?->package_name,
                        'date' => optional($session->session_date)->translatedFormat('d M'),
                    ];
                }
            }

            $hasSessions = collect($schedule)->contains(fn (array $items) => $items !== []);

            if ($hasSessions) {
                $hasAny = true;
            }

            if (! empty($week['label'])) {
                $weekLabels[] = $week['label'];
            }

            $programs[$type] = [
                'schedule' => $schedule,
                'week_label' => $week['label'] ?? null,
                'has_sessions' => $hasSessions,
            ];
        }

        return [
            'days' => $days,
            'has_any' => $hasAny,
            'week_label' => $weekLabels[0] ?? null,
            'programs' => $programs,
            'gym_hours' => [
                'open' => config('schedule.gym_hours.open', '08:00'),
                'close' => config('schedule.gym_hours.close', '16:00'),
                'note' => 'Kunjungan Gym mengikuti jam operasional dan jadwal yang dipublikasikan admin.',
            ],
        ];
    }

    /**
     * @return array{start: string, end: string, label: string}|null
     */
    private function resolveDisplayWeek(string $type): ?array
    {
        $today = Carbon::today()->toDateString();

        $anchor = ClassSchedule::query()
            ->where('is_published', true)
            ->where('type', $type)
            ->whereDate('week_end_date', '>=', $today)
            ->whereHas('sessions')
            ->orderBy('week_start_date')
            ->first();

        if (! $anchor) {
            return null;
        }

        return [
            'start' => $anchor->week_start_date->toDateString(),
            'end' => $anchor->week_end_date->toDateString(),
            'label' => $anchor->week_label,
        ];
    }

    /**
     * @param  array<string, string>  $days
     * @return array<string, list<array>>
     */
    private function emptyDayBuckets(array $days): array
    {
        $buckets = [];

        foreach (array_keys($days) as $dayKey) {
            $buckets[$dayKey] = [];
        }

        return $buckets;
    }
}
