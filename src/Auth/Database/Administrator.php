<?php

namespace LaveroAdmin\Admin\Auth\Database;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Storage;
use LaveroAdmin\Admin\Auth\TwoFactor\RecoveryCodes;
use LaveroAdmin\Admin\Traits\DefaultDatetimeFormat;

/**
 * Class Administrator.
 *
 * @property Role[] $roles
 */
class Administrator extends Model implements AuthenticatableContract
{
    use Authenticatable;
    use HasPermissions;
    use DefaultDatetimeFormat;

    protected $fillable = ['username', 'password', 'name', 'avatar'];

    protected $hidden = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

    protected $casts = [
        'two_factor_recovery_codes' => 'array',
        'two_factor_confirmed_at'   => 'datetime',
    ];

    /**
     * Encrypt the two-factor secret when storing it.
     *
     * @param string|null $value Plaintext secret or null.
     *
     * @return void
     */
    public function setTwoFactorSecretAttribute($value): void
    {
        if (empty($value)) {
            $this->attributes['two_factor_secret'] = null;
            return;
        }

        $this->attributes['two_factor_secret'] = Crypt::encryptString((string) $value);
    }

    /**
     * Decrypt the two-factor secret when reading it (falling back for legacy plaintext values).
     *
     * @param string|null $value Stored attribute value.
     *
     * @return string|null
     */
    public function getTwoFactorSecretAttribute($value): ?string
    {
        if (empty($value)) {
            return null;
        }

        try {
            return Crypt::decryptString((string) $value);
        } catch (DecryptException $e) {
            return (string) $value;
        }
    }

    /**
     * Determine if the user has two-factor authentication enabled.
     *
     * @return bool
     */
    public function hasTwoFactorEnabled(): bool
    {
        return !empty($this->two_factor_secret) && !empty($this->two_factor_confirmed_at);
    }

    /**
     * Enable two factor authentication for the administrator.
     *
     * @param string $secret
     * @param array $recoveryCodes
     * @return bool
     */
    public function confirmTwoFactor(string $secret, array $recoveryCodes): bool
    {
        $this->two_factor_secret = $secret;
        $this->two_factor_recovery_codes = RecoveryCodes::hashAll($recoveryCodes);
        $this->two_factor_confirmed_at = now();

        return $this->save();
    }

    /**
     * Disable two factor authentication for the administrator.
     *
     * @return bool
     */
    public function disableTwoFactor(): bool
    {
        $this->two_factor_secret = null;
        $this->two_factor_recovery_codes = null;
        $this->two_factor_confirmed_at = null;

        return $this->save();
    }

    /**
     * Create a new Eloquent model instance.
     *
     * @param array $attributes
     */
    public function __construct(array $attributes = [])
    {
        $connection = config('admin.database.connection') ?: config('database.default');

        $this->setConnection($connection);

        $this->setTable(config('admin.database.users_table'));

        parent::__construct($attributes);
    }

    /**
     * Get avatar attribute.
     *
     * @param string $avatar
     *
     * @return string
     */
    public function getAvatarAttribute($avatar)
    {
        if (url()->isValidUrl($avatar)) {
            return $avatar;
        }

        $disk = config('admin.upload.disk');

        if ($avatar && array_key_exists($disk, config('filesystems.disks'))) {
            return Storage::disk(config('admin.upload.disk'))->url($avatar);
        }

        $default = config('admin.default_avatar') ?: '/vendor/lavero-admin/lavero-admin/gfx/user.svg';

        return admin_asset($default);
    }

    /**
     * A user has and belongs to many roles.
     *
     * @return BelongsToMany
     */
    public function roles(): BelongsToMany
    {
        $pivotTable = config('admin.database.role_users_table');

        $relatedModel = config('admin.database.roles_model');

        return $this->belongsToMany($relatedModel, $pivotTable, 'user_id', 'role_id');
    }

    /**
     * A User has and belongs to many permissions.
     *
     * @return BelongsToMany
     */
    public function permissions(): BelongsToMany
    {
        $pivotTable = config('admin.database.user_permissions_table');

        $relatedModel = config('admin.database.permissions_model');

        return $this->belongsToMany($relatedModel, $pivotTable, 'user_id', 'permission_id');
    }

    /**
     * Get the personal API tokens owned by this administrator.
     *
     * @return HasMany
     */
    public function apiTokens(): HasMany
    {
        $relatedModel = config('admin.database.api_tokens_model', ApiToken::class);

        return $this->hasMany($relatedModel, 'user_id');
    }

    /**
     * Get the WebAuthn passkeys owned by this administrator.
     *
     * @return HasMany
     */
    public function passkeys(): HasMany
    {
        $relatedModel = config('admin.database.passkeys_model', Passkey::class);

        return $this->hasMany($relatedModel, 'user_id');
    }

    /**
     * Get the tracked authentication sessions owned by this administrator.
     *
     * @return HasMany
     */
    public function adminSessions(): HasMany
    {
        $relatedModel = config('admin.database.sessions_model', AdminSession::class);

        return $this->hasMany($relatedModel, 'user_id');
    }

    /**
     * Issue a new personal API token for this administrator.
     *
     * @param string                  $name      Human-readable token label.
     * @param array<int, string>      $abilities Allowed scopes (defaults to full access `*`).
     * @param \DateTimeInterface|null $expiresAt Optional expiration timestamp.
     *
     * @return array{token: ApiToken, plain_text_token: string}
     */
    public function createApiToken(string $name, array $abilities = ['*'], ?\DateTimeInterface $expiresAt = null): array
    {
        $normalized = array_values(array_unique(array_filter(array_map('trim', $abilities), static function ($item) {
            return $item !== '';
        })));

        if (empty($normalized)) {
            $normalized = ['*'];
        }

        $plainText = 'lav_' . bin2hex(random_bytes(24));
        $token = $this->apiTokens()->create([
            'name'         => $name,
            'token_prefix' => substr($plainText, 0, 12),
            'token_hash'   => hash('sha256', $plainText),
            'abilities'    => $normalized,
            'expires_at'   => $expiresAt,
        ]);

        return [
            'token'            => $token,
            'plain_text_token' => $plainText,
        ];
    }

    /**
     * Determine whether the current request's API token grants the given ability.
     *
     * @param string $ability Ability name to verify.
     *
     * @return bool
     */
    public function tokenCan(string $ability): bool
    {
        $request = function_exists('request') ? request() : null;
        if (!$request) {
            return true;
        }

        $token = $request->attributes->get('admin_api_token');
        if (!$token instanceof ApiToken) {
            return true;
        }

        return $token->can($ability);
    }
}
