#!/usr/bin/env bash
#
# run-benchmarks.sh
# ---------------------------------------------------------------------------
# Führt cpu-heavy.php und web-like.php jeweils OHNE und MIT JIT aus
# und zeigt die Laufzeiten nebeneinander.
#
# Voraussetzung: nur PHP CLI mit Opcache-Extension. Kein Composer, kein Docker.
#
# Hinweis: Die Zahlen hängen von CPU, PHP-Version und Tagesform ab.
# Das hier ist ein Demo-Tool, kein wissenschaftlicher Benchmark.
# ---------------------------------------------------------------------------

set -euo pipefail

cd "$(dirname "$0")"

PHP_BIN="${PHP_BIN:-php}"

# Gemeinsame Flags
NOJIT_FLAGS=(-d opcache.enable_cli=1 -d opcache.jit_buffer_size=0)
JIT_FLAGS=(-d opcache.enable_cli=1 -d opcache.jit_buffer_size=128M -d opcache.jit=1255)

hr() { printf '%.0s-' {1..60}; echo; }

# Wall-Clock messen, ohne von /usr/bin/time abhaengig zu sein:
# wir nutzen Bash-SECONDS bzw. EPOCHREALTIME, plus die script-interne Messung.
timed_run() {
    local t0 t1
    printf '    $ %s\n' "$*"
    if [[ -n "${EPOCHREALTIME:-}" ]]; then
        t0="${EPOCHREALTIME/,/.}"
        "$@"
        t1="${EPOCHREALTIME/,/.}"
        awk -v a="$t0" -v b="$t1" 'BEGIN { printf "    wall: %.3f s\n", b - a }'
    else
        local s="$SECONDS"
        "$@"
        printf '    wall: ~%d s\n' "$(( SECONDS - s ))"
    fi
}

# run_demo <Anzeigename> <Pfad-zur-php-Datei>
run_demo() {
    local label="$1"
    local file="$2"

    hr
    echo ">> Demo: ${label}  (${file})"
    hr

    echo "[1/2] OHNE JIT (jit_buffer_size=0)"
    timed_run "$PHP_BIN" "${NOJIT_FLAGS[@]}" "$file"
    echo

    echo "[2/2] MIT JIT  (jit=1255, buffer=128M)"
    timed_run "$PHP_BIN" "${JIT_FLAGS[@]}" "$file"
    echo
}

echo "PHP-Binary: $($PHP_BIN -v | head -n1)"
echo

run_demo "CPU-heavy (Mandelbrot)" "demos/cpu-heavy.php"
run_demo "Web-like (IO-lastig)"   "demos/web-like.php"

hr
echo "Fertig. Vergleiche die 'Laufzeit:'-Zeilen oben."
echo "Erwartung (grob): CPU-heavy profitiert messbar von JIT,"
echo "Web-like kaum, weil dort die usleep()-IO-Zeit dominiert."
hr
