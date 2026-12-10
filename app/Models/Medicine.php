<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;

class Medicine extends Model
{
    protected $fillable = [
        'name',
        'category',
        'stock',
        'unit',
        'dosage',
        'dosage_times_per_day',
        'dosage_days',
        'min_age',
        'max_age',
        'reorder_level',
        'request_limit',
        'release_date',
        'expiration_date',
    ];

    protected $casts = [
        'stock' => 'integer',
        'reorder_level' => 'integer',
        'request_limit' => 'integer',
        'dosage_times_per_day' => 'integer',
        'dosage_days' => 'integer',
        'min_age' => 'integer',
        'max_age' => 'integer',
    ];

    /**
     * Human-readable age limit range, e.g. "12 - 65 yrs", "18+ yrs", "Up to 12 yrs", or "All ages".
     */
    public function getAgeLimitLabelAttribute(): string
    {
        if ($this->min_age !== null && $this->max_age !== null) {
            return "{$this->min_age} - {$this->max_age} yrs";
        } elseif ($this->min_age !== null) {
            return "{$this->min_age}+ yrs";
        } elseif ($this->max_age !== null) {
            return "Up to {$this->max_age} yrs";
        }
        return 'All ages';
    }

    /**
     * Check if a given patient age is suitable for this medicine.
     */
    public function isAgeAllowed(?int $age): bool
    {
        if ($age === null) {
            return true;
        }
        if ($this->min_age !== null && $age < $this->min_age) {
            return false;
        }
        if ($this->max_age !== null && $age > $this->max_age) {
            return false;
        }
        return true;
    }

    /**
     * Get the computed stock status.
     * - "In Stock" when stock > reorder_level
     * - "Low Stock" when stock > 0 but <= reorder_level
     * - "Critical" when stock is 0
     */
    public function getStatusAttribute(): string
    {
        if ($this->stock <= 0) {
            return 'Critical';
        }

        if ($this->stock <= $this->reorder_level) {
            return 'Low Stock';
        }

        return 'In Stock';
    }

    protected $appends = ['status', 'age_limit_label'];

    public function batches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class);
    }

    /**
     * Active (non-expired, non-disposed, qty > 0) batches ordered FEFO (earliest expiry first).
     */
    public function activeBatches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class)
            ->active()
            ->orderByRaw('CASE WHEN expiration_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expiration_date', 'asc')
            ->orderBy('id', 'asc');
    }

    /**
     * Expired (non-disposed, qty > 0, expiration_date <= today) batches.
     */
    public function expiredBatches(): HasMany
    {
        return $this->hasMany(MedicineBatch::class)
            ->expired()
            ->orderBy('expiration_date', 'asc');
    }

    /**
     * Recalculate medicine.stock and earliest active release/expiration date from non-expired batches.
     * Expired batches are automatically excluded from dispendable stock.
     */
    public function syncStockFromBatches(): void
    {
        if (!Schema::hasTable('medicine_batches')) {
            return;
        }

        // Auto-seed an initial batch if a medicine has stock (e.g. from seeder) but no batches yet
        if (!$this->batches()->exists()) {
            if ((int) $this->stock > 0) {
                $this->batches()->create([
                    'batch_number'     => 'BATCH-' . str_pad((string) $this->id, 3, '0', STR_PAD_LEFT) . '-01',
                    'quantity'         => (int) $this->stock,
                    'initial_quantity' => (int) $this->stock,
                    'release_date'     => $this->release_date,
                    'expiration_date'  => $this->expiration_date,
                ]);
            } else {
                return;
            }
        }

        $active = $this->activeBatches()->get();
        $totalActiveStock = (int) $active->sum('quantity');
        $earliest = $active->first();

        $this->stock = $totalActiveStock;
        if ($earliest) {
            $this->release_date = $earliest->release_date?->format('Y-m-d');
            $this->expiration_date = $earliest->expiration_date?->format('Y-m-d');
        } elseif ($totalActiveStock === 0) {
            // If all batches are expired or empty, keep earliest remaining non-disposed batch date for reference or clear if none
            $anyNonDisposed = $this->batches()->whereNull('disposed_at')->where('quantity', '>', 0)->orderBy('expiration_date', 'asc')->first();
            $this->release_date = $anyNonDisposed?->release_date?->format('Y-m-d');
            $this->expiration_date = $anyNonDisposed?->expiration_date?->format('Y-m-d');
        }
        $this->save();
    }

    /**
     * Deduct stock using FEFO (First-Expired, First-Out) strictly from non-expired batches.
     */
    public function deductFefo(int $qty): void
    {
        if ($qty <= 0) {
            return;
        }

        if (!Schema::hasTable('medicine_batches') || !$this->batches()->exists()) {
            $this->decrement('stock', $qty);
            return;
        }

        $remaining = $qty;
        $active = $this->activeBatches()->get();

        foreach ($active as $batch) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($batch->quantity, $remaining);
            $batch->decrement('quantity', $take);
            $remaining -= $take;
        }

        $this->syncStockFromBatches();
    }

    /**
     * Restore stock back to the earliest-expiring non-expired batch (or create/update one).
     */
    public function restoreFefo(int $qty): void
    {
        if ($qty <= 0) {
            return;
        }

        if (!Schema::hasTable('medicine_batches') || !$this->batches()->exists()) {
            $this->increment('stock', $qty);
            return;
        }

        $target = $this->batches()
            ->whereNull('disposed_at')
            ->where(function ($q) {
                $today = \Carbon\Carbon::today()->toDateString();
                $q->whereNull('expiration_date')->orWhereDate('expiration_date', '>', $today);
            })
            ->orderByRaw('CASE WHEN expiration_date IS NULL THEN 1 ELSE 0 END ASC')
            ->orderBy('expiration_date', 'asc')
            ->first();

        if ($target) {
            $target->increment('quantity', $qty);
        } else {
            $this->batches()->create([
                'batch_number'     => 'RET-' . now()->format('Ymd-His'),
                'quantity'         => $qty,
                'initial_quantity' => $qty,
                'release_date'     => $this->release_date,
                'expiration_date'  => $this->expiration_date,
            ]);
        }

        $this->syncStockFromBatches();
    }
}
