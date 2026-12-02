<?php

namespace App\Http\Middleware;

use App\Models\AdminActivityLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

class TrackAdminActivity
{
    private const IGNORED_ROUTES = [
        'app.dashboard.presence',
        'app.dashboard.admin-logs',
        'locale.switch',
    ];

    /**
     * Track online presence, current page, and actions for admin users.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = Auth::user();
        if (! $user || ! $user->hasRole('admin')) {
            return $response;
        }

        $routeName = $request->route()?->getName();
        if ($routeName && in_array($routeName, self::IGNORED_ROUTES, true)) {
            return $response;
        }

        $path = '/' . ltrim($request->path(), '/');
        $actionLabel = $this->resolveActionLabel($request->method(), $routeName, $path);
        $now = now();

        Cache::put("admin.presence.{$user->id}", [
            'current_path' => $path,
            'route_name' => $routeName,
            'last_action' => $actionLabel,
            'ip_address' => (string) $request->ip(),
            'last_seen_at' => $now->toIso8601String(),
        ], $now->copy()->addMinutes(15));

        if ($this->shouldPersistLog($request->method(), $user->id, $path)) {
            try {
                AdminActivityLog::create([
                    'user_id' => $user->id,
                    'method' => $request->method(),
                    'route_name' => $routeName,
                    'path' => $path,
                    'action_label' => $actionLabel,
                    'ip_address' => (string) $request->ip(),
                    'user_agent' => $request->userAgent(),
                    'created_at' => $now,
                ]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $response;
    }

    private function shouldPersistLog(string $method, int $userId, string $path): bool
    {
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            return true;
        }

        $cacheKey = "admin.last_get.{$userId}";
        if (Cache::get($cacheKey) === $path) {
            return false;
        }

        Cache::put($cacheKey, $path, now()->addSeconds(30));

        return true;
    }

    private function resolveActionLabel(string $method, ?string $routeName, string $path): string
    {
        if (! $routeName) {
            return "{$method} {$path}";
        }

        $map = [
            'app.dashboard' => 'Viewed Dashboard',
            'app.candidate.index' => 'Viewed Candidate List',
            'app.candidate.create' => 'Opened Create Candidate',
            'app.candidate.store' => 'Created Candidate',
            'app.candidate.edit' => 'Opened Edit Candidate',
            'app.candidate.update' => 'Updated Candidate',
            'app.candidate.destroy' => 'Deleted Candidate',
            'app.candidate.bulk-destroy' => 'Bulk Deleted Candidates',
            'app.voter.index' => 'Viewed Voter List',
            'app.voter.create' => 'Opened Create Voter',
            'app.voter.store' => 'Created Voter',
            'app.voter.edit' => 'Opened Edit Voter',
            'app.voter.update' => 'Updated Voter',
            'app.voter.destroy' => 'Deleted Voter',
            'app.voter.bulk-destroy' => 'Bulk Deleted Voters',
            'app.user.index' => 'Viewed User List',
            'app.user.create' => 'Opened Create User',
            'app.user.store' => 'Created User',
            'app.user.show' => 'Viewed User Detail',
            'app.user.edit' => 'Opened Edit User',
            'app.user.update' => 'Updated User',
            'app.user.destroy' => 'Deleted User',
            'app.user.bulk-destroy' => 'Bulk Deleted Users',
            'app.role.index' => 'Viewed Role List',
            'app.role.store' => 'Created Role',
            'app.role.update' => 'Updated Role',
            'app.role.destroy' => 'Deleted Role',
        ];

        return $map[$routeName] ?? "{$method} {$routeName}";
    }
}
