<?php

namespace LaveroAdmin\Admin\Support;

/**
 * Generate and verify HMAC-SHA256 signatures for internal admin handle endpoints.
 */
class HandleSignature
{
    /**
     * Compute an HMAC-SHA256 signature for the given context and payload.
     *
     * @param string               $context Logical endpoint context (e.g. `form`, `action`).
     * @param array<string, mixed> $payload Payload data to bind to the signature.
     *
     * @return string
     */
    public static function sign(string $context, array $payload): string
    {
        $canonical = self::canonicalize($payload);
        $encoded = json_encode($canonical, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($encoded === false) {
            $encoded = '';
        }

        return hash_hmac('sha256', $context . '|' . $encoded, self::signingKey());
    }

    /**
     * Verify an HMAC-SHA256 signature against the given context and payload.
     *
     * @param string               $context   Logical endpoint context.
     * @param array<string, mixed> $payload   Payload data expected to match the signature.
     * @param string|null          $signature Signature supplied by the client.
     *
     * @return bool
     */
    public static function verify(string $context, array $payload, ?string $signature): bool
    {
        if (!is_string($signature) || $signature === '') {
            return false;
        }

        return hash_equals(self::sign($context, $payload), $signature);
    }

    /**
     * Canonicalize an array recursively so key ordering and scalar types are deterministic.
     *
     * @param mixed $value Value to canonicalize.
     *
     * @return mixed
     */
    protected static function canonicalize($value)
    {
        if (is_array($value)) {
            $isList = array_keys($value) === range(0, count($value) - 1);
            if ($isList) {
                return array_map([self::class, 'canonicalize'], $value);
            }

            ksort($value);
            $sorted = [];
            foreach ($value as $k => $v) {
                $sorted[(string) $k] = self::canonicalize($v);
            }

            return $sorted;
        }

        if (is_bool($value) || is_null($value)) {
            return $value;
        }

        if (is_int($value) || is_float($value) || is_string($value)) {
            return (string) $value;
        }

        return (string) $value;
    }

    /**
     * Resolve the application HMAC signing key.
     *
     * @return string
     */
    protected static function signingKey(): string
    {
        $key = '';
        if (function_exists('config')) {
            try {
                $key = (string) config('app.key', '');
            } catch (\Throwable $e) {
                $key = '';
            }
        }

        if (strpos($key, 'base64:') === 0) {
            $decoded = base64_decode(substr($key, 7), true);
            if ($decoded !== false && $decoded !== '') {
                return $decoded;
            }
        }

        if ($key !== '') {
            return $key;
        }

        $basePath = function_exists('base_path') ? base_path() : dirname(__DIR__, 3);

        return hash('sha256', __FILE__ . '|' . $basePath);
    }
}
