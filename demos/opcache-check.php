<?php
declare(strict_types=1);

/**
 * Opcache-/JIT-Status Checker
 * ------------------------------------------------------------------
 * Zeigt im Klartext, ob Opcache und JIT gerade aktiv sind.
 * Nuetzlich, um live zu beweisen: "Ja, JIT laeuft jetzt wirklich an."
 *
 * Tipp: Mit verschiedenen -d Flags starten und Unterschied beobachten.
 */

function yesNo(bool $b): string
{
    return $b ? 'JA' : 'nein';
}

echo str_repeat('=', 50) . PHP_EOL;
echo ' PHP / Opcache / JIT Status' . PHP_EOL;
echo str_repeat('=', 50) . PHP_EOL;

printf("PHP-Version:            %s%s", PHP_VERSION, PHP_EOL);
printf("SAPI:                   %s%s", PHP_SAPI, PHP_EOL);

$opcacheLoaded = extension_loaded('Zend OPcache');
printf("Opcache-Extension:      %s%s", yesNo($opcacheLoaded), PHP_EOL);

if (!$opcacheLoaded || !function_exists('opcache_get_status')) {
    echo PHP_EOL . "Opcache ist nicht verfuegbar -> nichts weiter zu zeigen." . PHP_EOL;
    echo "Tipp: mit  -d opcache.enable_cli=1  starten." . PHP_EOL;
    exit(0);
}

// false = ohne die (grosse) Liste aller gecachten Scripts
$status = opcache_get_status(false);

$opcacheActive = is_array($status) && ($status['opcache_enabled'] ?? false);
printf("Opcache aktiv:          %s%s", yesNo($opcacheActive), PHP_EOL);

// Konfigurierte JIT-Settings
$jitConfig = ini_get('opcache.jit');
$jitBuffer = ini_get('opcache.jit_buffer_size');
printf("opcache.jit:            %s%s", $jitConfig === false ? '(n/a)' : $jitConfig, PHP_EOL);
printf("opcache.jit_buffer_size:%s%s%s", ' ', $jitBuffer === false ? '(n/a)' : $jitBuffer, PHP_EOL);

// Laufzeit-Status des JIT (gibt es seit PHP 8.0 im Status-Array)
$jit = $status['jit'] ?? null;
if (is_array($jit)) {
    printf("JIT enabled:            %s%s", yesNo((bool)($jit['enabled'] ?? false)), PHP_EOL);
    // 'on' = JIT compiliert tatsaechlich (Buffer > 0 und aktiv)
    if (array_key_exists('on', $jit)) {
        printf("JIT on (aktiv):         %s%s", yesNo((bool)$jit['on']), PHP_EOL);
    }
    if (isset($jit['buffer_size'])) {
        printf("JIT buffer_size:        %s Bytes (%.1f MB)%s",
            $jit['buffer_size'], $jit['buffer_size'] / 1048576, PHP_EOL);
    }
    if (isset($jit['buffer_free'])) {
        printf("JIT buffer_free:        %s Bytes%s", $jit['buffer_free'], PHP_EOL);
    }
} else {
    echo "JIT-Status:             nicht im Status-Array (alte PHP-Version?)" . PHP_EOL;
}

echo str_repeat('=', 50) . PHP_EOL;
