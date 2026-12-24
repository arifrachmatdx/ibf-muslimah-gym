<?php

namespace App\Services;

use App\Models\User;
use Filament\Notifications\Events\DatabaseNotificationsSent;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;

class RealtimeNotifier
{
    /**
     * @param  User|Collection<int, User>|array<int, User>  $recipients
     */
    public function notify(
        User|Collection|array $recipients,
        string $title,
        ?string $body = null,
        string $status = 'info',
    ): void {
        $users = Collection::wrap($recipients)->filter();

        if ($users->isEmpty()) {
            return;
        }

        $notification = Notification::make()
            ->title($title)
            ->body($body);

        $notification = match ($status) {
            'success' => $notification->success(),
            'warning' => $notification->warning(),
            'danger' => $notification->danger(),
            default => $notification->info(),
        };

        // Always persist to database first (must not depend on Reverb).
        $notification->sendToDatabase($users, isEventDispatched: false);

        // Realtime refresh / toast — optional when Reverb is offline.
        foreach ($users as $user) {
            try {
                DatabaseNotificationsSent::dispatch($user);
            } catch (\Throwable) {
                // Ignore broadcast failures.
            }
        }

        try {
            $notification->broadcast($users);
        } catch (\Throwable) {
            // Reverb/Pusher may be offline during local testing.
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function admins(): Collection
    {
        try {
            return User::query()
                ->role(['super_admin', 'panel_user'])
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * @return Collection<int, User>
     */
    public function owners(): Collection
    {
        try {
            return User::query()
                ->role('owner')
                ->get();
        } catch (\Throwable) {
            return collect();
        }
    }

    public function notifyAdmins(string $title, ?string $body = null, string $status = 'info'): void
    {
        try {
            $this->notify($this->admins(), $title, $body, $status);
        } catch (\Throwable) {
            // Don't block domain flows if notification setup is incomplete.
        }
    }

    public function notifyOwners(string $title, ?string $body = null, string $status = 'info'): void
    {
        try {
            $this->notify($this->owners(), $title, $body, $status);
        } catch (\Throwable) {
            // Don't block domain flows if notification setup is incomplete.
        }
    }

    public function notifyUser(?User $user, string $title, ?string $body = null, string $status = 'info'): void
    {
        if (! $user) {
            return;
        }

        try {
            $this->notify($user, $title, $body, $status);
        } catch (\Throwable) {
            // Don't block domain flows if notification setup is incomplete.
        }
    }

    public function notifyAdminsAndOwners(string $title, ?string $body = null, string $status = 'info'): void
    {
        $this->notifyAdmins($title, $body, $status);
        $this->notifyOwners($title, $body, $status);
    }
}
