<?php

namespace Tests\Feature;

use App\Models\Shipment;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShipmentTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Test booking a new shipment as a merchant/customer.
     */
    public function test_authenticated_merchant_can_book_shipment()
    {
        ShippingZone::create([
            'origin_city' => 'Dhaka',
            'destination_city' => 'Dhaka',
            'base_rate' => 60.00,
            'per_kg_rate' => 40.00,
            'express_multiplier' => 1.80,
            'overnight_multiplier' => 3.50,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer);

        $response = $this->post(route('shipments.store'), [
            'sender_name' => 'Sarah Shipper',
            'sender_phone' => '01711122233',
            'sender_address' => '12 Banani',
            'sender_email' => 'customer@example.com',
            'recipient_name' => 'Michael Green',
            'recipient_phone' => '01822233344',
            'recipient_address' => '45 Dhanmondi',
            'recipient_city' => 'Dhaka',
            'weight' => 2.5, // 1kg included (60 BDT standard), 2kg extra (2 * 40 = 80 BDT) -> total 140 BDT
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'cod',
            'cod_amount' => 1500,
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('shipments', [
            'sender_name' => 'Sarah Shipper',
            'recipient_name' => 'Michael Green',
            'weight' => 2.5,
            'shipping_charge' => 140.00, // 60 + 2 * 40
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        // Check initial log
        $shipment = Shipment::first();
        $this->assertDatabaseHas('shipment_logs', [
            'shipment_id' => $shipment->id,
            'status' => 'pending',
            'user_id' => $customer->id,
        ]);
    }

    /**
     * Test booking resolves origin city and branch dynamically from sender address.
     */
    public function test_booking_resolves_origin_city_dynamically()
    {
        $chittagongBranch = \App\Models\Branch::create([
            'name' => 'Chittagong Central Branch',
            'city' => 'Chittagong',
            'address' => 'GEC Circle',
            'is_active' => true,
        ]);

        ShippingZone::create([
            'origin_city' => 'Chittagong',
            'destination_city' => 'Dhaka',
            'base_rate' => 100.00,
            'per_kg_rate' => 50.00,
            'express_multiplier' => 1.80,
            'overnight_multiplier' => 3.50,
            'is_active' => true,
        ]);

        $customer = User::factory()->create(['role' => 'customer']);
        $this->actingAs($customer);

        $response = $this->post(route('shipments.store'), [
            'sender_name' => 'Sarah Shipper',
            'sender_phone' => '01711122233',
            'sender_address' => 'GEC Circle, Chittagong',
            'sender_email' => 'customer@example.com',
            'recipient_name' => 'Michael Green',
            'recipient_phone' => '01822233344',
            'recipient_address' => '45 Dhanmondi',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'cod',
            'cod_amount' => 1500,
        ]);

        $response->assertRedirect();
        
        $this->assertDatabaseHas('shipments', [
            'sender_name' => 'Sarah Shipper',
            'recipient_name' => 'Michael Green',
            'weight' => 1.0,
            'shipping_charge' => 100.00, // Chittagong to Dhaka rate
            'origin_branch_id' => $chittagongBranch->id,
            'created_by' => $customer->id,
        ]);
    }

    /**
     * Test that admins can assign a rider to a shipment.
     */
    public function test_admin_can_assign_rider_to_shipment()
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $rider = User::factory()->create(['role' => 'rider']);
        $customer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'tracking_number' => 'SS-2026-TEST',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $this->actingAs($admin);

        $response = $this->put(route('shipments.assign', $shipment->id), [
            'rider_id' => $rider->id,
        ]);

        $response->assertRedirect();
        $this->assertEquals($rider->id, $shipment->fresh()->rider_id);

        // Check assignment log
        $this->assertDatabaseHas('shipment_logs', [
            'shipment_id' => $shipment->id,
            'notes' => "Rider Assigned: {$rider->name}",
            'user_id' => $admin->id,
        ]);
    }

    /**
     * Test that riders cannot assign riders.
     */
    public function test_rider_cannot_assign_rider()
    {
        $rider1 = User::factory()->create(['role' => 'rider']);
        $rider2 = User::factory()->create(['role' => 'rider']);
        $customer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'tracking_number' => 'SS-2026-TEST',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $this->actingAs($rider1);

        $response = $this->put(route('shipments.assign', $shipment->id), [
            'rider_id' => $rider2->id,
        ]);

        $response->assertStatus(403);
    }

    /**
     * Test status updates by assigned rider.
     */
    public function test_assigned_rider_can_update_status()
    {
        $rider = User::factory()->create(['role' => 'rider']);
        $customer = User::factory()->create(['role' => 'customer']);

        $shipment = Shipment::create([
            'tracking_number' => 'SS-2026-TEST',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'rider_id' => $rider->id,
            'created_by' => $customer->id,
        ]);

        $this->actingAs($rider);

        $response = $this->put(route('shipments.status', $shipment->id), [
            'status' => 'in_transit',
            'location' => 'Sorting Hub Dhaka',
            'notes' => 'Parcel is moving to sorting hub.',
        ]);

        $response->assertRedirect();
        $this->assertEquals('in_transit', $shipment->fresh()->status);

        $this->assertDatabaseHas('shipment_logs', [
            'shipment_id' => $shipment->id,
            'status' => 'in_transit',
            'location' => 'Sorting Hub Dhaka',
            'notes' => 'Parcel is moving to sorting hub.',
            'user_id' => $rider->id,
        ]);
    }

    /**
     * Test public tracking functionality.
     */
    public function test_public_tracking_works_for_valid_code()
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $shipment = Shipment::create([
            'tracking_number' => 'SS-2026-TRACK',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $response = $this->get(route('track.search', ['code' => 'SS-2026-TRACK']));
        $response->assertOk();
    }

    /**
     * Test that a customer can view shipments sent to their phone number.
     */
    public function test_customer_can_view_incoming_shipments(): void
    {
        $recipient = User::factory()->create([
            'role' => 'customer',
            'phone' => '01811-401002',
        ]);
        $customer = User::factory()->create(['role' => 'customer']);

        // Shipment with matching recipient phone
        $matchingShipment = Shipment::create([
            'tracking_number' => 'SW-2026-M1',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01811-401002',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        // Shipment with non-matching recipient phone
        $nonMatchingShipment = Shipment::create([
            'tracking_number' => 'SW-2026-M2',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01999-999999',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $this->actingAs($recipient);

        // Recipient can see listing
        $response = $this->get(route('shipments.index'));
        $response->assertOk();

        // Recipient can view matching shipment
        $responseShowMatch = $this->get(route('shipments.show', $matchingShipment));
        $responseShowMatch->assertOk();

        // Recipient cannot view non-matching shipment
        $responseShowNonMatch = $this->get(route('shipments.show', $nonMatchingShipment));
        $responseShowNonMatch->assertStatus(403);
    }

    /**
     * Test that guests cannot access the dashboard tracking page.
     */
    public function test_guests_cannot_access_dashboard_tracking(): void
    {
        $responseSearch = $this->get(route('dashboard.track.search'));
        $responseSearch->assertRedirect(route('login'));

        $responseShow = $this->get(route('dashboard.track.show', 'SW-2026-ANY'));
        $responseShow->assertRedirect(route('login'));
    }

    /**
     * Test that authenticated users can access the dashboard tracking page.
     */
    public function test_authenticated_users_can_access_dashboard_tracking(): void
    {
        $user = User::factory()->create(['role' => 'customer']);
        $this->actingAs($user);

        $response = $this->get(route('dashboard.track.search'));
        $response->assertOk();
    }

    /**
     * Test that customers can track their received shipments in the dashboard.
     */
    public function test_customer_can_track_received_shipment_in_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'phone' => '01800000000',
        ]);
        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-OWN',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $this->actingAs($customer);

        // Search track
        $responseSearch = $this->get(route('dashboard.track.search', ['code' => 'SW-2026-OWN']));
        $responseSearch->assertOk();

        // Show track
        $responseShow = $this->get(route('dashboard.track.show', 'SW-2026-OWN'));
        $responseShow->assertOk();
    }

    /**
     * Test that customers cannot track other customers' shipments in the dashboard.
     */
    public function test_customer_cannot_track_other_shipment_in_dashboard(): void
    {
        $customer = User::factory()->create([
            'role' => 'customer',
            'phone' => '01777777777',
        ]);
        $otherCustomer = User::factory()->create(['role' => 'customer']);
        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-OTHER',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $otherCustomer->id,
        ]);

        $this->actingAs($customer);

        // Search track should abort 403
        $responseSearch = $this->get(route('dashboard.track.search', ['code' => 'SW-2026-OTHER']));
        $responseSearch->assertStatus(403);

        // Show track should abort 403
        $responseShow = $this->get(route('dashboard.track.show', 'SW-2026-OTHER'));
        $responseShow->assertStatus(403);
    }

    /**
     * Test that a customer cannot cancel a shipment.
     */
    public function test_customer_cannot_cancel_shipment_booking(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-CANCEL',
            'sender_name' => 'Sender',
            'sender_phone' => '01700000000',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $this->actingAs($customer);

        $response = $this->delete(route('shipments.destroy', $shipment));
        $response->assertStatus(403);
        $this->assertNotEquals('cancelled', $shipment->fresh()->status);
    }

    /**
     * Test that a customer can view their created shipment even if they are not the recipient.
     */
    public function test_customer_can_view_created_shipment_if_sender(): void
    {
        $customer = User::factory()->create(['role' => 'customer', 'phone' => '01711122233']);
        $shipment = Shipment::create([
            'tracking_number' => 'SW-2026-VIEW',
            'sender_name' => 'Sender',
            'sender_phone' => '01711122233',
            'sender_address' => 'Address A',
            'recipient_name' => 'Recipient',
            'recipient_phone' => '01800000000',
            'recipient_address' => 'Address B',
            'recipient_city' => 'Dhaka',
            'weight' => 1.0,
            'type' => 'parcel',
            'delivery_mode' => 'standard',
            'payment_method' => 'prepaid',
            'shipping_charge' => 60.00,
            'status' => 'pending',
            'created_by' => $customer->id,
        ]);

        $this->actingAs($customer);

        $response = $this->get(route('shipments.show', $shipment));
        $response->assertOk();
    }
}
