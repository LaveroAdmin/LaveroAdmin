<?php

namespace LaveroAdmin\Admin\Grid\Preferences;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use LaveroAdmin\Admin\Facades\Admin;
use LaveroAdmin\Admin\Grid;
use Throwable;

/**
 * Persist per-user grid UI preferences (rows per page and visible columns).
 */
class GridPreferenceStore
{
    /**
     * Per-request memoized results for `hasTable()` checks keyed by connection and table name.
     *
     * @var array<string, bool>
     */
    protected static array $tableExistsCache = [];

    /**
     * Per-request memoized preference payloads keyed by user ID and preference key.
     *
     * @var array<string, array<string, mixed>>
     */
    protected static array $memoryCache = [];

    /**
     * Clear memoized state between long-lived worker requests (Octane-safe).
     *
     * @return void
     */
    public static function resetState(): void
    {
        static::$tableExistsCache = [];
        static::$memoryCache = [];
    }

    /**
     * Determine whether per-user grid preference persistence is enabled in config.
     *
     * @return bool
     */
    public static function isEnabled(): bool
    {
        return (bool) config('admin.grid.remember_preferences', true);
    }

    /**
     * Determine whether the configured `admin_user_preferences` table exists.
     *
     * @return bool
     */
    public static function tableExists(): bool
    {
        $connection = static::getConnectionName();
        $tableName = static::getTableName();
        $cacheKey = $connection . '|' . $tableName;

        if (!array_key_exists($cacheKey, static::$tableExistsCache)) {
            try {
                static::$tableExistsCache[$cacheKey] = Schema::connection($connection)->hasTable($tableName);
            } catch (Throwable $e) {
                static::$tableExistsCache[$cacheKey] = false;
            }
        }

        return static::$tableExistsCache[$cacheKey];
    }

    /**
     * Return the authenticated admin user's identifier, or null when unauthenticated.
     *
     * @return int|string|null
     */
    public static function currentUserId()
    {
        try {
            $user = Admin::user();
            if ($user && method_exists($user, 'getAuthIdentifier')) {
                return $user->getAuthIdentifier();
            }
        } catch (Throwable $e) {
            return null;
        }

        return null;
    }

    /**
     * Build a stable, length-safe preference key for the given grid and current route path.
     *
     * @param Grid $grid Grid instance.
     *
     * @return string
     */
    public static function resolveGridKey(Grid $grid): string
    {
        $path = trim((string) request()->path(), '/');
        $name = trim((string) $grid->getName());

        return static::buildGridKeyFromParts($path, $name);
    }

    /**
     * Build a stable preference key from normalized path and grid name segments.
     *
     * @param string $path Normalized request path.
     * @param string $name Optional grid name.
     *
     * @return string
     */
    public static function buildGridKeyFromParts(string $path, string $name = ''): string
    {
        $cleanPath = trim($path, '/');
        $cleanName = trim($name);

        $key = 'grid:' . ($cleanPath !== '' ? $cleanPath : 'root') . ($cleanName !== '' ? '#' . $cleanName : '');

        if (strlen($key) > 191) {
            return 'grid:' . sha1($key);
        }

        return $key;
    }

    /**
     * Normalize a per-page integer to the supported bounds (1..1000).
     *
     * @param int $perPage Requested rows per page.
     *
     * @return int|null
     */
    public static function normalizePerPage(int $perPage): ?int
    {
        if ($perPage < 1) {
            return null;
        }

        return min($perPage, 1000);
    }

    /**
     * Load the stored preference payload for a specific user and key.
     *
     * @param int|string $userId Authenticated user identifier.
     * @param string     $key    Preference key.
     *
     * @return array<string, mixed>
     */
    public static function getForUser($userId, string $key): array
    {
        $memKey = static::memoryKey($userId, $key);

        if (array_key_exists($memKey, static::$memoryCache)) {
            return static::$memoryCache[$memKey];
        }

        $data = [];

        if (static::tableExists()) {
            $cacheKey = static::dbCacheKey($userId, $key);

            try {
                $cached = Cache::rememberForever($cacheKey, static function () use ($userId, $key) {
                    return static::fetchFromDatabase($userId, $key);
                });
                $data = is_array($cached) ? $cached : [];
            } catch (Throwable $e) {
                $data = static::fetchFromDatabase($userId, $key);
            }
        } else {
            $fallbackCacheKey = static::fallbackCacheKey($userId, $key);
            $sessionKey = static::sessionKey($userId, $key);

            try {
                $cached = Cache::get($fallbackCacheKey);
                if (is_array($cached)) {
                    $data = $cached;
                }
            } catch (Throwable $e) {
                $data = [];
            }

            if ($data === [] && function_exists('request') && request()->hasSession()) {
                $fromSession = request()->session()->get($sessionKey);
                if (is_array($fromSession)) {
                    $data = $fromSession;
                }
            }
        }

        static::$memoryCache[$memKey] = $data;

        return $data;
    }

    /**
     * Store or update the preference payload for a specific user and key.
     *
     * @param int|string           $userId Authenticated user identifier.
     * @param string               $key    Preference key.
     * @param array<string, mixed> $data   Preference array to persist.
     *
     * @return void
     */
    public static function putForUser($userId, string $key, array $data): void
    {
        if ($data === []) {
            static::forgetForUser($userId, $key);
            return;
        }

        $current = static::getForUser($userId, $key);
        if ($current === $data) {
            return;
        }

        $memKey = static::memoryKey($userId, $key);

        if (static::tableExists()) {
            $connection = static::getConnectionName();
            $tableName = static::getTableName();
            $encoded = json_encode($data, JSON_UNESCAPED_UNICODE);

            if ($encoded === false) {
                return;
            }

            try {
                $now = now();
                $exists = DB::connection($connection)
                    ->table($tableName)
                    ->where('user_id', $userId)
                    ->where('preference_key', $key)
                    ->exists();

                if ($exists) {
                    DB::connection($connection)
                        ->table($tableName)
                        ->where('user_id', $userId)
                        ->where('preference_key', $key)
                        ->update([
                            'value'      => $encoded,
                            'updated_at' => $now,
                        ]);
                } else {
                    DB::connection($connection)
                        ->table($tableName)
                        ->insert([
                            'user_id'        => $userId,
                            'preference_key' => $key,
                            'value'          => $encoded,
                            'created_at'     => $now,
                            'updated_at'     => $now,
                        ]);
                }

                Cache::forget(static::dbCacheKey($userId, $key));
            } catch (Throwable $e) {
                // Fail silently so UI navigation never breaks if DB write fails.
            }
        } else {
            $fallbackCacheKey = static::fallbackCacheKey($userId, $key);
            $sessionKey = static::sessionKey($userId, $key);

            try {
                Cache::forever($fallbackCacheKey, $data);
            } catch (Throwable $e) {
                // Ignore cache backend errors and still keep session fallback below.
            }

            if (function_exists('request') && request()->hasSession()) {
                request()->session()->put($sessionKey, $data);
            }
        }

        static::$memoryCache[$memKey] = $data;
    }

    /**
     * Delete the stored preference payload for a specific user and key.
     *
     * @param int|string $userId Authenticated user identifier.
     * @param string     $key    Preference key.
     *
     * @return void
     */
    public static function forgetForUser($userId, string $key): void
    {
        $memKey = static::memoryKey($userId, $key);

        if (static::tableExists()) {
            try {
                DB::connection(static::getConnectionName())
                    ->table(static::getTableName())
                    ->where('user_id', $userId)
                    ->where('preference_key', $key)
                    ->delete();
            } catch (Throwable $e) {
                // Ignore deletion errors.
            }
        }

        try {
            Cache::forget(static::dbCacheKey($userId, $key));
            Cache::forget(static::fallbackCacheKey($userId, $key));
        } catch (Throwable $e) {
            // Ignore cache errors.
        }

        if (function_exists('request') && request()->hasSession()) {
            request()->session()->forget(static::sessionKey($userId, $key));
        }

        static::$memoryCache[$memKey] = [];
    }

    /**
     * Get the current user's remembered rows-per-page value for the given grid.
     *
     * @param Grid $grid Grid instance.
     *
     * @return int|null
     */
    public static function getPerPage(Grid $grid): ?int
    {
        $userId = static::currentUserId();
        if ($userId === null) {
            return null;
        }

        $data = static::getForUser($userId, static::resolveGridKey($grid));
        if (!isset($data['per_page']) || !is_numeric($data['per_page'])) {
            return null;
        }

        return static::normalizePerPage((int) $data['per_page']);
    }

    /**
     * Save the current user's rows-per-page value for the given grid.
     *
     * @param Grid $grid    Grid instance.
     * @param int  $perPage Rows per page chosen by the user.
     *
     * @return void
     */
    public static function setPerPage(Grid $grid, int $perPage): void
    {
        $userId = static::currentUserId();
        $normalized = static::normalizePerPage($perPage);

        if ($userId === null || $normalized === null) {
            return;
        }

        $key = static::resolveGridKey($grid);
        $data = static::getForUser($userId, $key);
        $data['per_page'] = $normalized;

        static::putForUser($userId, $key, $data);
    }

    /**
     * Get the current user's remembered visible columns list for the given grid.
     *
     * @param Grid $grid Grid instance.
     *
     * @return array<int, string>|null
     */
    public static function getColumns(Grid $grid): ?array
    {
        $userId = static::currentUserId();
        if ($userId === null) {
            return null;
        }

        $data = static::getForUser($userId, static::resolveGridKey($grid));
        if (!isset($data['columns']) || !is_array($data['columns'])) {
            return null;
        }

        $columns = array_values(array_unique(array_filter($data['columns'], static function ($col) {
            return is_string($col) && $col !== '';
        })));

        return $columns !== [] ? $columns : null;
    }

    /**
     * Save the current user's visible columns list for the given grid.
     *
     * @param Grid               $grid    Grid instance.
     * @param array<int, string> $columns Visible column names.
     *
     * @return void
     */
    public static function setColumns(Grid $grid, array $columns): void
    {
        $userId = static::currentUserId();
        if ($userId === null) {
            return;
        }

        $normalized = array_values(array_unique(array_filter($columns, static function ($col) {
            return is_string($col) && $col !== '';
        })));

        if ($normalized === []) {
            static::forgetColumns($grid);
            return;
        }

        $key = static::resolveGridKey($grid);
        $data = static::getForUser($userId, $key);
        $data['columns'] = $normalized;

        static::putForUser($userId, $key, $data);
    }

    /**
     * Remove the remembered visible columns while keeping other preferences (e.g. `per_page`).
     *
     * @param Grid $grid Grid instance.
     *
     * @return void
     */
    public static function forgetColumns(Grid $grid): void
    {
        $userId = static::currentUserId();
        if ($userId === null) {
            return;
        }

        $key = static::resolveGridKey($grid);
        $data = static::getForUser($userId, $key);

        if (!array_key_exists('columns', $data)) {
            return;
        }

        unset($data['columns']);

        static::putForUser($userId, $key, $data);
    }

    /**
     * Read and decode a preference row directly from the database.
     *
     * @param int|string $userId Authenticated user identifier.
     * @param string     $key    Preference key.
     *
     * @return array<string, mixed>
     */
    protected static function fetchFromDatabase($userId, string $key): array
    {
        try {
            $raw = DB::connection(static::getConnectionName())
                ->table(static::getTableName())
                ->where('user_id', $userId)
                ->where('preference_key', $key)
                ->value('value');

            if (!is_string($raw) || $raw === '') {
                return [];
            }

            $decoded = json_decode($raw, true);

            return is_array($decoded) ? $decoded : [];
        } catch (Throwable $e) {
            return [];
        }
    }

    /**
     * Return the configured database connection name for admin tables.
     *
     * @return string
     */
    protected static function getConnectionName(): string
    {
        return (string) (config('admin.database.connection') ?: config('database.default'));
    }

    /**
     * Return the configured table name for user preferences.
     *
     * @return string
     */
    protected static function getTableName(): string
    {
        return (string) config('admin.database.user_preferences_table', 'admin_user_preferences');
    }

    /**
     * Build the in-memory memoization key.
     *
     * @param int|string $userId Authenticated user identifier.
     * @param string     $key    Preference key.
     *
     * @return string
     */
    protected static function memoryKey($userId, string $key): string
    {
        return $userId . '|' . $key;
    }

    /**
     * Build the cache key for DB-backed preferences.
     *
     * @param int|string $userId Authenticated user identifier.
     * @param string     $key    Preference key.
     *
     * @return string
     */
    protected static function dbCacheKey($userId, string $key): string
    {
        return 'lavero_admin_user_pref:' . $userId . ':' . md5($key);
    }

    /**
     * Build the cache key for cache/session fallback mode.
     *
     * @param int|string $userId Authenticated user identifier.
     * @param string     $key    Preference key.
     *
     * @return string
     */
    protected static function fallbackCacheKey($userId, string $key): string
    {
        return 'lavero_admin_user_pref_fb:' . $userId . ':' . md5($key);
    }

    /**
     * Build the session key for fallback mode.
     *
     * @param int|string $userId Authenticated user identifier.
     * @param string     $key    Preference key.
     *
     * @return string
     */
    protected static function sessionKey($userId, string $key): string
    {
        return 'lavero_admin.user_pref.' . $userId . '.' . md5($key);
    }
}
