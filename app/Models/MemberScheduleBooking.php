<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Models\Concerns\LogsPanelActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Storage;

class MemberScheduleBooking extends Model
{
    use HasAutoCode;
    use LogsPanelActivity;

    public static function autoCodePrefix(): string
    {
        return 'BKG';
    }

    public const STATUS_BOOKED = 'booked';

    public const STATUS_CANCELLED = 'cancelled';

    public const STATUS_EXCUSED = 'excused';

    public const STATUS_NO_SHOW = 'no_show';

    public const EXCUSE_PENDING = 'pending';

    public const EXCUSE_APPROVED = 'approved';

    public const EXCUSE_REJECTED = 'rejected';

    public const KIND_SESSION = 'session';

    public const KIND_OPEN_GYM = 'open_gym';

    protected $fillable = [
        'code',
        'user_id',
        'booking_kind',
        'class_schedule_session_id',
        'open_date',
        'open_start_time',
        'open_end_time',
        'status',
        'uses_pt_quota',
        'selected_trainer_id',
        'booked_at',
        'cancelled_at',
        'excuse_reason',
        'excuse_status',
        'excuse_proof_path',
        'excused_at',
        'excuse_reviewed_by',
        'excuse_reviewed_at',
        'excuse_admin_note',
        'no_show_marked_at',
        'no_show_marked_by',
        'no_show_note',
    ];

    protected $casts = [
        'uses_pt_quota' => 'boolean',
        'booked_at' => 'datetime',
        'cancelled_at' => 'datetime',
        'excused_at' => 'datetime',
        'excuse_reviewed_at' => 'datetime',
        'no_show_marked_at' => 'datetime',
        'open_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ClassScheduleSession::class, 'class_schedule_session_id');
    }

    public function selectedTrainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class, 'selected_trainer_id');
    }

    public function feedback(): HasOne
    {
        return $this->hasOne(SessionFeedback::class, 'member_schedule_booking_id');
    }

    public function progressEntry(): HasOne
    {
        return $this->hasOne(MemberProgressEntry::class, 'member_schedule_booking_id');
    }

    public function excuseReviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'excuse_reviewed_by');
    }

    public function noShowMarker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'no_show_marked_by');
    }

    /**
     * Whether the booked session is finished for the member (completed workout or past end time).
     */
    public function isFinished(): bool
    {
        if ($this->isNoShow()) {
            return true;
        }

        if ($this->status !== self::STATUS_BOOKED) {
            return false;
        }

        if ($this->isOpenGym()) {
            return $this->openEndsAt()?->isPast() ?? false;
        }

        $this->loadMissing('session');
        $session = $this->session;

        if (! $session) {
            return false;
        }

        if ($session->isWorkoutCompleted()) {
            return true;
        }

        return $session->hasEnded() && ! $session->isWorkoutInProgress();
    }

    public function isOpenGym(): bool
    {
        return ($this->booking_kind ?? self::KIND_SESSION) === self::KIND_OPEN_GYM;
    }

    public function openStartsAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->open_date || ! $this->open_start_time) {
            return null;
        }

        return \Illuminate\Support\Carbon::parse(
            $this->open_date->format('Y-m-d').' '.substr((string) $this->open_start_time, 0, 8)
        );
    }

    public function openEndsAt(): ?\Illuminate\Support\Carbon
    {
        if (! $this->open_date || ! $this->open_end_time) {
            return null;
        }

        return \Illuminate\Support\Carbon::parse(
            $this->open_date->format('Y-m-d').' '.substr((string) $this->open_end_time, 0, 8)
        );
    }

    public function getOpenTimeRangeAttribute(): string
    {
        if (! $this->isOpenGym()) {
            return '—';
        }

        return substr((string) $this->open_start_time, 0, 5).' – '.substr((string) $this->open_end_time, 0, 5);
    }

    public function isInProgress(): bool
    {
        if ($this->status !== self::STATUS_BOOKED) {
            return false;
        }

        $this->loadMissing('session');

        return (bool) $this->session?->isWorkoutInProgress();
    }

    public function isExcused(): bool
    {
        return $this->status === self::STATUS_EXCUSED;
    }

    public function isExcusePending(): bool
    {
        return $this->isExcused() && $this->excuse_status === self::EXCUSE_PENDING;
    }

    public function isExcuseApproved(): bool
    {
        return $this->isExcused() && $this->excuse_status === self::EXCUSE_APPROVED;
    }

    public function isExcuseRejected(): bool
    {
        return $this->isExcused() && $this->excuse_status === self::EXCUSE_REJECTED;
    }

    public function isNoShow(): bool
    {
        return $this->status === self::STATUS_NO_SHOW;
    }

    /**
     * Excused bookings that still consume PT meeting quota (pending or rejected).
     * No-show (tidak latihan) juga mengonsumsi jatah PT.
     */
    public function consumesPtQuota(): bool
    {
        if (! $this->uses_pt_quota) {
            return false;
        }

        if ($this->status === self::STATUS_BOOKED || $this->status === self::STATUS_NO_SHOW) {
            return true;
        }

        return $this->isExcused()
            && in_array($this->excuse_status, [self::EXCUSE_PENDING, self::EXCUSE_REJECTED], true);
    }

    /**
     * Member-facing status for a booked session.
     */
    public function memberStatusLabel(): string
    {
        if ($this->status === self::STATUS_CANCELLED) {
            return 'Dibatalkan';
        }

        if ($this->isNoShow()) {
            return 'Tidak latihan';
        }

        if ($this->isExcusePending()) {
            return 'Izin menunggu konfirmasi';
        }

        if ($this->isExcuseApproved()) {
            return 'Izin disetujui';
        }

        if ($this->isExcuseRejected()) {
            return 'Izin ditolak';
        }

        if ($this->isFinished()) {
            return 'Latihan selesai';
        }

        if ($this->isInProgress()) {
            return 'Sedang berlangsung';
        }

        return 'Sudah dipilih';
    }

    public function memberStatusPillClass(): string
    {
        return match ($this->memberStatusLabel()) {
            'Latihan selesai' => 'lbf-pill--muted',
            'Sedang berlangsung' => 'lbf-pill--gold',
            'Dibatalkan', 'Izin ditolak', 'Tidak latihan' => 'lbf-pill--danger',
            'Izin menunggu konfirmasi' => 'lbf-pill--warning',
            'Izin disetujui' => 'lbf-pill--success',
            default => 'lbf-pill--success',
        };
    }

    public function getExcuseProofUrlAttribute(): ?string
    {
        if (! $this->excuse_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->excuse_proof_path);
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_BOOKED => 'Sudah dipilih',
            self::STATUS_CANCELLED => 'Dibatalkan',
            self::STATUS_EXCUSED => 'Izin tidak hadir',
            self::STATUS_NO_SHOW => 'Tidak latihan',
        ];
    }

    public static function excuseStatusOptions(): array
    {
        return [
            self::EXCUSE_PENDING => 'Menunggu konfirmasi',
            self::EXCUSE_APPROVED => 'Disetujui',
            self::EXCUSE_REJECTED => 'Ditolak',
        ];
    }
}
