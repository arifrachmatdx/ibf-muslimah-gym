<?php

namespace App\Filament\Member\Pages;

use App\Services\MemberProgressService;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class WorkoutProgress extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';

    protected static string $view = 'filament.member.pages.workout-progress';

    protected static ?string $navigationLabel = 'Progress Latihan';

    protected static ?string $title = 'Progress Latihan';

    protected static ?string $slug = 'workout-progress';

    protected static ?string $navigationGroup = 'Latihan Saya';

    protected static ?int $navigationSort = 3;

    public static function shouldRegisterNavigation(): bool
    {
        $user = auth()->user();

        if (! $user?->hasVerifiedMembership()) {
            return false;
        }

        return app(MemberProgressService::class)->isEligibleMember($user);
    }

    public static function canAccess(): bool
    {
        return static::shouldRegisterNavigation();
    }

    public function getSubheading(): ?string
    {
        return 'Baseline dan catatan metrik dari pertemuan PT Anda';
    }

    public function getProfileProperty()
    {
        $user = auth()->user();

        if (! $user) {
            return null;
        }

        $user->loadMissing('membershipRegistration');

        return app(MemberProgressService::class)->profileForMember($user);
    }

    public function getEntriesProperty(): Collection
    {
        $user = auth()->user();

        if (! $user) {
            return collect();
        }

        return app(MemberProgressService::class)->entriesForMember($user);
    }

    public function getSummaryProperty(): array
    {
        $profile = $this->profile;
        $entries = $this->entries;
        $latest = $entries->first();
        $latestWeight = $latest?->weightMetricKg();
        $baseline = $profile?->baseline_weight_kg;
        $delta = null;

        if ($baseline !== null && $latestWeight !== null) {
            $delta = round($latestWeight - (float) $baseline, 1);
        }

        return [
            'latest' => $latest,
            'latest_weight' => $latestWeight,
            'weight_delta' => $delta,
            'entry_count' => $entries->count(),
        ];
    }
}
