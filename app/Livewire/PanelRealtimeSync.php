<?php

namespace App\Livewire;

use App\Models\MemberScheduleBooking;
use App\Models\MembershipPackageChange;
use App\Models\MembershipRegistration;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Auto-refresh panel data tiap beberapa detik (Livewire poll).
 */
class PanelRealtimeSync extends Component
{
    public int $notifications = 0;

    public int $registrations = 0;

    public int $packageChanges = 0;

    public int $pendingExcuses = 0;

    public int $tick = 0;

    public function mount(): void
    {
        $this->pullCounts();
    }

    public function sync(): void
    {
        $this->pullCounts();
        $this->tick++;

        // Halaman dengan RefreshesOnRealtimeEvent (dashboard/list/view) ikut refresh.
        $this->dispatch('filament-realtime-refresh');
    }

    protected function pullCounts(): void
    {
        $user = auth()->user();

        if (! $user) {
            $this->notifications = 0;
            $this->registrations = 0;
            $this->packageChanges = 0;
            $this->pendingExcuses = 0;

            return;
        }

        $this->notifications = $user->unreadNotifications()->count();
        $this->registrations = 0;
        $this->packageChanges = 0;
        $this->pendingExcuses = 0;

        if ($user->hasAnyRole(['super_admin', 'panel_user'])) {
            $this->registrations = MembershipRegistration::query()
                ->where('payment_status', MembershipRegistration::PAYMENT_SUBMITTED)
                ->count();
            $this->packageChanges = MembershipPackageChange::query()
                ->where('status', MembershipPackageChange::STATUS_PENDING)
                ->count();
            $this->pendingExcuses = MemberScheduleBooking::query()
                ->where('status', MemberScheduleBooking::STATUS_EXCUSED)
                ->where('excuse_status', MemberScheduleBooking::EXCUSE_PENDING)
                ->count();
        } elseif ($user->hasRole('member')) {
            $this->packageChanges = MembershipPackageChange::query()
                ->where('user_id', $user->id)
                ->where('status', MembershipPackageChange::STATUS_PENDING)
                ->count();
        }
    }

    protected function signature(): string
    {
        return "{$this->notifications}:{$this->registrations}:{$this->packageChanges}:{$this->pendingExcuses}";
    }

    public function render(): View
    {
        return view('livewire.panel-realtime-sync');
    }
}
