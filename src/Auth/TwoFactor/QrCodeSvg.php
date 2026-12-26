<?php

namespace LaveroAdmin\Admin\Auth\TwoFactor;

use InvalidArgumentException;

/**
 * Pure-PHP ISO/IEC 18004 QR Code SVG generator (Byte mode, ECC Level L, Versions 1-10).
 */
class QrCodeSvg
{
    /**
     * Byte mode capacity per version for ECC Level L.
     *
     * @var array<int, int>
     */
    private const VERSION_CAPACITIES = [
        1  => 17,
        2  => 32,
        3  => 53,
        4  => 78,
        5  => 106,
        6  => 134,
        7  => 154,
        8  => 192,
        9  => 230,
        10 => 271,
    ];

    /**
     * Reed-Solomon block definitions for ECC Level L.
     * Format: [ec_per_block, g1_blocks, g1_data_cw, g2_blocks, g2_data_cw].
     *
     * @var array<int, array<int, int>>
     */
    private const RS_BLOCKS = [
        1  => [7, 1, 19, 0, 0],
        2  => [10, 1, 34, 0, 0],
        3  => [15, 1, 55, 0, 0],
        4  => [20, 1, 80, 0, 0],
        5  => [26, 1, 108, 0, 0],
        6  => [18, 2, 68, 0, 0],
        7  => [20, 2, 78, 0, 0],
        8  => [24, 2, 97, 0, 0],
        9  => [30, 2, 116, 0, 0],
        10 => [18, 2, 68, 2, 69],
    ];

    /**
     * Alignment pattern center coordinates per version.
     *
     * @var array<int, array<int, int>>
     */
    private const ALIGNMENT_PATTERNS = [
        1  => [],
        2  => [6, 18],
        3  => [6, 22],
        4  => [6, 26],
        5  => [6, 30],
        6  => [6, 34],
        7  => [6, 22, 38],
        8  => [6, 24, 42],
        9  => [6, 26, 46],
        10 => [6, 28, 50],
    ];

    /**
     * GF(256) exponent table (initialized lazily).
     *
     * @var array<int, int>|null
     */
    private static ?array $expTable = null;

    /**
     * GF(256) logarithm table (initialized lazily).
     *
     * @var array<int, int>|null
     */
    private static ?array $logTable = null;

    /**
     * Render a QR code as an inline SVG document.
     *
     * @param string $data   Payload string to encode (UTF-8 / ASCII).
     * @param int    $size   Rendered width and height in pixels.
     * @param int    $margin Quiet zone width in modules.
     *
     * @return string
     *
     * @throws InvalidArgumentException When payload exceeds Version 10 capacity.
     */
    public static function render(string $data, int $size = 200, int $margin = 2): string
    {
        $matrix = self::encode($data);
        $count = count($matrix);
        $viewSize = $count + ($margin * 2);

        $pathParts = [];
        for ($y = 0; $y < $count; $y++) {
            for ($x = 0; $x < $count; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $px = $x + $margin;
                    $py = $y + $margin;
                    $pathParts[] = "M{$px},{$py}h1v1h-1z";
                }
            }
        }

        $path = implode('', $pathParts);
        $size = max(1, $size);

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $viewSize . ' ' . $viewSize . '" width="' . $size . '" height="' . $size . '" shape-rendering="crispEdges">'
            . '<rect width="' . $viewSize . '" height="' . $viewSize . '" fill="#ffffff"/>'
            . '<path d="' . $path . '" fill="#000000"/>'
            . '</svg>';
    }

    /**
     * Render a QR code as a base64-encoded SVG data URI.
     *
     * @param string $data Payload string to encode.
     * @param int    $size Rendered width and height in pixels.
     *
     * @return string
     */
    public static function dataUri(string $data, int $size = 200): string
    {
        return 'data:image/svg+xml;base64,' . base64_encode(self::render($data, $size));
    }

    /**
     * Encode data into a 2D QR module matrix (0 = light, 1 = dark).
     *
     * @param string $data Raw payload bytes.
     *
     * @return array<int, array<int, int>>
     *
     * @throws InvalidArgumentException When payload exceeds Version 10 capacity.
     */
    protected static function encode(string $data): array
    {
        $length = strlen($data);
        $version = self::selectVersion($length);
        $size = 17 + ($version * 4);
        $spec = self::RS_BLOCKS[$version];
        $totalDataCodewords = ($spec[1] * $spec[2]) + ($spec[3] * $spec[4]);

        $codewords = self::buildDataCodewords($data, $version, $totalDataCodewords);
        $finalStream = self::interleaveBlocks($codewords, $spec);

        $baseMatrix = array_fill(0, $size, array_fill(0, $size, -1));
        self::placeFinderPatterns($baseMatrix, $size);
        self::placeAlignmentPatterns($baseMatrix, $version);
        self::placeTimingPatterns($baseMatrix, $size);
        $baseMatrix[(4 * $version) + 9][8] = 1; // Dark module.

        self::reserveFormatAreas($baseMatrix, $size);
        if ($version >= 7) {
            self::reserveVersionAreas($baseMatrix, $size);
        }

        $isFunction = [];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $isFunction[$y][$x] = ($baseMatrix[$y][$x] !== -1);
            }
        }

        self::placeDataBits($baseMatrix, $isFunction, $finalStream, $size);

        $bestMask = 0;
        $bestPenalty = PHP_INT_MAX;
        $bestMatrix = $baseMatrix;

        for ($mask = 0; $mask < 8; $mask++) {
            $candidate = self::applyMask($baseMatrix, $isFunction, $size, $mask);
            self::placeFormatInfo($candidate, $size, $mask);
            if ($version >= 7) {
                self::placeVersionInfo($candidate, $size, $version);
            }
            $penalty = self::calculatePenalty($candidate, $size);
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $bestMask = $mask;
                $bestMatrix = $candidate;
            }
        }

        // Convert any unset slots to 0.
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                $bestMatrix[$y][$x] = $bestMatrix[$y][$x] === 1 ? 1 : 0;
            }
        }

        unset($bestMask);

        return $bestMatrix;
    }

    /**
     * Select the smallest QR version supporting the given byte length.
     *
     * @param int $byteLength Byte length of payload.
     *
     * @return int
     *
     * @throws InvalidArgumentException When payload exceeds Version 10 capacity.
     */
    private static function selectVersion(int $byteLength): int
    {
        foreach (self::VERSION_CAPACITIES as $version => $capacity) {
            if ($byteLength <= $capacity) {
                return $version;
            }
        }

        throw new InvalidArgumentException("QR code payload length ({$byteLength} bytes) exceeds maximum supported capacity (271 bytes).");
    }

    /**
     * Build padded data codewords using Byte mode encoding.
     *
     * @param string $data               Payload bytes.
     * @param int    $version            Selected QR version.
     * @param int    $totalDataCodewords Required number of data codewords.
     *
     * @return array<int, int>
     */
    private static function buildDataCodewords(string $data, int $version, int $totalDataCodewords): array
    {
        $bits = '0100'; // Byte mode indicator.
        $countBits = $version <= 9 ? 8 : 16;
        $length = strlen($data);
        $bits .= str_pad(decbin($length), $countBits, '0', STR_PAD_LEFT);

        for ($i = 0; $i < $length; $i++) {
            $bits .= str_pad(decbin(ord($data[$i])), 8, '0', STR_PAD_LEFT);
        }

        $maxBits = $totalDataCodewords * 8;
        $terminatorLen = min(4, $maxBits - strlen($bits));
        $bits .= str_repeat('0', max(0, $terminatorLen));

        $remainder = strlen($bits) % 8;
        if ($remainder !== 0) {
            $bits .= str_repeat('0', 8 - $remainder);
        }

        $codewords = [];
        $bitLen = strlen($bits);
        for ($i = 0; $i < $bitLen; $i += 8) {
            $codewords[] = bindec(substr($bits, $i, 8));
        }

        $padBytes = [0xEC, 0x11];
        $padIdx = 0;
        while (count($codewords) < $totalDataCodewords) {
            $codewords[] = $padBytes[$padIdx % 2];
            $padIdx++;
        }

        return $codewords;
    }

    /**
     * Split data into blocks, compute Reed-Solomon EC codewords, and interleave.
     *
     * @param array<int, int> $dataCodewords Data codewords.
     * @param array<int, int> $spec          RS block specification.
     *
     * @return array<int, int>
     */
    private static function interleaveBlocks(array $dataCodewords, array $spec): array
    {
        [$ecCount, $g1Blocks, $g1DataCw, $g2Blocks, $g2DataCw] = $spec;

        $dataBlocks = [];
        $ecBlocks = [];
        $offset = 0;
        $maxDataLen = max($g1DataCw, $g2DataCw);

        for ($i = 0; $i < $g1Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g1DataCw);
            $offset += $g1DataCw;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::computeReedSolomon($block, $ecCount);
        }

        for ($i = 0; $i < $g2Blocks; $i++) {
            $block = array_slice($dataCodewords, $offset, $g2DataCw);
            $offset += $g2DataCw;
            $dataBlocks[] = $block;
            $ecBlocks[] = self::computeReedSolomon($block, $ecCount);
        }

        $result = [];
        for ($i = 0; $i < $maxDataLen; $i++) {
            foreach ($dataBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        for ($i = 0; $i < $ecCount; $i++) {
            foreach ($ecBlocks as $block) {
                if (isset($block[$i])) {
                    $result[] = $block[$i];
                }
            }
        }

        return $result;
    }

    /**
     * Initialize GF(256) lookup tables.
     *
     * @return void
     */
    private static function initGfTables(): void
    {
        if (self::$expTable !== null && self::$logTable !== null) {
            return;
        }

        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x = 1;

        for ($i = 0; $i < 255; $i++) {
            $exp[$i] = $x;
            $log[$x] = $i;
            $x <<= 1;
            if ($x & 0x100) {
                $x ^= 0x11D;
            }
        }

        for ($i = 255; $i < 512; $i++) {
            $exp[$i] = $exp[$i - 255];
        }

        self::$expTable = $exp;
        self::$logTable = $log;
    }

    /**
     * Multiply two values in GF(256).
     *
     * @param int $a First operand.
     * @param int $b Second operand.
     *
     * @return int
     */
    private static function gfMul(int $a, int $b): int
    {
        if ($a === 0 || $b === 0) {
            return 0;
        }

        return self::$expTable[self::$logTable[$a] + self::$logTable[$b]];
    }

    /**
     * Compute Reed-Solomon error correction codewords for a single block.
     *
     * @param array<int, int> $data    Block data codewords.
     * @param int             $ecCount Number of EC codewords to produce.
     *
     * @return array<int, int>
     */
    private static function computeReedSolomon(array $data, int $ecCount): array
    {
        self::initGfTables();

        // Build generator polynomial (degree $ecCount).
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $factor = self::$expTable[$i];
            foreach ($gen as $j => $coef) {
                $next[$j] ^= $coef;
                $next[$j + 1] ^= self::gfMul($coef, $factor);
            }
            $gen = $next;
        }

        $remainder = array_fill(0, $ecCount, 0);
        foreach ($data as $byte) {
            $factor = $byte ^ array_shift($remainder);
            $remainder[] = 0;
            if ($factor !== 0) {
                for ($j = 0; $j < $ecCount; $j++) {
                    $remainder[$j] ^= self::gfMul($gen[$j + 1], $factor);
                }
            }
        }

        return $remainder;
    }

    /**
     * Place the three 7x7 finder patterns and their white separators.
     *
     * @param array<int, array<int, int>> $matrix Target matrix.
     * @param int                         $size   Matrix side length.
     *
     * @return void
     */
    private static function placeFinderPatterns(array &$matrix, int $size): void
    {
        $positions = [[0, 0], [$size - 7, 0], [0, $size - 7]];

        foreach ($positions as [$ox, $oy]) {
            for ($dy = -1; $dy <= 7; $dy++) {
                for ($dx = -1; $dx <= 7; $dx++) {
                    $x = $ox + $dx;
                    $y = $oy + $dy;
                    if ($x < 0 || $y < 0 || $x >= $size || $y >= $size) {
                        continue;
                    }

                    if ($dx === -1 || $dx === 7 || $dy === -1 || $dy === 7) {
                        $matrix[$y][$x] = 0;
                    } elseif ($dx === 0 || $dx === 6 || $dy === 0 || $dy === 6) {
                        $matrix[$y][$x] = 1;
                    } elseif ($dx >= 2 && $dx <= 4 && $dy >= 2 && $dy <= 4) {
                        $matrix[$y][$x] = 1;
                    } else {
                        $matrix[$y][$x] = 0;
                    }
                }
            }
        }
    }

    /**
     * Place alignment patterns for Version >= 2.
     *
     * @param array<int, array<int, int>> $matrix  Target matrix.
     * @param int                         $version QR version.
     *
     * @return void
     */
    private static function placeAlignmentPatterns(array &$matrix, int $version): void
    {
        $coords = self::ALIGNMENT_PATTERNS[$version];
        if (empty($coords)) {
            return;
        }

        foreach ($coords as $cy) {
            foreach ($coords as $cx) {
                if ($matrix[$cy][$cx] !== -1) {
                    continue;
                }

                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $dist = max(abs($dx), abs($dy));
                        $matrix[$cy + $dy][$cx + $dx] = ($dist === 2 || $dist === 0) ? 1 : 0;
                    }
                }
            }
        }
    }

    /**
     * Place alternating timing patterns on row 6 and column 6.
     *
     * @param array<int, array<int, int>> $matrix Target matrix.
     * @param int                         $size   Matrix side length.
     *
     * @return void
     */
    private static function placeTimingPatterns(array &$matrix, int $size): void
    {
        for ($i = 8; $i < $size - 8; $i++) {
            $val = ($i % 2 === 0) ? 1 : 0;
            if ($matrix[6][$i] === -1) {
                $matrix[6][$i] = $val;
            }
            if ($matrix[$i][6] === -1) {
                $matrix[$i][6] = $val;
            }
        }
    }

    /**
     * Reserve modules used for format information.
     *
     * @param array<int, array<int, int>> $matrix Target matrix.
     * @param int                         $size   Matrix side length.
     *
     * @return void
     */
    private static function reserveFormatAreas(array &$matrix, int $size): void
    {
        for ($i = 0; $i < 9; $i++) {
            if ($matrix[8][$i] === -1) {
                $matrix[8][$i] = 0;
            }
            if ($matrix[$i][8] === -1) {
                $matrix[$i][8] = 0;
            }
        }

        for ($i = 0; $i < 8; $i++) {
            if ($matrix[8][$size - 1 - $i] === -1) {
                $matrix[8][$size - 1 - $i] = 0;
            }
            if ($matrix[$size - 1 - $i][8] === -1) {
                $matrix[$size - 1 - $i][8] = 0;
            }
        }
    }

    /**
     * Reserve modules used for version information (Version >= 7).
     *
     * @param array<int, array<int, int>> $matrix Target matrix.
     * @param int                         $size   Matrix side length.
     *
     * @return void
     */
    private static function reserveVersionAreas(array &$matrix, int $size): void
    {
        for ($i = 0; $i < 6; $i++) {
            for ($j = 0; $j < 3; $j++) {
                $matrix[$i][$size - 11 + $j] = 0;
                $matrix[$size - 11 + $j][$i] = 0;
            }
        }
    }

    /**
     * Place data and EC bits in standard zigzag order skipping column 6.
     *
     * @param array<int, array<int, int>>  $matrix     Target matrix.
     * @param array<int, array<int, bool>> $isFunction Function module map.
     * @param array<int, int>              $stream     Final interleaved codeword stream.
     * @param int                          $size       Matrix side length.
     *
     * @return void
     */
    private static function placeDataBits(array &$matrix, array $isFunction, array $stream, int $size): void
    {
        $totalBits = count($stream) * 8;
        $bitIdx = 0;
        $upward = true;

        for ($x = $size - 1; $x >= 1; $x -= 2) {
            if ($x === 6) {
                $x--;
            }

            for ($step = 0; $step < $size; $step++) {
                $y = $upward ? ($size - 1 - $step) : $step;

                for ($dx = 0; $dx < 2; $dx++) {
                    $col = $x - $dx;
                    if ($isFunction[$y][$col]) {
                        continue;
                    }

                    $bit = 0;
                    if ($bitIdx < $totalBits) {
                        $byte = $stream[(int) ($bitIdx / 8)];
                        $bit = ($byte >> (7 - ($bitIdx % 8))) & 1;
                        $bitIdx++;
                    }

                    $matrix[$y][$col] = $bit;
                }
            }

            $upward = !$upward;
        }
    }

    /**
     * Apply one of the 8 standard QR mask patterns to non-function modules.
     *
     * @param array<int, array<int, int>>  $matrix     Base matrix.
     * @param array<int, array<int, bool>> $isFunction Function module map.
     * @param int                          $size       Matrix side length.
     * @param int                          $mask       Mask ID (0-7).
     *
     * @return array<int, array<int, int>>
     */
    private static function applyMask(array $matrix, array $isFunction, int $size, int $mask): array
    {
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($isFunction[$y][$x]) {
                    continue;
                }

                $invert = false;
                switch ($mask) {
                    case 0:
                        $invert = (($y + $x) % 2) === 0;
                        break;
                    case 1:
                        $invert = ($y % 2) === 0;
                        break;
                    case 2:
                        $invert = ($x % 3) === 0;
                        break;
                    case 3:
                        $invert = (($y + $x) % 3) === 0;
                        break;
                    case 4:
                        $invert = (((int) ($y / 2) + (int) ($x / 3)) % 2) === 0;
                        break;
                    case 5:
                        $invert = ((($y * $x) % 2) + (($y * $x) % 3)) === 0;
                        break;
                    case 6:
                        $invert = (((($y * $x) % 2) + (($y * $x) % 3)) % 2) === 0;
                        break;
                    case 7:
                        $invert = (((($y + $x) % 2) + (($y * $x) % 3)) % 2) === 0;
                        break;
                }

                if ($invert) {
                    $matrix[$y][$x] ^= 1;
                }
            }
        }

        return $matrix;
    }

    /**
     * Compute and write the 15-bit format information (ECC Level L = 01).
     *
     * @param array<int, array<int, int>> $matrix Target matrix.
     * @param int                         $size   Matrix side length.
     * @param int                         $mask   Mask ID (0-7).
     *
     * @return void
     */
    private static function placeFormatInfo(array &$matrix, int $size, int $mask): void
    {
        // ECC Level L indicator is 01.
        $data = (0b01 << 3) | $mask;
        $rem = $data << 10;
        for ($i = 14; $i >= 10; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x537 << ($i - 10));
            }
        }
        $format = (($data << 10) | $rem) ^ 0x5412;

        // Place around top-left finder pattern.
        $bits = [];
        for ($i = 0; $i < 15; $i++) {
            $bits[$i] = ($format >> $i) & 1;
        }

        // First copy (around top-left).
        $topLeftCoords = [
            [8, 0], [8, 1], [8, 2], [8, 3], [8, 4], [8, 5], [8, 7], [8, 8],
            [7, 8], [5, 8], [4, 8], [3, 8], [2, 8], [1, 8], [0, 8],
        ];
        for ($i = 0; $i < 15; $i++) {
            [$x, $y] = $topLeftCoords[$i];
            $matrix[$y][$x] = $bits[$i];
        }

        // Second copy (bottom-left and top-right).
        for ($i = 0; $i < 7; $i++) {
            $matrix[$size - 1 - $i][8] = $bits[$i];
        }
        for ($i = 7; $i < 15; $i++) {
            $matrix[8][$size - 15 + $i] = $bits[$i];
        }
    }

    /**
     * Compute and write the 18-bit version information for Version >= 7.
     *
     * @param array<int, array<int, int>> $matrix  Target matrix.
     * @param int                         $size    Matrix side length.
     * @param int                         $version QR version.
     *
     * @return void
     */
    private static function placeVersionInfo(array &$matrix, int $size, int $version): void
    {
        $rem = $version << 12;
        for ($i = 17; $i >= 12; $i--) {
            if (($rem >> $i) & 1) {
                $rem ^= (0x1F25 << ($i - 12));
            }
        }
        $info = ($version << 12) | $rem;

        for ($i = 0; $i < 18; $i++) {
            $bit = ($info >> $i) & 1;
            $a = $size - 11 + ($i % 3);
            $b = (int) ($i / 3);
            $matrix[$b][$a] = $bit;
            $matrix[$a][$b] = $bit;
        }
    }

    /**
     * Calculate total mask penalty score across the 4 ISO/IEC 18004 rules.
     *
     * @param array<int, array<int, int>> $matrix Candidate matrix.
     * @param int                         $size   Matrix side length.
     *
     * @return int
     */
    private static function calculatePenalty(array $matrix, int $size): int
    {
        $penalty = 0;

        // Rule 1: runs of 5+ identical modules in rows and columns.
        for ($y = 0; $y < $size; $y++) {
            $runColor = $matrix[$y][0];
            $runLen = 1;
            for ($x = 1; $x < $size; $x++) {
                if ($matrix[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += $runLen - 2;
                    }
                    $runColor = $matrix[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += $runLen - 2;
            }
        }

        for ($x = 0; $x < $size; $x++) {
            $runColor = $matrix[0][$x];
            $runLen = 1;
            for ($y = 1; $y < $size; $y++) {
                if ($matrix[$y][$x] === $runColor) {
                    $runLen++;
                } else {
                    if ($runLen >= 5) {
                        $penalty += $runLen - 2;
                    }
                    $runColor = $matrix[$y][$x];
                    $runLen = 1;
                }
            }
            if ($runLen >= 5) {
                $penalty += $runLen - 2;
            }
        }

        // Rule 2: 2x2 blocks of identical modules.
        for ($y = 0; $y < $size - 1; $y++) {
            for ($x = 0; $x < $size - 1; $x++) {
                $c = $matrix[$y][$x];
                if ($c === $matrix[$y][$x + 1] && $c === $matrix[$y + 1][$x] && $c === $matrix[$y + 1][$x + 1]) {
                    $penalty += 3;
                }
            }
        }

        // Rule 4: dark module balance.
        $dark = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($matrix[$y][$x] === 1) {
                    $dark++;
                }
            }
        }
        $total = $size * $size;
        $percent = (int) (($dark * 100) / $total);
        $penalty += (int) (abs($percent - 50) / 5) * 10;

        return $penalty;
    }
}
