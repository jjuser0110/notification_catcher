<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Minimal QR Code generator (ISO/IEC 18004): byte mode, error-correction level M,
 * versions 1–10 (up to 213 bytes) — plenty for FPS payment strings. Renders SVG.
 * Follows the well-known reference algorithm (Project Nayuki), no dependencies.
 */
class QrCode
{
    // Index = version; level M only.
    private const ECC_PER_BLOCK = [-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
    private const NUM_BLOCKS = [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];

    private int $version;
    private int $size;
    /** @var array<int, array<int, bool>> */
    private array $modules = [];
    /** @var array<int, array<int, bool>> */
    private array $isFunction = [];

    public static function svg(string $text, int $scale = 6, int $quiet = 4): string
    {
        $qr = new self($text);
        $dim = $qr->size + $quiet * 2;
        $path = '';
        for ($y = 0; $y < $qr->size; $y++) {
            for ($x = 0; $x < $qr->size; $x++) {
                if ($qr->modules[$y][$x]) {
                    $path .= 'M'.($x + $quiet).','.($y + $quiet).'h1v1h-1z';
                }
            }
        }
        $px = $dim * $scale;

        return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 '.$dim.' '.$dim.'" width="'.$px.'" height="'.$px.'"'
            .' shape-rendering="crispEdges"><rect width="100%" height="100%" fill="#fff"/>'
            .'<path d="'.$path.'" fill="#000"/></svg>';
    }

    private function __construct(string $text)
    {
        $data = array_values(unpack('C*', $text) ?: []);
        $len = count($data);

        // Smallest version that fits.
        $this->version = 0;
        for ($v = 1; $v <= 10; $v++) {
            $cap = $this->numDataCodewords($v) * 8;
            $need = 4 + ($v <= 9 ? 8 : 16) + $len * 8;
            if ($need <= $cap) {
                $this->version = $v;
                break;
            }
        }
        if (! $this->version) {
            throw new InvalidArgumentException('Text too long for QR (max 213 bytes).');
        }
        $this->size = $this->version * 4 + 17;

        // Bit stream: mode (byte), length, data, terminator, padding.
        $bits = [];
        $this->appendBits($bits, 0x4, 4);
        $this->appendBits($bits, $len, $this->version <= 9 ? 8 : 16);
        foreach ($data as $b) {
            $this->appendBits($bits, $b, 8);
        }
        $capBits = $this->numDataCodewords($this->version) * 8;
        $this->appendBits($bits, 0, min(4, $capBits - count($bits)));
        $this->appendBits($bits, 0, (8 - count($bits) % 8) % 8);
        for ($pad = 0xEC; count($bits) < $capBits; $pad ^= 0xEC ^ 0x11) {
            $this->appendBits($bits, $pad, 8);
        }
        $codewords = array_fill(0, intdiv(count($bits), 8), 0);
        foreach ($bits as $i => $bit) {
            $codewords[$i >> 3] |= $bit << (7 - ($i & 7));
        }

        $allCodewords = $this->addEccAndInterleave($codewords);

        $row = array_fill(0, $this->size, false);
        $this->modules = array_fill(0, $this->size, $row);
        $this->isFunction = array_fill(0, $this->size, $row);
        $this->drawFunctionPatterns();
        $this->drawCodewords($allCodewords);

        // Choose the mask with the lowest penalty.
        $best = 0;
        $minPenalty = PHP_INT_MAX;
        for ($m = 0; $m < 8; $m++) {
            $this->applyMask($m);
            $this->drawFormatBits($m);
            $p = $this->penalty();
            if ($p < $minPenalty) {
                $best = $m;
                $minPenalty = $p;
            }
            $this->applyMask($m); // undo (XOR)
        }
        $this->applyMask($best);
        $this->drawFormatBits($best);
    }

    // -- Encoding helpers ------------------------------------------------------

    private function appendBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    private function numRawDataModules(int $ver): int
    {
        $result = (16 * $ver + 128) * $ver + 64;
        if ($ver >= 2) {
            $numAlign = intdiv($ver, 7) + 2;
            $result -= (25 * $numAlign - 10) * $numAlign - 55;
            if ($ver >= 7) {
                $result -= 36;
            }
        }
        return $result;
    }

    private function numDataCodewords(int $ver): int
    {
        return intdiv($this->numRawDataModules($ver), 8) - self::ECC_PER_BLOCK[$ver] * self::NUM_BLOCKS[$ver];
    }

    private function addEccAndInterleave(array $data): array
    {
        $ver = $this->version;
        $numBlocks = self::NUM_BLOCKS[$ver];
        $eccLen = self::ECC_PER_BLOCK[$ver];
        $rawCodewords = intdiv($this->numRawDataModules($ver), 8);
        $numShort = $numBlocks - $rawCodewords % $numBlocks;
        $shortLen = intdiv($rawCodewords, $numBlocks);

        $divisor = $this->rsDivisor($eccLen);
        $blocks = [];
        for ($i = 0, $k = 0; $i < $numBlocks; $i++) {
            $datLen = $shortLen - $eccLen + ($i < $numShort ? 0 : 1);
            $dat = array_slice($data, $k, $datLen);
            $k += $datLen;
            $ecc = $this->rsRemainder($dat, $divisor);
            if ($i < $numShort) {
                $dat[] = 0; // placeholder so all blocks line up
            }
            $blocks[] = array_merge($dat, $ecc);
        }

        $result = [];
        $blockLen = count($blocks[0]);
        for ($i = 0; $i < $blockLen; $i++) {
            foreach ($blocks as $j => $block) {
                if ($i !== $shortLen - $eccLen || $j >= $numShort) {
                    $result[] = $block[$i];
                }
            }
        }
        return $result;
    }

    private function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = $this->gfMul($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = $this->gfMul($root, 0x02);
        }
        return $result;
    }

    private function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) {
                $result[$i] ^= $this->gfMul($coef, $factor);
            }
        }
        return $result;
    }

    private function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z & 0xFF;
    }

    // -- Drawing ---------------------------------------------------------------

    private function setFunction(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private function drawFunctionPatterns(): void
    {
        for ($i = 0; $i < $this->size; $i++) {
            $this->setFunction(6, $i, $i % 2 === 0);
            $this->setFunction($i, 6, $i % 2 === 0);
        }

        foreach ([[3, 3], [$this->size - 4, 3], [3, $this->size - 4]] as [$cx, $cy]) {
            for ($dy = -4; $dy <= 4; $dy++) {
                for ($dx = -4; $dx <= 4; $dx++) {
                    $dist = max(abs($dx), abs($dy));
                    $xx = $cx + $dx;
                    $yy = $cy + $dy;
                    if ($xx >= 0 && $xx < $this->size && $yy >= 0 && $yy < $this->size) {
                        $this->setFunction($xx, $yy, $dist !== 2 && $dist !== 4);
                    }
                }
            }
        }

        $pos = $this->alignmentPositions();
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0)) {
                    continue;
                }
                for ($dy = -2; $dy <= 2; $dy++) {
                    for ($dx = -2; $dx <= 2; $dx++) {
                        $this->setFunction($pos[$i] + $dx, $pos[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                    }
                }
            }
        }

        $this->drawFormatBits(0); // reserve; overwritten later
        $this->drawVersion();
    }

    private function alignmentPositions(): array
    {
        if ($this->version === 1) {
            return [];
        }
        $numAlign = intdiv($this->version, 7) + 2;
        $step = (int) (ceil(($this->version * 4 + 4) / ($numAlign * 2 - 2)) * 2);
        $result = [6];
        for ($p = $this->size - 7; count($result) < $numAlign; $p -= $step) {
            array_splice($result, 1, 0, [$p]);
        }
        return $result;
    }

    private function drawFormatBits(int $mask): void
    {
        $data = (0 << 3) | $mask; // ECL M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn (int $i) => (($bits >> $i) & 1) === 1;

        for ($i = 0; $i <= 5; $i++) {
            $this->setFunction(8, $i, $bit($i));
        }
        $this->setFunction(8, 7, $bit(6));
        $this->setFunction(8, 8, $bit(7));
        $this->setFunction(7, 8, $bit(8));
        for ($i = 9; $i < 15; $i++) {
            $this->setFunction(14 - $i, 8, $bit($i));
        }

        for ($i = 0; $i < 8; $i++) {
            $this->setFunction($this->size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->setFunction(8, $this->size - 15 + $i, $bit($i));
        }
        $this->setFunction(8, $this->size - 8, true); // dark module
    }

    private function drawVersion(): void
    {
        if ($this->version < 7) {
            return;
        }
        $rem = $this->version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $bits = ($this->version << 12) | $rem;
        for ($i = 0; $i < 18; $i++) {
            $dark = (($bits >> $i) & 1) === 1;
            $a = $this->size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $this->setFunction($a, $b, $dark);
            $this->setFunction($b, $a, $dark);
        }
    }

    private function drawCodewords(array $data): void
    {
        $i = 0;
        $total = count($data) * 8;
        for ($right = $this->size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $this->size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $this->size - 1 - $vert : $vert;
                    if (! $this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($data[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                        $i++;
                    }
                }
            }
        }
    }

    private function applyMask(int $mask): void
    {
        for ($y = 0; $y < $this->size; $y++) {
            for ($x = 0; $x < $this->size; $x++) {
                if ($this->isFunction[$y][$x]) {
                    continue;
                }
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => ($x * $y) % 2 + ($x * $y) % 3 === 0,
                    6 => (($x * $y) % 2 + ($x * $y) % 3) % 2 === 0,
                    7 => ((($x + $y) % 2) + ($x * $y) % 3) % 2 === 0,
                };
                if ($invert) {
                    $this->modules[$y][$x] = ! $this->modules[$y][$x];
                }
            }
        }
    }

    /** Standard penalty rules (runs, 2x2 blocks, finder-like patterns, balance). */
    private function penalty(): int
    {
        $s = $this->size;
        $m = $this->modules;
        $result = 0;

        // Rule 1: runs of 5+ same-colour modules in rows / columns.
        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $s; $a++) {
                $run = 1;
                for ($b = 1; $b < $s; $b++) {
                    $cur = $pass ? $m[$b][$a] : $m[$a][$b];
                    $prev = $pass ? $m[$b - 1][$a] : $m[$a][$b - 1];
                    if ($cur === $prev) {
                        $run++;
                        if ($run === 5) {
                            $result += 3;
                        } elseif ($run > 5) {
                            $result++;
                        }
                    } else {
                        $run = 1;
                    }
                }
            }
        }

        // Rule 2: 2x2 blocks.
        for ($y = 0; $y < $s - 1; $y++) {
            for ($x = 0; $x < $s - 1; $x++) {
                $c = $m[$y][$x];
                if ($c === $m[$y][$x + 1] && $c === $m[$y + 1][$x] && $c === $m[$y + 1][$x + 1]) {
                    $result += 3;
                }
            }
        }

        // Rule 3: 1:1:3:1:1 finder-like pattern with 4 light modules on one side.
        $patA = [1, 0, 1, 1, 1, 0, 1, 0, 0, 0, 0];
        $patB = [0, 0, 0, 0, 1, 0, 1, 1, 1, 0, 1];
        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $s; $a++) {
                for ($b = 0; $b <= $s - 11; $b++) {
                    $matchA = $matchB = true;
                    for ($k = 0; $k < 11; $k++) {
                        $v = ($pass ? $m[$b + $k][$a] : $m[$a][$b + $k]) ? 1 : 0;
                        $matchA = $matchA && $v === $patA[$k];
                        $matchB = $matchB && $v === $patB[$k];
                    }
                    if ($matchA) {
                        $result += 40;
                    }
                    if ($matchB) {
                        $result += 40;
                    }
                }
            }
        }

        // Rule 4: dark/light balance.
        $dark = 0;
        foreach ($m as $row) {
            foreach ($row as $c) {
                $dark += $c ? 1 : 0;
            }
        }
        $total = $s * $s;
        $k = (int) ceil(abs($dark * 20 - $total * 10) / $total) - 1;
        $result += max(0, $k) * 10;

        return $result;
    }
}
