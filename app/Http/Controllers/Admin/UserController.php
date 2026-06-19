<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Hub;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $users = User::where('id', '!=', $request->user()->id)
            ->with(['branch', 'hub'])
            ->when($request->filled('search'), fn ($q) => $q->where(function ($q) use ($request) {
                $q->where('name', 'like', "%{$request->search}%")
                  ->orWhere('email', 'like', "%{$request->search}%")
                  ->orWhere('phone', 'like', "%{$request->search}%");
            }))
            ->when($request->filled('role'), fn ($q) => $q->where('role', $request->role))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('admin/users/Index', [
            'users'    => $users,
            'filters'  => $request->only(['search', 'role']),
            'branches' => Branch::orderBy('name')->get(['id', 'name', 'city']),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/users/Create', [
            'branches' => Branch::with('hubs')->orderBy('name')->get(),
            'roles'    => self::availableRoles(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name'       => ['required', 'string', 'max:255'],
            'email'      => ['required', 'email', 'unique:users,email'],
            'phone'      => ['nullable', 'string', 'max:20'],
            'role'       => ['required', 'string', 'in:super_admin,admin,branch_manager,hub_manager,rider,customer'],
            'branch_id'  => ['nullable', 'exists:branches,id'],
            'hub_id'     => ['nullable', 'exists:hubs,id'],
            'password'   => ['required', 'confirmed', Password::min(8)],
            'is_active'  => ['boolean'],
        ]);

        User::create([
            ...$validated,
            'password'  => Hash::make($validated['password']),
            'is_active' => $validated['is_active'] ?? true,
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User created successfully.']);

        return to_route('admin.users.index');
    }

    public function edit(User $user): Response
    {
        return Inertia::render('admin/users/Edit', [
            'user'     => $user->load(['branch', 'hub']),
            'branches' => Branch::with('hubs')->orderBy('name')->get(),
            'roles'    => self::availableRoles(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', "unique:users,email,{$user->id}"],
            'phone'     => ['nullable', 'string', 'max:20'],
            'role'      => ['required', 'string', 'in:super_admin,admin,branch_manager,hub_manager,rider,customer'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'hub_id'    => ['nullable', 'exists:hubs,id'],
            'is_active' => ['boolean'],
            'password'  => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $data = collect($validated)->except('password')->toArray();
        if (! empty($validated['password'])) {
            $data['password'] = Hash::make($validated['password']);
        }

        $user->update($data);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'User updated successfully.']);

        return to_route('admin.users.index');
    }

    public function destroy(User $user): RedirectResponse
    {
        $user->delete();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'User deleted.']);

        return to_route('admin.users.index');
    }

    /** @return array<string, string> */
    public static function availableRoles(): array
    {
        return [
            'super_admin'    => 'Super Admin',
            'admin'          => 'Admin / Manager',
            'branch_manager' => 'Branch Manager',
            'hub_manager'    => 'Hub Manager',
            'rider'          => 'Delivery Rider',
            'customer'       => 'Customer',
        ];
    }
}
