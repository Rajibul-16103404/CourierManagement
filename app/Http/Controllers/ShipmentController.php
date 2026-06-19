<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreShipmentRequest;
use App\Http\Requests\UpdateShipmentStatusRequest;
use App\Models\Shipment;
use App\Models\ShipmentLog;
use App\Models\ShippingZone;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class ShipmentController extends Controller
{
    /**
     * Display a listing of shipments based on user role and filters.
     */
    public function index(Request $request): Response
    {
        $user = $request->user();
        $query = Shipment::query();

        // Role-based filtering
        if ($user->isRider()) {
            $query->where('rider_id', $user->id);
        } elseif ($user->isCustomer()) {
            $roleType = $request->get('role_type', 'receiver');
            if ($roleType === 'sender') {
                $phoneDigits = preg_replace('/[^0-9]/', '', $user->phone ?? '');
                $query->where(function ($q) use ($user, $phoneDigits) {
                    $q->where('created_by', $user->id);
                    if (! empty($phoneDigits)) {
                        $q->orWhere('sender_phone', $user->phone)
                          ->orWhereRaw("replace(sender_phone, '-', '') = ?", [$phoneDigits]);
                    }
                });
            } else {
                $phoneDigits = preg_replace('/[^0-9]/', '', $user->phone ?? '');
                $query->where(function ($q) use ($user, $phoneDigits) {
                    if (! empty($phoneDigits)) {
                        $q->where('recipient_phone', $user->phone)
                          ->orWhereRaw("replace(recipient_phone, '-', '') = ?", [$phoneDigits]);
                    } else {
                        $q->where('recipient_phone', $user->phone ?? '___NO_PHONE___');
                    }
                });
            }
        }

        // Search filter
        if ($request->filled('search')) {
            $search = $request->string('search');
            $query->where(function ($q) use ($search) {
                $q->where('tracking_number', 'like', "%{$search}%")
                  ->orWhere('sender_phone', 'like', "%{$search}%")
                  ->orWhere('recipient_phone', 'like', "%{$search}%")
                  ->orWhere('recipient_name', 'like', "%{$search}%");
            });
        }

        // Status filter
        if ($request->filled('status') && $request->get('status') !== 'all') {
            $query->where('status', $request->get('status'));
        }

        $shipments = $query->with('rider', 'creator')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('shipments/Index', [
            'shipments' => $shipments,
            'filters' => $request->only(['search', 'status', 'role_type']),
        ]);
    }

    /**
     * Show the form for booking a new shipment.
     */
    public function create(Request $request): Response
    {
        return Inertia::render('shipments/Create');
    }

    /**
     * Store a newly created shipment.
     */
    public function store(StoreShipmentRequest $request): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validated();

        // Resolve sender city and origin branch dynamically (especially for customers without a fixed branch)
        $senderCity = $user->branch?->city ?? 'Dhaka';
        $originBranchId = $user->branch_id;

        $branches = \App\Models\Branch::where('is_active', true)->get();
        foreach ($branches as $branch) {
            if (stripos($validated['sender_address'], $branch->city) !== false || stripos($validated['sender_address'], $branch->name) !== false) {
                $senderCity = $branch->city;
                $originBranchId = $branch->id;
                break;
            }
        }

        // Calculate shipping charge from zone table
        $shippingCharge = ShippingZone::calculate(
            $senderCity,
            $validated['recipient_city'],
            (float) $validated['weight'],
            $validated['delivery_mode']
        );

        // Generate unique tracking number
        $trackingNumber = 'SW-' . now()->year . '-' . strtoupper(Str::random(4)) . rand(100, 999);

        $codAmount = $validated['payment_method'] === 'prepaid' ? 0.00 : (float) ($validated['cod_amount'] ?? 0.00);

        $shipment = Shipment::create([
            ...$validated,
            'tracking_number'   => $trackingNumber,
            'shipping_charge'   => $shippingCharge,
            'cod_amount'        => $codAmount,
            'status'            => 'pending',
            'created_by'        => $user->id,
            'origin_branch_id'  => $originBranchId,
        ]);

        ShipmentLog::create([
            'shipment_id' => $shipment->id,
            'status'      => 'pending',
            'location'    => $senderCity,
            'notes'       => 'Shipment booked and pending pickup.',
            'user_id'     => $user->id,
        ]);

        Inertia::flash('toast', [
            'type'    => 'success',
            'message' => "Shipment booked! Tracking: {$trackingNumber}",
        ]);

        return to_route('shipments.show', $shipment);
    }

    /**
     * Display the specified shipment.
     */
    public function show(Shipment $shipment, Request $request): Response
    {
        $user = $request->user();

        // Authorization checks
        if ($user->isCustomer()) {
            $phoneDigitsUser = preg_replace('/[^0-9]/', '', $user->phone ?? '');
            $phoneDigitsRecipient = preg_replace('/[^0-9]/', '', $shipment->recipient_phone ?? '');
            $phoneDigitsSender = preg_replace('/[^0-9]/', '', $shipment->sender_phone ?? '');
            
            $isRecipient = ! empty($phoneDigitsUser) && $phoneDigitsUser === $phoneDigitsRecipient;
            $isSender = ($shipment->created_by === $user->id) || (! empty($phoneDigitsUser) && $phoneDigitsUser === $phoneDigitsSender);
            
            if (! $isRecipient && ! $isSender) {
                abort(403, 'Unauthorized access to this shipment.');
            }
        }

        if ($user->isRider() && $shipment->rider_id !== $user->id) {
            abort(403, 'Unauthorized access to this shipment.');
        }

        $shipment->load(['rider', 'creator', 'logs.user']);
        $riders = $user->isAdmin() ? User::where('role', 'rider')->get(['id', 'name', 'email']) : [];

        return Inertia::render('shipments/Show', [
            'shipment' => $shipment,
            'riders' => $riders,
        ]);
    }

    /**
     * Update the shipment's transit/delivery status.
     */
    public function updateStatus(Shipment $shipment, UpdateShipmentStatusRequest $request): RedirectResponse
    {
        $user = $request->user();

        // Only Admin or assigned Rider can update status
        if (!$user->isAdmin() && ($user->isRider() && $shipment->rider_id !== $user->id)) {
            abort(403, 'Unauthorized to update shipment status.');
        }

        $validated = $request->validated();

        $shipment->update([
            'status' => $validated['status'],
        ]);

        // Create log entry
        ShipmentLog::create([
            'shipment_id' => $shipment->id,
            'status' => $validated['status'],
            'location' => $validated['location'],
            'notes' => $validated['notes'] ?? "Status updated to " . str_replace('_', ' ', $validated['status']),
            'user_id' => $user->id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Shipment status updated successfully.'),
        ]);

        return to_route('shipments.show', $shipment);
    }

    /**
     * Assign a rider to the shipment.
     */
    public function assignRider(Shipment $shipment, Request $request): RedirectResponse
    {
        $request->validate([
            'rider_id' => ['required', 'exists:users,id'],
        ]);

        $user = $request->user();

        if (!$user->isAdmin()) {
            abort(403, 'Only admins can assign riders.');
        }

        $rider = User::findOrFail($request->get('rider_id'));
        if (!$rider->isRider()) {
            abort(422, 'Selected user is not a delivery rider.');
        }

        $shipment->update([
            'rider_id' => $rider->id,
        ]);

        // Create Log entry for assignment
        ShipmentLog::create([
            'shipment_id' => $shipment->id,
            'status' => $shipment->status,
            'location' => 'Sorting Office',
            'notes' => "Rider Assigned: {$rider->name}",
            'user_id' => $user->id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __("Rider {$rider->name} assigned successfully."),
        ]);

        return to_route('shipments.show', $shipment);
    }

    /**
     * Cancel (delete) the shipment.
     */
    public function destroy(Shipment $shipment, Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->isCustomer()) {
            abort(403, 'Customers cannot cancel bookings.');
        }

        if (!$user->isAdmin() && $shipment->created_by !== $user->id) {
            abort(403, 'Unauthorized.');
        }

        if ($shipment->status === 'delivered') {
            abort(422, 'Cannot cancel a delivered shipment.');
        }

        // Cancel instead of hard delete, or mark status as cancelled
        $shipment->update(['status' => 'cancelled']);

        ShipmentLog::create([
            'shipment_id' => $shipment->id,
            'status' => 'cancelled',
            'location' => 'System',
            'notes' => 'Shipment cancelled by user.',
            'user_id' => $user->id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Shipment cancelled successfully.'),
        ]);

        return to_route('dashboard');
    }

    /**
     * Auto-calculate delivery charges.
     */
    private function calculateShippingCharge(float $weight, string $deliveryMode): float
    {
        // Base cost: standard (60 BDT), express (120 BDT), overnight (250 BDT)
        $baseCharges = [
            'standard' => 60.00,
            'express' => 120.00,
            'overnight' => 250.00,
        ];

        $base = $baseCharges[$deliveryMode] ?? 60.00;

        // Weight charge: First 1kg is included. Additional kg is 40 BDT/kg.
        $weightCharge = 0.00;
        if ($weight > 1.0) {
            $weightCharge = ceil($weight - 1.0) * 40.00;
        }

        return $base + $weightCharge;
    }
}
