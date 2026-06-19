<?php

namespace Tests\Feature;

use App\Models\ShippingZone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShippingZoneTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test ShippingZone pricing calculation for standard delivery.
     */
    public function test_shipping_charge_calculation_with_zone(): void
    {
        ShippingZone::create([
            'origin_city' => 'Dhaka',
            'destination_city' => 'Chittagong',
            'base_rate' => 80.00,
            'per_kg_rate' => 30.00,
            'express_multiplier' => 1.50,
            'overnight_multiplier' => 2.50,
            'is_active' => true,
        ]);

        // 1 kg (base rate only)
        $charge1 = ShippingZone::calculate('Dhaka', 'Chittagong', 1.0, 'standard');
        $this->assertEquals(80.00, $charge1);

        // 3.5 kg (1 kg included, ceil(2.5) = 3 kg extra)
        // 80.00 + (3 * 30.00) = 170.00 BDT
        $charge2 = ShippingZone::calculate('Dhaka', 'Chittagong', 3.5, 'standard');
        $this->assertEquals(170.00, $charge2);
    }

    /**
     * Test express and overnight delivery multiplier application.
     */
    public function test_shipping_charge_calculation_with_multipliers(): void
    {
        ShippingZone::create([
            'origin_city' => 'Dhaka',
            'destination_city' => 'Sylhet',
            'base_rate' => 100.00,
            'per_kg_rate' => 50.00,
            'express_multiplier' => 1.50,
            'overnight_multiplier' => 2.50,
            'is_active' => true,
        ]);

        // Express: (100.00 + 0) * 1.50 = 150.00
        $expressCharge = ShippingZone::calculate('Dhaka', 'Sylhet', 1.0, 'express');
        $this->assertEquals(150.00, $expressCharge);

        // Overnight: (100.00 + 0) * 2.50 = 250.00
        $overnightCharge = ShippingZone::calculate('Dhaka', 'Sylhet', 1.0, 'overnight');
        $this->assertEquals(250.00, $overnightCharge);
    }

    /**
     * Test calculation falls back to default rates when no zone is matched.
     */
    public function test_shipping_charge_calculation_falls_back_without_zone(): void
    {
        // No zones created in DB
        
        // 1.0 kg (base rate default = 60.00)
        $charge1 = ShippingZone::calculate('Barishal', 'Khulna', 1.0, 'standard');
        $this->assertEquals(60.00, $charge1);

        // 2.5 kg (base rate 60.00, extra weight ceil(1.5) = 2 kg * default per kg 20.00 = 40.00 -> total 100.00)
        $charge2 = ShippingZone::calculate('Barishal', 'Khulna', 2.5, 'standard');
        $this->assertEquals(100.00, $charge2);
    }

    /**
     * Test inactive shipping zones are ignored for calculation.
     */
    public function test_inactive_shipping_zone_is_ignored(): void
    {
        ShippingZone::create([
            'origin_city' => 'Dhaka',
            'destination_city' => 'Rajshahi',
            'base_rate' => 150.00,
            'per_kg_rate' => 80.00,
            'express_multiplier' => 2.00,
            'overnight_multiplier' => 3.00,
            'is_active' => false, // inactive
        ]);

        // Should fall back to default since zone is inactive
        $charge = ShippingZone::calculate('Dhaka', 'Rajshahi', 1.0, 'standard');
        $this->assertEquals(60.00, $charge);
    }
}
