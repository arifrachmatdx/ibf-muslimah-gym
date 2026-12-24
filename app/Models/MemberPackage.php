<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Support\MembershipPackage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class MemberPackage extends Model
{
    use HasAutoCode;

    public static function autoCodePrefix(): string
    {
        return 'MPK';
    }

    public const STATUS_ACTIVE = 'active';

    public const STATUS_REPLACED = 'replaced';

    public const STATUS_INACTIVE = 'inactive';

    public const STATUS_EXPIRED = 'expired';

    protected $fillable = [
        'code',
        'user_id',
        'membership_registration_id',
        'type',
        'package_slug',
        'package_name',
        'package_price',
        'with_pt',
        'status',
        'starts_at',
        'ends_at',
    ];

    protected $casts = [
        'package_price' => 'integer',
        'with_pt' => 'boolean',
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(MembershipRegistration::class, 'membership_registration_id');
    }

    public function packageChanges(): HasMany
    {
        return $this->hasMany(MembershipPackageChange::class, 'target_member_package_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    /**
     * Paket yang masih boleh dipakai (aktif & belum lewat ends_at).
     */
    public function scopeCurrentlyValid(Builder $query, ?Carbon $at = null): Builder
    {
        $at ??= now();

        return $query->active()
            ->where(function (Builder $inner) use ($at): void {
                $inner->whereNull('ends_at')
                    ->orWhere('ends_at', '>', $at);
            });
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isCurrentlyValid(?Carbon $at = null): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $at ??= now();

        return $this->ends_at === null || $this->ends_at->gt($at);
    }

    public function isDueForExpiry(?Carbon $at = null): bool
    {
        if (! $this->isActive() || ! $this->ends_at) {
            return false;
        }

        $at ??= now();

        return $this->ends_at->lte($at);
    }

    public function markExpired(?Carbon $endedAt = null): void
    {
        if (! $this->isActive()) {
            return;
        }

        $this->update([
            'status' => self::STATUS_EXPIRED,
            'ends_at' => $endedAt ?? $this->ends_at ?? now(),
        ]);
    }

    public function canChangeThisMonth(?\DateTimeInterface $at = null): bool
    {
        if (! $this->starts_at) {
            return false;
        }

        $at = $at ? Carbon::instance($at) : now();

        return $this->starts_at->isSameMonth($at) && $this->starts_at->isSameYear($at);
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'gym' => 'IBF Muslimah Gym',
            'workout' => 'IBF Workout',
            default => $this->type,
        };
    }

    public function getFormattedPriceAttribute(): string
    {
        return 'Rp '.number_format($this->package_price, 0, ',', '.');
    }

    public function getValidityLabelAttribute(): string
    {
        return MembershipPackage::validityLabel($this->package_slug);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => 'Aktif',
            self::STATUS_REPLACED => 'Diganti',
            self::STATUS_EXPIRED => 'Habis masa aktif',
            self::STATUS_INACTIVE => 'Tidak aktif',
            default => $this->status,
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
}
