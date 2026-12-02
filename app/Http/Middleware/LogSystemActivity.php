<?php

namespace App\Http\Middleware;

use App\Models\SystemLog;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class LogSystemActivity
{
    private const IGNORED_PREFIXES = [
        'assets/',
        'storage/',
        '_debugbar/',
    ];

    private const IGNORED_PATHS = [
        'favicon.ico',
        'robots.txt',
        'up',
        'app/dashboard/presence',
        'app/dashboard/system-logs',
    ];

    /**
     * Record HTTP access, security blocks, Cloudflare metadata, and server errors.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);
        $response = $next($request);

        $rawPath = ltrim($request->path(), '/');
        if ($this->shouldIgnore($rawPath)) {
            return $response;
        }

        $status = $response->getStatusCode();
        $durationMs = (int) round((microtime(true) - $start) * 1000);

        $cfRay = $request->header('CF-Ray');
        $cfCountry = $request->header('CF-IPCountry');
        $cfConnectingIp = $request->header('CF-Connecting-IP');
        $ip = $cfConnectingIp ?: (string) $request->ip();

        $cfStatus = $request->attributes->get('cf_status');
        if (! $cfStatus) {
            if ($status === 429 && $cfRay) {
                $cfStatus = 'CF-RateLimited';
            } elseif ($cfRay) {
                $cfStatus = 'CF-Proxied';
            } else {
                $cfStatus = 'Direct/Local';
            }
        }

        [$category, $level, $reason] = $this->classify($request, $status);

        $user = $request->hasSession() ? Auth::user() : null;

        try {
            SystemLog::create([
                'user_id' => $user?->id,
                'user_email' => $user?->email ?? $request->attributes->get('attempted_email'),
                'method' => $request->method(),
                'path' => '/' . $rawPath,
                'status_code' => $status,
                'category' => $category,
                'level' => $level,
                'reason' => $reason,
                'ip_address' => $ip,
                'cf_ray' => $cfRay ? substr($cfRay, 0, 64) : null,
                'cf_country' => $cfCountry ? substr($cfCountry, 0, 16) : null,
                'cf_status' => $cfStatus,
                'duration_ms' => max(0, $durationMs),
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }

        return $response;
    }

    private function shouldIgnore(string $rawPath): bool
    {
        if (in_array($rawPath, self::IGNORED_PATHS, true)) {
            return true;
        }

        foreach (self::IGNORED_PREFIXES as $prefix) {
            if (str_starts_with($rawPath, $prefix)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function classify(Request $request, int $status): array
    {
        $customCategory = $request->attributes->get('security_category');
        $customReason = $request->attributes->get('security_reason');

        if ($customCategory && $customReason) {
            $level = $status >= 500 ? 'error' : 'warning';

            return [$customCategory, $level, $customReason];
        }

        return match (true) {
            $status >= 500 => ['server_error', 'error', 'Server Error'],
            in_array($status, [401, 403, 419, 429], true) => ['security', 'warning', match ($status) {
                401 => 'Unauthorized access',
                403 => 'Permission / Access denied',
                419 => 'CSRF token mismatch',
                429 => 'Rate limit exceeded',
            }],
            $status === 405 => ['client_error', 'warning', 'Method not allowed'],
            $status === 404 => ['client_error', 'warning', 'Route not found'],
            $status >= 400 => ['client_error', 'warning', 'Client Error'],
            $status >= 300 => ['redirect', 'info', 'Redirect'],
            default => ['access', 'info', 'OK'],
        };
    }
}
