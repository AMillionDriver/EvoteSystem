<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\UserStoreRequest;
use App\Http\Requests\UserUpdateRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Models\Role;

class UserController extends Controller implements HasMiddleware
{

    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('user-view'), only: ['index', 'show']),
            new Middleware(PermissionMiddleware::using('user-create'), only: ['create', 'store']),
            new Middleware(PermissionMiddleware::using('user-update'), only: ['edit', 'update']),
            new Middleware(PermissionMiddleware::using('user-delete'), only: ['destroy', 'bulkDestroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $users = Cache::remember('users.all', now()->addMinutes(5), function () {
            return User::with('roles')->get();
        });

        return view('pages.app.user.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $roles = Role::all();

        return view('pages.app.user.create', compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(UserStoreRequest $request)
    {
        try {
            $user = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'password' => bcrypt($request->password),
            ]);

            $user->assignRole($request->role);
            Cache::forget('users.all');

            return redirect()->route('app.user.index')->with('success', 'User created successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to create user, ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $user = User::with(['roles', 'voter'])->findOrFail($id);

        return view('pages.app.user.show', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $user = User::findOrFail($id);

        $roles = Role::all();

        return view('pages.app.user.edit', compact('user', 'roles'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UserUpdateRequest $request, string $id)
    {
        try {
            $user = User::findOrFail($id);

            if ($user->id === Auth::user()->id) {
                return back()->with(['error' => 'You cannot update your own account.']);
            }

            $user->update([
                'name' => $request->name,
                'email' => $request->email,
                'password' => $request->password ? bcrypt($request->password) : $user->password,
            ]);

            $user->syncRoles($request->role);
            Cache::forget('users.all');
            Cache::forget('voters.all');

            return redirect()->route('app.user.index')->with('success', 'User updated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update user, ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $user = User::findOrFail($id);

            if ($user->id === Auth::user()->id) {
                return back()->with(['error' => 'You cannot delete your own account.']);
            }

            $user->delete();
            Cache::forget('users.all');
            Cache::forget('voters.all');

            return redirect()->route('app.user.index')->with('success', 'User deleted successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete user, ' . $e->getMessage()]);
        }
    }

    /**
     * Remove multiple users from storage.
     */
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:users,id',
        ]);

        $authId = Auth::id();
        $ids = collect($validated['ids'])
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->reject(fn ($id) => $id === $authId)
            ->values();

        if ($ids->isEmpty()) {
            return back()->with('error', 'You cannot delete your own account.');
        }

        try {
            $deletedCount = DB::transaction(function () use ($ids) {
                return User::whereIn('id', $ids)->delete();
            });
            Cache::forget('users.all');
            Cache::forget('voters.all');

            $skippedSelf = count($validated['ids']) !== $ids->count();
            $message = "{$deletedCount} user(s) deleted successfully.";
            if ($skippedSelf) {
                $message .= ' Your own account was skipped.';
            }

            return redirect()->route('app.user.index')->with('success', $message);
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete selected users, ' . $e->getMessage()]);
        }
    }
}
