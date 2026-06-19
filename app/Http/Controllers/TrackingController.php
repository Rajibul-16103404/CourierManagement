<?php

namespace App\Http\Controllers;

use App\Models\Shipment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class TrackingController extends Controller
{
    /**
     * Show the public tracking search page.
     */
    public function track(Request $request): Response
    {
        $trackingNumber = $request->query('code');
        $shipment = null;

        if ($trackingNumber) {
            $shipment = Shipment::where('tracking_number', $trackingNumber)
                ->with(['logs' => function ($q) {
                    $q->orderBy('created_at', 'desc');
                }])
                ->first();
        }

        return Inertia::render('shipments/Track', [
            'shipment' => $shipment,
            'searchedCode' => $trackingNumber,
        ]);
    }

    /**
     * Show tracking info for a specific tracking number.
     */
    public function show(string $trackingNumber): Response
    {
        $shipment = Shipment::where('tracking_number', $trackingNumber)
            ->with(['logs' => function ($q) {
                $q->orderBy('created_at', 'desc');
            }])
            ->first();

        if (!$shipment) {
            abort(404, 'Invalid tracking number.');
        }

        return Inertia::render('shipments/Track', [
            'shipment' => $shipment,
            'searchedCode' => $trackingNumber,
        ]);
    }

    /**
     * Show the authenticated dashboard tracking search page.
     */
    public function dashboardTrack(Request $request): Response
    {
        $trackingNumber = $request->query('code');
        $shipment = null;
        $user = $request->user();

        if ($trackingNumber) {
            $shipment = Shipment::where('tracking_number', $trackingNumber)
                ->with(['logs' => function ($q) {
                    $q->orderBy('created_at', 'desc');
                }])
                ->first();

            if ($shipment) {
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
            }
        }

        return Inertia::render('shipments/DashboardTrack', [
            'shipment' => $shipment,
            'searchedCode' => $trackingNumber,
        ]);
    }

    /**
     * Show authenticated dashboard tracking info for a specific tracking number.
     */
    public function dashboardShow(Request $request, string $trackingNumber): Response
    {
        $user = $request->user();
        $shipment = Shipment::where('tracking_number', $trackingNumber)
            ->with(['logs' => function ($q) {
                $q->orderBy('created_at', 'desc');
            }])
            ->first();

        if (!$shipment) {
            abort(404, 'Invalid tracking number.');
        }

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

        return Inertia::render('shipments/DashboardTrack', [
            'shipment' => $shipment,
            'searchedCode' => $trackingNumber,
        ]);
    }
}
