<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::with('profile')
            ->withCount('posts', 'comments')
            ->when($request->filled('search'),
                fn ($q) => $q->search($request->search))
            ->when($request->filled('role'),
                fn ($q) => $q->where('role', $request->role))
            ->when($request->filled('status'),
                fn ($q) => $q->where('is_active', $request->status === 'active'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', compact('users'));

    }

    public function updateRole(Request $request, User $user): RedirectResponse
    {
        // Prevent admin from demoting themselves
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $request->validate([
            'role' => ['required', Rule::enum(UserRole::class)],
        ]);

        $user->update(['role' => $request->role]);

        return back()->with('sucess',
            "{$user->name}'s role updated to {$user->role->label()}.");
    }

    public function toggleActive(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'You cannot deactivate your own account.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        $action = $user->fresh()->is_active ? 'activated' : 'deactivated';

        return back()->with('success', "{$user->name} has been {$action}.");
    }
}
