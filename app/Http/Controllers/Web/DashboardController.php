<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\Candidate;
use App\Models\SystemLog;
use App\Models\User;
use App\Models\VoteLog;
use App\Models\Voter;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $isAdmin = $user->hasRole('admin');

        $totalCandidates = Candidate::count();
        $totalVoters = Voter::count();
        $votedCount = Voter::where('has_voted', true)->count();
        $notVotedCount = max(0, $totalVoters - $votedCount);
        $participationRate = $totalVoters > 0 ? round(($votedCount / $totalVoters) * 100, 1) : 0;

        $candidateVotes = Candidate::withCount('votes')
            ->orderBy('sort_order')
            ->get();

        $adminPresenceList = $isAdmin ? $this->buildAdminPresenceList() : [];
        $adminsOnlineCount = collect($adminPresenceList)->where('status', 'online')->count();
        $voteLogs = $isAdmin ? VoteLog::latest('voted_at')->limit(500)->get() : collect();
        $systemLogPayload = $isAdmin ? $this->buildSystemLogsPayload() : ['stats' => [], 'logs' => []];
        $voterRecord = $isAdmin ? null : $user->voter;

        return view('pages.app.dashboard', compact(
            'isAdmin',
            'totalCandidates',
            'totalVoters',
            'votedCount',
            'notVotedCount',
            'participationRate',
            'candidateVotes',
            'adminPresenceList',
            'adminsOnlineCount',
            'voteLogs',
            'systemLogPayload',
            'voterRecord'
        ));
    }

    public function systemLogs(): JsonResponse
    {
        abort_unless(Auth::user()->hasRole('admin'), 403);

        $filter = request()->query('filter', 'all');

        return response()->json($this->buildSystemLogsPayload($filter));
    }

    public function presence(): JsonResponse
    {
        abort_unless(Auth::user()->hasRole('admin'), 403);

        $admins = $this->buildAdminPresenceList();

        return response()->json([
            'online_count' => collect($admins)->where('status', 'online')->count(),
            'admins' => $admins,
        ]);
    }

    public function adminLogs(User $user): JsonResponse
    {
        abort_unless(Auth::user()->hasRole('admin'), 403);

        $logs = AdminActivityLog::where('user_id', $user->id)
            ->latest('created_at')
            ->limit(25)
            ->get()
            ->map(function (AdminActivityLog $log) {
                return [
                    'id' => $log->id,
                    'method' => $log->method,
                    'path' => $log->path,
                    'action_label' => $log->action_label,
                    'ip_address' => $log->ip_address,
                    'created_at' => $log->created_at?->format('Y-m-d H:i:s'),
                    'created_human' => $log->created_at?->diffForHumans(),
                ];
            });

        return response()->json([
            'user' => [
                'id' => $user->id,
                'email' => $user->email,
            ],
            'logs' => $logs,
        ]);
    }

    /**
     * Combine cached admin presence, active DB sessions, and latest activity log.
     */
    private function buildAdminPresenceList(): array
    {
        $admins = User::whereHas('roles', fn ($q) => $q->where('name', 'admin'))
            ->orderBy('id')
            ->get(['id', 'email']);

        if ($admins->isEmpty()) {
            return [];
        }

        $adminIds = $admins->pluck('id')->all();

        $sessionsByUser = DB::table('sessions')
            ->whereIn('user_id', $adminIds)
            ->select('user_id', DB::raw('MAX(last_activity) as last_activity'))
            ->groupBy('user_id')
            ->pluck('last_activity', 'user_id');

        $latestLogsByUser = AdminActivityLog::whereIn('user_id', $adminIds)
            ->latest('created_at')
            ->get()
            ->unique('user_id')
            ->keyBy('user_id');

        return $admins->map(function (User $admin) use ($sessionsByUser, $latestLogsByUser) {
            $cached = Cache::get("admin.presence.{$admin->id}");
            $latestLog = $latestLogsByUser->get($admin->id);

            $lastSeenAt = null;
            if (! empty($cached['last_seen_at'])) {
                $lastSeenAt = Carbon::parse($cached['last_seen_at']);
            } elseif (isset($sessionsByUser[$admin->id])) {
                $lastSeenAt = Carbon::createFromTimestamp((int) $sessionsByUser[$admin->id]);
            } elseif ($latestLog?->created_at) {
                $lastSeenAt = $latestLog->created_at;
            }

            $status = 'offline';
            if ($lastSeenAt) {
                $diffSeconds = now()->diffInSeconds($lastSeenAt, false);
                $ageSeconds = abs($diffSeconds);
                if ($ageSeconds <= 120) {
                    $status = 'online';
                } elseif ($ageSeconds <= 600) {
                    $status = 'idle';
                }
            }

            return [
                'id' => $admin->id,
                'email' => $admin->email,
                'status' => $status,
                'current_path' => $cached['current_path'] ?? $latestLog?->path ?? '-',
                'last_action' => $cached['last_action'] ?? $latestLog?->action_label ?? '-',
                'ip_address' => $cached['ip_address'] ?? $latestLog?->ip_address ?? '-',
                'last_seen_human' => $lastSeenAt ? $lastSeenAt->diffForHumans() : '-',
            ];
        })->values()->all();
    }

    private function buildSystemLogsPayload(string $filter = 'all'): array
    {
        $totalRequests = SystemLog::count();
        $redirectCount = SystemLog::where(function ($q) {
            $q->where('category', 'redirect')
                ->orWhereBetween('status_code', [300, 399]);
        })->count();
        $clientErrorCount = SystemLog::where(function ($q) {
            $q->where('category', 'client_error')
                ->orWhere(function ($sub) {
                    $sub->whereBetween('status_code', [400, 499])
                        ->whereNotIn('status_code', [401, 403, 419, 429]);
                });
        })->count();
        $blockedCount = SystemLog::where(function ($q) {
            $q->whereIn('status_code', [401, 403, 419, 429])
                ->orWhere('cf_status', 'Turnstile-Blocked')
                ->orWhere('category', 'security');
        })->count();
        $errorCount = SystemLog::where(function ($q) {
            $q->where('category', 'server_error')
                ->orWhere('status_code', '>=', 500);
        })->count();

        $query = SystemLog::latest('created_at')->limit(100);

        if ($filter === 'security') {
            $query->where(function ($q) {
                $q->where('category', 'security')
                    ->orWhereIn('status_code', [401, 403, 419, 429])
                    ->orWhere('cf_status', 'Turnstile-Blocked');
            });
        } elseif ($filter === 'server_error') {
            $query->where(function ($q) {
                $q->where('category', 'server_error')
                    ->orWhere('status_code', '>=', 500);
            });
        } elseif ($filter === 'client_error') {
            $query->where(function ($q) {
                $q->where('category', 'client_error')
                    ->orWhere(function ($sub) {
                        $sub->whereBetween('status_code', [400, 499])
                            ->whereNotIn('status_code', [401, 403, 419, 429]);
                    });
            });
        } elseif ($filter === 'redirect') {
            $query->where(function ($q) {
                $q->where('category', 'redirect')
                    ->orWhereBetween('status_code', [300, 399]);
            });
        } elseif ($filter === 'access') {
            $query->where('category', 'access');
        } elseif ($filter === 'auth') {
            $query->where('category', 'auth');
        }

        $logs = $query->get()->map(function (SystemLog $log) {
            return [
                'id' => $log->id,
                'time' => $log->created_at?->format('H:i:s') ?? '-',
                'date_full' => $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                'method' => $log->method,
                'path' => $log->path,
                'status_code' => $log->status_code,
                'category' => $log->category,
                'level' => $log->level,
                'reason' => $log->reason ?? 'OK',
                'user_email' => $log->user_email ?? 'guest',
                'ip_address' => $log->ip_address,
                'cf_status' => $log->cf_status,
                'cf_country' => $log->cf_country ?: '-',
                'cf_ray' => $log->cf_ray ?: '-',
                'duration_ms' => $log->duration_ms,
            ];
        })->values()->all();

        return [
            'stats' => [
                'total_requests' => $totalRequests,
                'redirects' => $redirectCount,
                'client_errors' => $clientErrorCount,
                'blocked' => $blockedCount,
                'errors' => $errorCount,
            ],
            'logs' => $logs,
        ];
    }
}
