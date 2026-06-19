<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $origin_city
 * @property string $destination_city
 * @property float $base_rate
 * @property float $per_kg_rate
 * @property float $express_multiplier
 * @property float $overnight_multiplier
 * @property bool $is_active
 */
#[Fillable(['origin_city', 'destination_city', 'base_rate', 'per_kg_rate', 'express_multiplier', 'overnight_multiplier', 'is_active'])]
class ShippingZone extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'base_rate'             => 'decimal:2',
            'per_kg_rate'           => 'decimal:2',
            'express_multiplier'    => 'decimal:2',
            'overnight_multiplier'  => 'decimal:2',
            'is_active'             => 'boolean',
        ];
    }

    /**
     * Calculate shipping charge based on zone, weight, and delivery mode.
     */
    public static function calculate(string $originCity, string $destinationCity, float $weight, string $deliveryMode): float
    {
        /** @var ShippingZone|null $zone */
        $zone = self::where('origin_city', $originCity)
            ->where('destination_city', $destinationCity)
            ->where('is_active', true)
            ->first();

        // Fallback defaults if no zone configured
        $baseRate       = $zone ? (float) $zone->base_rate : 60.00;
        $perKgRate      = $zone ? (float) $zone->per_kg_rate : 20.00;
        $expressMulti   = $zone ? (float) $zone->express_multiplier : 1.80;
        $overnightMulti = $zone ? (float) $zone->overnight_multiplier : 3.50;

        // Weight charge: first 1 kg included
        $weightCharge = $weight > 1.0 ? ceil($weight - 1.0) * $perKgRate : 0.0;
        $total = $baseRate + $weightCharge;

        return match ($deliveryMode) {
            'express'   => round($total * $expressMulti, 2),
            'overnight' => round($total * $overnightMulti, 2),
            default     => round($total, 2), // standard
        };
    }
}
