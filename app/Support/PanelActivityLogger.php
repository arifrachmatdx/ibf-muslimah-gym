<?php

namespace App\Support;

use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Spatie\Activitylog\Models\Activity;

class PanelActivityLogger
{
    public static function resolveLogName(?string $panelId = null): string
    {
        $panelId ??= Filament::getCurrentPanel()?->getId();

        return match ($panelId) {
            'admin' => 'admin',
            'owner' => 'owner',
            'pt' => 'pt',
            default => 'system',
        };
    }

    public static function log(
        string $description,
        ?Model $subject = null,
        array $properties = [],
        ?string $event = null,
        ?string $logName = null,
    ): void {
        $logger = activity(self::resolveLogName($logName));

        if ($causer = Auth::user()) {
            $logger->causedBy($causer);
        }

        if ($subject) {
            $logger->performedOn($subject);
        }

        if ($event) {
            $logger->event($event);
        }

        if ($properties !== []) {
            $logger->withProperties($properties);
        }

        $logger->log($description);
    }

    public static function describeModelEvent(Model $model, string $eventName): string
    {
        $key = class_basename($model);

        return self::subjectEventLabels()[$key][$eventName]
            ?? self::fallbackDescription($key, $eventName);
    }

    public static function humanDescription(Activity $activity): string
    {
        $subjectKey = self::subjectKey($activity);
        $event = $activity->event ?: self::guessEventFromDescription((string) $activity->description);

        if ($subjectKey && $event) {
            $specific = self::specificDescription($activity, $subjectKey, $event);

            if ($specific) {
                return $specific;
            }

            if ($label = self::subjectEventLabels()[$subjectKey][$event] ?? null) {
                return $label;
            }
        }

        $description = trim((string) $activity->description);

        if ($description === '') {
            return 'Aktivitas sistem';
        }

        // Deskripsi manual (export, dll) yang sudah ramah.
        if (! preg_match('/^[A-Z][A-Za-z0-9]+ (created|updated|deleted)$/', $description)) {
            return $description;
        }

        [$model, $eventName] = explode(' ', $description, 2);

        return self::subjectEventLabels()[$model][$eventName]
            ?? self::fallbackDescription($model, $eventName);
    }

    public static function humanEvent(?string $event): string
    {
        return match ($event) {
            'created' => 'Ditambahkan',
            'updated' => 'Diubah',
            'deleted' => 'Dihapus',
            default => $event ? Str::ucfirst($event) : '—',
        };
    }

    protected static function subjectKey(Activity $activity): ?string
    {
        if ($activity->subject_type) {
            return class_basename($activity->subject_type);
        }

        if (preg_match('/^([A-Z][A-Za-z0-9]+) (created|updated|deleted)$/', (string) $activity->description, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected static function guessEventFromDescription(string $description): ?string
    {
        if (preg_match('/ (created|updated|deleted)$/', $description, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected static function specificDescription(Activity $activity, string $subjectKey, string $event): ?string
    {
        $attributes = (array) data_get($activity->properties, 'attributes', []);
        $old = (array) data_get($activity->properties, 'old', []);

        if ($subjectKey === 'ClassScheduleSession' && $event === 'updated') {
            $newStatus = $attributes['workout_status'] ?? null;
            $oldStatus = $old['workout_status'] ?? null;

            if ($newStatus === 'in_progress' && $oldStatus !== 'in_progress') {
                return 'Memulai sesi latihan';
            }

            if ($newStatus === 'completed' && $oldStatus !== 'completed') {
                return 'Mengakhiri sesi latihan';
            }

            if ($newStatus === 'scheduled' && $oldStatus !== 'scheduled') {
                return 'Mengembalikan status sesi latihan';
            }
        }

        if ($subjectKey === 'MembershipRegistration' && $event === 'updated') {
            $newPayment = $attributes['payment_status'] ?? null;
            $oldPayment = $old['payment_status'] ?? null;

            if ($newPayment === 'verified' && $oldPayment !== 'verified') {
                return 'Memverifikasi pembayaran member';
            }

            if ($newPayment === 'rejected' && $oldPayment !== 'rejected') {
                return 'Menolak pembayaran member';
            }

            $newStatus = $attributes['status'] ?? null;
            $oldStatus = $old['status'] ?? null;

            if ($newStatus === 'approved' && $oldStatus !== 'approved') {
                return 'Menyetujui pendaftaran member';
            }

            if ($newStatus === 'rejected' && $oldStatus !== 'rejected') {
                return 'Menolak pendaftaran member';
            }
        }

        if ($subjectKey === 'MemberScheduleBooking' && $event === 'updated') {
            $newStatus = $attributes['status'] ?? null;
            $oldStatus = $old['status'] ?? null;

            if ($newStatus === 'excused' && $oldStatus !== 'excused') {
                return 'Member izin tidak hadir latihan';
            }

            if ($newStatus === 'cancelled' && $oldStatus !== 'cancelled') {
                return 'Membatalkan reservasi jadwal member';
            }
        }

        if ($subjectKey === 'MembershipPackageChange' && $event === 'updated') {
            $newStatus = $attributes['status'] ?? null;
            $oldStatus = $old['status'] ?? null;

            if ($newStatus === 'approved' && $oldStatus !== 'approved') {
                return 'Menyetujui permintaan ganti paket';
            }

            if ($newStatus === 'rejected' && $oldStatus !== 'rejected') {
                return 'Menolak permintaan ganti paket';
            }
        }

        return null;
    }

    protected static function subjectEventLabels(): array
    {
        return [
            'ClassSchedule' => [
                'created' => 'Membuat jadwal latihan',
                'updated' => 'Memperbarui jadwal latihan',
                'deleted' => 'Menghapus jadwal latihan',
            ],
            'ClassScheduleSession' => [
                'created' => 'Membuat sesi jadwal latihan',
                'updated' => 'Memperbarui sesi jadwal latihan',
                'deleted' => 'Menghapus sesi jadwal latihan',
            ],
            'MemberScheduleBooking' => [
                'created' => 'Member memilih jadwal latihan',
                'updated' => 'Memperbarui reservasi jadwal member',
                'deleted' => 'Menghapus reservasi jadwal member',
            ],
            'MembershipRegistration' => [
                'created' => 'Mencatat pendaftaran member baru',
                'updated' => 'Memperbarui data pendaftaran member',
                'deleted' => 'Menghapus data pendaftaran member',
            ],
            'MembershipPackageChange' => [
                'created' => 'Member mengajukan ganti paket',
                'updated' => 'Memperbarui permintaan ganti paket',
                'deleted' => 'Menghapus permintaan ganti paket',
            ],
            'SessionFeedback' => [
                'created' => 'Member mendapat feedback latihan dari PT',
                'updated' => 'Memperbarui feedback latihan member',
                'deleted' => 'Menghapus feedback latihan member',
            ],
        ];
    }

    protected static function fallbackDescription(string $model, string $eventName): string
    {
        $action = match ($eventName) {
            'created' => 'Menambah data',
            'updated' => 'Mengubah data',
            'deleted' => 'Menghapus data',
            default => 'Mengelola data',
        };

        return $action.' '.Str::headline($model);
    }
}
