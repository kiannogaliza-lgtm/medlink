<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequest extends Model
{
    public const STATUSES = ['Pending', 'Approved', 'Ordered', 'Received', 'Cancelled'];

    protected $fillable = [
        'pr_number',
        'medicine_id',
        'medicine_name',
        'unit',
        'current_stock',
        'reorder_level',
        'requested_quantity',
        'priority',
        'supplier',
        'status',
        'notes',
        'requested_by',
        'received_batch_number',
        'received_at',
    ];

    protected $casts = [
        'current_stock'      => 'integer',
        'reorder_level'      => 'integer',
        'requested_quantity' => 'integer',
        'received_at'        => 'datetime',
    ];

    public function medicine(): BelongsTo
    {
        return $this->belongsTo(Medicine::class);
    }

    public static function nextPrNumber(): string
    {
        $prefix = 'PR-' . now()->format('Ymd') . '-';
        $count = static::where('pr_number', 'like', $prefix . '%')->count() + 1;

        do {
            $candidate = $prefix . str_pad((string) $count, 3, '0', STR_PAD_LEFT);
            $count++;
        } while (static::where('pr_number', $candidate)->exists());

        return $candidate;
    }
}
