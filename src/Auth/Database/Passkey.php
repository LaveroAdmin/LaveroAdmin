<?php

namespace LaveroAdmin\Admin\Auth\Database;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LaveroAdmin\Admin\Traits\DefaultDatetimeFormat;

/**
 * WebAuthn passkey credential belonging to an admin user.
 *
 * @property int                 $id
 * @property int                 $user_id
 * @property string              $name
 * @property string              $credential_id
 * @property string              $credential_id_hash
 * @property string              $public_key_pem
 * @property int                 $public_key_alg
 * @property int                 $sign_count
 * @property string|null         $aaguid
 * @property array<int, string>  $transports
 * @property bool                $backup_eligible
 * @property bool                $backup_state
 * @property \Carbon\Carbon|null $last_used_at
 * @property string|null         $last_used_ip
 * @property \Carbon\Carbon|null $created_at
 * @property \Carbon\Carbon|null $updated_at
 * @property-read string         $algorithm_label
 */
class Passkey extends Model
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
        'credential_id',
        'credential_id_hash',
        'public_key_pem',
        'public_key_alg',
        'sign_count',
        'aaguid',
        'transports',
        'backup_eligible',
        'backup_state',
        'last_used_at',
        'last_used_ip',
    ];

    /**
     * Attributes hidden from serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'public_key_pem',
        'credential_id_hash',
    ];

    /**
     * Attribute type casts.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'public_key_alg'  => 'integer',
        'sign_count'      => 'integer',
        'transports'      => 'array',
        'backup_eligible' => 'boolean',
        'backup_state'    => 'boolean',
        'last_used_at'    => 'datetime',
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
        $this->setTable(config('admin.database.passkeys_table', 'admin_passkeys'));

        parent::__construct($attributes);
    }

    /**
     * Get the admin user that owns this passkey.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        $relatedModel = config('admin.database.users_model', Administrator::class);

        return $this->belongsTo($relatedModel, 'user_id');
    }

    /**
     * Find a passkey record matching the given base64url credential identifier.
     *
     * @param string $credentialId Base64url-encoded WebAuthn credential ID.
     *
     * @return static|null
     */
    public static function findByCredentialId(string $credentialId): ?self
    {
        $credentialId = trim($credentialId);
        if ($credentialId === '') {
            return null;
        }

        $hash = hash('sha256', $credentialId);
        $passkey = static::query()->where('credential_id_hash', $hash)->first();

        if (!$passkey || !hash_equals((string) $passkey->credential_id, $credentialId)) {
            return null;
        }

        return $passkey;
    }

    /**
     * Update usage metadata after a successful WebAuthn authentication assertion.
     *
     * @param int         $signCount   Verified signature counter from the authenticator.
     * @param string|null $ip          Client IP address.
     * @param bool|null   $backupState Optional updated backup state flag.
     *
     * @return void
     */
    public function markUsed(int $signCount, ?string $ip = null, ?bool $backupState = null): void
    {
        $attributes = [
            'sign_count'   => $signCount,
            'last_used_at' => now(),
            'last_used_ip' => $ip ? substr($ip, 0, 45) : null,
        ];

        if ($backupState !== null) {
            $attributes['backup_state'] = $backupState;
        }

        $this->forceFill($attributes)->saveQuietly();
    }

    /**
     * Get a human-readable COSE algorithm label.
     *
     * @return string
     */
    public function getAlgorithmLabelAttribute(): string
    {
        if ($this->public_key_alg === -7) {
            return 'ES256';
        }

        if ($this->public_key_alg === -257) {
            return 'RS256';
        }

        return 'ALG ' . $this->public_key_alg;
    }
}
