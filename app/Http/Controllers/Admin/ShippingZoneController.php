<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingZone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ShippingZoneController extends Controller
{
    /** @var string[] */
    private static array $cities = [
        'Dhaka', 'Chittagong', 'Sylhet', 'Khulna', 'Rajshahi',
        'Barisal', 'Rangpur', 'Mymensingh', 'Comilla', 'Narayanganj',
        'Gazipur', 'Tangail', 'Bogra', 'Jessore', 'Cox\'s Bazar',
    ];

    public function index(Request $request): Response
    {
        $zones = ShippingZone::query()
            ->when($request->filled('origin'), fn ($q) => $q->where('origin_city', $request->origin))
            ->when($request->filled('destination'), fn ($q) => $q->where('destination_city', $request->destination))
            ->orderBy('origin_city')
            ->orderBy('destination_city')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/shipping-zones/Index', [
            'zones'   => $zones,
            'cities'  => self::$cities,
            'filters' => $request->only(['origin', 'destination']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/shipping-zones/Create', [
            'cities' => self::$cities,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'origin_city'           => ['required', 'string'],
            'destination_city'      => ['required', 'string', 'different:origin_city'],
            'base_rate'             => ['required', 'numeric', 'min:0'],
            'per_kg_rate'           => ['required', 'numeric', 'min:0'],
            'express_multiplier'    => ['required', 'numeric', 'min:1'],
            'overnight_multiplier'  => ['required', 'numeric', 'min:1'],
            'is_active'             => ['boolean'],
        ]);

        ShippingZone::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipping zone created.']);

        return to_route('admin.shipping-zones.index');
    }

    public function edit(ShippingZone $shippingZone): Response
    {
        return Inertia::render('admin/shipping-zones/Edit', [
            'zone'   => $shippingZone,
            'cities' => self::$cities,
        ]);
    }

    public function update(Request $request, ShippingZone $shippingZone): RedirectResponse
    {
        $validated = $request->validate([
            'base_rate'             => ['required', 'numeric', 'min:0'],
            'per_kg_rate'           => ['required', 'numeric', 'min:0'],
            'express_multiplier'    => ['required', 'numeric', 'min:1'],
            'overnight_multiplier'  => ['required', 'numeric', 'min:1'],
            'is_active'             => ['boolean'],
        ]);

        $shippingZone->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipping zone updated.']);

        return to_route('admin.shipping-zones.index');
    }

    public function destroy(ShippingZone $shippingZone): RedirectResponse
    {
        $shippingZone->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Shipping zone deleted.']);

        return to_route('admin.shipping-zones.index');
    }
}
