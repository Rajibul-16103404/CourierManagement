<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Hub;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HubController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/hubs/Index', [
            'hubs' => Hub::with('branch')->withCount(['users', 'shipments'])->latest()->paginate(20),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/hubs/Create', [
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'branch_id' => ['required', 'exists:branches,id'],
            'address'   => ['required', 'string'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        Hub::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hub created successfully.']);

        return to_route('admin.hubs.index');
    }

    public function edit(Hub $hub): Response
    {
        return Inertia::render('admin/hubs/Edit', [
            'hub'      => $hub->load('branch'),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(['id', 'name', 'city']),
        ]);
    }

    public function update(Request $request, Hub $hub): RedirectResponse
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'branch_id' => ['required', 'exists:branches,id'],
            'address'   => ['required', 'string'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'is_active' => ['boolean'],
        ]);

        $hub->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hub updated.']);

        return to_route('admin.hubs.index');
    }

    public function destroy(Hub $hub): RedirectResponse
    {
        $hub->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Hub deleted.']);

        return to_route('admin.hubs.index');
    }
}
