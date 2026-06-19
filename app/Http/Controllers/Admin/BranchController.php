<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BranchController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/branches/Index', [
            'branches' => Branch::withCount(['hubs', 'users', 'shipments'])->latest()->paginate(20),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/branches/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'city'      => ['required', 'string', 'max:100'],
            'address'   => ['required', 'string'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'email'     => ['nullable', 'email', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        Branch::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Branch created successfully.']);

        return to_route('admin.branches.index');
    }

    public function edit(Branch $branch): Response
    {
        return Inertia::render('admin/branches/Edit', ['branch' => $branch]);
    }

    public function update(Request $request, Branch $branch): RedirectResponse
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'city'      => ['required', 'string', 'max:100'],
            'address'   => ['required', 'string'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'email'     => ['nullable', 'email', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $branch->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Branch updated.']);

        return to_route('admin.branches.index');
    }

    public function destroy(Branch $branch): RedirectResponse
    {
        $branch->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Branch deleted.']);

        return to_route('admin.branches.index');
    }
}
