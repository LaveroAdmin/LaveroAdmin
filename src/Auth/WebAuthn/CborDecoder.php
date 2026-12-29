<?php

namespace LaveroAdmin\Admin\Auth\WebAuthn;

use InvalidArgumentException;

/**
 * Minimal RFC 8949 CBOR decoder for WebAuthn attestation objects and COSE keys.
 */
class CborDecoder
{
    /**
     * Maximum nested container recursion depth.
     *
     * @var int
     */
    protected const MAX_DEPTH = 16;

    /**
     * Decode a single CBOR data item from a binary string starting at the given offset.
     *
     * @param string $binary Raw binary CBOR payload.
     * @param int    $offset Current byte offset, updated to point after the decoded item.
     * @param int    $depth  Current recursion depth.
     *
     * @return mixed
     *
     * @throws InvalidArgumentException When the payload is truncated, malformed, or too deeply nested.
     */
    public static function decode(string $binary, int &$offset = 0, int $depth = 0)
    {
        if ($depth > self::MAX_DEPTH) {
            throw new InvalidArgumentException('CBOR nesting depth exceeded.');
        }

        $length = strlen($binary);
        if ($offset >= $length) {
            throw new InvalidArgumentException('Unexpected end of CBOR payload.');
        }

        $initial = ord($binary[$offset]);
        $offset++;

        $majorType = $initial >> 5;
        $additionalInfo = $initial & 0x1F;

        switch ($majorType) {
            case 0: // Unsigned integer
                return self::readLength($binary, $offset, $additionalInfo);

            case 1: // Negative integer
                $value = self::readLength($binary, $offset, $additionalInfo);
                return -1 - $value;

            case 2: // Byte string
                $byteLength = self::readLength($binary, $offset, $additionalInfo);
                return self::readBytes($binary, $offset, $byteLength);

            case 3: // Text string
                $textLength = self::readLength($binary, $offset, $additionalInfo);
                return self::readBytes($binary, $offset, $textLength);

            case 4: // Array
                $count = self::readLength($binary, $offset, $additionalInfo);
                $items = [];
                for ($i = 0; $i < $count; $i++) {
                    $items[] = self::decode($binary, $offset, $depth + 1);
                }
                return $items;

            case 5: // Map
                $count = self::readLength($binary, $offset, $additionalInfo);
                $map = [];
                for ($i = 0; $i < $count; $i++) {
                    $key = self::decode($binary, $offset, $depth + 1);
                    if (!is_int($key) && !is_string($key)) {
                        throw new InvalidArgumentException('CBOR map key must be an integer or string.');
                    }
                    $map[$key] = self::decode($binary, $offset, $depth + 1);
                }
                return $map;

            case 6: // Semantic tag (skip tag number, return tagged value)
                self::readLength($binary, $offset, $additionalInfo);
                return self::decode($binary, $offset, $depth + 1);

            case 7: // Simple values & floats
                return self::decodeSimpleOrFloat($binary, $offset, $additionalInfo);

            default:
                throw new InvalidArgumentException('Unsupported CBOR major type: ' . $majorType);
        }
    }

    /**
     * Read the CBOR argument length/value according to additional info bits.
     *
     * @param string $binary         Raw binary CBOR payload.
     * @param int    $offset         Current byte offset (passed by reference).
     * @param int    $additionalInfo Lower 5 bits of the initial byte.
     *
     * @return int
     *
     * @throws InvalidArgumentException When additional info is unsupported or bytes are truncated.
     */
    protected static function readLength(string $binary, int &$offset, int $additionalInfo): int
    {
        if ($additionalInfo < 24) {
            return $additionalInfo;
        }

        if ($additionalInfo === 24) {
            return ord(self::readBytes($binary, $offset, 1));
        }

        if ($additionalInfo === 25) {
            $unpacked = unpack('nval', self::readBytes($binary, $offset, 2));
            return (int) $unpacked['val'];
        }

        if ($additionalInfo === 26) {
            $unpacked = unpack('Nval', self::readBytes($binary, $offset, 4));
            return (int) $unpacked['val'];
        }

        if ($additionalInfo === 27) {
            $bytes = self::readBytes($binary, $offset, 8);
            if (PHP_INT_SIZE < 8) {
                $parts = unpack('Nhi/Nlo', $bytes);
                if ((int) $parts['hi'] !== 0) {
                    throw new InvalidArgumentException('64-bit CBOR integer overflows 32-bit PHP.');
                }
                return (int) $parts['lo'];
            }
            $unpacked = unpack('Jval', $bytes);
            return (int) $unpacked['val'];
        }

        throw new InvalidArgumentException('Unsupported CBOR additional info: ' . $additionalInfo);
    }

    /**
     * Decode CBOR major type 7 simple values and IEEE 754 floating-point numbers.
     *
     * @param string $binary         Raw binary CBOR payload.
     * @param int    $offset         Current byte offset (passed by reference).
     * @param int    $additionalInfo Lower 5 bits of the initial byte.
     *
     * @return bool|float|int|null
     *
     * @throws InvalidArgumentException When the simple/float item is unsupported or truncated.
     */
    protected static function decodeSimpleOrFloat(string $binary, int &$offset, int $additionalInfo)
    {
        if ($additionalInfo === 20) {
            return false;
        }
        if ($additionalInfo === 21) {
            return true;
        }
        if ($additionalInfo === 22 || $additionalInfo === 23) {
            return null;
        }
        if ($additionalInfo === 24) {
            return ord(self::readBytes($binary, $offset, 1));
        }
        if ($additionalInfo === 25) {
            return self::decodeFloat16(self::readBytes($binary, $offset, 2));
        }
        if ($additionalInfo === 26) {
            $unpacked = unpack('Gval', self::readBytes($binary, $offset, 4));
            return (float) $unpacked['val'];
        }
        if ($additionalInfo === 27) {
            $unpacked = unpack('Eval', self::readBytes($binary, $offset, 8));
            return (float) $unpacked['val'];
        }
        if ($additionalInfo < 20) {
            return $additionalInfo;
        }

        throw new InvalidArgumentException('Unsupported CBOR simple value: ' . $additionalInfo);
    }

    /**
     * Decode an IEEE 754 half-precision (float16) big-endian value.
     *
     * @param string $bytes Two raw bytes.
     *
     * @return float
     */
    protected static function decodeFloat16(string $bytes): float
    {
        $unpacked = unpack('nval', $bytes);
        $half = (int) $unpacked['val'];
        $sign = ($half & 0x8000) !== 0 ? -1.0 : 1.0;
        $exponent = ($half >> 10) & 0x1F;
        $mantissa = $half & 0x03FF;

        if ($exponent === 0) {
            return $sign * ($mantissa * (2 ** -24));
        }
        if ($exponent === 31) {
            return $mantissa === 0 ? $sign * INF : NAN;
        }

        return $sign * ((1024 + $mantissa) * (2 ** ($exponent - 25)));
    }

    /**
     * Slice an exact number of bytes from the CBOR buffer and advance the offset.
     *
     * @param string $binary Raw binary CBOR payload.
     * @param int    $offset Current byte offset (passed by reference).
     * @param int    $count  Number of bytes to read.
     *
     * @return string
     *
     * @throws InvalidArgumentException When fewer than $count bytes remain.
     */
    protected static function readBytes(string $binary, int &$offset, int $count): string
    {
        if ($count < 0 || ($offset + $count) > strlen($binary)) {
            throw new InvalidArgumentException('Truncated CBOR payload.');
        }

        $slice = substr($binary, $offset, $count);
        $offset += $count;

        return $slice;
    }
}
