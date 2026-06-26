# Wer ist eigentlich dieser JIT?

Terminal-Präsentation über PHP JIT mit [maaslalani/slides](https://github.com/maaslalani/slides)
– inklusive echter Live-Demos.

## Ordnerstruktur

```
slides/
├── jit-php-slides.md      # die Präsentation (mit slides öffnen)
├── run-benchmarks.sh      # fährt alle Demos ohne/mit JIT und vergleicht
├── README.md              # diese Datei
└── demos/
    ├── cpu-heavy.php      # Demo 1: Mandelbrot – JIT hilft spürbar
    ├── web-like.php       # Demo 2: IO-lastig  – JIT hilft kaum
    └── opcache-check.php  # Demo 3: zeigt Opcache-/JIT-Status im Klartext
```

## Voraussetzungen

- **PHP CLI 8.1+** mit Opcache-Extension (Standard bei den meisten Builds)
- Kein Composer, kein Docker, keine Abhängigkeiten
- Für den Vortrag selbst: `slides` ([Installation](https://github.com/maaslalani/slides#installation))

## Präsentation starten

```bash
slides jit-php-slides.md
```

Steuerung: Pfeiltasten / Leertaste = weiter, `q` = beenden.

## Demos einzeln ausführen

```bash
# Status: läuft JIT gerade?
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=128M -d opcache.jit=1255 demos/opcache-check.php

# CPU-heavy ohne / mit JIT
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=0   demos/cpu-heavy.php
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=128M -d opcache.jit=1255 demos/cpu-heavy.php

# Web-like ohne / mit JIT
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=0   demos/web-like.php
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=128M -d opcache.jit=1255 demos/web-like.php
```

## Alles auf einmal vergleichen

```bash
./run-benchmarks.sh
```

> Hinweis: Alle Zahlen in den Slides sind als „kann ungefähr so aussehen"
> markiert. Sie hängen von CPU, PHP-Version und JIT-Modus ab – immer selbst messen.
