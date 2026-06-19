<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Hub;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();

        return match (true) {
            $user->hasRole(['super_admin', 'admin']) => $this->adminDashboard($user),
            $user->isBranchManager()                 => $this->branchDashboard($user),
            $user->isHubManager()                    => $this->hubDashboard($user),
            $user->isRider()                         => $this->riderDashboard($user),
            default                                  => $this->customerDashboard($user),
        };
    }

    private function adminDashboard(User $user): Response
    {
        $stats = [
            'total_shipments'  => Shipment::count(),
            'pending'          => Shipment::where('status', 'pending')->count(),
            'in_transit'       => Shipment::whereIn('status', ['picked_up', 'in_transit', 'out_for_delivery'])->count(),
            'delivered'        => Shipment::where('status', 'delivered')->count(),
            'cancelled'        => Shipment::where('status', 'cancelled')->count(),
            'total_revenue'    => (float) Shipment::where('status', 'delivered')->sum('shipping_charge'),
            'cod_pending'      => (float) Shipment::whereIn('status', ['out_for_delivery'])->where('payment_method', 'cod')->sum('cod_amount'),
            'total_branches'   => Branch::count(),
            'total_hubs'       => Hub::count(),
            'total_riders'     => User::where('role', 'rider')->count(),
            'total_customers'  => User::where('role', 'customer')->count(),
        ];

        $recentShipments = Shipment::with(['rider', 'creator', 'originBranch'])
            ->latest()->limit(8)->get();

        return Inertia::render('Dashboard', [
            'stats'           => $stats,
            'recentShipments' => $recentShipments,
            'role'            => $user->role,
        ]);
    }

    private function branchDashboard(User $user): Response
    {
        $branchId = $user->branch_id;

        $stats = [
            'total_shipments' => Shipment::where('origin_branch_id', $branchId)->count(),
            'pending'         => Shipment::where('origin_branch_id', $branchId)->where('status', 'pending')->count(),
            'in_transit'      => Shipment::where('origin_branch_id', $branchId)->whereIn('status', ['picked_up', 'in_transit', 'out_for_delivery'])->count(),
            'delivered'       => Shipment::where('origin_branch_id', $branchId)->where('status', 'delivered')->count(),
            'branch_riders'   => User::where('role', 'rider')->where('branch_id', $branchId)->count(),
        ];

        $recentShipments = Shipment::where('origin_branch_id', $branchId)
            ->with(['rider', 'creator'])->latest()->limit(8)->get();

        return Inertia::render('Dashboard', [
            'stats'           => $stats,
            'recentShipments' => $recentShipments,
            'role'            => $user->role,
            'branch'          => $user->branch,
        ]);
    }

    private function hubDashboard(User $user): Response
    {
        $hubId = $user->hub_id;

        $stats = [
            'in_hub'      => Shipment::where('current_hub_id', $hubId)->whereIn('status', ['pending', 'in_transit'])->count(),
            'dispatched'  => Shipment::where('current_hub_id', $hubId)->where('status', 'out_for_delivery')->count(),
            'delivered'   => Shipment::where('current_hub_id', $hubId)->where('status', 'delivered')->count(),
            'hub_riders'  => User::where('role', 'rider')->where('hub_id', $hubId)->count(),
        ];

        $recentShipments = Shipment::where('current_hub_id', $hubId)
            ->with(['rider', 'creator'])->latest()->limit(8)->get();

        return Inertia::render('Dashboard', [
            'stats'           => $stats,
            'recentShipments' => $recentShipments,
            'role'            => $user->role,
            'hub'             => $user->hub?->load('branch'),
        ]);
    }

    private function riderDashboard(User $user): Response
    {
        $stats = [
            'total_assigned'  => Shipment::where('rider_id', $user->id)->count(),
            'out_for_delivery'=> Shipment::where('rider_id', $user->id)->where('status', 'out_for_delivery')->count(),
            'delivered_today' => Shipment::where('rider_id', $user->id)->where('status', 'delivered')->whereDate('delivered_at', today())->count(),
            'delivered_total' => Shipment::where('rider_id', $user->id)->where('status', 'delivered')->count(),
        ];

        $pendingDeliveries = Shipment::where('rider_id', $user->id)
            ->whereIn('status', ['assigned', 'out_for_delivery'])
            ->latest()->limit(10)->get();

        return Inertia::render('Dashboard', [
            'stats'             => $stats,
            'pendingDeliveries' => $pendingDeliveries,
            'role'              => $user->role,
        ]);
    }

    private function customerDashboard(User $user): Response
    {
        $phoneDigits = preg_replace('/[^0-9]/', '', $user->phone ?? '');

        // 1. INCOMING SHIPMENTS (Recipient)
        $incomingQuery = Shipment::query();
        if (! empty($phoneDigits)) {
            $incomingQuery->where(function ($q) use ($user, $phoneDigits) {
                $q->where('recipient_phone', $user->phone)
                  ->orWhereRaw("replace(recipient_phone, '-', '') = ?", [$phoneDigits]);
            });
        } else {
            $incomingQuery->where('recipient_phone', $user->phone ?? '___NO_PHONE___');
        }

        $incomingStatusCounts = (clone $incomingQuery)->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $statuses = ['pending', 'picked_up', 'in_transit', 'out_for_delivery', 'delivered', 'cancelled'];
        $incomingStats = [];
        foreach ($statuses as $status) {
            $incomingStats[$status] = (int) ($incomingStatusCounts[$status] ?? 0);
        }

        $incomingActive = (clone $incomingQuery)
            ->whereIn('status', ['pending', 'picked_up', 'in_transit', 'out_for_delivery'])
            ->with(['rider', 'originBranch'])
            ->latest()
            ->get();

        $incomingRecent = (clone $incomingQuery)
            ->with(['rider', 'originBranch'])
            ->latest()
            ->limit(5)
            ->get();

        // 2. OUTGOING SHIPMENTS (Sender)
        $outgoingQuery = Shipment::query();
        $outgoingQuery->where(function ($q) use ($user, $phoneDigits) {
            $q->where('created_by', $user->id);
            if (! empty($phoneDigits)) {
                $q->orWhere('sender_phone', $user->phone)
                  ->orWhereRaw("replace(sender_phone, '-', '') = ?", [$phoneDigits]);
            }
        });

        $outgoingStatusCounts = (clone $outgoingQuery)->selectRaw('status, count(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $outgoingStats = [];
        foreach ($statuses as $status) {
            $outgoingStats[$status] = (int) ($outgoingStatusCounts[$status] ?? 0);
        }

        $outgoingActive = (clone $outgoingQuery)
            ->whereIn('status', ['pending', 'picked_up', 'in_transit', 'out_for_delivery'])
            ->with(['rider', 'originBranch'])
            ->latest()
            ->get();

        $outgoingRecent = (clone $outgoingQuery)
            ->with(['rider', 'originBranch'])
            ->latest()
            ->limit(5)
            ->get();

        return Inertia::render('Dashboard', [
            'incomingStats'   => $incomingStats,
            'incomingActive'  => $incomingActive,
            'incomingRecent'  => $incomingRecent,
            'outgoingStats'   => $outgoingStats,
            'outgoingActive'  => $outgoingActive,
            'outgoingRecent'  => $outgoingRecent,
            'role'            => $user->role,
        ]);
    }
}
