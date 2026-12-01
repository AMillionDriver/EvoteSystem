<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\VoterStoreRequest;
use App\Models\User;
use App\Models\Voter;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Middleware\PermissionMiddleware;

class VoterController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('voter-view'), only: ['index', 'show']),
            new Middleware(PermissionMiddleware::using('voter-create'), only: ['create', 'store']),
            new Middleware(PermissionMiddleware::using('voter-update'), only: ['edit', 'update']),
            new Middleware(PermissionMiddleware::using('voter-delete'), only: ['destroy', 'bulkDestroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $voters = Cache::remember('voters.all', now()->addMinutes(5), function () {
            return Voter::with('user')->get();
        });

        return view('pages.app.voter.index', compact('voters'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('pages.app.voter.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(VoterStoreRequest $request)
    {
        try {
            $user = User::create([
                'email' => $request->email,
                'password' => bcrypt($request->password),
            ]);

            $user->assignRole('voter');

            $user->voter()->create([
                'name' => $request->name,
            ]);
            Cache::forget('voters.all');
            Cache::forget('users.all');

            return redirect()->route('app.voter.index')->with('success', 'Voter created successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to create voter, ' . $e->getMessage()]);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $voter = Voter::with('user')->findOrFail($id);

        return view('pages.app.voter.show', compact('voter'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $voter = Voter::with('user')->findOrFail($id);

        return view('pages.app.voter.edit', compact('voter'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $voter = Voter::with('user')->findOrFail($id);

        $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $voter->user_id,
            'password' => 'nullable|string|min:8',
        ]);

        try {
            $voter->user->update([
                'email' => $request->email,
                'password' => $request->password ? bcrypt($request->password) : $voter->user->password,
            ]);

            $voter->update([
                'name' => $request->name,
            ]);
            Cache::forget('voters.all');
            Cache::forget('users.all');

            return redirect()->route('app.voter.index')->with('success', 'Voter updated successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to update voter, ' . $e->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            $voter = Voter::with('user')->findOrFail($id);
            $voter->user->delete();
            Cache::forget('voters.all');
            Cache::forget('users.all');

            return redirect()->route('app.voter.index')->with('success', 'Voter deleted successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete voter, ' . $e->getMessage()]);
        }
    }

    /**
     * Remove multiple voters (and their linked user accounts) from storage.
     */
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:voters,id',
        ]);

        try {
            $authId = Auth::id();
            $deletedCount = DB::transaction(function () use ($validated, $authId) {
                $userIds = Voter::whereIn('id', $validated['ids'])
                    ->where('user_id', '!=', $authId)
                    ->pluck('user_id')
                    ->unique();

                if ($userIds->isEmpty()) {
                    return 0;
                }

                // Deleting the parent user cascades to the voter row via foreign key.
                return User::whereIn('id', $userIds)->delete();
            });

            if ($deletedCount === 0) {
                return back()->with('error', 'No eligible voters were deleted.');
            }

            Cache::forget('voters.all');
            Cache::forget('users.all');

            return redirect()->route('app.voter.index')->with('success', "{$deletedCount} voter(s) deleted successfully.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete selected voters, ' . $e->getMessage()]);
        }
    }
}
