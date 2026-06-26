<?php
declare(strict_types=1);

/**
 * CPU-heavy Demo: Mandelbrot-Berechnung
 * ------------------------------------------------------------------
 * Reine Rechenarbeit: viele Loops, Float-Mathe, kein IO.
 * Genau die Art Code, bei der JIT theoretisch etwas reissen kann,
 * weil die VM-Overhead-Schleifen in Maschinencode uebersetzt werden.
 *
 * Messung passiert direkt im Script via microtime(true),
 * damit man auch ohne `time` eine Zahl sieht.
 */

function mandelbrot(float $cRe, float $cIm, int $maxIter): int
{
    $zRe = 0.0;
    $zIm = 0.0;
    for ($i = 0; $i < $maxIter; $i++) {
        $zRe2 = $zRe * $zRe;
        $zIm2 = $zIm * $zIm;
        if ($zRe2 + $zIm2 > 4.0) {
            return $i;
        }
        $zIm = 2.0 * $zRe * $zIm + $cIm;
        $zRe = $zRe2 - $zIm2 + $cRe;
    }
    return $maxIter;
}

$width   = 600;   // Aufloesung X
$height  = 400;   // Aufloesung Y
$maxIter = 2000;  // Iterationen pro Pixel -> dreht an der CPU-Last
                  // Tipp: hochdrehen, falls es bei dir zu schnell durchlaeuft

$start = microtime(true);

$checksum = 0;
for ($y = 0; $y < $height; $y++) {
    // Imaginaerteil von -1.25 .. +1.25
    $cIm = ($y / $height) * 2.5 - 1.25;
    for ($x = 0; $x < $width; $x++) {
        // Realteil von -2.0 .. +1.0
        $cRe = ($x / $width) * 3.0 - 2.0;
        $checksum += mandelbrot($cRe, $cIm, $maxIter);
    }
}

$duration = microtime(true) - $start;

printf("Mandelbrot %dx%d, maxIter=%d%s", $width, $height, $maxIter, PHP_EOL);
printf("Checksum:  %d%s", $checksum, PHP_EOL);
printf("Laufzeit:  %.3f s%s", $duration, PHP_EOL);
