<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Models\Concerns\LogsPanelActivity;
use App\Support\MembershipPackage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class MembershipRegistration extends Model
{
    use HasAutoCode;
    use LogsPanelActivity;

    public static function autoCodePrefix(): string
    {
        return 'REG';
    }

    public const STATUS_PENDING = 'pending';

    public const STATUS_CONTACTED = 'contacted';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const PAYMENT_PENDING = 'pending';

    public const PAYMENT_SUBMITTED = 'submitted';

    public const PAYMENT_VERIFIED = 'verified';

    public const PAYMENT_REJECTED = 'rejected';

    protected $fillable = [
        'code',
        'user_id',
        'type',
        'package_slug',
        'package_name',
        'package_price',
        'with_pt',
        'name',
        'first_name',
        'last_name',
        'email',
        'phone',
        'whatsapp',
        'birth_date',
        'gender',
        'age',
        'height_cm',
        'weight_kg',
        'address',
        'city',
        'province',
        'postal_code',
        'need_for_exercise',
        'has_illness',
        'illness_description',
        'under_doctor_supervision',
        'has_injury',
        'injury_description',
        'injury_recurrence',
        'previous_sports',
        'notes',
        'status',
        'access_token',
        'account_setup_token',
        'account_setup_token_expires_at',
        'payment_status',
        'payment_submitted_at',
        'payment_verified_at',
        'payment_proof_path',
    ];

    protected $casts = [
        'birth_date' => 'date',
        'package_price' => 'integer',
        'with_pt' => 'boolean',
        'age' => 'integer',
        'height_cm' => 'integer',
        'weight_kg' => 'integer',
        'account_setup_token_expires_at' => 'datetime',
        'payment_submitted_at' => 'datetime',
        'payment_verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function packageChanges(): HasMany
    {
        return $this->hasMany(MembershipPackageChange::class);
    }

    public function memberPackages(): HasMany
    {
        return $this->hasMany(MemberPackage::class);
    }

    public function activeMemberPackages(): HasMany
    {
        return $this->hasMany(MemberPackage::class)->currentlyValid();
    }

    public static function statusOptions(): array
    {
        return [
            self::STATUS_PENDING => 'Menunggu',
            self::STATUS_CONTACTED => 'Sudah Dihubungi',
            self::STATUS_APPROVED => 'Disetujui',
            self::STATUS_REJECTED => 'Ditolak',
        ];
    }

    public static function paymentStatusOptions(): array
    {
        return [
            self::PAYMENT_PENDING => 'Menunggu Pembayaran',
            self::PAYMENT_SUBMITTED => 'Menunggu Verifikasi',
            self::PAYMENT_VERIFIED => 'Pembayaran Terverifikasi',
            self::PAYMENT_REJECTED => 'Pembayaran Ditolak',
        ];
    }

    public function scopeAwaitingPaymentReview($query)
    {
        return $query->whereIn('payment_status', [
            self::PAYMENT_PENDING,
            self::PAYMENT_SUBMITTED,
        ]);
    }

    public function isAwaitingPaymentReview(): bool
    {
        return in_array($this->payment_status, [
            self::PAYMENT_PENDING,
            self::PAYMENT_SUBMITTED,
        ], true);
    }

    public function isVerified(): bool
    {
        return $this->payment_status === self::PAYMENT_VERIFIED
            && $this->status === self::STATUS_APPROVED;
    }

    public function canCreateAccount(): bool
    {
        if ($this->user_id) {
            return false;
        }

        if (! in_array($this->payment_status, [self::PAYMENT_SUBMITTED, self::PAYMENT_VERIFIED], true)) {
            return false;
        }

        return $this->account_setup_token
            && $this->account_setup_token_expires_at
            && $this->account_setup_token_expires_at->isFuture();
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return self::paymentStatusOptions()[$this->payment_status] ?? $this->payment_status;
    }

    public function getStatusLabelAttribute(): string
    {
        return self::statusOptions()[$this->status] ?? $this->status;
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'gym' => 'IBF Muslimah Gym',
            'workout' => 'IBF Workout',
            default => $this->type,
        };
    }

    public function includesPersonalTrainer(): bool
    {
        return MembershipPackage::includesPersonalTrainer(
            $this->type,
            $this->package_slug,
            (bool) $this->with_pt
        );
    }

    public function getGenderLabelAttribute(): string
    {
        return match ($this->gender) {
            'perempuan' => 'Perempuan',
            'laki_laki' => 'Laki-laki',
            default => $this->gender ?? '—',
        };
    }

    public function getYesNoLabel(?string $value): string
    {
        return match ($value) {
            'ya' => 'Ya',
            'tidak' => 'Tidak',
            default => $value ?? '—',
        };
    }

    public function getInjuryRecurrenceLabelAttribute(): string
    {
        return match ($this->injury_recurrence) {
            'tidak_kambuh' => 'Tidak pernah kambuh',
            'selalu_kambuh' => 'Selalu kambuh',
            'kambuh_bertahap' => 'Kambuh secara bertahap',
            default => $this->injury_recurrence ?? '—',
        };
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format($this->package_price, 0, ',', '.');
    }

    public function getFullAddressAttribute(): string
    {
        return collect([
            $this->address,
            $this->city,
            $this->province,
            $this->postal_code,
        ])->filter()->implode(', ');
    }

    public function getPaymentProofUrlAttribute(): ?string
    {
        if (! $this->payment_proof_path) {
            return null;
        }

        return Storage::disk('public')->url($this->payment_proof_path);
    }
}
