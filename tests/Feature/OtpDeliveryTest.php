<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OtpDeliveryTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test rider can mark assigned shipment as out_for_delivery (picked up) and generate OTP.
     */
    public function test_rider_can_pickup_shipment_and_generate_otp(): void
    {
        $rider = User::factory()->create(['role' => 'rider']);
        $customer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-PICK',
            'sender_name' => 'Sender Name',
            'sender_phone' => '01711122233',
            'sender_address' => 'Sender Addr',
            'recipient_name' => 'Recipient Name',
            'recipient_phone' => '01811122233',
            'recipient_address' => 'Recipient Addr',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'cod',
            'cod_amount' => 500,
            'shipping_charge' => 60,
            'status' => 'pending',
            'rider_id' => $rider->id,
            'created_by' => $customer->id,
        ]);

        $this->actingAs($rider);

        $response = $this->post(route('rider.deliveries.pickup', $shipment));

        $response->assertRedirect();
        
        $shipment->refresh();
        $this->assertEquals('out_for_delivery', $shipment->status);
        $this->assertNotNull($shipment->picked_up_at);
        $this->assertNotNull($shipment->otp_code);
        $this->assertEquals(6, strlen($shipment->otp_code));

        $this->assertDatabaseHas('shipment_logs', [
            'shipment_id' => $shipment->id,
            'status' => 'out_for_delivery',
            'user_id' => $rider->id,
        ]);
    }

    /**
     * Test other rider cannot pickup or confirm delivery of a shipment.
     */
    public function test_other_rider_cannot_pickup_or_confirm_delivery(): void
    {
        $rider = User::factory()->create(['role' => 'rider']);
        $otherRider = User::factory()->create(['role' => 'rider']);
        $customer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-PICK',
            'sender_name' => 'Sender Name',
            'sender_phone' => '01711122233',
            'sender_address' => 'Sender Addr',
            'recipient_name' => 'Recipient Name',
            'recipient_phone' => '01811122233',
            'recipient_address' => 'Recipient Addr',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'cod',
            'cod_amount' => 500,
            'shipping_charge' => 60,
            'status' => 'pending',
            'rider_id' => $rider->id,
            'created_by' => $customer->id,
        ]);

        // Attempt pickup as other rider
        $this->actingAs($otherRider);
        $response = $this->post(route('rider.deliveries.pickup', $shipment));
        $response->assertStatus(403);

        // Mark as out for delivery manually to test confirm
        $shipment->update([
            'status' => 'out_for_delivery',
            'otp_code' => '123456',
        ]);

        $response = $this->post(route('rider.deliveries.confirm', $shipment), [
            'otp' => '123456',
        ]);
        $response->assertStatus(403);
    }

    /**
     * Test rider can confirm delivery with a valid OTP.
     */
    public function test_rider_can_confirm_delivery_with_valid_otp(): void
    {
        $rider = User::factory()->create(['role' => 'rider']);
        $customer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-PICK',
            'sender_name' => 'Sender Name',
            'sender_phone' => '01711122233',
            'sender_address' => 'Sender Addr',
            'recipient_name' => 'Recipient Name',
            'recipient_phone' => '01811122233',
            'recipient_address' => 'Recipient Addr',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'cod',
            'cod_amount' => 500,
            'shipping_charge' => 60,
            'status' => 'out_for_delivery',
            'rider_id' => $rider->id,
            'created_by' => $customer->id,
            'otp_code' => '987654',
        ]);

        $this->actingAs($rider);

        $response = $this->post(route('rider.deliveries.confirm', $shipment), [
            'otp' => '987654',
        ]);

        $response->assertRedirect();

        $shipment->refresh();
        $this->assertEquals('delivered', $shipment->status);
        $this->assertNotNull($shipment->otp_verified_at);
        $this->assertNotNull($shipment->delivered_at);

        $this->assertDatabaseHas('shipment_logs', [
            'shipment_id' => $shipment->id,
            'status' => 'delivered',
            'user_id' => $rider->id,
        ]);
    }

    /**
     * Test rider cannot confirm delivery with an invalid OTP.
     */
    public function test_rider_cannot_confirm_delivery_with_invalid_otp(): void
    {
        $rider = User::factory()->create(['role' => 'rider']);
        $customer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-PICK',
            'sender_name' => 'Sender Name',
            'sender_phone' => '01711122233',
            'sender_address' => 'Sender Addr',
            'recipient_name' => 'Recipient Name',
            'recipient_phone' => '01811122233',
            'recipient_address' => 'Recipient Addr',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'cod',
            'cod_amount' => 500,
            'shipping_charge' => 60,
            'status' => 'out_for_delivery',
            'rider_id' => $rider->id,
            'created_by' => $customer->id,
            'otp_code' => '987654',
        ]);

        $this->actingAs($rider);

        $response = $this->post(route('rider.deliveries.confirm', $shipment), [
            'otp' => '111111',
        ]);

        $response->assertRedirect();
        
        $shipment->refresh();
        $this->assertEquals('out_for_delivery', $shipment->status);
        $this->assertNull($shipment->otp_verified_at);
    }
}
