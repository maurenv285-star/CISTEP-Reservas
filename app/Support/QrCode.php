<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Generador de códigos QR en PHP puro (modo bytes, corrección de errores M, versiones 1–10).
 * No usa librerías externas ni Internet: sirve para el entorno local de Laragon.
 * Basado en el algoritmo estándar ISO/IEC 18004 (Reed-Solomon sobre GF(256), 8 máscaras).
 */
class QrCode
{
    /** Bytes de corrección de errores por bloque y bloques (nivel M), índice = versión. */
    private const ECC_PER_BLOCK = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
    private const NUM_BLOCKS = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];

    private int $size;
    private array $modules = [];
    private array $isFunction = [];

    private function __construct(private int $version, array $data)
    {
        $this->size = $this->version * 4 + 17;
        $this->modules = array_fill(0, $this->size, array_fill(0, $this->size, false));
        $this->isFunction = array_fill(0, $this->size, array_fill(0, $this->size, false));

        $this->drawFunctionPatterns();
        $codewords = $this->addEccAndInterleave($data);
        $this->drawCodewords($codewords);

        // Elige la máscara con menor penalización.
        $best = 0;
        $bestPenalty = PHP_INT_MAX;
        for ($mask = 0; $mask < 8; $mask++) {
            $this->applyMask($mask);
            $this->drawFormatBits($mask);
            $penalty = $this->penalty();
            if ($penalty < $bestPenalty) {
                $bestPenalty = $penalty;
                $best = $mask;
            }
            $this->applyMask($mask); // XOR otra vez: deshace
        }
        $this->applyMask($best);
        $this->drawFormatBits($best);
    }

    /** Devuelve la matriz de módulos (true = oscuro). */
    public static function matrix(string $text): array
    {
        $bytes = array_values(unpack('C*', $text) ?: []);

        for ($version = 1; $version <= 10; $version++) {
            $capacity = self::dataCodewords($version);
            $countBits = $version <= 9 ? 8 : 16;
            $needBits = 4 + $countBits + count($bytes) * 8;

            if ($needBits <= $capacity * 8) {
                $bits = [];
                self::appendBits($bits, 0b0100, 4);
                self::appendBits($bits, count($bytes), $countBits);
                foreach ($bytes as $b) {
                    self::appendBits($bits, $b, 8);
                }
                self::appendBits($bits, 0, min(4, $capacity * 8 - count($bits)));
                self::appendBits($bits, 0, (8 - count($bits) % 8) % 8);
                for ($pad = 0xEC; count($bits) < $capacity * 8; $pad ^= 0xEC ^ 0x11) {
                    self::appendBits($bits, $pad, 8);
                }

                $data = array_fill(0, intdiv(count($bits), 8), 0);
                foreach ($bits as $i => $bit) {
                    $data[$i >> 3] |= $bit << (7 - ($i & 7));
                }

                return (new self($version, $data))->modules;
            }
        }

        throw new InvalidArgumentException('El texto es demasiado largo para el QR (máx. ~210 caracteres).');
    }

    /** SVG listo para incrustar o descargar. */
    public static function svg(string $text, int $border = 4, string $dark = '#1B3A57', string $light = '#ffffff'): string
    {
        $m = self::matrix($text);
        $n = count($m);
        $total = $n + $border * 2;

        $path = '';
        for ($y = 0; $y < $n; $y++) {
            for ($x = 0; $x < $n; $x++) {
                if ($m[$y][$x]) {
                    $path .= 'M' . ($x + $border) . ',' . ($y + $border) . 'h1v1h-1z';
                }
            }
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $total . '" shape-rendering="crispEdges" width="' . ($total * 8) . '" height="' . ($total * 8) . '">'
            . '<rect width="100%" height="100%" fill="' . $light . '"/>'
            . '<path d="' . $path . '" fill="' . $dark . '"/></svg>';
    }

    // ------------------------------------------------------------------ capacidad

    private static function rawModules(int $v): int
    {
        $result = (16 * $v + 128) * $v + 64;
        if ($v >= 2) {
            $align = intdiv($v, 7) + 2;
            $result -= (25 * $align - 10) * $align - 55;
            if ($v >= 7) {
                $result -= 36;
            }
        }

        return $result;
    }

    private static function dataCodewords(int $v): int
    {
        return intdiv(self::rawModules($v), 8) - self::ECC_PER_BLOCK[$v] * self::NUM_BLOCKS[$v];
    }

    private static function appendBits(array &$bits, int $value, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($value >> $i) & 1;
        }
    }

    // ------------------------------------------------------------------ Reed-Solomon

    private static function gfMul(int $x, int $y): int
    {
        $z = 0;
        for ($i = 7; $i >= 0; $i--) {
            $z = ($z << 1) ^ (($z >> 7) * 0x11D);
            $z ^= (($y >> $i) & 1) * $x;
        }

        return $z & 0xFF;
    }

    private static function rsDivisor(int $degree): array
    {
        $result = array_fill(0, $degree, 0);
        $result[$degree - 1] = 1;
        $root = 1;
        for ($i = 0; $i < $degree; $i++) {
            for ($j = 0; $j < $degree; $j++) {
                $result[$j] = self::gfMul($result[$j], $root);
                if ($j + 1 < $degree) {
                    $result[$j] ^= $result[$j + 1];
                }
            }
            $root = self::gfMul($root, 0x02);
        }

        return $result;
    }

    private static function rsRemainder(array $data, array $divisor): array
    {
        $result = array_fill(0, count($divisor), 0);
        foreach ($data as $b) {
            $factor = $b ^ array_shift($result);
            $result[] = 0;
            foreach ($divisor as $i => $coef) {
                $result[$i] ^= self::gfMul($coef, $factor);
            }
        }

        return $result;
    }

    private function addEccAndInterleave(array $data): array
    {
        $v = $this->version;
        $numBlocks = self::NUM_BLOCKS[$v];
        $blockEcc = self::ECC_PER_BLOCK[$v];
        $rawCodewords = intdiv(self::rawModules($v), 8);
        $numShort = $numBlocks - $rawCodewords % $numBlocks;
        $shortLen = intdiv($rawCodewords, $numBlocks);

        $divisor = self::rsDivisor($blockEcc);
        $blocks = [];
        for ($i = 0, $k = 0; $i < $numBlocks; $i++) {
            $len = $shortLen - $blockEcc + ($i < $numShort ? 0 : 1);
            $dat = array_slice($data, $k, $len);
            $k += $len;
            $ecc = self::rsRemainder($dat, $divisor);
            if ($i < $numShort) {
                $dat[] = 0; // hueco para alinear con los bloques largos
            }
            $blocks[] = array_merge($dat, $ecc);
        }

        $result = [];
        for ($i = 0; $i < count($blocks[0]); $i++) {
            foreach ($blocks as $j => $block) {
                if ($i !== $shortLen - $blockEcc || $j >= $numShort) {
                    $result[] = $block[$i];
                }
            }
        }

        return $result;
    }

    // ------------------------------------------------------------------ dibujo

    private function setFunction(int $x, int $y, bool $dark): void
    {
        $this->modules[$y][$x] = $dark;
        $this->isFunction[$y][$x] = true;
    }

    private function drawFunctionPatterns(): void
    {
        $size = $this->size;

        for ($i = 0; $i < $size; $i++) {
            $this->setFunction(6, $i, $i % 2 === 0);
            $this->setFunction($i, 6, $i % 2 === 0);
        }

        $this->drawFinder(3, 3);
        $this->drawFinder($size - 4, 3);
        $this->drawFinder(3, $size - 4);

        $pos = $this->alignmentPositions();
        $n = count($pos);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                if (! (($i === 0 && $j === 0) || ($i === 0 && $j === $n - 1) || ($i === $n - 1 && $j === 0))) {
                    $this->drawAlignment($pos[$i], $pos[$j]);
                }
            }
        }

        $this->drawFormatBits(0); // reserva el espacio; se redibuja con la máscara real
        $this->drawVersion();
    }

    private function drawFinder(int $cx, int $cy): void
    {
        for ($dy = -4; $dy <= 4; $dy++) {
            for ($dx = -4; $dx <= 4; $dx++) {
                $dist = max(abs($dx), abs($dy));
                $x = $cx + $dx;
                $y = $cy + $dy;
                if ($x >= 0 && $x < $this->size && $y >= 0 && $y < $this->size) {
                    $this->setFunction($x, $y, $dist !== 2 && $dist !== 4);
                }
            }
        }
    }

    private function drawAlignment(int $cx, int $cy): void
    {
        for ($dy = -2; $dy <= 2; $dy++) {
            for ($dx = -2; $dx <= 2; $dx++) {
                $this->setFunction($cx + $dx, $cy + $dy, max(abs($dx), abs($dy)) !== 1);
            }
        }
    }

    private function alignmentPositions(): array
    {
        if ($this->version === 1) {
            return [];
        }
        $num = intdiv($this->version, 7) + 2;
        $step = (int) (intdiv($this->version * 8 + $num * 3 + 5, $num * 4 - 4) * 2);
        $result = [6];
        for ($pos = $this->size - 7; count($result) < $num; $pos -= $step) {
            array_splice($result, 1, 0, [$pos]);
        }

        return $result;
    }

    private function drawFormatBits(int $mask): void
    {
        $data = (0 << 3) | $mask; // nivel M = 00
        $rem = $data;
        for ($i = 0; $i < 10; $i++) {
            $rem = ($rem << 1) ^ (($rem >> 9) * 0x537);
        }
        $bits = (($data << 10) | $rem) ^ 0x5412;
        $bit = fn (int $i): bool => (($bits >> $i) & 1) !== 0;
        $size = $this->size;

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
            $this->setFunction($size - 1 - $i, 8, $bit($i));
        }
        for ($i = 8; $i < 15; $i++) {
            $this->setFunction(8, $size - 15 + $i, $bit($i));
        }
        $this->setFunction(8, $size - 8, true); // módulo oscuro fijo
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
            $dark = (($bits >> $i) & 1) !== 0;
            $a = $this->size - 11 + $i % 3;
            $b = intdiv($i, 3);
            $this->setFunction($a, $b, $dark);
            $this->setFunction($b, $a, $dark);
        }
    }

    private function drawCodewords(array $data): void
    {
        $size = $this->size;
        $i = 0;
        $total = count($data) * 8;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($vert = 0; $vert < $size; $vert++) {
                for ($j = 0; $j < 2; $j++) {
                    $x = $right - $j;
                    $upward = (($right + 1) & 2) === 0;
                    $y = $upward ? $size - 1 - $vert : $vert;
                    if (! $this->isFunction[$y][$x] && $i < $total) {
                        $this->modules[$y][$x] = (($data[$i >> 3] >> (7 - ($i & 7))) & 1) !== 0;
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
                $invert = match ($mask) {
                    0 => ($x + $y) % 2 === 0,
                    1 => $y % 2 === 0,
                    2 => $x % 3 === 0,
                    3 => ($x + $y) % 3 === 0,
                    4 => (intdiv($x, 3) + intdiv($y, 2)) % 2 === 0,
                    5 => $x * $y % 2 + $x * $y % 3 === 0,
                    6 => ($x * $y % 2 + $x * $y % 3) % 2 === 0,
                    default => (($x + $y) % 2 + $x * $y % 3) % 2 === 0,
                };
                if (! $this->isFunction[$y][$x] && $invert) {
                    $this->modules[$y][$x] = ! $this->modules[$y][$x];
                }
            }
        }
    }

    // ------------------------------------------------------------------ penalización

    private function penalty(): int
    {
        $n = $this->size;
        $m = $this->modules;
        $score = 0;

        // N1: tiras de 5 o más módulos iguales; N3: patrón tipo buscador (filas y columnas).
        foreach ([false, true] as $transpose) {
            for ($a = 0; $a < $n; $a++) {
                $line = [];
                for ($b = 0; $b < $n; $b++) {
                    $line[] = $transpose ? $m[$b][$a] : $m[$a][$b];
                }
                $run = 1;
                for ($b = 1; $b < $n; $b++) {
                    if ($line[$b] === $line[$b - 1]) {
                        $run++;
                        if ($run === 5) {
                            $score += 3;
                        } elseif ($run > 5) {
                            $score++;
                        }
                    } else {
                        $run = 1;
                    }
                }
                $str = implode('', array_map(fn ($v) => $v ? '1' : '0', $line));
                $score += 40 * (substr_count($str, '00001011101') + substr_count($str, '10111010000'));
            }
        }

        // N2: bloques de 2×2 del mismo color.
        for ($y = 0; $y < $n - 1; $y++) {
            for ($x = 0; $x < $n - 1; $x++) {
                if ($m[$y][$x] === $m[$y][$x + 1] && $m[$y][$x] === $m[$y + 1][$x] && $m[$y][$x] === $m[$y + 1][$x + 1]) {
                    $score += 3;
                }
            }
        }

        // N4: equilibrio entre módulos claros y oscuros.
        $dark = 0;
        foreach ($m as $row) {
            $dark += count(array_filter($row));
        }
        $total = $n * $n;
        $k = (int) ceil(abs($dark * 20 - $total * 10) / $total) - 1;

        return $score + max(0, $k) * 10;
    }
}
