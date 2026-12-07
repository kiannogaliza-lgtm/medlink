<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MedicineBatch extends Model
{
    public const DISPOSAL_METHODS = [
        'Incineration / Burned',
        'Returned to Supplier / DOH',
        'Municipal Sanitary Landfill',
        'Pharmaceutical Waste Collection',
        'Chemical / Encapsulation Disposal',
        'Other',
    ];

    protected $fillable = [
        'medicine_id',
        'batch_number',
        'quantity',
        'initial_quantity',
        'release_date',
        'expiration_date',
        'disposed_at',
        'disposal_method',
        'disposal_location',
        'disposal_notes',
        'disposed_by',
    ];

    protected $casts = [
        'quantity'         => 'integer',
        'initial_quantity' => 'integer',
        'release_date'     => 'date',
        'expiration_date'  => 'date',
        'disposed_at'      => 'datetime',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    /**
     * Non-disposed batches with remaining stock that are NOT expired.
     */
    public function scopeActive(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();

        return $query->whereNull('medicine_batches.disposed_at')
            ->where('medicine_batches.quantity', '>', 0)
            ->where(function (Builder $q) use ($today) {
                $q->whereNull('medicine_batches.expiration_date')
                  ->orWhereDate('medicine_batches.expiration_date', '>', $today);
            });
    }

    /**
     * Non-disposed batches with remaining stock whose expiration_date <= today.
     */
    public function scopeExpired(Builder $query): Builder
    {
        $today = Carbon::today()->toDateString();

        return $query->whereNull('medicine_batches.disposed_at')
            ->where('medicine_batches.quantity', '>', 0)
            ->whereNotNull('medicine_batches.expiration_date')
            ->whereDate('medicine_batches.expiration_date', '<=', $today);
    }

    /**
     * Disposed batches (archived in Disposal Log).
     */
    public function scopeDisposed(Builder $query): Builder
    {
        return $query->whereNotNull('medicine_batches.disposed_at');
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expiration_date !== null
            && $this->expiration_date->lte(Carbon::today());
    }

    public function getIsExpiringSoonAttribute(): bool
    {
        if (!$this->expiration_date || $this->is_expired) {
            return false;
        }
        $days = SystemSetting::getInt('expiring_soon_days', 90);
        return $this->expiration_date->lte(Carbon::today()->addDays($days));
    }
}
