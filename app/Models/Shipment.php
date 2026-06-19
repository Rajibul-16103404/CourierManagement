<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'tracking_number',
    'sender_name', 'sender_phone', 'sender_address', 'sender_email',
    'recipient_name', 'recipient_phone', 'recipient_address', 'recipient_city', 'recipient_postal_code',
    'weight', 'type', 'delivery_mode', 'payment_method',
    'cod_amount', 'shipping_charge', 'status', 'notes',
    'rider_id', 'created_by',
    'origin_branch_id', 'current_hub_id',
    'otp_code', 'otp_verified_at', 'picked_up_at', 'delivered_at', 'delivery_proof',
])]
class Shipment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'weight'          => 'decimal:2',
            'cod_amount'      => 'decimal:2',
            'shipping_charge' => 'decimal:2',
            'otp_verified_at' => 'datetime',
            'picked_up_at'    => 'datetime',
            'delivered_at'    => 'datetime',
        ];
    }

    // ── OTP helpers ──────────────────────────────────────────────────────────

    /**
     * Generate a new 6-digit OTP and save it.
     */
    public function generateOtp(): string
    {
        $otp = str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $this->update(['otp_code' => $otp, 'otp_verified_at' => null]);

        return $otp;
    }

    /**
     * Verify the supplied OTP code.
     */
    public function verifyOtp(string $code): bool
    {
        if ($this->otp_code === $code && $this->otp_verified_at === null) {
            $this->update([
                'otp_verified_at' => now(),
                'status'          => 'delivered',
                'delivered_at'    => now(),
            ]);

            return true;
        }

        return false;
    }

    // ── Relationships ─────────────────────────────────────────────────────────

    public function rider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rider_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function originBranch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'origin_branch_id');
    }

    public function currentHub(): BelongsTo
    {
        return $this->belongsTo(Hub::class, 'current_hub_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(ShipmentLog::class)->orderBy('created_at', 'desc');
    }
}
