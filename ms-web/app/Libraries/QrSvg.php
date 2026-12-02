<?php

namespace App\Libraries;

/**
 * Generador autónomo de códigos QR en formato SVG (ISO/IEC 18004).
 * Soporta modo Byte, corrección de errores Nivel L y Versiones 1 a 5 (hasta 106 bytes).
 */
class QrSvg
{
    /** @var array<int, array{size:int, data:int, ec:int, align:?int}> */
    private const VERSIONES = [
        1 => ['size' => 21, 'data' => 19,  'ec' => 7,  'align' => null],
        2 => ['size' => 25, 'data' => 34,  'ec' => 10, 'align' => 18],
        3 => ['size' => 29, 'data' => 55,  'ec' => 15, 'align' => 22],
        4 => ['size' => 33, 'data' => 80,  'ec' => 20, 'align' => 26],
        5 => ['size' => 37, 'data' => 108, 'ec' => 26, 'align' => 30],
    ];

    /** Bits de formato precalculados para Nivel L (01) y máscaras 0..7. */
    private const FORMATOS_L = [0x77C4, 0x72F3, 0x7DAA, 0x789D, 0x662F, 0x6318, 0x6C41, 0x6976];

    /**
     * Genera un código QR SVG autocontenido para el texto indicado.
     */
    public static function generar(string $texto, int $tamanoPx = 128): string
    {
        $bytes = array_values(unpack('C*', substr($texto, 0, 106)) ?: []);
        $len   = count($bytes);

        $ver = 5;
        foreach (self::VERSIONES as $v => $cfg) {
            if ($len <= $cfg['data'] - 2) {
                $ver = $v;
                break;
            }
        }
        $cfg    = self::VERSIONES[$ver];
        $size   = $cfg['size'];
        $datos  = self::codificarDatos($bytes, $cfg['data']);
        $ec     = self::reedSolomon($datos, $cfg['ec']);
        $stream = self::aBits(array_merge($datos, $ec));

        [$matriz, $fija] = self::crearMatrizBase($size, $cfg['align']);
        self::colocarBits($matriz, $fija, $size, $stream);

        $mejorMascara = 0;
        $mejorMatriz  = [];
        $mejorPuntaje = PHP_INT_MAX;

        for ($m = 0; $m < 8; $m++) {
            $cand = self::aplicarMascara($matriz, $fija, $size, $m);
            self::escribirFormato($cand, $size, self::FORMATOS_L[$m]);
            $p = self::penalizacion($cand, $size);
            if ($p < $mejorPuntaje) {
                $mejorPuntaje = $p;
                $mejorMascara = $m;
                $mejorMatriz  = $cand;
            }
        }

        $quiet = 4;
        $total = $size + $quiet * 2;
        $paths = [];
        for ($r = 0; $r < $size; $r++) {
            $c = 0;
            while ($c < $size) {
                if (! $mejorMatriz[$r][$c]) {
                    $c++;
                    continue;
                }
                $inicio = $c;
                while ($c < $size && $mejorMatriz[$r][$c]) {
                    $c++;
                }
                $x       = $inicio + $quiet;
                $y       = $r + $quiet;
                $w       = $c - $inicio;
                $paths[] = "M{$x},{$y}h{$w}v1h-{$w}z";
            }
        }

        $d = implode('', $paths);

        return '<svg data-qr="perubus" data-ver="' . $ver . '" data-mask="' . $mejorMascara . '" '
            . 'width="' . $tamanoPx . '" height="' . $tamanoPx . '" '
            . 'viewBox="0 0 ' . $total . ' ' . $total . '" '
            . 'shape-rendering="crispEdges" role="img" aria-label="Código QR del boleto">'
            . '<rect width="' . $total . '" height="' . $total . '" fill="#ffffff"/>'
            . '<path d="' . $d . '" fill="#0b192c"/>'
            . '</svg>';
    }

    /** @return list<int> */
    private static function codificarDatos(array $bytes, int $capacidad): array
    {
        $bits = [];
        self::pushBits($bits, 0b0100, 4);           // Modo Byte
        self::pushBits($bits, count($bytes), 8);    // Longitud en bytes
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }

        $maxBits = $capacidad * 8;
        $term    = min(4, $maxBits - count($bits));
        self::pushBits($bits, 0, $term);

        while (count($bits) % 8 !== 0) {
            $bits[] = 0;
        }

        $out = [];
        for ($i = 0, $n = count($bits); $i < $n; $i += 8) {
            $val = 0;
            for ($j = 0; $j < 8; $j++) {
                $val = ($val << 1) | $bits[$i + $j];
            }
            $out[] = $val;
        }

        $pad = [0xEC, 0x11];
        $idx = 0;
        while (count($out) < $capacidad) {
            $out[] = $pad[$idx % 2];
            $idx++;
        }

        return $out;
    }

    private static function pushBits(array &$bits, int $val, int $len): void
    {
        for ($i = $len - 1; $i >= 0; $i--) {
            $bits[] = ($val >> $i) & 1;
        }
    }

    /** @return list<int> */
    private static function aBits(array $bytes): array
    {
        $bits = [];
        foreach ($bytes as $b) {
            self::pushBits($bits, $b, 8);
        }

        return $bits;
    }

    /** @return list<int> */
    private static function reedSolomon(array $datos, int $ecCount): array
    {
        // Tablas GF(256) con polinomio primitivo 0x11D
        $exp = array_fill(0, 512, 0);
        $log = array_fill(0, 256, 0);
        $x   = 1;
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

        $mul = static fn (int $a, int $b): int => ($a === 0 || $b === 0) ? 0 : $exp[$log[$a] + $log[$b]];

        // Polinomio generador g(x) = prod(x - alpha^i)
        $gen = [1];
        for ($i = 0; $i < $ecCount; $i++) {
            $next = array_fill(0, count($gen) + 1, 0);
            $coef = $exp[$i];
            foreach ($gen as $j => $g) {
                $next[$j]     ^= $g;
                $next[$j + 1] ^= $mul($g, $coef);
            }
            $gen = $next;
        }

        $rem = array_merge($datos, array_fill(0, $ecCount, 0));
        $n   = count($datos);
        for ($i = 0; $i < $n; $i++) {
            $factor = $rem[$i];
            if ($factor === 0) {
                continue;
            }
            for ($j = 0; $j <= $ecCount; $j++) {
                $rem[$i + $j] ^= $mul($gen[$j], $factor);
            }
        }

        return array_slice($rem, $n);
    }

    /** @return array{0: array<int, array<int, bool>>, 1: array<int, array<int, bool>>} */
    private static function crearMatrizBase(int $size, ?int $align): array
    {
        $m    = array_fill(0, $size, array_fill(0, $size, false));
        $fija = array_fill(0, $size, array_fill(0, $size, false));

        // 3 patrones buscadores + separadores
        self::colocarFinder($m, $fija, $size, 0, 0);
        self::colocarFinder($m, $fija, $size, 0, $size - 7);
        self::colocarFinder($m, $fija, $size, $size - 7, 0);

        // Patrón de alineación (5x5) en Versiones 2..5
        if ($align !== null) {
            for ($dr = -2; $dr <= 2; $dr++) {
                for ($dc = -2; $dc <= 2; $dc++) {
                    $val = max(abs($dr), abs($dc)) !== 1;
                    $m[$align + $dr][$align + $dc]    = $val;
                    $fija[$align + $dr][$align + $dc] = true;
                }
            }
        }

        // Patrones de temporización
        for ($i = 8; $i <= $size - 9; $i++) {
            $bit              = ($i % 2) === 0;
            $m[6][$i]         = $bit;
            $fija[6][$i]      = true;
            $m[$i][6]         = $bit;
            $fija[$i][6]      = true;
        }

        // Módulo oscuro fijo
        $m[$size - 8][8]    = true;
        $fija[$size - 8][8] = true;

        // Reservar celdas de información de formato
        for ($i = 0; $i < 9; $i++) {
            $fija[8][$i] = true;
            $fija[$i][8] = true;
        }
        for ($i = 0; $i < 8; $i++) {
            $fija[8][$size - 1 - $i] = true;
        }
        for ($i = 0; $i < 7; $i++) {
            $fija[$size - 1 - $i][8] = true;
        }

        return [$m, $fija];
    }

    private static function colocarFinder(array &$m, array &$fija, int $size, int $r0, int $c0): void
    {
        for ($r = -1; $r <= 7; $r++) {
            for ($c = -1; $c <= 7; $c++) {
                $rr = $r0 + $r;
                $cc = $c0 + $c;
                if ($rr < 0 || $rr >= $size || $cc < 0 || $cc >= $size) {
                    continue;
                }
                $dentro          = ($r >= 0 && $r <= 6 && $c >= 0 && $c <= 6);
                $oscuro          = $dentro && (max(abs($r - 3), abs($c - 3)) !== 2);
                $m[$rr][$cc]     = $oscuro;
                $fija[$rr][$cc]  = true;
            }
        }
    }

    private static function colocarBits(array &$m, array $fija, int $size, array $bits): void
    {
        $idx   = 0;
        $total = count($bits);
        $subir = true;

        for ($right = $size - 1; $right >= 1; $right -= 2) {
            if ($right === 6) {
                $right = 5;
            }
            for ($step = 0; $step < $size; $step++) {
                $r = $subir ? ($size - 1 - $step) : $step;
                for ($dx = 0; $dx < 2; $dx++) {
                    $c = $right - $dx;
                    if ($fija[$r][$c]) {
                        continue;
                    }
                    $m[$r][$c] = ($idx < $total) && ($bits[$idx] === 1);
                    $idx++;
                }
            }
            $subir = ! $subir;
        }
    }

    /** @return array<int, array<int, bool>> */
    private static function aplicarMascara(array $m, array $fija, int $size, int $mascara): array
    {
        $out = $m;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($fija[$r][$c]) {
                    continue;
                }
                $inv = match ($mascara) {
                    0 => (($r + $c) % 2) === 0,
                    1 => ($r % 2) === 0,
                    2 => ($c % 3) === 0,
                    3 => (($r + $c) % 3) === 0,
                    4 => ((intdiv($r, 2) + intdiv($c, 3)) % 2) === 0,
                    5 => ((($r * $c) % 2) + (($r * $c) % 3)) === 0,
                    6 => (((($r * $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                    default => (((($r + $c) % 2) + (($r * $c) % 3)) % 2) === 0,
                };
                if ($inv) {
                    $out[$r][$c] = ! $out[$r][$c];
                }
            }
        }

        return $out;
    }

    private static function escribirFormato(array &$m, int $size, int $formato): void
    {
        $bit = static fn (int $pos): bool => (($formato >> $pos) & 1) === 1;

        // Copia 1 alrededor del buscador superior izquierdo
        for ($i = 0; $i <= 5; $i++) {
            $m[8][$i] = $bit(14 - $i);
        }
        $m[8][7] = $bit(8);
        $m[8][8] = $bit(7);
        $m[7][8] = $bit(6);
        for ($i = 0; $i <= 5; $i++) {
            $m[5 - $i][8] = $bit(5 - $i);
        }

        // Copia 2 dividida entre inferior izquierdo y superior derecho
        for ($i = 0; $i < 7; $i++) {
            $m[$size - 1 - $i][8] = $bit(14 - $i);
        }
        for ($i = 0; $i < 8; $i++) {
            $m[8][$size - 8 + $i] = $bit(7 - $i);
        }
    }

    private static function penalizacion(array $m, int $size): int
    {
        $puntos = 0;

        // Regla N1: secuencias horizontales y verticales >= 5 del mismo color
        for ($r = 0; $r < $size; $r++) {
            $runH = 1;
            $runV = 1;
            for ($c = 1; $c < $size; $c++) {
                if ($m[$r][$c] === $m[$r][$c - 1]) {
                    $runH++;
                } else {
                    if ($runH >= 5) {
                        $puntos += $runH - 2;
                    }
                    $runH = 1;
                }
                if ($m[$c][$r] === $m[$c - 1][$r]) {
                    $runV++;
                } else {
                    if ($runV >= 5) {
                        $puntos += $runV - 2;
                    }
                    $runV = 1;
                }
            }
            if ($runH >= 5) {
                $puntos += $runH - 2;
            }
            if ($runV >= 5) {
                $puntos += $runV - 2;
            }
        }

        // Regla N2: bloques 2x2 del mismo color
        for ($r = 0; $r < $size - 1; $r++) {
            for ($c = 0; $c < $size - 1; $c++) {
                $v = $m[$r][$c];
                if ($m[$r][$c + 1] === $v && $m[$r + 1][$c] === $v && $m[$r + 1][$c + 1] === $v) {
                    $puntos += 3;
                }
            }
        }

        // Regla N3: patrones 1:1:3:1:1 parecidos a buscadores
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c <= $size - 11; $c++) {
                if (
                    self::matchFinderLike($m[$r][$c], $m[$r][$c + 1], $m[$r][$c + 2], $m[$r][$c + 3], $m[$r][$c + 4], $m[$r][$c + 5], $m[$r][$c + 6], $m[$r][$c + 7], $m[$r][$c + 8], $m[$r][$c + 9], $m[$r][$c + 10])
                ) {
                    $puntos += 40;
                }
                if (
                    self::matchFinderLike($m[$c][$r], $m[$c + 1][$r], $m[$c + 2][$r], $m[$c + 3][$r], $m[$c + 4][$r], $m[$c + 5][$r], $m[$c + 6][$r], $m[$c + 7][$r], $m[$c + 8][$r], $m[$c + 9][$r], $m[$c + 10][$r])
                ) {
                    $puntos += 40;
                }
            }
        }

        // Regla N4: balance de módulos oscuros respecto al 50%
        $oscuros = 0;
        for ($r = 0; $r < $size; $r++) {
            for ($c = 0; $c < $size; $c++) {
                if ($m[$r][$c]) {
                    $oscuros++;
                }
            }
        }
        $pct     = ($oscuros * 100) / ($size * $size);
        $puntos += (int) (abs($pct - 50) / 5) * 10;

        return $puntos;
    }

    private static function matchFinderLike(
        bool $a, bool $b, bool $c, bool $d, bool $e, bool $f, bool $g, bool $h, bool $i, bool $j, bool $k
    ): bool {
        $p1 = $a && ! $b && $c && $d && $e && ! $f && $g && ! $h && ! $i && ! $j && ! $k;
        $p2 = ! $a && ! $b && ! $c && ! $d && $e && ! $f && $g && $h && $i && ! $j && $k;

        return $p1 || $p2;
    }
}
