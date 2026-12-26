<?php

namespace LaveroAdmin\Admin\Auth\TwoFactor;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RecoveryCodes
{
    /**
     * Generate a new set of formatted recovery codes.
     *
     * @param int $count
     * @return array
     */
    public static function generate(int $count = 8): array
    {
        $codes = [];

        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(Str::random(10));
            $formatted = substr($code, 0, 5) . '-' . substr($code, 5, 5);
            $codes[] = $formatted;
        }

        return $codes;
    }

    /**
     * Hash recovery codes for safe storage in the database.
     *
     * @param array<int, string> $codes Plaintext recovery codes.
     *
     * @return array<int, string>
     */
    public static function hashAll(array $codes): array
    {
        $hashed = [];

        foreach ($codes as $code) {
            $normalized = self::normalize((string) $code);
            if ($normalized !== '') {
                $hashed[] = Hash::make($normalized);
            }
        }

        return $hashed;
    }

    /**
     * Normalize a recovery code (strip dashes and whitespace, uppercase).
     *
     * @param string $code
     * @return string
     */
    public static function normalize(string $code): string
    {
        return strtoupper(preg_replace('/[^a-zA-Z0-9]/', '', $code) ?? '');
    }

    /**
     * Verify and consume a recovery code from hashed or legacy plaintext codes.
     *
     * @param array  $existingCodes
     * @param string $inputCode
     * @return array|false Returns remaining codes on success, false on failure
     */
    public static function verifyAndConsume(array $existingCodes, string $inputCode)
    {
        $normalizedInput = self::normalize($inputCode);
        if ($normalizedInput === '') {
            return false;
        }

        foreach ($existingCodes as $index => $existing) {
            if (!is_string($existing) || $existing === '') {
                continue;
            }

            $isHashed = strpos($existing, '$2y$') === 0
                || strpos($existing, '$2a$') === 0
                || strpos($existing, '$2b$') === 0
                || strpos($existing, '$argon2') === 0;

            $matched = false;
            if ($isHashed) {
                $matched = Hash::check($normalizedInput, $existing);
            } else {
                $normalizedExisting = self::normalize($existing);
                $matched = $normalizedExisting !== '' && hash_equals($normalizedExisting, $normalizedInput);
            }

            if ($matched) {
                unset($existingCodes[$index]);

                return array_values($existingCodes);
            }
        }

        return false;
    }
}
