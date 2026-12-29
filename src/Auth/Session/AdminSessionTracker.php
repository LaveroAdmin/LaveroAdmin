<?php

namespace LaveroAdmin\Admin\Auth\Session;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use LaveroAdmin\Admin\Auth\Database\AdminSession;
use LaveroAdmin\Admin\Facades\Admin;

/**
 * Driver-independent tracker for recording, touching, checking, and revoking admin sessions.
 */
class AdminSessionTracker
{
    /**
     * Per-request memoized results for `hasTable()` checks keyed by connection and table name.
     *
     * @var array<string, bool>
     */
    protected static array $tableExistsCache = [];

    /**
     * Clear memoized state between long-lived worker requests (Octane-safe).
     *
     * @return void
     */
    public static function resetState(): void
    {
        static::$tableExistsCache = [];
    }

    /**
     * Determine whether built-in admin session tracking is enabled in config.
     *
     * @return bool
     */
    public static function isEnabled(): bool
    {
        return (bool) config('admin.auth.sessions.enabled', true);
    }

    /**
     * Determine whether the configured `admin_sessions` database table exists.
     *
     * @return bool
     */
    public static function tableExists(): bool
    {
        $connection = (string) (config('admin.database.connection') ?: config('database.default'));
        $tableName = (string) config('admin.database.sessions_table', 'admin_sessions');
        $cacheKey = $connection . '|' . $tableName;

        if (!array_key_exists($cacheKey, static::$tableExistsCache)) {
            static::$tableExistsCache[$cacheKey] = Schema::connection($connection)->hasTable($tableName);
        }

        return static::$tableExistsCache[$cacheKey];
    }

    /**
     * Record or refresh the current session right after a successful login.
     *
     * @param Request $request    Incoming HTTP request.
     * @param mixed   $user       Authenticated administrator model.
     * @param string  $authMethod Sign-in method (`password`, `2fa`, `passkey`, or `session`).
     *
     * @return void
     */
    public static function recordLogin(Request $request, $user, string $authMethod = 'password'): void
    {
        if (!$user || !static::isEnabled() || !static::tableExists() || !$request->hasSession()) {
            return;
        }

        $sessionId = (string) $request->session()->getId();
        if ($sessionId === '') {
            return;
        }

        /** @var class-string<AdminSession> $modelClass */
        $modelClass = config('admin.database.sessions_model', AdminSession::class);
        $now = now();

        $modelClass::query()->updateOrCreate(
            ['session_id' => $sessionId],
            [
                'user_id'          => $user->getAuthIdentifier(),
                'ip_address'       => static::truncateIp($request->ip()),
                'user_agent'       => static::truncateUserAgent($request->userAgent()),
                'auth_method'      => substr($authMethod, 0, 32),
                'last_activity_at' => $now,
                'revoked_at'       => null,
            ]
        );

        static::pruneExpired();
    }

    /**
     * Verify that the current session has not been revoked and throttle-update its activity timestamp.
     *
     * @param Request $request Incoming HTTP request.
     * @param mixed   $user    Authenticated administrator model.
     *
     * @return bool False when the session was explicitly revoked; true otherwise.
     */
    public static function checkAndTouch(Request $request, $user): bool
    {
        if (!$user || !static::isEnabled() || !static::tableExists() || !$request->hasSession()) {
            return true;
        }

        $sessionId = (string) $request->session()->getId();
        if ($sessionId === '') {
            return true;
        }

        /** @var class-string<AdminSession> $modelClass */
        $modelClass = config('admin.database.sessions_model', AdminSession::class);
        $record = $modelClass::query()->where('session_id', $sessionId)->first();

        if (!$record) {
            try {
                $modelClass::query()->create([
                    'user_id'          => $user->getAuthIdentifier(),
                    'session_id'       => $sessionId,
                    'ip_address'       => static::truncateIp($request->ip()),
                    'user_agent'       => static::truncateUserAgent($request->userAgent()),
                    'auth_method'      => 'session',
                    'last_activity_at' => now(),
                ]);
            } catch (\Throwable $e) {
                // Ignore rare concurrent insert race on unique session_id.
            }

            return true;
        }

        if ($record->revoked_at !== null) {
            return false;
        }

        $ip = static::truncateIp($request->ip());
        $shouldTouch = $record->last_activity_at === null
            || $record->last_activity_at->lt(now()->subSeconds(60))
            || $record->ip_address !== $ip;

        if ($shouldTouch) {
            $record->forceFill([
                'ip_address'       => $ip,
                'user_agent'       => static::truncateUserAgent($request->userAgent()),
                'last_activity_at' => now(),
            ])->saveQuietly();
        }

        return true;
    }

    /**
     * Remove the current session tracking row on explicit logout.
     *
     * @param Request $request Incoming HTTP request.
     *
     * @return void
     */
    public static function forgetCurrent(Request $request): void
    {
        if (!static::isEnabled() || !static::tableExists() || !$request->hasSession()) {
            return;
        }

        $sessionId = (string) $request->session()->getId();
        if ($sessionId === '') {
            return;
        }

        /** @var class-string<AdminSession> $modelClass */
        $modelClass = config('admin.database.sessions_model', AdminSession::class);
        $modelClass::query()->where('session_id', $sessionId)->delete();
    }

    /**
     * Revoke every active session for the given user except the current session.
     *
     * @param Request $request Incoming HTTP request.
     * @param mixed   $user    Authenticated administrator model.
     *
     * @return int Number of sessions revoked.
     */
    public static function revokeOtherSessions(Request $request, $user): int
    {
        if (!$user || !static::tableExists()) {
            return 0;
        }

        $currentSessionId = $request->hasSession() ? (string) $request->session()->getId() : '';

        /** @var class-string<AdminSession> $modelClass */
        $modelClass = config('admin.database.sessions_model', AdminSession::class);
        $query = $modelClass::query()
            ->where('user_id', $user->getAuthIdentifier())
            ->whereNull('revoked_at');

        if ($currentSessionId !== '') {
            $query->where('session_id', '!=', $currentSessionId);
        }

        $sessionIds = $query->pluck('session_id')->all();
        $revokedCount = count($sessionIds);

        if ($revokedCount > 0) {
            $now = now();
            $modelClass::query()
                ->where('user_id', $user->getAuthIdentifier())
                ->whereNull('revoked_at')
                ->when($currentSessionId !== '', static function ($q) use ($currentSessionId) {
                    $q->where('session_id', '!=', $currentSessionId);
                })
                ->update([
                    'revoked_at' => $now,
                    'updated_at' => $now,
                ]);

            if (config('session.driver') === 'database') {
                try {
                    DB::connection(config('session.connection'))
                        ->table((string) config('session.table', 'sessions'))
                        ->whereIn('id', $sessionIds)
                        ->delete();
                } catch (\Throwable $e) {
                    // Best-effort cleanup for database session driver.
                }
            }
        }

        // Rotate remember_token so revoked devices cannot re-authenticate via old recaller cookies.
        if (method_exists($user, 'setRememberToken')) {
            $guard = Admin::guard();
            $hasRecaller = false;
            if (method_exists($guard, 'getRecallerName')) {
                $hasRecaller = $request->cookies->has($guard->getRecallerName());
            }

            $user->setRememberToken(Str::random(60));
            $user->save();

            if ($hasRecaller && method_exists($guard, 'login')) {
                $guard->login($user, true);
            }
        }

        return $revokedCount;
    }

    /**
     * Delete expired or long-revoked session rows past the configured lifetime window.
     *
     * @return void
     */
    protected static function pruneExpired(): void
    {
        try {
            $lifetimeDays = max(1, (int) config('admin.auth.sessions.lifetime_days', 30));
            $cutoff = now()->subDays($lifetimeDays);

            /** @var class-string<AdminSession> $modelClass */
            $modelClass = config('admin.database.sessions_model', AdminSession::class);
            $modelClass::query()
                ->where(static function ($q) use ($cutoff) {
                    $q->where('last_activity_at', '<', $cutoff)
                        ->orWhere(static function ($rq) use ($cutoff) {
                            $rq->whereNotNull('revoked_at')->where('revoked_at', '<', $cutoff);
                        });
                })
                ->delete();
        } catch (\Throwable $e) {
            // Non-fatal housekeeping failure.
        }
    }

    /**
     * Truncate client IP address to fit column length.
     *
     * @param string|null $ip Raw IP address.
     *
     * @return string|null
     */
    protected static function truncateIp(?string $ip): ?string
    {
        if ($ip === null || trim($ip) === '') {
            return null;
        }

        return substr(trim($ip), 0, 45);
    }

    /**
     * Truncate HTTP User-Agent string to prevent unbounded column growth.
     *
     * @param string|null $userAgent Raw User-Agent header.
     *
     * @return string|null
     */
    protected static function truncateUserAgent(?string $userAgent): ?string
    {
        if ($userAgent === null || trim($userAgent) === '') {
            return null;
        }

        return substr(trim($userAgent), 0, 1000);
    }
}
