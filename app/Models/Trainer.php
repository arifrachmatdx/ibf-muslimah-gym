<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trainer extends Model
{
    use HasAutoCode;

    public static function autoCodePrefix(): string
    {
        return 'PT';
    }

    protected $fillable = [
        'code',
        'user_id',
        'name',
        'specialty',
        'phone',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ClassScheduleSession::class);
    }

    /**
     * Sesi di mana PT ini di-assign sebagai PT utama atau kedua.
     */
    public function assignedSessions(): Builder
    {
        return ClassScheduleSession::query()
            ->where(function (Builder $query): void {
                $query->where('trainer_id', $this->id)
                    ->orWhere('secondary_trainer_id', $this->id);
            });
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(SessionFeedback::class);
    }

    public function initials(): string
    {
        $parts = preg_split('/\s+/', trim($this->name)) ?: [];

        $letters = collect($parts)
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        return $letters !== '' ? $letters : 'PT';
    }

    public function whatsappUrl(): ?string
    {
        if (! filled($this->phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $this->phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        return 'https://wa.me/'.$digits;
    }
}
