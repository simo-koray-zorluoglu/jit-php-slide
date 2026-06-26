# Wer ist eigentlich dieser JIT?

## PHP JIT: Hype, Realität und echte Terminal-Demos

```
   _ _____ _____   ___    ___  _   _ ___    ___
  | |_   _|_   _| ( _ )  ( _ )| | | | _ \  |__ \
 _| | | |   | |   / _ \  / _ \| |_| |  _/    /_/
\___/ |_|   |_|   \___/  \___/ \___/|_|     (_)
```

> Eine kleine Reise von Source Code bis Maschinencode –
> und die ehrliche Frage: *Bringt mir das überhaupt was?*

<!--
SPEAKER NOTES:
- Kurz vorstellen, Thema framen: "JIT" ist seit PHP 8.0 ein Buzzword.
- Versprechen: keine Marketing-Folien, sondern echte Demos im Terminal.
- Ziel: Am Ende wisst ihr, WANN JIT etwas bringt – und wann eben nicht.
- Steuerung in slides: Pfeiltasten / Leertaste = weiter, q = quit.
-->

---

# Wie kommt PHP von Code zu Ausführung?

Jeder PHP-Request läuft durch dieselbe Pipeline:

```
 Source Code
     │   (.php Datei, das was ihr tippt)
     ▼
 Tokenizer          → zerlegt Code in Tokens (T_ECHO, T_VARIABLE, ...)
     ▼
 Parser / AST       → baut den Abstract Syntax Tree
     ▼
 Compiler / Opcodes → übersetzt AST in Zend-Opcodes (Bytecode)
     ▼
 Interpreter (VM)   → die Zend Engine führt die Opcodes aus
```

Wichtig: Das passiert **bei jedem Request neu** – außer wir cachen.

<!--
SPEAKER NOTES:
- Analogie: Tokenizer = Buchstaben zu Wörtern, Parser = Grammatik, Compiler = Bauplan.
- "Opcodes" sind KEIN Maschinencode! Es ist Bytecode für die Zend-VM.
- Die VM ist eine große Schleife, die Opcode für Opcode abarbeitet.
- Cliffhanger: "Bei JEDEM Request neu kompilieren? Klingt teuer..." -> nächste Folie.
-->

---

# Opcache: der unbesungene Held

**Problem:** Ohne Cache kompiliert PHP jede Datei bei *jedem* Request neu
(Tokenize → Parse → Compile). Das ist pure Wiederholungsarbeit.

**Opcache** speichert die fertigen **Opcodes im Shared Memory**:

```
 1. Request:  Source → Tokenize → Parse → Compile → [Opcache] → VM
 2. Request:  Source ─────────────────────────────→ [Opcache] → VM
                                                       ▲
                                  schon kompiliert, direkt aus dem RAM
```

- Spart das Neu-Kompilieren bei jedem Request
- In **Production praktisch Pflicht** – oft der größte einzelne Quick-Win
- Ist standardmäßig dabei, muss nur aktiviert sein

> Faustregel: Kein Opcache in Production = du verschenkst Performance gratis.

<!--
SPEAKER NOTES:
- Das ist der Punkt, den viele übersehen: Opcache != JIT.
- Opcache bringt fast IMMER etwas bei echten Web-Apps, weil es das
  ständige Re-Compilen spart.
- Production: opcache.enable=1, validate_timestamps für Deploys beachten.
- JIT baut OBENDRAUF auf Opcache. Ohne Opcache kein JIT.
-->

---

# JIT = Just-In-Time Compiler

Seit **PHP 8.0**: Der JIT kann **Opcodes zur Laufzeit in echten
Maschinencode** übersetzen – statt sie nur durch die VM zu interpretieren.

```
 OHNE JIT:   Opcodes → Zend VM interpretiert  → CPU
                       (Schleife, Overhead pro Opcode)

 MIT JIT:    Opcodes → Maschinencode          → CPU
                       (läuft direkt, kein VM-Overhead)
```

Der JIT setzt **auf dem Opcache auf** – ohne Opcache kein JIT.

Konfiguriert wird er über:
- `opcache.jit` (z.B. `1255` – die berühmten 4 Ziffern)
- `opcache.jit_buffer_size` (z.B. `128M` – 0 = JIT aus)

<!--
SPEAKER NOTES:
- "Just in time" = genau dann kompiliert, wenn der Code (heiß) läuft.
- Die 4 Ziffern bei jit=1255 steuern CPU-Optimierung, Register-Allokation,
  Trigger-Strategie und Optimierungslevel. Details muss man selten kennen;
  1255 ist eine gängige "tracing JIT"-Einstellung.
- jit_buffer_size=0 schaltet JIT effektiv ab -> perfekt für A/B-Vergleich.
- Wichtig: JIT erzeugt Maschinencode, der die VM-Schleife umgeht.
-->

---

# Das große Missverständnis

> „PHP 8 hat JIT! Jetzt ist Laravel/Symfony endlich schnell!"

**Nope.** So einfach ist es nicht.

- JIT beschleunigt vor allem **CPU-gebundenen Code**
  (enge Schleifen, Mathe, Number-Crunching)
- Typische Web-Apps verbringen ihre Zeit mit **Warten**:
  DB-Queries, Cache, Netzwerk, Filesystem, Serialisierung
- Wo gewartet statt gerechnet wird, hilft schnellerer Maschinencode... fast nichts

```
  CPU-heavy Code   →  JIT kann spürbar helfen        ✅
  IO-lastige App   →  JIT bringt kaum etwas           🤷
```

Gleich beweisen wir das **live im Terminal**.

<!--
SPEAKER NOTES:
- Hier ruhig kurz provozieren: Wer hat nach PHP-8-Upgrade auf magische
  Speed gehofft? Hände hoch.
- Die offiziellen PHP-Benchmarks zeigen JIT-Gewinne v.a. bei synthetischen
  CPU-Benchmarks (Mandelbrot etc.), nicht bei typischen Web-Frameworks.
- Überleitung: Genug Theorie, lasst uns das Terminal anwerfen.
-->

---

# Demo-Setup: Was läuft hier eigentlich?

Erstmal Fakten schaffen – welche PHP-Version, Opcache, JIT?

```bash
# PHP-Version anzeigen
php -v

# JIT-Konfiguration anschauen
php -i | grep opcache.jit

# Opcache im CLI aktiviert?
php -i | grep opcache.enable_cli
```

**Beispiel-Ausgabe (kann ungefähr so aussehen):**

```
PHP 8.3.6 (cli) (built: ...) ( NTS )
Zend Engine v4.3.6, Copyright (c) Zend Technologies
    with Zend OPcache v8.3.6, Copyright (c), by Zend Technologies

opcache.jit => tracing => tracing
opcache.jit_buffer_size => 0 => 0
opcache.enable_cli => Off => Off
```

> Hinweis: Standardmäßig ist JIT im CLI oft **aus** (`buffer_size => 0`).
> Wir schalten ihn gleich per `-d` Flag gezielt an.

<!--
SPEAKER NOTES:
- Diese drei Befehle live tippen. Zeigt Transparenz: keine versteckten Tricks.
- Falls `grep` nichts findet: Opcache evtl. nicht geladen -> demos/opcache-check.php
  weiter hinten zeigt es sauberer.
- Betonen: buffer_size=0 heißt JIT ist faktisch aus, auch wenn opcache.jit gesetzt ist.
-->

---

# Demo 1: CPU-heavy – hier glänzt der JIT

`demos/cpu-heavy.php` rechnet ein **Mandelbrot** (viele Loops, reine Mathe,
kein IO). Das Script misst seine Laufzeit selbst via `microtime(true)`.

```bash
# Einfach mal laufen lassen (+ Wall-Clock per time)
time php demos/cpu-heavy.php

# OHNE JIT (Buffer = 0 -> JIT aus)
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=0 \
    demos/cpu-heavy.php

# MIT JIT (Buffer 128M, jit=1255)
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=128M \
    -d opcache.jit=1255 demos/cpu-heavy.php
```

**Beispiel-Ausgabe (kann ungefähr so aussehen – NICHT als feste Wahrheit nehmen):**

```
Mandelbrot 600x400, maxIter=2000
Checksum:  98012944
Laufzeit:  0.84 s      # ohne JIT
Laufzeit:  0.20 s      # mit JIT   <- deutlich schneller
```

<!--
SPEAKER NOTES:
- WICHTIG: Die Zahlen oben sind illustrativ. Live wird es anders sein.
- Genau das ist die Botschaft: nicht die absolute Zahl zählt, sondern
  das Verhältnis ohne/mit JIT bei DIESER Art von Code.
- Tipp: maxIter im Script hochdrehen, falls es zu schnell durchläuft.
- Wenn JIT hier KEINEN Unterschied macht: prüfen ob Opcache wirklich lädt
  (opcache-check.php) und ob die PHP-Version JIT unterstützt.
-->

---

# Demo 1: Warum hilft JIT hier?

```
  for (y ...) {
    for (x ...) {
      for (iter ... 1000) {   <- diese enge Schleife läuft Millionen-fach
        zRe2 = zRe * zRe;     <- reine Float-Mathe, kein Warten
        ...
      }
    }
  }
```

- Sehr **enge, heiße Schleifen** → der JIT erkennt sie und kompiliert sie
- Der VM-Overhead pro Opcode fällt weg → direkter Maschinencode auf der CPU
- **Aber:** Die genaue Beschleunigung hängt ab von
  **CPU, PHP-Version, JIT-Modus und konkretem Code**

> Realistisch: bei solchem Code sind spürbare Speedups drin.
> Eine feste „X-mal schneller"-Zahl gibt es aber nicht – immer selbst messen.

<!--
SPEAKER NOTES:
- Kernsatz: JIT belohnt rechenintensive, sich wiederholende Schleifen.
- Ehrlich bleiben: keine erfundene "3x schneller"-Garantie verkaufen.
- Faktoren nennen: andere CPU = andere Zahl, ARM vs x86, PHP 8.1 vs 8.4 etc.
-->

---

# Demo 2: Web-like – hier zuckt der JIT mit den Schultern

`demos/web-like.php` simuliert typische Request-Arbeit:
Arrays, JSON encode/decode, Strings, kleine Objekte – plus **`usleep()`
als Fake für DB/Netzwerk/IO-Wartezeit**.

```bash
# OHNE JIT
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=0 \
    demos/web-like.php

# MIT JIT
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=128M \
    -d opcache.jit=1255 demos/web-like.php
```

**Beispiel-Ausgabe (kann ungefähr so aussehen):**

```
Requests:        2000
Fake-IO/Request: 200 us
Verarbeitet:     ... KB
Laufzeit:        0.61 s     # ohne JIT
Laufzeit:        0.59 s     # mit JIT   <- praktisch identisch
Davon ca. IO:    0.40 s (reines usleep)
```

<!--
SPEAKER NOTES:
- Pointe: Die meiste Zeit steckt im usleep() = Warten. JIT kann Warten
  nicht beschleunigen.
- Genau so verhält sich echte Web-App-Last: DB/Redis/HTTP = Warten.
- Zahlen wieder als "kann ungefähr so aussehen" markieren.
- Ohne/mit JIT liegen hier eng beieinander -> genau der Punkt.
-->

---

# Demo 2: Warum hilft JIT hier kaum?

```
  Zeit pro Request:
  ├─ Objekte bauen / Arrays      ← bisschen CPU
  ├─ JSON encode/decode          ← C-Code, schon schnell
  ├─ String-Verarbeitung         ← bisschen CPU
  └─ usleep() / DB / Netzwerk    ←─────── DER GROSSE BLOCK (Warten)
```

Wenn der **Flaschenhals IO ist** – Datenbank, Netzwerk, Filesystem, Cache –
dann bringt schnellerer Maschinencode **fast nichts**:

- Viele Funktionen (`json_encode`, `preg_*`, Sortierung) sind eh schon in C
- Die CPU-Zeit ist gar nicht das Problem – das **Warten** ist es
- JIT optimiert das Rechnen, nicht das Warten

> Merksatz: *Du kannst eine Warteschlange nicht wegkompilieren.*

<!--
SPEAKER NOTES:
- Das ist die wichtigste Folie der ganzen Präsentation.
- Echte Apps: 70-95% der Request-Zeit ist oft IO (DB/Cache/HTTP).
- Deshalb bringt JIT bei typischem Laravel/Symfony-Code so wenig.
- Überleitung: "Aber woher weiß ich, ob JIT bei MIR überhaupt an ist?"
-->

---

# Demo 3: Läuft JIT überhaupt? Beweis im Terminal

`demos/opcache-check.php` zeigt im Klartext, was wirklich aktiv ist –
via `opcache_get_status(false)`.

```bash
# OHNE JIT
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=0 \
    demos/opcache-check.php

# MIT JIT
php -d opcache.enable_cli=1 -d opcache.jit_buffer_size=128M \
    -d opcache.jit=1255 demos/opcache-check.php
```

**Beispiel-Ausgabe MIT JIT (kann ungefähr so aussehen):**

```
==================================================
 PHP / Opcache / JIT Status
==================================================
PHP-Version:            8.3.6
Opcache aktiv:          JA
opcache.jit:            1255
JIT enabled:            JA
JIT on (aktiv):         JA
JIT buffer_size:        134217728 Bytes (128.0 MB)
==================================================
```

<!--
SPEAKER NOTES:
- Live beide Varianten zeigen: bei buffer_size=0 ist "JIT on" = nein.
- Das beweist sauber, dass unsere -d Flags wirklich greifen.
- Wenn "Opcache-Extension: nein" -> Extension nicht geladen, dann erst
  installieren/aktivieren. Ohne Opcache kein JIT.
- Schöner "Aha-Moment" für Skeptiker im Publikum.
-->

---

# Realistische Takeaways

**Opcache** 🟢
- Fast **immer relevant** für Production
- Spart das Neu-Kompilieren bei jedem Request – oft der größte Quick-Win

**JIT** 🟡
- Interessant für **CPU-heavy Code** (Mathe, Bildverarbeitung, Number-Crunching)
- Bei typischem Web-CRUD: nett, aber selten der Game-Changer

**Echte Laravel/Symfony-Performance** kommt meist von:
```
  ✓ DB-Queries optimieren        ✓ N+1-Queries killen
  ✓ Caching (Redis/Cache)        ✓ Autoload-Optimierung (composer dump -o)
  ✓ Queue-Design                 ✓ HTTP/IO reduzieren
```

> Erst messen (Profiler!), dann optimieren. Nicht andersrum.

<!--
SPEAKER NOTES:
- Das ist die "nach Hause nehmen"-Folie.
- Opcache: low effort, high impact. Macht es einfach an in Production.
- JIT: kennt seinen Use-Case. Anschalten und messen schadet nicht, aber
  keine Wunder erwarten.
- Profiler nennen: Xdebug, Blackfire, Tideways, Clockwork.
- "N+1" kurz erklären falls Publikum es nicht kennt.
-->

---

# Fazit

# „JIT ist kein Zauberknopf.
# Aber es ist gut zu wissen, wann es wirklich etwas bringt."

```
  CPU-heavy?  →  JIT testen, messen, freuen      ✅
  IO-heavy?   →  an DB/Cache/Queries arbeiten     🛠️
  Production? →  Opcache AN, immer                 🟢
```

**Probiert es selbst aus:**

```bash
slides jit-php-slides.md
```

Danke! Fragen?

<!--
SPEAKER NOTES:
- Mit dem Kernsatz abschließen lassen, kurz wirken lassen.
- Einladung: Repo/Demos teilen, Publikum soll selbst messen.
- Falls Zeit: run-benchmarks.sh live laufen lassen als Mic-Drop.
- Reminder: eigene Zahlen schlagen jede Folie.
-->
