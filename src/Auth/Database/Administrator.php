<?php

namespace LaveroAdmin\Admin\Auth\Database;

use Illuminate\Auth\Authenticatable;
use Illuminate\Contracts\Auth\Authenticatable as AuthenticatableContract;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
}
