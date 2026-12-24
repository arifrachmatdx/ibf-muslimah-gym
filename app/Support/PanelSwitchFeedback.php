<?php

namespace App\Support;

use Filament\Notifications\Notification;

class PanelSwitchFeedback
{
    public const SESSION_KEY = 'panel_switch_notice';

    public static function flashMemberLoginRequired(): void
    {
        session()->flash(self::SESSION_KEY, [
            'title' => 'Akun admin terdeteksi',
            'body' => 'Anda sedang login sebagai admin di session yang sama. Session admin telah diakhiri. Silakan login dengan akun member.',
            'status' => 'warning',
        ]);
    }

    public static function flashAdminLoginRequired(): void
    {
        session()->flash(self::SESSION_KEY, [
            'title' => 'Akun member terdeteksi',
            'body' => 'Anda sedang login sebagai member di session yang sama. Session member telah diakhiri. Silakan login dengan akun admin.',
            'status' => 'warning',
        ]);
    }

    public static function flashTrainerLoginRequired(): void
    {
        session()->flash(self::SESSION_KEY, [
            'title' => 'Akses panel PT',
            'body' => 'Session sebelumnya telah diakhiri. Silakan login dengan akun personal trainer.',
            'status' => 'warning',
        ]);
    }

    public static function flashOwnerLoginRequired(): void
    {
        session()->flash(self::SESSION_KEY, [
            'title' => 'Akses panel Owner',
            'body' => 'Session sebelumnya telah diakhiri. Silakan login dengan akun owner.',
            'status' => 'warning',
        ]);
    }

    public static function flashRegistrationSuccess(): void
    {
        session()->flash(self::SESSION_KEY, [
            'title' => 'Akun berhasil dibuat',
            'body' => 'Silakan login dengan email dan password yang Anda buat.',
            'status' => 'success',
        ]);
    }

    public static function notifyFromSession(): void
    {
        $notice = session()->pull(self::SESSION_KEY);

        if (! is_array($notice)) {
            return;
        }

        $notification = Notification::make()
            ->title($notice['title'] ?? 'Perhatian')
            ->body($notice['body'] ?? '');

        match ($notice['status'] ?? 'warning') {
            'success' => $notification->success(),
            'danger' => $notification->danger(),
            'info' => $notification->info(),
            default => $notification->warning(),
        };

        $notification->persistent()->send();
    }
}
