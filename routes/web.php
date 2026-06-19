<?php

use App\Http\Controllers\Admin\BranchController;
use App\Http\Controllers\Admin\HubController;
use App\Http\Controllers\Admin\ShippingZoneController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Rider\DeliveryController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// ── Public routes ─────────────────────────────────────────────────────────────

// Homepage → Public parcel tracking (live)
Route::get('/', [TrackingController::class, 'track'])->name('home');

// Public parcel tracking (live)
Route::get('track', [TrackingController::class, 'track'])->name('track.search');
Route::get('track/{tracking_number}', [TrackingController::class, 'show'])->name('track.show');

// ── Authenticated routes ───────────────────────────────────────────────────────

Route::middleware(['auth', 'verified'])->group(function () {

    // ── Dashboard (role-aware) ─────────────────────────────────────────────
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // ── Shipments (customer + branch manager + admin) ──────────────────────
    Route::get('dashboard/track', [TrackingController::class, 'dashboardTrack'])->name('dashboard.track.search');
    Route::get('dashboard/track/{tracking_number}', [TrackingController::class, 'dashboardShow'])->name('dashboard.track.show');
    Route::resource('shipments', ShipmentController::class);
    Route::put('shipments/{shipment}/status', [ShipmentController::class, 'updateStatus'])->name('shipments.status');
    Route::put('shipments/{shipment}/assign', [ShipmentController::class, 'assignRider'])->name('shipments.assign');

    // ── Rider panel (mobile-optimized) ────────────────────────────────────
    Route::middleware('role:rider')->prefix('rider')->name('rider.')->group(function () {
        Route::get('deliveries', [DeliveryController::class, 'index'])->name('deliveries');
        Route::post('deliveries/{shipment}/pickup', [DeliveryController::class, 'pickup'])->name('deliveries.pickup');
        Route::post('deliveries/{shipment}/confirm', [DeliveryController::class, 'confirmDelivery'])->name('deliveries.confirm');
    });

    // ── Admin: System management ──────────────────────────────────────────
    Route::middleware('role:super_admin,admin')->prefix('admin')->name('admin.')->group(function () {

        // Users CRUD
        Route::resource('users', UserController::class)->except(['show']);

        // Branches CRUD
        Route::resource('branches', BranchController::class)->except(['show']);

        // Hubs CRUD
        Route::resource('hubs', HubController::class)->except(['show']);

        // Shipping Zones CRUD
        Route::resource('shipping-zones', ShippingZoneController::class)->except(['show'])
            ->names('shipping-zones');
    });
});

require __DIR__ . '/settings.php';
