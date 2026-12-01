<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CandidateStoreRequest;
use App\Http\Requests\CandidateUpdateRequest;
use App\Models\Candidate;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Spatie\Permission\Middleware\PermissionMiddleware;

class CandidateController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [
            new Middleware(PermissionMiddleware::using('candidate-view'), only: ['index', 'show']),
            new Middleware(PermissionMiddleware::using('candidate-create'), only: ['create', 'store']),
            new Middleware(PermissionMiddleware::using('candidate-update'), only: ['edit', 'update']),
            new Middleware(PermissionMiddleware::using('candidate-delete'), only: ['destroy', 'bulkDestroy']),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $candidates = Cache::remember('candidates.all', now()->addMinutes(10), function () {
            return Candidate::orderBy('sort_order')->get();
        });

        return view('pages.app.candidate.index', compact('candidates'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $nextSortOrder = Candidate::count() + 1;

        return view(
            'pages.app.candidate.create',
            compact('nextSortOrder')
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(CandidateStoreRequest $request)
    {
        try {
            $validated = $request->validated();
            $imagePath = $request->file('image')->store('candidates', 'public');

            if ($imagePath === false) {
                throw new RuntimeException('The profile image could not be uploaded.');
            }

            $validated['image'] = $imagePath;

            DB::transaction(function () use ($validated) {
                $targetOrder = (int) $validated['sort_order'];

                Candidate::where('sort_order', '>=', $targetOrder)->increment('sort_order');
                Candidate::create($validated);

                $this->normalizeSortOrders();
            });
            Cache::forget('candidates.all');

            return redirect()->route('app.candidate.index')->with('success', 'Candidate created successfully.');
        } catch (\Exception $exception) {
            report($exception);

            return back()
                ->withInput()
                ->with('error', 'Failed to create candidate. Please check the application log for details.');
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        $candidate = Candidate::findOrFail($id);
        return view('pages.app.candidate.show', compact('candidate'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $candidate = Candidate::findOrFail($id);
        return view('pages.app.candidate.edit', compact('candidate'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(CandidateUpdateRequest $request, string $id)
    {
        try {
            $candidate = Candidate::findOrFail($id);
            $validated = $request->validated();
            $imagePath = $request->file('image')
                ? $request->file('image')->store('candidates', 'public')
                : $candidate->image;

            if ($imagePath === false) {
                throw new RuntimeException('The profile image could not be uploaded.');
            }

            $validated['image'] = $imagePath;

            DB::transaction(function () use ($candidate, $validated) {
                $oldOrder = (int) $candidate->sort_order;
                $newOrder = (int) $validated['sort_order'];

                if ($newOrder < $oldOrder) {
                    Candidate::where('id', '!=', $candidate->id)
                        ->whereBetween('sort_order', [$newOrder, $oldOrder - 1])
                        ->increment('sort_order');
                } elseif ($newOrder > $oldOrder) {
                    Candidate::where('id', '!=', $candidate->id)
                        ->whereBetween('sort_order', [$oldOrder + 1, $newOrder])
                        ->decrement('sort_order');
                }

                $candidate->update($validated);

                $this->normalizeSortOrders();
            });
            Cache::forget('candidates.all');

            return redirect()->route('app.candidate.index')->with('success', 'Candidate updated successfully.');
        } catch (\Exception $exception) {
            return back()
                ->withInput()
                ->withErrors(['error' => 'Failed to update candidate. ' . $exception->getMessage()]);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        try {
            DB::transaction(function () use ($id) {
                $candidate = Candidate::findOrFail($id);
                $candidate->delete();

                $this->normalizeSortOrders();
            });
            Cache::forget('candidates.all');

            return redirect()->route('app.candidate.index')->with('success', 'Candidate deleted successfully.');
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete candidate. ' . $e->getMessage()]);
        }
    }

    /**
     * Remove multiple candidates from storage and re-sequence sort_order.
     */
    public function bulkDestroy(Request $request)
    {
        $validated = $request->validate([
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer|exists:candidates,id',
        ]);

        try {
            $deletedCount = DB::transaction(function () use ($validated) {
                $count = Candidate::whereIn('id', $validated['ids'])->delete();
                $this->normalizeSortOrders();

                return $count;
            });
            Cache::forget('candidates.all');

            return redirect()->route('app.candidate.index')->with('success', "{$deletedCount} candidate(s) deleted successfully.");
        } catch (\Exception $e) {
            return back()->withErrors(['error' => 'Failed to delete selected candidates. ' . $e->getMessage()]);
        }
    }

    /**
     * Re-sequence candidate sort_order to 1..N without gaps.
     */
    private function normalizeSortOrders(): void
    {
        $candidates = Candidate::orderBy('sort_order')->orderBy('id')->get();

        foreach ($candidates as $index => $candidate) {
            $expectedOrder = $index + 1;

            if ((int) $candidate->sort_order !== $expectedOrder) {
                $candidate->update(['sort_order' => $expectedOrder]);
            }
        }
    }
}
