<?php

namespace LaveroAdmin\Admin\Auth\Database;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use LaveroAdmin\Admin\Traits\DefaultDatetimeFormat;

/**
 * Tracked admin authentication session belonging to an administrator.
 *
 * @property int                 $id
 * @property int                 $user_id
 * @property string              $session_id
 * @property string|null         $ip_address
 * @property string|null         $user_agent
 * @property string              $auth_method
 * @property \Carbon\Carbon|null $last_activity_at
 * @property \Carbon\Carbon|null $revoked_at
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read array<string, string> $device_info
 */
class AdminSession extends Model
{
    use DefaultDatetimeFormat;

    /**
     * Attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'session_id',
        'ip_address',
        'user_agent',
        'auth_method',
        'last_activity_at',
        'revoked_at',
    ];

    /**
     * Attributes hidden from serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'session_id',
    ];

    /**
     * Attribute type casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'last_activity_at' => 'datetime',
        'revoked_at'       => 'datetime',
    ];

    /**
     * Create a new Eloquent model instance using configured admin connection and table.
     *
     * @param array<string, mixed> $attributes Initial model attributes.
     */
    public function __construct(array $attributes = [])
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        $this->setConnection($connection);
        $this->setTable(config('admin.database.sessions_table', 'admin_sessions'));

        parent::__construct($attributes);
    }

    /**
     * Get the admin user that owns this session.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        $relatedModel = config('admin.database.users_model', Administrator::class);

        return $this->belongsTo($relatedModel, 'user_id');
    }

    /**
     * Scope query to non-revoked sessions within the configured lifetime window.
     *
     * @param Builder $query Eloquent query builder instance.
     *
     * @return Builder
     */
    public function scopeActive(Builder $query): Builder
    {
        $lifetimeDays = max(1, (int) config('admin.auth.sessions.lifetime_days', 30));
        $cutoff = now()->subDays($lifetimeDays);

        return $query
            ->whereNull('revoked_at')
            ->where(function (Builder $sub) use ($cutoff) {
                $sub->where('last_activity_at', '>=', $cutoff)
                    ->orWhereNull('last_activity_at');
            });
    }

    /**
     * Determine whether this record represents the given Laravel session ID.
     *
     * @param string $sessionId Active session ID to compare against.
     *
     * @return bool
     */
    public function isCurrent(string $sessionId): bool
    {
        return $sessionId !== '' && hash_equals((string) $this->session_id, $sessionId);
    }

    /**
     * Revoke this session immediately and remove it from the database session driver if active.
     *
     * @return bool
     */
    public function revoke(): bool
    {
        $this->revoked_at = now();
        $saved = $this->save();

        if (config('session.driver') === 'database') {
            try {
                DB::connection(config('session.connection'))
                    ->table((string) config('session.table', 'sessions'))
                    ->where('id', (string) $this->session_id)
                    ->delete();
            } catch (\Throwable $e) {
                // Best-effort cleanup; revoked_at already invalidates the admin session.
            }
        }

        return $saved;
    }

    /**
     * Parse a raw HTTP User-Agent string into browser, OS, device category, and icon metadata.
     *
     * @param string|null $userAgent Raw HTTP User-Agent header value.
     *
     * @return array{browser: string, os: string, device: string, icon: string, label: string}
     */
    public static function parseUserAgent(?string $userAgent): array
    {
        $ua = trim((string) $userAgent);
        if ($ua === '') {
            return [
                'browser' => 'Unknown',
                'os'      => 'Unknown',
                'device'  => 'desktop',
                'icon'    => 'icon-desktop',
                'label'   => 'Unknown',
            ];
        }

        // Device category
        $device = 'desktop';
        $icon = 'icon-desktop';
        if (preg_match('/iPad|Tablet|PlayBook|Silk/i', $ua) === 1
            || (preg_match('/Android/i', $ua) === 1 && preg_match('/Mobile/i', $ua) === 0)
        ) {
            $device = 'tablet';
            $icon = 'icon-tablet-alt';
        } elseif (preg_match('/Mobile|iPhone|iPod|Android.*Mobile|Windows Phone|BlackBerry/i', $ua) === 1) {
            $device = 'mobile';
            $icon = 'icon-mobile-alt';
        }

        // Browser detection (order matters: Edge/Opera include Chrome/Safari tokens)
        $browser = 'Browser';
        if (preg_match('/Edg(?:A|iOS)?\//i', $ua) === 1) {
            $browser = 'Edge';
        } elseif (preg_match('/OPR\/|Opera/i', $ua) === 1) {
            $browser = 'Opera';
        } elseif (preg_match('/YaBrowser\//i', $ua) === 1) {
            $browser = 'Yandex Browser';
        } elseif (preg_match('/Firefox\/|FxiOS\//i', $ua) === 1) {
            $browser = 'Firefox';
        } elseif (preg_match('/Chrome\/|CriOS\//i', $ua) === 1) {
            $browser = 'Chrome';
        } elseif (preg_match('/Safari\//i', $ua) === 1) {
            $browser = 'Safari';
        }

        // OS detection (order matters: iOS/Android include Mac OS X / Linux tokens)
        $os = 'Unknown OS';
        if (preg_match('/iPad/i', $ua) === 1) {
            $os = 'iPadOS';
        } elseif (preg_match('/iPhone|iPod/i', $ua) === 1) {
            $os = 'iOS';
        } elseif (preg_match('/Android/i', $ua) === 1) {
            $os = 'Android';
        } elseif (preg_match('/Windows NT/i', $ua) === 1) {
            $os = 'Windows';
        } elseif (preg_match('/Mac OS X|Macintosh/i', $ua) === 1) {
            $os = 'macOS';
        } elseif (preg_match('/CrOS/i', $ua) === 1) {
            $os = 'ChromeOS';
        } elseif (preg_match('/Linux/i', $ua) === 1) {
            $os = 'Linux';
        }

        return [
            'browser' => $browser,
            'os'      => $os,
            'device'  => $device,
            'icon'    => $icon,
            'label'   => $browser . ' · ' . $os,
        ];
    }

    /**
     * Get parsed device information derived from the stored User-Agent string.
     *
     * @return array{browser: string, os: string, device: string, icon: string, label: string}
     */
    public function getDeviceInfoAttribute(): array
    {
        return static::parseUserAgent($this->user_agent);
    }
}
