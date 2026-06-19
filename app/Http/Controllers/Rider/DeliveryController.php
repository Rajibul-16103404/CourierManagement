<?php

namespace App\Http\Controllers\Rider;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use App\Models\ShipmentLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DeliveryController extends Controller
{
    /**
     * Rider's mobile delivery list.
     */
    public function index(Request $request): Response
    {
        $rider = $request->user();

        $deliveries = Shipment::where('rider_id', $rider->id)
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->with(['logs' => fn ($q) => $q->latest()->limit(1)])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        $todayCount     = Shipment::where('rider_id', $rider->id)->whereDate('created_at', today())->count();
        $deliveredToday = Shipment::where('rider_id', $rider->id)->where('status', 'delivered')->whereDate('delivered_at', today())->count();
        $pendingCount   = Shipment::where('rider_id', $rider->id)->whereIn('status', ['assigned', 'out_for_delivery'])->count();

        return Inertia::render('rider/Deliveries', [
            'deliveries'     => $deliveries,
            'todayCount'     => $todayCount,
            'deliveredToday' => $deliveredToday,
            'pendingCount'   => $pendingCount,
            'filters'        => $request->only(['status']),
        ]);
    }

    /**
     * Mark shipment as picked up from hub.
     */
    public function pickup(Request $request, Shipment $shipment): RedirectResponse
    {
        $rider = $request->user();

        if ($shipment->rider_id !== $rider->id) {
            abort(403);
        }

        if (! in_array($shipment->status, ['assigned', 'pending'])) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'This parcel cannot be picked up in its current state.']);

            return back();
        }

        $shipment->update([
            'status'       => 'out_for_delivery',
            'picked_up_at' => now(),
        ]);

        // Generate OTP for delivery confirmation
        $otp = $shipment->generateOtp();

        ShipmentLog::create([
            'shipment_id' => $shipment->id,
            'status'      => 'out_for_delivery',
            'location'    => $rider->hub?->name ?? $rider->branch?->city ?? 'Rider Location',
            'notes'       => "Picked up by rider {$rider->name}. OTP generated for delivery.",
            'user_id'     => $rider->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => "Parcel picked up. OTP generated: {$otp}"]);

        return back();
    }

    /**
     * Confirm delivery using OTP.
     */
    public function confirmDelivery(Request $request, Shipment $shipment): RedirectResponse
    {
        $rider = $request->user();

        if ($shipment->rider_id !== $rider->id) {
            abort(403);
        }

        $request->validate([
            'otp' => ['required', 'string', 'size:6'],
        ]);

        if (! $shipment->verifyOtp($request->otp)) {
            Inertia::flash('toast', ['type' => 'error', 'message' => 'Invalid or already-used OTP. Please try again.']);

            return back();
        }

        ShipmentLog::create([
            'shipment_id' => $shipment->id,
            'status'      => 'delivered',
            'location'    => $shipment->recipient_address,
            'notes'       => "Delivered successfully by {$rider->name}. OTP confirmed.",
            'user_id'     => $rider->id,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Delivery confirmed! Parcel marked as delivered.']);

        return back();
    }

    /**
     * JSON: get OTP for a shipment (for display on tracking page).
     */
    public function getOtp(Shipment $shipment): JsonResponse
    {
        // Only show OTP if it's out_for_delivery and not yet verified
        if ($shipment->status !== 'out_for_delivery' || $shipment->otp_verified_at !== null) {
            return response()->json(['otp' => null]);
        }

        return response()->json(['otp' => $shipment->otp_code]);
    }
}
