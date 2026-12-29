<?php

namespace LaveroAdmin\Admin\Auth\WebAuthn;

use Illuminate\Http\Request;
use InvalidArgumentException;
use LaveroAdmin\Admin\Auth\Database\Passkey;
use RuntimeException;

/**
 * Pure PHP WebAuthn / Passkey registration and authentication verifier using OpenSSL.
 */
class PasskeyService
{
    /**
     * COSE algorithm identifier for ES256 (ECDSA with SHA-256 on P-256).
     *
     * @var int
     */
    public const ALG_ES256 = -7;

    /**
     * COSE algorithm identifier for RS256 (RSASSA-PKCS1-v1_5 with SHA-256).
     *
     * @var int
     */
    public const ALG_RS256 = -257;

    /**
     * DER SubjectPublicKeyInfo prefix for an uncompressed EC P-256 public key.
     *
     * @var string
     */
    protected const EC_P256_SPKI_PREFIX_HEX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    /**
     * DER AlgorithmIdentifier for rsaEncryption with NULL parameters.
     *
     * @var string
     */
    protected const RSA_ALGO_ID_HEX = '300d06092a864886f70d0101010500';

    /**
     * Whitelist of valid WebAuthn authenticator transport identifiers.
     *
     * @var array<int, string>
     */
    protected const ALLOWED_TRANSPORTS = ['usb', 'nfc', 'ble', 'smart-card', 'hybrid', 'internal'];

    /**
     * Encode binary data using URL-safe Base64 without padding.
     *
     * @param string $binary Raw binary data.
     *
     * @return string
     */
    public static function base64UrlEncode(string $binary): string
    {
        return rtrim(strtr(base64_encode($binary), '+/', '-_'), '=');
    }

    /**
     * Decode a URL-safe Base64 string strictly.
     *
     * @param string $encoded Base64url-encoded string.
     *
     * @return string
     *
     * @throws InvalidArgumentException When the string is not valid base64url.
     */
    public static function base64UrlDecode(string $encoded): string
    {
        $encoded = trim($encoded);
        if ($encoded === '') {
            throw new InvalidArgumentException('Empty base64url value.');
        }

        $remainder = strlen($encoded) % 4;
        if ($remainder === 1) {
            throw new InvalidArgumentException('Invalid base64url length.');
        }

        $padded = $encoded;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($padded, '-_', '+/'), true);
        if ($decoded === false) {
            throw new InvalidArgumentException('Malformed base64url encoding.');
        }

        return $decoded;
    }

    /**
     * Resolve the WebAuthn Relying Party ID for the current request.
     *
     * @param Request $request Incoming HTTP request.
     *
     * @return string
     */
    public function resolveRpId(Request $request): string
    {
        $configured = trim((string) config('admin.auth.passkeys.rp_id', ''));
        if ($configured !== '') {
            return strtolower($configured);
        }

        return strtolower((string) $request->getHost());
    }

    /**
     * Resolve the human-readable Relying Party display name.
     *
     * @return string
     */
    public function resolveRpName(): string
    {
        $configured = trim((string) config('admin.auth.passkeys.rp_name', ''));
        if ($configured !== '') {
            return $configured;
        }

        return (string) config('admin.name', 'LaveroAdmin');
    }

    /**
     * Resolve normalized allowed WebAuthn origins for the current request.
     *
     * @param Request $request Incoming HTTP request.
     *
     * @return array<int, string>
     */
    public function resolveAllowedOrigins(Request $request): array
    {
        $origins = [];

        $current = $this->normalizeOrigin($request->getSchemeAndHttpHost());
        if ($current !== null) {
            $origins[] = $current;
        }

        if (config('admin.https')) {
            $httpsHost = $this->normalizeOrigin('https://' . $request->getHttpHost());
            if ($httpsHost !== null) {
                $origins[] = $httpsHost;
            }
        }

        foreach ((array) config('admin.auth.passkeys.origins', []) as $origin) {
            $normalized = $this->normalizeOrigin((string) $origin);
            if ($normalized !== null) {
                $origins[] = $normalized;
            }
        }

        return array_values(array_unique($origins));
    }

    /**
     * Build PublicKeyCredentialCreationOptions for registering a new passkey.
     *
     * @param Request            $request              Incoming HTTP request.
     * @param mixed              $user                 Authenticated admin user model.
     * @param array<int, string> $excludeCredentialIds Existing credential IDs to exclude.
     *
     * @return array{challenge: string, publicKey: array<string, mixed>}
     */
    public function createRegistrationOptions(Request $request, $user, array $excludeCredentialIds = []): array
    {
        $challenge = self::base64UrlEncode(random_bytes(32));
        $userHandle = self::base64UrlEncode(
            hash('sha256', 'lavero-admin-user:' . $user->getAuthIdentifier() . ':' . (string) config('app.key'), true)
        );
        $userVerification = $this->resolveUserVerification();

        $exclude = [];
        foreach ($excludeCredentialIds as $id) {
            $id = trim((string) $id);
            if ($id !== '') {
                $exclude[] = [
                    'type' => 'public-key',
                    'id'   => $id,
                ];
            }
        }

        $displayName = trim((string) ($user->name ?? ''));
        $username = (string) ($user->username ?? ('user-' . $user->getAuthIdentifier()));

        return [
            'challenge' => $challenge,
            'publicKey' => [
                'challenge' => $challenge,
                'rp'        => [
                    'name' => $this->resolveRpName(),
                    'id'   => $this->resolveRpId($request),
                ],
                'user'      => [
                    'id'          => $userHandle,
                    'name'        => $username,
                    'displayName' => $displayName !== '' ? $displayName : $username,
                ],
                'pubKeyCredParams' => [
                    ['type' => 'public-key', 'alg' => self::ALG_ES256],
                    ['type' => 'public-key', 'alg' => self::ALG_RS256],
                ],
                'timeout'                => (int) config('admin.auth.passkeys.timeout', 60000),
                'attestation'            => 'none',
                'excludeCredentials'     => $exclude,
                'authenticatorSelection' => [
                    'residentKey'        => 'required',
                    'requireResidentKey' => true,
                    'userVerification'   => $userVerification,
                ],
            ],
        ];
    }

    /**
     * Verify a WebAuthn registration response and extract credential fields for persistence.
     *
     * @param Request              $request           Incoming HTTP request.
     * @param array<string, mixed> $payload           Decoded JSON response from the browser.
     * @param string               $expectedChallenge Expected base64url challenge stored in session.
     *
     * @return array<string, mixed>
     *
     * @throws RuntimeException When any WebAuthn validation step fails.
     */
    public function verifyRegistration(Request $request, array $payload, string $expectedChallenge): array
    {
        $clientDataRaw = self::base64UrlDecode((string) ($payload['clientDataJSON'] ?? ''));
        $this->verifyClientData($request, $clientDataRaw, 'webauthn.create', $expectedChallenge);

        $attestationRaw = self::base64UrlDecode((string) ($payload['attestationObject'] ?? ''));
        $attestationOffset = 0;
        $attestation = CborDecoder::decode($attestationRaw, $attestationOffset);

        if (!is_array($attestation) || !isset($attestation['authData']) || !is_string($attestation['authData'])) {
            throw new RuntimeException('Invalid WebAuthn attestation object.');
        }

        $authData = $attestation['authData'];
        if (strlen($authData) < 55) {
            throw new RuntimeException('Authenticator data is too short for registration.');
        }

        $rpId = $this->resolveRpId($request);
        $expectedRpHash = hash('sha256', $rpId, true);
        $rpIdHash = substr($authData, 0, 32);
        if (!hash_equals($expectedRpHash, $rpIdHash)) {
            throw new RuntimeException('WebAuthn RP ID hash mismatch.');
        }

        $flags = ord($authData[32]);
        $userPresent = ($flags & 0x01) !== 0;
        $userVerified = ($flags & 0x04) !== 0;
        $backupEligible = ($flags & 0x08) !== 0;
        $backupState = ($flags & 0x10) !== 0;
        $attestedDataIncluded = ($flags & 0x40) !== 0;

        if (!$userPresent || !$attestedDataIncluded) {
            throw new RuntimeException('Authenticator did not assert user presence or attested credential data.');
        }

        if ($this->resolveUserVerification() === 'required' && !$userVerified) {
            throw new RuntimeException('User verification is required for passkey registration.');
        }

        $signCount = (int) unpack('Nval', substr($authData, 33, 4))['val'];
        $aaguid = $this->formatAaguid(substr($authData, 37, 16));
        $credIdLen = (int) unpack('nval', substr($authData, 53, 2))['val'];

        if ($credIdLen <= 0 || strlen($authData) < (55 + $credIdLen)) {
            throw new RuntimeException('Invalid attested credential ID length.');
        }

        $rawCredentialId = substr($authData, 55, $credIdLen);
        $credentialId = self::base64UrlEncode($rawCredentialId);

        if (isset($payload['id']) && is_string($payload['id']) && trim($payload['id']) !== '') {
            if (!hash_equals($credentialId, trim($payload['id']))) {
                throw new RuntimeException('Credential ID mismatch between response and authenticator data.');
            }
        }

        $coseOffset = 55 + $credIdLen;
        $coseKey = CborDecoder::decode($authData, $coseOffset);
        if (!is_array($coseKey)) {
            throw new RuntimeException('Invalid COSE public key structure.');
        }

        $converted = $this->coseKeyToPem($coseKey);

        return [
            'credential_id'      => $credentialId,
            'credential_id_hash' => hash('sha256', $credentialId),
            'public_key_pem'     => $converted['pem'],
            'public_key_alg'     => $converted['alg'],
            'sign_count'         => $signCount,
            'aaguid'             => $aaguid,
            'transports'         => $this->filterTransports($payload['transports'] ?? []),
            'backup_eligible'    => $backupEligible,
            'backup_state'       => $backupState,
        ];
    }

    /**
     * Build PublicKeyCredentialRequestOptions for discoverable passkey sign-in.
     *
     * @param Request $request Incoming HTTP request.
     *
     * @return array{challenge: string, publicKey: array<string, mixed>}
     */
    public function createAuthenticationOptions(Request $request): array
    {
        $challenge = self::base64UrlEncode(random_bytes(32));

        return [
            'challenge' => $challenge,
            'publicKey' => [
                'challenge'        => $challenge,
                'rpId'             => $this->resolveRpId($request),
                'timeout'          => (int) config('admin.auth.passkeys.timeout', 60000),
                'userVerification' => $this->resolveUserVerification(),
            ],
        ];
    }

    /**
     * Verify a WebAuthn authentication assertion against a stored passkey record.
     *
     * @param Request              $request           Incoming HTTP request.
     * @param array<string, mixed> $payload           Decoded JSON assertion payload from the browser.
     * @param string               $expectedChallenge Expected base64url challenge stored in session.
     * @param Passkey              $passkey           Matched passkey database record.
     *
     * @return array{sign_count: int, user_verified: bool, backup_state: bool}
     *
     * @throws RuntimeException When any WebAuthn assertion check fails.
     */
    public function verifyAuthentication(
        Request $request,
        array $payload,
        string $expectedChallenge,
        Passkey $passkey
    ): array {
        $clientDataRaw = self::base64UrlDecode((string) ($payload['clientDataJSON'] ?? ''));
        $this->verifyClientData($request, $clientDataRaw, 'webauthn.get', $expectedChallenge);

        $authDataRaw = self::base64UrlDecode((string) ($payload['authenticatorData'] ?? ''));
        $signatureRaw = self::base64UrlDecode((string) ($payload['signature'] ?? ''));

        if (strlen($authDataRaw) < 37) {
            throw new RuntimeException('Authenticator data is too short for authentication.');
        }

        $rpId = $this->resolveRpId($request);
        $expectedRpHash = hash('sha256', $rpId, true);
        if (!hash_equals($expectedRpHash, substr($authDataRaw, 0, 32))) {
            throw new RuntimeException('WebAuthn RP ID hash mismatch.');
        }

        $flags = ord($authDataRaw[32]);
        $userPresent = ($flags & 0x01) !== 0;
        $userVerified = ($flags & 0x04) !== 0;
        $backupState = ($flags & 0x10) !== 0;

        if (!$userPresent) {
            throw new RuntimeException('Authenticator did not confirm user presence.');
        }

        if ($this->resolveUserVerification() === 'required' && !$userVerified) {
            throw new RuntimeException('User verification is required for passkey sign-in.');
        }

        $publicKey = openssl_pkey_get_public((string) $passkey->public_key_pem);
        if ($publicKey === false) {
            throw new RuntimeException('Stored passkey public key could not be loaded.');
        }

        $signedData = $authDataRaw . hash('sha256', $clientDataRaw, true);
        $verified = openssl_verify($signedData, $signatureRaw, $publicKey, OPENSSL_ALGO_SHA256);
        if ($verified !== 1) {
            throw new RuntimeException('WebAuthn assertion signature verification failed.');
        }

        $newSignCount = (int) unpack('Nval', substr($authDataRaw, 33, 4))['val'];
        $previousSignCount = (int) $passkey->sign_count;

        if (($previousSignCount > 0 || $newSignCount > 0) && $newSignCount <= $previousSignCount) {
            throw new RuntimeException('WebAuthn signature counter regression detected.');
        }

        return [
            'sign_count'    => $newSignCount,
            'user_verified' => $userVerified,
            'backup_state'  => $backupState,
        ];
    }

    /**
     * Convert a decoded COSE public key map into a SubjectPublicKeyInfo PEM string.
     *
     * @param array<int|string, mixed> $coseKey Decoded COSE key map.
     *
     * @return array{pem: string, alg: int}
     *
     * @throws RuntimeException When the COSE key format or algorithm is unsupported.
     */
    public function coseKeyToPem(array $coseKey): array
    {
        $kty = $coseKey[1] ?? null;
        $alg = $coseKey[3] ?? null;

        // EC2 P-256 (ES256)
        if ($kty === 2 && $alg === self::ALG_ES256) {
            $crv = $coseKey[-1] ?? null;
            $x = $coseKey[-2] ?? null;
            $y = $coseKey[-3] ?? null;

            if ($crv !== 1 || !is_string($x) || !is_string($y) || strlen($x) !== 32 || strlen($y) !== 32) {
                throw new RuntimeException('Invalid ES256 P-256 COSE public key.');
            }

            $der = hex2bin(self::EC_P256_SPKI_PREFIX_HEX) . "\x04" . $x . $y;
            $pem = $this->derToPem($der, 'PUBLIC KEY');
            if (openssl_pkey_get_public($pem) === false) {
                throw new RuntimeException('Generated ES256 PEM public key is invalid.');
            }

            return [
                'pem' => $pem,
                'alg' => self::ALG_ES256,
            ];
        }

        // RSA (RS256)
        if ($kty === 3 && $alg === self::ALG_RS256) {
            $modulus = $coseKey[-1] ?? null;
            $exponent = $coseKey[-2] ?? null;

            if (!is_string($modulus) || !is_string($exponent) || $modulus === '' || $exponent === '') {
                throw new RuntimeException('Invalid RS256 COSE public key.');
            }

            $rsaPublicKey = $this->derSequence(
                $this->derInteger($modulus) . $this->derInteger($exponent)
            );
            $bitString = "\x03" . $this->derLength(strlen($rsaPublicKey) + 1) . "\x00" . $rsaPublicKey;
            $spkiDer = $this->derSequence(hex2bin(self::RSA_ALGO_ID_HEX) . $bitString);

            $pem = $this->derToPem($spkiDer, 'PUBLIC KEY');
            if (openssl_pkey_get_public($pem) === false) {
                throw new RuntimeException('Generated RS256 PEM public key is invalid.');
            }

            return [
                'pem' => $pem,
                'alg' => self::ALG_RS256,
            ];
        }

        throw new RuntimeException('Unsupported WebAuthn COSE key algorithm.');
    }

    /**
     * Validate decoded clientDataJSON type, challenge, and origin.
     *
     * @param Request $request           Incoming HTTP request.
     * @param string  $clientDataRaw     Raw decoded clientDataJSON bytes.
     * @param string  $expectedType      Expected WebAuthn operation type.
     * @param string  $expectedChallenge Expected base64url challenge string.
     *
     * @return void
     *
     * @throws RuntimeException When client data verification fails.
     */
    protected function verifyClientData(
        Request $request,
        string $clientDataRaw,
        string $expectedType,
        string $expectedChallenge
    ): void {
        $clientData = json_decode($clientDataRaw, true);
        if (!is_array($clientData)) {
            throw new RuntimeException('Invalid WebAuthn clientDataJSON.');
        }

        if (($clientData['type'] ?? null) !== $expectedType) {
            throw new RuntimeException('Unexpected WebAuthn clientData type.');
        }

        $challenge = $clientData['challenge'] ?? null;
        if (!is_string($challenge) || !hash_equals($expectedChallenge, $challenge)) {
            throw new RuntimeException('WebAuthn challenge mismatch.');
        }

        $origin = $this->normalizeOrigin((string) ($clientData['origin'] ?? ''));
        if ($origin === null || !$this->isOriginSecure($origin)) {
            throw new RuntimeException('WebAuthn origin must use HTTPS or localhost.');
        }

        if (!in_array($origin, $this->resolveAllowedOrigins($request), true)) {
            throw new RuntimeException('WebAuthn origin is not allowed.');
        }
    }

    /**
     * Resolve the configured user verification requirement.
     *
     * @return string
     */
    protected function resolveUserVerification(): string
    {
        $value = strtolower(trim((string) config('admin.auth.passkeys.user_verification', 'preferred')));
        if (in_array($value, ['required', 'preferred', 'discouraged'], true)) {
            return $value;
        }

        return 'preferred';
    }

    /**
     * Normalize an origin URL to lowercase scheme, host, and non-default port.
     *
     * @param string $origin Raw origin string.
     *
     * @return string|null
     */
    protected function normalizeOrigin(string $origin): ?string
    {
        $origin = trim($origin);
        if ($origin === '') {
            return null;
        }

        $parts = parse_url($origin);
        if (!is_array($parts) || empty($parts['scheme']) || empty($parts['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parts['scheme']);
        $host = strtolower((string) $parts['host']);
        $port = isset($parts['port']) ? (int) $parts['port'] : null;

        if ($scheme === 'https' && $port === 443) {
            $port = null;
        } elseif ($scheme === 'http' && $port === 80) {
            $port = null;
        }

        return $scheme . '://' . $host . ($port !== null ? ':' . $port : '');
    }

    /**
     * Determine whether a normalized origin satisfies WebAuthn secure-context rules.
     *
     * @param string $origin Normalized origin string.
     *
     * @return bool
     */
    protected function isOriginSecure(string $origin): bool
    {
        if (strpos($origin, 'https://') === 0) {
            return true;
        }

        return (bool) preg_match('#^http://(localhost|127\.0\.0\.1|\[::1\])(:\d+)?$#i', $origin);
    }

    /**
     * Format a 16-byte binary AAGUID as a lowercase UUID string.
     *
     * @param string $bytes Raw 16-byte AAGUID.
     *
     * @return string|null
     */
    protected function formatAaguid(string $bytes): ?string
    {
        if (strlen($bytes) !== 16) {
            return null;
        }

        $hex = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20, 12)
        );
    }

    /**
     * Filter authenticator transport names against the WebAuthn whitelist.
     *
     * @param mixed $transports Raw transport list from the client.
     *
     * @return array<int, string>
     */
    protected function filterTransports($transports): array
    {
        if (!is_array($transports)) {
            return [];
        }

        $filtered = [];
        foreach ($transports as $transport) {
            if (is_string($transport)) {
                $normalized = strtolower(trim($transport));
                if (in_array($normalized, self::ALLOWED_TRANSPORTS, true)) {
                    $filtered[] = $normalized;
                }
            }
        }

        return array_values(array_unique($filtered));
    }

    /**
     * Encode a binary ASN.1 unsigned integer in DER format.
     *
     * @param string $value Raw big-endian unsigned integer bytes.
     *
     * @return string
     */
    protected function derInteger(string $value): string
    {
        $trimmed = ltrim($value, "\x00");
        if ($trimmed === '') {
            $trimmed = "\x00";
        }

        if ((ord($trimmed[0]) & 0x80) !== 0) {
            $trimmed = "\x00" . $trimmed;
        }

        return "\x02" . $this->derLength(strlen($trimmed)) . $trimmed;
    }

    /**
     * Wrap DER content bytes inside an ASN.1 SEQUENCE.
     *
     * @param string $content Concatenated DER-encoded elements.
     *
     * @return string
     */
    protected function derSequence(string $content): string
    {
        return "\x30" . $this->derLength(strlen($content)) . $content;
    }

    /**
     * Encode a non-negative ASN.1 DER length field.
     *
     * @param int $length Content byte length.
     *
     * @return string
     */
    protected function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $encoded = '';
        while ($length > 0) {
            $encoded = chr($length & 0xFF) . $encoded;
            $length >>= 8;
        }

        return chr(0x80 | strlen($encoded)) . $encoded;
    }

    /**
     * Convert raw DER bytes into a PEM-encoded block.
     *
     * @param string $der   Raw DER bytes.
     * @param string $label PEM header/footer label.
     *
     * @return string
     */
    protected function derToPem(string $der, string $label): string
    {
        return "-----BEGIN {$label}-----\n"
            . chunk_split(base64_encode($der), 64, "\n")
            . "-----END {$label}-----\n";
    }
}
