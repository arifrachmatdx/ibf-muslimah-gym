<?php

namespace App\Models;

use App\Models\Concerns\HasAutoCode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProgressProfile extends Model
{
    use HasAutoCode;

    public static function autoCodePrefix(): string
    {
        return 'MPP';
    }

    protected $fillable = [
        'code',
        'user_id',
        'membership_registration_id',
        'baseline_weight_kg',
        'baseline_note',
        'baseline_updated_by_trainer_id',
        'baseline_updated_at',
    ];

    protected $casts = [
        'baseline_weight_kg' => 'float',
        'baseline_updated_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(MembershipRegistration::class, 'membership_registration_id');
    }

    public function updatedByTrainer(): BelongsTo
    {
        return $this->belongsTo(Trainer::class, 'baseline_updated_by_trainer_id');
    }

    public function getFormattedBaselineWeightAttribute(): string
    {
        if ($this->baseline_weight_kg === null) {
            return '—';
        }

        return rtrim(rtrim(number_format($this->baseline_weight_kg, 1, ',', '.'), '0'), ',').' kg';
    }
}
