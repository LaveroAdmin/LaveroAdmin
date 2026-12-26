<?php

namespace LaveroAdmin\Admin\Support;

/**
 * Redact sensitive keys, tokens, credentials, and URLs across arrays, JSON, and strings.
 */
class SensitiveDataRedactor
{
    /**
     * Replacement marker for redacted values.
     *
     * @var string
     */
    public const REDACTED = '[REDACTED]';

    /**
     * Key substrings treated as sensitive (case-insensitive).
     *
     * @var array<int, string>
     */
    public const DEFAULT_SENSITIVE_FRAGMENTS = [
        'password',
        'passwd',
        'pwd',
        'secret',
        'token',
        'api_key',
        'apikey',
        'authorization',
        'cookie',
        'set-cookie',
        'x-api-key',
        'x-auth-token',
        'private_key',
        'access_key',
        'client_secret',
        'recovery_codes',
        'two_factor_secret',
        'credit_card',
        'card_number',
        'cvv',
        'ssn',
        'signature',
    ];

    /**
     * Exact key names treated as sensitive (case-insensitive).
     *
     * @var array<int, string>
     */
    public const EXACT_SENSITIVE_KEYS = [
        '_token',
        'csrf',
        'code',
        'otp',
        'pin',
    ];

    /**
     * Maximum recursion depth for array redaction.
     *
     * @var int
     */
    protected const MAX_DEPTH = 20;

    /**
     * Determine whether the given key name represents sensitive data.
     *
     * @param string             $key       Key name to inspect.
     * @param array<int, string> $extraKeys Additional key names or fragments.
     *
     * @return bool
     */
    public static function isSensitiveKey(string $key, array $extraKeys = []): bool
    {
        $normalized = strtolower(trim($key));
        if ($normalized === '') {
            return false;
        }

        if (in_array($normalized, self::EXACT_SENSITIVE_KEYS, true)) {
            return true;
        }

        foreach (self::DEFAULT_SENSITIVE_FRAGMENTS as $fragment) {
            if (strpos($normalized, $fragment) !== false) {
                return true;
            }
        }

        foreach ($extraKeys as $extra) {
            $extraNormalized = strtolower(trim((string) $extra));
            if ($extraNormalized === '') {
                continue;
            }
            if ($normalized === $extraNormalized || strpos($normalized, $extraNormalized) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Recursively redact sensitive entries inside an array.
     *
     * @param array<mixed>       $data      Input array to redact.
     * @param array<int, string> $extraKeys Additional sensitive key names or fragments.
     * @param int                $depth     Current recursion depth.
     *
     * @return array<mixed>
     */
    public static function redactArray(array $data, array $extraKeys = [], int $depth = 0): array
    {
        if ($depth >= self::MAX_DEPTH) {
            return $data;
        }

        $result = [];

        foreach ($data as $key => $value) {
            $keyString = (string) $key;

            if (is_string($key) && self::isSensitiveKey($keyString, $extraKeys)) {
                $result[$key] = self::REDACTED;
                continue;
            }

            if (is_array($value)) {
                $result[$key] = self::redactArray($value, $extraKeys, $depth + 1);
                continue;
            }

            if (is_string($value)) {
                $trimmed = trim($value);
                if ($trimmed !== '' && ($trimmed[0] === '{' || $trimmed[0] === '[')) {
                    $decoded = json_decode($value, true);
                    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                        $redacted = self::redactArray($decoded, $extraKeys, $depth + 1);
                        $encoded = json_encode($redacted, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        $result[$key] = $encoded !== false ? $encoded : self::REDACTED;
                        continue;
                    }
                }

                $result[$key] = self::redactString($value);
                continue;
            }

            $result[$key] = $value;
        }

        return $result;
    }

    /**
     * Redact a single key/value pair.
     *
     * @param string             $key       Key name associated with the value.
     * @param mixed              $value     Value to redact.
     * @param array<int, string> $extraKeys Additional sensitive key names or fragments.
     *
     * @return mixed
     */
    public static function redactValue(string $key, $value, array $extraKeys = [])
    {
        if (self::isSensitiveKey($key, $extraKeys)) {
            return self::REDACTED;
        }

        if (is_array($value)) {
            return self::redactArray($value, $extraKeys);
        }

        if (is_string($value)) {
            return self::redactString($value);
        }

        return $value;
    }

    /**
     * Redact sensitive tokens, credentials, and URLs inside a free-form string.
     *
     * @param string $text Input text to sanitize.
     *
     * @return string
     */
    public static function redactString(string $text): string
    {
        if ($text === '') {
            return '';
        }

        // Redact query-string and form-encoded credentials.
        $text = preg_replace(
            '/([?&]|^)(token|password|passwd|pwd|secret|code|otp|signature|api_key|apikey|access_token|refresh_token|client_secret|private_key)=([^&\s"\'<>]+)/i',
            '$1$2=' . self::REDACTED,
            $text
        ) ?? $text;

        // Redact Laravel default password-reset URLs.
        $text = preg_replace(
            '#(/reset-password/)([A-Za-z0-9_-]{16,})#i',
            '$1' . self::REDACTED,
            $text
        ) ?? $text;

        // Redact Authorization Bearer headers.
        $text = preg_replace(
            '/(Authorization:\s*Bearer\s+)([^\s\r\n"\']+)/i',
            '$1' . self::REDACTED,
            $text
        ) ?? $text;

        // Redact inline JSON-style key/value pairs for sensitive keys.
        $text = preg_replace(
            '/("(?:password|password_confirmation|current_password|passwd|secret|two_factor_secret|recovery_codes|token|access_token|refresh_token|api_key|apikey|client_secret|private_key|authorization)"\s*:\s*)"(?:\\\\.|[^"\\\\])*"/i',
            '$1"' . self::REDACTED . '"',
            $text
        ) ?? $text;

        return $text;
    }

    /**
     * Redact sensitive values inside a JSON payload string.
     *
     * @param string             $json      Raw JSON string.
     * @param array<int, string> $extraKeys Additional sensitive key names or fragments.
     *
     * @return string
     */
    public static function redactJson(string $json, array $extraKeys = []): string
    {
        $decoded = json_decode($json, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $redacted = self::redactArray($decoded, $extraKeys);
            $encoded = json_encode($redacted, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            return $encoded !== false ? $encoded : self::REDACTED;
        }

        return self::redactString($json);
    }
}
