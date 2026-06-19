<?php

namespace Database\Seeders;

use App\Models\ShippingZone;
use Illuminate\Database\Seeder;

class ShippingZoneSeeder extends Seeder
{
    public function run(): void
    {
        $cities = ['Dhaka', 'Chittagong', 'Sylhet', 'Khulna', 'Rajshahi', 'Barisal', 'Rangpur', 'Mymensingh', 'Comilla', 'Narayanganj'];

        // Define zone pricing tiers
        // Tier 1: Same region (e.g. Dhaka → Narayanganj) — cheap
        // Tier 2: Adjacent division (e.g. Dhaka → Chittagong) — mid
        // Tier 3: Far division (e.g. Dhaka → Sylhet, Rajshahi) — higher
        $pricingMatrix = [
            'Dhaka' => [
                'Dhaka'        => [50,  15, 1.70, 3.20],
                'Narayanganj'  => [55,  15, 1.70, 3.20],
                'Gazipur'      => [55,  15, 1.70, 3.20],
                'Chittagong'   => [90,  20, 1.80, 3.50],
                'Comilla'      => [75,  18, 1.75, 3.30],
                'Sylhet'       => [100, 22, 1.90, 3.60],
                'Khulna'       => [95,  20, 1.80, 3.50],
                'Rajshahi'     => [100, 22, 1.90, 3.60],
                'Barisal'      => [90,  20, 1.80, 3.50],
                'Rangpur'      => [105, 25, 2.00, 3.80],
                'Mymensingh'   => [70,  17, 1.75, 3.30],
            ],
            'Chittagong' => [
                'Dhaka'        => [90,  20, 1.80, 3.50],
                'Chittagong'   => [50,  15, 1.70, 3.20],
                'Comilla'      => [70,  18, 1.75, 3.30],
                'Sylhet'       => [100, 22, 1.90, 3.60],
                'Khulna'       => [110, 25, 2.00, 3.80],
                'Rajshahi'     => [115, 25, 2.00, 3.80],
                'Barisal'      => [100, 22, 1.90, 3.60],
                'Rangpur'      => [120, 28, 2.10, 4.00],
                'Mymensingh'   => [95,  20, 1.80, 3.50],
                'Narayanganj'  => [85,  20, 1.80, 3.50],
            ],
            'Sylhet' => [
                'Dhaka'        => [100, 22, 1.90, 3.60],
                'Chittagong'   => [100, 22, 1.90, 3.60],
                'Sylhet'       => [50,  15, 1.70, 3.20],
                'Khulna'       => [120, 28, 2.10, 4.00],
                'Rajshahi'     => [115, 25, 2.00, 3.80],
                'Barisal'      => [110, 25, 2.00, 3.80],
                'Comilla'      => [80,  18, 1.75, 3.30],
                'Mymensingh'   => [90,  20, 1.80, 3.50],
                'Narayanganj'  => [95,  20, 1.80, 3.50],
            ],
            'Khulna' => [
                'Dhaka'        => [95,  20, 1.80, 3.50],
                'Chittagong'   => [110, 25, 2.00, 3.80],
                'Sylhet'       => [120, 28, 2.10, 4.00],
                'Khulna'       => [50,  15, 1.70, 3.20],
                'Rajshahi'     => [90,  20, 1.80, 3.50],
                'Barisal'      => [70,  17, 1.75, 3.30],
            ],
            'Rajshahi' => [
                'Dhaka'        => [100, 22, 1.90, 3.60],
                'Chittagong'   => [115, 25, 2.00, 3.80],
                'Sylhet'       => [115, 25, 2.00, 3.80],
                'Khulna'       => [90,  20, 1.80, 3.50],
                'Rajshahi'     => [50,  15, 1.70, 3.20],
                'Rangpur'      => [70,  17, 1.75, 3.30],
            ],
        ];

        foreach ($pricingMatrix as $origin => $destinations) {
            foreach ($destinations as $destination => [$base, $perKg, $expressMulti, $overnightMulti]) {
                ShippingZone::create([
                    'origin_city'           => $origin,
                    'destination_city'      => $destination,
                    'base_rate'             => $base,
                    'per_kg_rate'           => $perKg,
                    'express_multiplier'    => $expressMulti,
                    'overnight_multiplier'  => $overnightMulti,
                    'is_active'             => true,
                ]);
            }
        }
    }
}
