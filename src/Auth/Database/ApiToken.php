<?php

namespace LaveroAdmin\Admin\Auth\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LaveroAdmin\Admin\Traits\DefaultDatetimeFormat;

/**
 * Personal API token belonging to an admin user for Bearer/X-API-Key auth.
 *
 * @property int                 $id
 * @property int                 $user_id
 * @property string              $name
 * @property string              $token_prefix
 * @property string              $token_hash
 * @property array<int, string>  $abilities
 * @property \Carbon\Carbon|null $last_used_at
 * @property string|null         $last_used_ip
 * @property \Carbon\Carbon|null $expires_at
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 */
class ApiToken extends Model
{
    use DefaultDatetimeFormat;

    /**
     * Attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'user_id',
        'name',
        'token_prefix',
        'token_hash',
        'abilities',
        'last_used_at',
        'last_used_ip',
        'expires_at',
    ];

    /**
     * Attributes hidden from serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'token_hash',
    ];

    /**
     * Attribute type casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'abilities'    => 'array',
        'last_used_at' => 'datetime',
        'expires_at'   => 'datetime',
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
        $this->setTable(config('admin.database.api_tokens_table', 'admin_api_tokens'));

        parent::__construct($attributes);
    }

    /**
     * Get the admin user that owns this API token.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        $relatedModel = config('admin.database.users_model', Administrator::class);

        return $this->belongsTo($relatedModel, 'user_id');
    }

    /**
     * Find a token record matching the given plaintext token using SHA-256 hash comparison.
     *
     * @param string $plainText Raw plaintext API token.
     *
     * @return static|null
     */
    public static function findByPlainText(string $plainText): ?self
    {
        $plainText = trim($plainText);
        if ($plainText === '') {
            return null;
        }

        $hash = hash('sha256', $plainText);
        $token = static::query()->where('token_hash', $hash)->first();

        if (!$token || !hash_equals((string) $token->token_hash, $hash)) {
            return null;
        }

        return $token;
    }

    /**
     * Determine whether this token has expired.
     *
     * @return bool
     */
    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    /**
     * Determine whether this token grants the specified ability.
     *
     * @param string $ability Ability name to verify.
     *
     * @return bool
     */
    public function can(string $ability): bool
    {
        $abilities = is_array($this->abilities) ? $this->abilities : [];

        return in_array('*', $abilities, true) || in_array($ability, $abilities, true);
    }

    /**
     * Update usage timestamp and IP address for the token.
     *
     * @param string|null $ip Client IP address.
     *
     * @return void
     */
    public function markUsed(?string $ip = null): void
    {
        $this->forceFill([
            'last_used_at' => now(),
            'last_used_ip' => $ip ? substr($ip, 0, 45) : null,
        ])->saveQuietly();
    }

    /**
     * Return a masked representation of the token for safe display.
     *
     * @return string
     */
    public function getMaskedTokenAttribute(): string
    {
        return $this->token_prefix . '••••••••';
    }
}
