<?php
declare(strict_types=1);

/**
 * jit-config.php
 * ------------------------------------------------------------------
 * Entschluesselt die AKTUELLE JIT-Konfiguration im Klartext.
 * Zeigt, was die OTRC-Ziffern bzw. die Aliase 'tracing'/'function'
 * konkret bedeuten - direkt aus opcache_get_status().
 *
 * Beispiele zum Vergleichen:
 *   php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=64M \
 *       -d opcache.jit=tracing  demos/jit-config.php
 *   php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=64M \
 *       -d opcache.jit=function demos/jit-config.php
 *   php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=64M \
 *       -d opcache.jit=1255     demos/jit-config.php
 */

// O - Optimization Level: WIE schlau wird uebersetzt?
$O = [
    0 => 'kein JIT',
    1 => 'minimal (ruft Standard-VM-Handler)',
    2 => 'ausgewaehlte VM-Handler inlinen',
    3 => 'Typ-Inferenz pro Funktion',
    4 => 'Typ-Inferenz + Aufrufbaum (call tree)',
    5 => 'Typ-Inferenz + innere Prozedur-Analyse (max)',
];

// T (kind) - Trigger: WANN/WIE wird uebersetzt?
$T = [
    0 => 'alle Funktionen beim Laden (= Alias "function")',
    1 => 'Funktion bei erster Ausfuehrung',
    2 => 'profilen, beim 2. Request heisse Funktionen kompilieren',
    3 => 'on-the-fly profilen, heisse Funktionen kompilieren',
    4 => 'nur Funktionen mit @jit im Doc-Comment',
    5 => 'Tracing JIT - heisse Pfade aufzeichnen (= Alias "tracing")',
];

if (!function_exists('opcache_get_status')) {
    echo "Opcache nicht verfuegbar. Start mit -d opcache.enable_cli=1\n";
    exit(0);
}

$status = opcache_get_status(false);
$jit    = $status['jit'] ?? null;

echo str_repeat('=', 52) . "\n";
echo " Aktuelle JIT-Konfiguration\n";
echo str_repeat('=', 52) . "\n";
printf("opcache.jit (ini):      %s\n", ini_get('opcache.jit') ?: '(leer -> Default tracing)');
printf("opcache.jit_buffer_size: %s\n", ini_get('opcache.jit_buffer_size'));

if (!is_array($jit) || empty($jit['enabled'])) {
    echo "\nJIT ist AUS (jit_buffer_size=0?).\n";
    exit(0);
}

$kind = $jit['kind']      ?? -1;  // T
$opt  = $jit['opt_level'] ?? -1;  // O

echo "\n";
printf("JIT aktiv:  %s\n", !empty($jit['on']) ? 'JA' : 'nein');
printf("T (Trigger,  kind=%d):  %s\n", $kind, $T[$kind] ?? 'unbekannt');
printf("O (Opt-Level, =%d):     %s\n", $opt,  $O[$opt]  ?? 'unbekannt');
echo str_repeat('=', 52) . "\n";
