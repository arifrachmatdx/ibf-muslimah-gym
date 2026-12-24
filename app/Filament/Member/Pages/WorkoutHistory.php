<?php

namespace App\Filament\Member\Pages;

use App\Models\MemberScheduleBooking;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class WorkoutHistory extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static string $view = 'filament.member.pages.workout-history';

    protected static ?string $navigationLabel = 'Riwayat Latihan';

    protected static ?string $title = 'Riwayat Latihan';

    protected static ?string $navigationGroup = 'Latihan Saya';

    protected static ?int $navigationSort = 2;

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
        return 'Catatan sesi yang sudah selesai, izin, atau dikonfirmasi tidak latihan oleh PT.';
    }

    public function getRegistration()
    {
        return auth()->user()?->membershipRegistration;
    }

    public function getHistoryProperty(): Collection
    {
        return MemberScheduleBooking::query()
            ->where('user_id', auth()->id())
            ->whereIn('status', [
                MemberScheduleBooking::STATUS_BOOKED,
                MemberScheduleBooking::STATUS_EXCUSED,
                MemberScheduleBooking::STATUS_NO_SHOW,
            ])
            ->with(['session.trainer', 'session.schedule', 'feedback.trainer', 'noShowMarker'])
            ->whereHas('session')
            ->latest('booked_at')
            ->get()
            ->filter(fn (MemberScheduleBooking $booking) => $booking->isExcused() || $booking->isNoShow() || $booking->isFinished())
            ->sortByDesc(fn (MemberScheduleBooking $booking) => optional($booking->session)->session_date?->timestamp ?? 0)
            ->values();
    }

    public function getHistoryStatsProperty(): array
    {
        $history = $this->history;

        return [
            'total' => $history->count(),
            'completed' => $history->filter(fn (MemberScheduleBooking $b) => ! $b->isExcused() && ! $b->isNoShow())->count(),
            'no_show' => $history->filter(fn (MemberScheduleBooking $b) => $b->isNoShow())->count(),
            'with_feedback' => $history->filter(fn (MemberScheduleBooking $b) => (bool) $b->feedback)->count(),
            'with_pt_quota' => $history->where('uses_pt_quota', true)->count(),
            'this_month' => $history->filter(function (MemberScheduleBooking $booking) {
                $date = $booking->session?->session_date;

                return $date && $date->isCurrentMonth();
            })->count(),
        ];
    }
}
