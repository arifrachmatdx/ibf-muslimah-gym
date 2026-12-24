<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use App\Support\CodeGenerator;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements FilamentUser
{
    use HasApiTokens, HasAutoCode, HasFactory, HasRoles, Notifiable;

    /** @var array<string, string> */
    public const ROLE_CODE_PREFIXES = [
        'super_admin' => 'ADM',
        'panel_user' => 'ADM',
        'owner' => 'OWN',
        'trainer' => 'TRN',
        'member' => 'MEM',
    ];

    /**
     * Temporary role hint used when creating a user before roles are attached.
     */
    public ?string $auto_code_role = null;

    public static function autoCodePrefix(): string
    {
        return 'MEM';
    }

    public static function prefixForRole(?string $role): string
    {
        if (! $role) {
            return self::autoCodePrefix();
        }

        return self::ROLE_CODE_PREFIXES[$role] ?? self::autoCodePrefix();
    }

    /**
     * @param  list<string>|null  $roles
     */
    public static function prefixForRoles(?array $roles): string
    {
        $roles ??= [];

        foreach (['super_admin', 'panel_user', 'owner', 'trainer', 'member'] as $role) {
            if (in_array($role, $roles, true)) {
                return self::prefixForRole($role);
            }
        }

        return self::autoCodePrefix();
    }

    public function resolveAutoCodePrefix(): string
    {
        if (filled($this->auto_code_role)) {
            return self::prefixForRole($this->auto_code_role);
        }

        if ($this->relationLoaded('roles') || $this->exists) {
            return self::prefixForRoles($this->getRoleNames()->all());
        }

        return self::autoCodePrefix();
    }

    public function refreshCodeFromRoles(bool $force = false): void
    {
        $prefix = self::prefixForRoles($this->getRoleNames()->all());
        $current = (string) ($this->code ?? '');

        $needsRefresh = $force
            || $current === ''
            || str_starts_with($current, 'USR-')
            || ! str_starts_with($current, $prefix.'-');

        if (! $needsRefresh) {
            return;
        }

        $date = $this->created_at?->copy() ?? now();
        $this->forceFill([
            'code' => CodeGenerator::next(static::class, $date, $prefix),
        ])->saveQuietly();
    }

    protected $fillable = [
        'name',
        'email',
        'password',
        'code',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    public function membershipRegistration(): HasOne
    {
        return $this->hasOne(MembershipRegistration::class);
    }

    public function memberPackages(): HasMany
    {
        return $this->hasMany(MemberPackage::class);
    }

    public function activeMemberPackages(): HasMany
    {
        return $this->hasMany(MemberPackage::class)->currentlyValid();
    }

    public function packageChanges(): HasMany
    {
        return $this->hasMany(MembershipPackageChange::class);
    }

    public function activePackageForType(string $type): ?MemberPackage
    {
        return $this->activeMemberPackages()
            ->where('type', $type)
            ->latest('starts_at')
            ->first();
    }

    public function hasActivePackageSlug(string $slug): bool
    {
        return $this->activeMemberPackages()
            ->where('package_slug', $slug)
            ->exists();
    }

    public function progressProfile(): HasOne
    {
        return $this->hasOne(MemberProgressProfile::class);
    }

    public function progressEntries(): HasMany
    {
        return $this->hasMany(MemberProgressEntry::class);
    }

    public function scheduleBookings(): HasMany
    {
        return $this->hasMany(MemberScheduleBooking::class);
    }

    public function trainer(): HasOne
    {
        return $this->hasOne(Trainer::class);
    }

    public function sessionFeedbacks(): HasMany
    {
        return $this->hasMany(SessionFeedback::class);
    }

    public function hasVerifiedMembership(): bool
    {
        $this->loadMissing('membershipRegistration');

        return (bool) $this->membershipRegistration?->isVerified();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->hasAnyRole(['super_admin', 'panel_user']),
            'member' => $this->hasRole('member'),
            'pt' => $this->hasRole('trainer') && (bool) $this->trainer?->is_active,
            'owner' => $this->hasRole('owner'),
            default => false,
        };
    }
}
