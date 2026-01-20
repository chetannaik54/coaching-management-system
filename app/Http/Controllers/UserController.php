<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'branch.scope']);
        $this->middleware('role:owner|admin')->except(['index', 'show']);
    }

    /**
     * Display a listing of users
     */
    public function index()
    {
        $this->authorize('users.view');

        $users = User::with(['roles', 'branch'])
            ->where('branch_id', auth()->user()->branch_id)
            ->orderBy('name')
            ->paginate(20);

        $stats = [
            'total_users' => User::where('branch_id', auth()->user()->branch_id)->count(),
            'admins' => User::where('branch_id', auth()->user()->branch_id)->whereHas('roles', function ($q) {
                $q->where('name', 'admin');
            })->count(),
            'teachers' => User::where('branch_id', auth()->user()->branch_id)->whereHas('roles', function ($q) {
                $q->where('name', 'teacher');
            })->count(),
            'active_users' => User::where('branch_id', auth()->user()->branch_id)->where('status', 'active')->count(),
        ];

        return view('users.index', compact('users', 'stats'));
    }

    /**
     * Show the form for creating a new user
     */
    public function create()
    {
        $this->authorize('users.create');

        $roles = Role::whereNotIn('name', ['student', 'owner'])->orderBy('name')->get();
        $branches = Branch::where('status', 'active')->orderBy('name')->get();

        return view('users.create', compact('roles', 'branches'));
    }

    /**
     * Store a newly created user
     */
    public function store(Request $request)
    {
        $this->authorize('users.create');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'role' => 'required|exists:roles,name',
            'branch_id' => 'required|exists:branches,id',
            'status' => 'required|in:active,inactive',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'password' => Hash::make($validated['password']),
            'branch_id' => $validated['branch_id'],
            'status' => $validated['status'],
        ]);

        $user->assignRole($validated['role']);

        return redirect()->route('users.show', $user)
            ->with('success', 'User created successfully.');
    }

    /**
     * Display the specified user
     */
    public function show(User $user)
    {
        $this->authorize('users.view');

        // Check branch scope
        if ($user->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        $user->load(['roles', 'branch']);

        return view('users.show', compact('user'));
    }

    /**
     * Show the form for editing the specified user
     */
    public function edit(User $user)
    {
        $this->authorize('users.edit');

        // Check branch scope
        if ($user->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        $roles = Role::whereNotIn('name', ['student', 'owner'])->orderBy('name')->get();
        $branches = Branch::where('status', 'active')->orderBy('name')->get();
        $userRole = $user->roles->first();

        return view('users.edit', compact('user', 'roles', 'branches', 'userRole'));
    }

    /**
     * Update the specified user
     */
    public function update(Request $request, User $user)
    {
        $this->authorize('users.edit');

        // Check branch scope
        if ($user->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'required|string|max:20',
            'password' => 'nullable|string|min:8|confirmed',
            'role' => 'required|exists:roles,name',
            'branch_id' => 'required|exists:branches,id',
            'status' => 'required|in:active,inactive',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'phone' => $validated['phone'],
            'branch_id' => $validated['branch_id'],
            'status' => $validated['status'],
        ]);

        if ($validated['password']) {
            $user->update(['password' => Hash::make($validated['password'])]);
        }

        // Update role
        $user->syncRoles([$validated['role']]);

        return redirect()->route('users.show', $user)
            ->with('success', 'User updated successfully.');
    }

    /**
     * Remove the specified user
     */
    public function destroy(User $user)
    {
        $this->authorize('users.delete');

        // Check branch scope
        if ($user->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        // Prevent deleting owner
        if ($user->hasRole('owner')) {
            return back()->with('error', 'Cannot delete owner account.');
        }

        // Prevent deleting self
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Cannot delete your own account.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'User deleted successfully.');
    }

    /**
     * Toggle user status
     */
    public function toggleStatus(User $user)
    {
        $this->authorize('users.edit');

        // Check branch scope
        if ($user->branch_id !== auth()->user()->branch_id && !auth()->user()->hasRole('owner')) {
            abort(403);
        }

        // Prevent toggling owner status
        if ($user->hasRole('owner')) {
            return back()->with('error', 'Cannot toggle owner status.');
        }

        $user->update([
            'status' => $user->status === 'active' ? 'inactive' : 'active'
        ]);

        return back()->with('success', 'User status updated successfully.');
    }

    /**
     * Bulk assign role to users
     */
    public function bulkAssignRole(Request $request)
    {
        $this->authorize('users.edit');

        $validated = $request->validate([
            'user_ids' => 'required|array',
            'user_ids.*' => 'exists:users,id',
            'role' => 'required|exists:roles,name',
        ]);

        foreach ($validated['user_ids'] as $userId) {
            $user = User::find($userId);
            if ($user->branch_id === auth()->user()->branch_id || auth()->user()->hasRole('owner')) {
                $user->syncRoles([$validated['role']]);
            }
        }

        return back()->with('success', 'Roles assigned successfully.');
    }
}
