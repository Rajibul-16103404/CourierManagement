<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'shipment_id',
    'status',
    'location',
    'notes',
    'user_id',
])]
class ShipmentLog extends Model
{
    use HasFactory;

    /**
     * Get the shipment this log belongs to.
     */
    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    /**
     * Get the user who made the status update.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
