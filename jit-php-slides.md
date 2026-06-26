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

# Die berühmten 4 Ziffern: `opcache.jit=1255`

Das ist **keine** Bitmaske – jede Ziffer ist eine eigene Option.
Und die Gemeinheit: die Reihenfolge ist **umgekehrt** zum RFC. Gelesen
wird `CRTO`:

```text
opcache.jit = 1 2 5 5
              │ │ │ └─ O  Optimization: 5 = max (Typ-Inferenz + innere Analyse)
              │ │ └─── T  Trigger:      5 = Tracing JIT (findet heiße Pfade)
              │ └───── R  Register:     2 = globaler Linear-Scan-Allocator
              └─────── C  CPU:          1 = AVX-Instruktionen erlauben
```

Praktisch musst du dir das **nicht** merken – es gibt Aliase:

```ini
opcache.enable=1
opcache.jit_buffer_size=100M   ; DAS ist der eigentliche An-/Aus-Schalter
opcache.jit=tracing            ; empfohlen; Default, wenn weggelassen
```

Die Aliase entsprechen exakt einer Ziffern-Form (geprüft auf 8.6):

```text
opcache.jit=tracing   ==  1254   (Tracing,   Opt-Level 4)  ← Default
opcache.jit=function  ==  1205   (vorab,     Opt-Level 5)
opcache.jit=1255          (Tracing,   Opt-Level 5)  ← unsere Demos
```

Gleich nehmen wir **O, T, R, C** einzeln auseinander.

<!--
SPEAKER NOTES:
- Kernpunkt: opcache.jit_buffer_size ist der ECHTE Schalter. buffer=0 -> JIT aus.
- opcache.jit ist OPTIONAL; ohne Angabe nimmt PHP 'tracing' (=1254) als Default.
- Die 4 Ziffern (CRTO) stammen aus dem urspruenglichen RFC. Weil das so
  unfreundlich war, kamen spaeter die Aliase 'tracing' und 'function' dazu.
- Auf dem 8.6-Build verifiziert: tracing=1254, function=1205. 1255 ist Tracing
  mit Opt-Level 5 (eine Stufe ueber dem tracing-Default O=4).
- Warum nicht einfach 4 getrennte Settings? Gute Frage - weiss keiner so genau. :)
- Live zeigbar mit:  php ... -d opcache.jit=tracing demos/jit-config.php
-->

---

# O — Optimization Level: *wie schlau* übersetzt wird

Wie viel **Analyse** steckt der Compiler rein, bevor er Maschinencode baut?

```text
0  kein JIT
1  minimal – ruft nur die Standard-VM-Handler (weniger Dispatch-Overhead)
2  ausgewählte VM-Handler inlinen
3  Typ-Inferenz pro Funktion
4  + über den Aufrufbaum (call tree)
5  + innere Prozedur-Analyse  ← maximal
```

**Unter der Haube:** Höheres O = mehr Typ-Inferenz. Kann PHP beweisen, dass
`$a` und `$b` *immer* `float` sind, gibt es **direkte CPU-Float-Befehle** aus –
statt bei jeder Operation zu prüfen „int? float? Objekt? Overflow?“.

```php
function laenge(float $a, float $b): float {
    return sqrt($a * $a + $b * $b);   // O>=3: rohe Float-Mathe statt zval-Geprüfe
}
```

<!--
SPEAKER NOTES:
- "zval" = die interne PHP-Variablenbox, die immer den Typ mitfuehrt.
- Ohne Typwissen muss jede Rechnung den Typ zur Laufzeit pruefen -> Overhead.
- Mit Typ-Inferenz faellt das weg: der JIT weiss schon, es ist float.
- O3 schaut in eine Funktion, O4 ueber Aufrufe hinweg, O5 noch tiefer.
- Praxis: man dreht O selten von Hand; 'tracing' nimmt O4, 1255 nimmt O5.
-->

---

# T — Trigger: *wann & wie* übersetzt wird (das Spannende)

```text
0  alle Funktionen schon beim Laden kompilieren   (= Alias "function")
1  eine Funktion bei ihrer ersten Ausführung
2  ersten Request profilen, beim zweiten heiße Funktionen kompilieren
3  on-the-fly profilen, heiße Funktionen kompilieren
4  nur Funktionen mit @jit im Doc-Comment
5  Tracing JIT – heiße Pfade aufzeichnen            (= Alias "tracing")
```

Die zwei, die in der Praxis zählen:

```php
function quadrat(float $x): float { return $x * $x; }

$summe = 0.0;
for ($i = 0; $i < 50_000_000; $i++) {
    $summe += quadrat((float) $i);   // heiße Schleife ruft kleine Funktion
}
```

- **function (T=0):** kompiliert `quadrat()` und die Schleife **vorab & getrennt**,
  jede für sich. Sicher, aber konservativ an der Funktionsgrenze.
- **tracing (T=5):** lässt es laufen, merkt „Schleife ist heiß“, zeichnet den
  **echten Pfad inkl. Sprung in `quadrat()`** auf, sieht „da fließt immer float“
  und baut `quadrat()` direkt in die Schleife ein (**Inlining**) → meist schneller.

<!--
SPEAKER NOTES:
- DAS ist der wichtigste der vier Punkte. tracing vs function gut erklaeren.
- Tracing JIT = Idee aus der JS-/LuaJIT-Welt: erst interpretieren, heisse
  Schleifen erkennen, den realen Ausfuehrungs-"Trace" aufzeichnen, dann genau
  diesen Pfad als Maschinencode bauen - mit "Guards", die zur Not zurueck in
  den Interpreter fallen, falls eine Annahme (z.B. der Typ) doch nicht stimmt.
- Function JIT sieht jede Funktion isoliert, vorab, ohne Laufzeit-Typen.
- Deshalb empfehlen die Internals 'tracing': sieht ueber Grenzen, kann inlinen.
- Live zeigbar: demos/jit-config.php mit -d opcache.jit=function vs =tracing.
-->

---

# R & C — die zwei kleinen Stellschrauben

**R — Register Allocation:** Werte in **CPU-Registern** statt im RAM halten.

```text
0  aus      1  lokal      2  global (Linear-Scan)  ← empfohlen
```

Register = die paar ultraschnellen Speicherplätze *in* der CPU. Bleibt der
Schleifenzähler oder die Summe im Register, spart man pro Runde einen
Speicherzugriff. „Global“ heißt: über die ganze Funktion/den Trace hinweg.

**C — CPU-specific:** moderne Befehlssätze nutzen.

```text
0  aus      1  AVX-Instruktionen erlauben
```

AVX ist **SIMD**: *eine* Instruktion rechnet mit *mehreren* Werten gleichzeitig –
hilft bei viel Float-Mathe, wenn die CPU es kann.

> Fazit der vier: In der Praxis stellst du **O/T/R/C fast nie von Hand** ein.
> `opcache.jit=tracing` (oder `1255`) deckt für die allermeisten alles ab.

<!--
SPEAKER NOTES:
- Register-Allokation kurz halten: CPU hat nur wenige, sehr schnelle Register.
  Linear-Scan ist ein verbreiteter, schneller Allokations-Algorithmus.
- "global" = ueber die ganze Funktion, "local" = nur kleine Blocks.
- AVX/SIMD nur antippen: ein Befehl, mehrere Daten gleichzeitig.
- Wichtigste Botschaft am Ende: keiner muss die Ziffern von Hand drehen.
  Das war ein Blick unter die Haube, kein Pflichtwissen fuer den Alltag.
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
