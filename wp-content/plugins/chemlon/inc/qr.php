<?php
/**
 * QR codes for payments, made on the server without any outside service.
 *
 * - chemlon_paybysquare(): the text of a "PAY by square" payment (the Slovak banking standard that every
 *   Slovak bank app reads): tab-separated fields, CRC32, LZMA, base32hex.
 * - chemlon_qr_matrix() / chemlon_qr_svg(): a QR code as an SVG picture.
 *   The QR encoder follows Project Nayuki's QR Code generator (MIT License, https://www.nayuki.io/page/qr-code-generator-library).
 */
defined('ABSPATH') || exit;

/**
 * PAY by square 1.2.0 for one payment order. The amount stays empty, so the bank app asks for it.
 * Diacritics are removed from the texts as the standard asks.
 */
function chemlon_paybysquare(string $iban, string $beneficiary, string $note = '', float $amount = 0.0, string $vs = ''): string
{
    $clean = function (string $s, int $max): string {
        $s = function_exists('remove_accents') ? remove_accents($s) : $s;
        $s = trim(preg_replace('/\s+/u', ' ', str_replace("\t", ' ', $s)));
        return mb_substr($s, 0, $max);
    };
    $iban = strtoupper(preg_replace('/[\s-]+/', '', $iban));
    $fields = [
        '',                                   // invoice id
        '1',                                  // number of payments
        '1',                                  // payment order
        $amount > 0 ? rtrim(rtrim(number_format($amount, 2, '.', ''), '0'), '.') : '',
        'EUR',
        '',                                   // due date
        preg_replace('/\D/', '', $vs),        // variable symbol
        '',                                   // constant symbol
        '',                                   // specific symbol
        '',                                   // reference
        $clean($note, 140),
        '1',                                  // number of bank accounts
        $iban,
        '',                                   // BIC
        '0',                                  // not a standing order
        '0',                                  // not a direct debit
        $clean($beneficiary, 70),
        '',                                   // street
        '',                                   // city
    ];
    $payload = implode("\t", $fields);
    $checked = pack('V', crc32($payload)) . $payload;
    $bytes = chr(0x02) . chr(0x00)            // by square type 0, version 1.2.0; document type 0 (payment)
        . pack('v', strlen($checked))
        . chemlon_lzma_literals($checked);
    return chemlon_base32hex($bytes);
}

/**
 * Raw LZMA (lc=3, lp=0, pb=2) that stores every byte as a literal. It is a valid stream for any LZMA decoder;
 * the text of a payment is short, so real compression would save only a few modules of the QR code.
 */
function chemlon_lzma_literals(string $data): string
{
    $out = '';
    $low = 0;
    $range = 0xFFFFFFFF;
    $cache = 0;
    $cacheSize = 1;
    $isMatch = array_fill(0, 192, 1024);
    $literal = array_fill(0, 0x300 * 8, 1024);
    $shiftLow = function () use (&$low, &$cache, &$cacheSize, &$out): void {
        if ($low < 0xFF000000 || $low > 0xFFFFFFFF) {
            $carry = $low >> 32;
            $temp = $cache;
            do {
                $out .= chr(($temp + $carry) & 0xFF);
                $temp = 0xFF;
            } while (--$cacheSize !== 0);
            $cache = ($low >> 24) & 0xFF;
        }
        $cacheSize++;
        $low = ($low & 0x00FFFFFF) << 8;
    };
    $bit = function (array &$probs, int $i, int $b) use (&$low, &$range, $shiftLow): void {
        $bound = ($range >> 11) * $probs[$i];
        if ($b === 0) {
            $range = $bound;
            $probs[$i] += (2048 - $probs[$i]) >> 5;
        } else {
            $low += $bound;
            $range -= $bound;
            $probs[$i] -= $probs[$i] >> 5;
        }
        while ($range < 0x01000000) {
            $range = ($range << 8) & 0xFFFFFFFF;
            $shiftLow();
        }
    };
    $prev = 0;
    $n = strlen($data);
    for ($pos = 0; $pos < $n; $pos++) {
        $byte = ord($data[$pos]);
        $bit($isMatch, $pos & 3, 0);          // state stays 0: only literals follow each other
        $base = 0x300 * ($prev >> 5);
        $symbol = 1;
        for ($k = 7; $k >= 0; $k--) {
            $b = ($byte >> $k) & 1;
            $bit($literal, $base + $symbol, $b);
            $symbol = ($symbol << 1) | $b;
        }
        $prev = $byte;
    }
    for ($i = 0; $i < 5; $i++) {
        $shiftLow();
    }
    return $out;
}

function chemlon_base32hex(string $bytes): string
{
    $chars = '0123456789ABCDEFGHIJKLMNOPQRSTUV';
    $out = '';
    $buffer = 0;
    $bits = 0;
    $n = strlen($bytes);
    for ($i = 0; $i < $n; $i++) {
        $buffer = (($buffer << 8) | ord($bytes[$i])) & 0xFFFF;
        $bits += 8;
        while ($bits >= 5) {
            $bits -= 5;
            $out .= $chars[($buffer >> $bits) & 31];
        }
    }
    if ($bits > 0) {
        $out .= $chars[($buffer << (5 - $bits)) & 31];
    }
    return $out;
}

/* ---------- QR code ---------- */

/** Modules of a QR code: rows of true (dark) / false (light). Error correction level L, M, Q or H (raised when it costs no size). */
function chemlon_qr_matrix(string $text, string $level = 'M'): array
{
    static $ecc = [ // codewords per block, then number of blocks; index = version
        'L' => [[-1, 7, 10, 15, 20, 26, 18, 20, 24, 30, 18, 20, 24, 26, 30, 22, 24, 28, 30, 28, 28, 28, 28, 30, 30, 26, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
                [-1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 4, 4, 4, 4, 4, 6, 6, 6, 6, 7, 8, 8, 9, 9, 10, 12, 12, 12, 13, 14, 15, 16, 17, 18, 19, 19, 20, 21, 22, 24, 25]],
        'M' => [[-1, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26, 30, 22, 22, 24, 24, 28, 28, 26, 26, 26, 26, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28, 28],
                [-1, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5, 5, 8, 9, 9, 10, 10, 11, 13, 14, 16, 17, 17, 18, 20, 21, 23, 25, 26, 28, 29, 31, 33, 35, 37, 38, 40, 43, 45, 47, 49]],
        'Q' => [[-1, 13, 22, 18, 26, 18, 24, 18, 22, 20, 24, 28, 26, 24, 20, 30, 24, 28, 28, 26, 30, 28, 30, 30, 30, 30, 28, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
                [-1, 1, 1, 2, 2, 4, 4, 6, 6, 8, 8, 8, 10, 12, 16, 12, 17, 16, 18, 21, 20, 23, 23, 25, 27, 29, 34, 34, 35, 38, 40, 43, 45, 48, 51, 53, 56, 59, 62, 65, 68]],
        'H' => [[-1, 17, 28, 22, 16, 22, 28, 26, 26, 24, 28, 24, 28, 22, 24, 24, 30, 28, 28, 26, 28, 30, 24, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30, 30],
                [-1, 1, 1, 2, 4, 4, 4, 5, 6, 8, 8, 11, 11, 16, 16, 18, 16, 19, 21, 25, 25, 25, 34, 30, 32, 35, 37, 40, 42, 45, 48, 51, 54, 57, 60, 63, 66, 70, 74, 77, 81]],
    ];
    $formatBits = ['L' => 1, 'M' => 0, 'Q' => 3, 'H' => 2];
    $level = isset($ecc[$level]) ? $level : 'M';

    $rawModules = function (int $v): int {
        $r = (16 * $v + 128) * $v + 64;
        if ($v >= 2) {
            $na = intdiv($v, 7) + 2;
            $r -= (25 * $na - 10) * $na - 55;
            if ($v >= 7) {
                $r -= 36;
            }
        }
        return $r;
    };
    $dataCodewords = fn(int $v, string $l): int => intdiv($rawModules($v), 8) - $ecc[$l][0][$v] * $ecc[$l][1][$v];

    // One segment: alphanumeric when the text allows it (PAY by square always does), otherwise bytes.
    $alnum = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ $%*+-./:';
    $isAlnum = strspn($text, $alnum) === strlen($text);
    $segBits = [];
    $push = function (array &$bits, int $value, int $len): void {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    };
    if ($isAlnum) {
        $n = strlen($text);
        for ($i = 0; $i + 1 < $n; $i += 2) {
            $push($segBits, strpos($alnum, $text[$i]) * 45 + strpos($alnum, $text[$i + 1]), 11);
        }
        if ($n % 2) {
            $push($segBits, strpos($alnum, $text[$n - 1]), 6);
        }
        $mode = 0x2;
        $count = $n;
        $ccBits = fn(int $v): int => $v <= 9 ? 9 : ($v <= 26 ? 11 : 13);
    } else {
        $n = strlen($text);
        for ($i = 0; $i < $n; $i++) {
            $push($segBits, ord($text[$i]), 8);
        }
        $mode = 0x4;
        $count = $n;
        $ccBits = fn(int $v): int => $v <= 9 ? 8 : 16;
    }

    $version = 0;
    for ($v = 1; $v <= 40; $v++) {
        $used = 4 + $ccBits($v) + count($segBits);
        if ($count < (1 << $ccBits($v)) && $used <= $dataCodewords($v, $level) * 8) {
            $version = $v;
            break;
        }
    }
    if (!$version) {
        return [];
    }
    foreach (['M', 'Q', 'H'] as $better) {
        if (array_search($better, ['L', 'M', 'Q', 'H'], true) > array_search($level, ['L', 'M', 'Q', 'H'], true) && $used <= $dataCodewords($version, $better) * 8) {
            $level = $better;
        }
    }

    $bits = [];
    $push($bits, $mode, 4);
    $push($bits, $count, $ccBits($version));
    $bits = array_merge($bits, $segBits);
    $capacity = $dataCodewords($version, $level) * 8;
    $push($bits, 0, min(4, $capacity - count($bits)));
    $push($bits, 0, (8 - count($bits) % 8) % 8);
    for ($pad = 0xEC; count($bits) < $capacity; $pad ^= 0xEC ^ 0x11) {
        $push($bits, $pad, 8);
    }
    $data = array_fill(0, intdiv(count($bits), 8), 0);
    foreach ($bits as $i => $b) {
        $data[$i >> 3] |= $b << (7 - ($i & 7));
    }

    // Reed–Solomon error correction and interleaving.
    $mul = function (int $x, int $y): int {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }
        return $z;
    };
    $blockEcc = $ecc[$level][0][$version];
    $numBlocks = $ecc[$level][1][$version];
    $rawCodewords = intdiv($rawModules($version), 8);
    $numShort = $numBlocks - $rawCodewords % $numBlocks;
    $shortLen = intdiv($rawCodewords, $numBlocks);
    $divisor = array_fill(0, $blockEcc - 1, 0);
    $divisor[] = 1;
    $root = 1;
    for ($i = 0; $i < $blockEcc; $i++) {
        for ($j = 0; $j < $blockEcc; $j++) {
            $divisor[$j] = $mul($divisor[$j], $root);
            if ($j + 1 < $blockEcc) {
                $divisor[$j] ^= $divisor[$j + 1];
            }
        }
        $root = $mul($root, 0x02);
    }
    $blocks = [];
    $k = 0;
    for ($i = 0; $i < $numBlocks; $i++) {
        $len = $shortLen - $blockEcc + ($i < $numShort ? 0 : 1);
        $dat = array_slice($data, $k, $len);
        $k += $len;
        $rem = array_fill(0, $blockEcc, 0);
        foreach ($dat as $b) {
            $factor = $b ^ array_shift($rem);
            $rem[] = 0;
            foreach ($divisor as $c => $coef) {
                $rem[$c] ^= $mul($coef, $factor);
            }
        }
        if ($i < $numShort) {
            $dat[] = 0;
        }
        $blocks[] = array_merge($dat, $rem);
    }
    $all = [];
    $blockLen = count($blocks[0]);
    for ($i = 0; $i < $blockLen; $i++) {
        foreach ($blocks as $j => $blk) {
            if ($i !== $shortLen - $blockEcc || $j >= $numShort) {
                $all[] = $blk[$i];
            }
        }
    }

    // Function patterns.
    $size = $version * 4 + 17;
    $mod = array_fill(0, $size, array_fill(0, $size, false));
    $fn = $mod;
    $set = function (int $x, int $y, bool $dark) use (&$mod, &$fn): void {
        $mod[$y][$x] = $dark;
        $fn[$y][$x] = true;
    };
    for ($i = 0; $i < $size; $i++) {
        $set(6, $i, $i % 2 === 0);
        $set($i, 6, $i % 2 === 0);
    }
    foreach ([[3, 3], [$size - 4, 3], [3, $size - 4]] as [$cx, $cy]) {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $xx = $cx + $dx;
                $yy = $cy + $dy;
                if ($xx >= 0 && $xx < $size && $yy >= 0 && $yy < $size) {
                    $d = max(abs($dx), abs($dy));
                    $set($xx, $yy, $d !== 2 && $d !== 4);
                }
            }
        }
    }
    $align = [];
    if ($version > 1) {
        $na = intdiv($version, 7) + 2;
        $step = $version === 32 ? 26 : intdiv($version * 4 + $na * 2 + 1, $na * 2 - 2) * 2;
        for ($i = 0; $i < $na - 1; $i++) {
            $align[] = $size - 7 - $i * $step;
        }
        $align[] = 6;
        $align = array_reverse($align);
    }
    $na = count($align);
    for ($i = 0; $i < $na; $i++) {
        for ($j = 0; $j < $na; $j++) {
            if (($i === 0 && $j === 0) || ($i === 0 && $j === $na - 1) || ($i === $na - 1 && $j === 0)) {
                continue;
            }
            for ($dy = -2; $dy <= 2; $dy++) {
                for ($dx = -2; $dx <= 2; $dx++) {
                    $set($align[$i] + $dx, $align[$j] + $dy, max(abs($dx), abs($dy)) !== 1);
                }
            }
        }
    }
    $drawFormat = function (int $mask) use ($set, $size, $formatBits, &$level): void {
        $d = $formatBits[$level] << 3 | $mask;
        $rem = $d;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $b = ($d << 10 | $rem) ^ 0x5412;
        $g = fn(int $i): bool => (($b >> $i) & 1) !== 0;
        for ($i = 0; $i <= 5; $i++) {
            $set(8, $i, $g($i));
        }
        $set(8, 7, $g(6));
        $set(8, 8, $g(7));
        $set(7, 8, $g(8));
        for ($i = 9; $i < 15; $i++) {
            $set(14 - $i, 8, $g($i));
        }
        for ($i = 0; $i < 8; $i++) {
            $set($size - 1 - $i, 8, $g($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $set(8, $size - 15 + $i, $g($i));
        }
        $set(8, $size - 8, true);
    };
    $drawFormat(0);
    if ($version >= 7) {
        $rem = $version;
        for ($i = 0; $i < 12; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 11) * 0x1F25);
        }
        $b = $version << 12 | $rem;
        for ($i = 0; $i < 18; $i++) {
            $bit = (($b >> $i) & 1) !== 0;
            $a = $size - 11 + $i % 3;
            $c = intdiv($i, 3);
            $set($a, $c, $bit);
            $set($c, $a, $bit);
        }
    }

    // Data, zig-zag from the bottom right.
    $i = 0;
    $total = count($all) * 8;
    for ($right = $size - 1; $right >= 1; $right -= 2) {
        if ($right === 6) {
            $right = 5;
        }
        for ($vert = 0; $vert < $size; $vert++) {
            for ($j = 0; $j < 2; $j++) {
                $x = $right - $j;
                $upward = (($right + 1) & 2) === 0;
                $y = $upward ? $size - 1 - $vert : $vert;
                if (!$fn[$y][$x] && $i < $total) {
                    $mod[$y][$x] = (($all[$i >> 3] >> (7 - ($i & 7))) & 1) === 1;
                    $i++;
                }
            }
        }
    }

    $masks = [
        fn($x, $y) => ($x + $y) % 2,
        fn($x, $y) => $y % 2,
        fn($x, $y) => $x % 3,
        fn($x, $y) => ($x + $y) % 3,
        fn($x, $y) => (intdiv($x, 3) + intdiv($y, 2)) % 2,
        fn($x, $y) => $x * $y % 2 + $x * $y % 3,
        fn($x, $y) => ($x * $y % 2 + $x * $y % 3) % 2,
        fn($x, $y) => (($x + $y) % 2 + $x * $y % 3) % 2,
    ];
    $applyMask = function (int $m) use (&$mod, &$fn, $size, $masks): void {
        $f = $masks[$m];
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if (!$fn[$y][$x] && $f($x, $y) === 0) {
                    $mod[$y][$x] = !$mod[$y][$x];
                }
            }
        }
    };
    $penalty = function () use (&$mod, $size): int {
        $result = 0;
        $addHistory = function (int $len, array &$h) use ($size): void {
            if ($h[0] === 0) {
                $len += $size;
            }
            array_unshift($h, $len);
            array_pop($h);
        };
        $countPatterns = function (array $h): int {
            $n = $h[1];
            $core = $n > 0 && $h[2] === $n && $h[4] === $n && $h[5] === $n && $h[3] === $n * 3;
            return ($core && $h[0] >= $n * 4 && $h[6] >= $n ? 1 : 0) + ($core && $h[6] >= $n * 4 && $h[0] >= $n ? 1 : 0);
        };
        for ($pass = 0; $pass < 2; $pass++) {
            for ($a = 0; $a < $size; $a++) {
                $runColor = false;
                $run = 0;
                $h = [0, 0, 0, 0, 0, 0, 0];
                for ($b = 0; $b < $size; $b++) {
                    $cell = $pass === 0 ? $mod[$a][$b] : $mod[$b][$a];
                    if ($cell === $runColor) {
                        $run++;
                        if ($run === 5) {
                            $result += 3;
                        } elseif ($run > 5) {
                            $result++;
                        }
                    } else {
                        $addHistory($run, $h);
                        if (!$runColor) {
                            $result += $countPatterns($h) * 40;
                        }
                        $runColor = $cell;
                        $run = 1;
                    }
                }
                if ($runColor) {
                    $addHistory($run, $h);
                    $run = 0;
                }
                $addHistory($run + $size, $h);
                $result += $countPatterns($h) * 40;
            }
        }
        $dark = 0;
        for ($y = 0; $y < $size; $y++) {
            for ($x = 0; $x < $size; $x++) {
                if ($mod[$y][$x]) {
                    $dark++;
                }
                if ($y < $size - 1 && $x < $size - 1) {
                    $c = $mod[$y][$x];
                    if ($c === $mod[$y][$x + 1] && $c === $mod[$y + 1][$x] && $c === $mod[$y + 1][$x + 1]) {
                        $result += 3;
                    }
                }
            }
        }
        $total = $size * $size;
        $k = intdiv(abs($dark * 20 - $total * 10) + $total - 1, $total) - 1;
        return $result + $k * 10;
    };
    $best = 0;
    $min = PHP_INT_MAX;
    for ($m = 0; $m < 8; $m++) {
        $applyMask($m);
        $drawFormat($m);
        $p = $penalty();
        if ($p < $min) {
            $min = $p;
            $best = $m;
        }
        $applyMask($m);
    }
    $applyMask($best);
    $drawFormat($best);
    return $mod;
}

/** QR code as an inline SVG with a light quiet zone of 4 modules around it. */
function chemlon_qr_svg(string $text, string $class = '', string $label = ''): string
{
    $m = chemlon_qr_matrix($text, 'M');
    if (!$m) {
        return '';
    }
    $size = count($m);
    $d = '';
    foreach ($m as $y => $row) {
        foreach ($row as $x => $dark) {
            if ($dark) {
                $d .= 'M' . ($x + 4) . ' ' . ($y + 4) . 'h1v1h-1z';
            }
        }
    }
    $full = $size + 8;
    $a11y = $label !== '' ? ' role="img" aria-label="' . esc_attr($label) . '"' : ' aria-hidden="true"';
    return '<svg class="qr ' . esc_attr($class) . '" viewBox="0 0 ' . $full . ' ' . $full . '" shape-rendering="crispEdges"' . $a11y . ' focusable="false">'
        . '<rect width="' . $full . '" height="' . $full . '" fill="#FFFFFF"/><path fill="#1A1D2E" d="' . $d . '"/></svg>';
}
