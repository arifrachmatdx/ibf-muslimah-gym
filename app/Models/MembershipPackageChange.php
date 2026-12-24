<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Models\Concerns\LogsPanelActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class MembershipPackageChange extends Model
{
    use HasAutoCode;
    use LogsPanelActivity;

    public static function autoCodePrefix(): string
    {
        return 'PKG';
    }

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const PAYMENT_SUBMITTED = 'submitted';

    public const PAYMENT_VERIFIED = 'verified';

    public const PAYMENT_REJECTED = 'rejected';

    public const REQUEST_ADD = 'add';

    public const REQUEST_CHANGE = 'change';

    protected $fillable = [
        'code',
        'membership_registration_id',
        'user_id',
        'request_type',
        'target_member_package_id',
        'from_type',
        'from_package_slug',
        'from_package_name',
        'from_package_price',
        'from_with_pt',
        'to_type',
        'to_package_slug',
        'to_package_name',
        'to_package_price',
        'to_with_pt',
        'status',
        'payment_status',
        'payment_proof_path',
        'payment_submitted_at',
        'payment_verified_at',
    ];

    protected $casts = [
        'from_package_price' => 'integer',
        'to_package_price' => 'integer',
        'from_with_pt' => 'boolean',
        'to_with_pt' => 'boolean',
        'payment_submitted_at' => 'datetime',
        'payment_verified_at' => 'datetime',
    ];

    protected $attributes = [
        'request_type' => self::REQUEST_CHANGE,
    ];

    public function registration(): BelongsTo
    {
        return $this->belongsTo(MembershipRegistration::class, 'membership_registration_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function targetPackage(): BelongsTo
    {
        return $this->belongsTo(MemberPackage::class, 'target_member_package_id');
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu Verifikasi',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
        ];
    }

    public static function requestTypeOptions(): array
    {
        return [
            self::REQUEST_ADD => 'Tambah Paket',
            self::REQUEST_CHANGE => 'Ganti Paket',
        ];
    }

    public function isAddRequest(): bool
    {
        return $this->request_type === self::REQUEST_ADD;
    }

    public function isChangeRequest(): bool
    {
        return $this->request_type === self::REQUEST_CHANGE;
    }

    public function getRequestTypeLabelAttribute(): string
    {
        return self::requestTypeOptions()[$this->request_type] ?? $this->request_type;
    }

    public static function paymentStatusOptions(): array
    {
        return [
            self::PAYMENT_SUBMITTED => 'Menunggu Verifikasi',
            self::PAYMENT_VERIFIED => 'Terverifikasi',
            self::PAYMENT_REJECTED => 'Ditolak',
        ];
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? $this->status;
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::paymentStatusOptions()[$this->payment_status] ?? $this->payment_status;
    }

    public function getFromTypeLabelAttribute(): string
    {
        return match ($this->from_type) {
            'gym' => 'Gym',
            'workout' => 'Workout',
            default => $this->from_type ?? '—',
        };
    }

    public function getToTypeLabelAttribute(): string
    {
        return match ($this->to_type) {
            'gym' => 'Gym',
            'workout' => 'Workout',
            default => $this->to_type,
        };
    }

    public function getFormattedToPriceAttribute(): string
    {
        return 'Rp '.number_format($this->to_package_price, 0, ',', '.');
    }

    public function getFormattedFromPriceAttribute(): string
    {
        if ($this->from_package_price === null) {
            return '—';
        }

        return 'Rp '.number_format($this->from_package_price, 0, ',', '.');
    }

    public function getPaymentProofUrlAttribute(): ?string
    {
        if (! $this->payment_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->payment_proof_path);
    }

    public function isAwaitingReview(): bool
    {
        return $this->status === self::STATUS_PENDING
            && $this->payment_status === self::PAYMENT_SUBMITTED;
    }
}
