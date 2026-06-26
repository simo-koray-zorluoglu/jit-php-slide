<?php
declare(strict_types=1);

/**
 * Web-like Demo: typische Web-App-Arbeit
 * ------------------------------------------------------------------
 * Das hier simuliert grob, was ein Request in Laravel/Symfony so macht:
 *   - Arrays bauen und durchwalken
 *   - JSON encode/decode (API-Payloads, Cache)
 *   - String-Verarbeitung (Templates, Slugs, Sanitizing)
 *   - kleine Objekt-Operationen (Entities/DTOs)
 *   - "DB/IO-Wartezeit" via usleep() -> das wartet, das rechnet nicht
 *
 * Kernaussage der Demo: Ein grosser Teil der Zeit ist Warten (IO),
 * nicht Rechnen. Und genau da hilft JIT praktisch nicht.
 */

final class FakeUser
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public array $roles,
    ) {}

    public function toArray(): array
    {
        return [
            'id'    => $this->id,
            'name'  => $this->name,
            'email' => $this->email,
            'roles' => $this->roles,
            'slug'  => strtolower(str_replace(' ', '-', $this->name)),
        ];
    }
}

$requests   = 2000; // simulierte "Requests"
$ioPerReq   = 200;  // Mikrosekunden Fake-IO pro Request (DB/Cache/HTTP)

$start = microtime(true);

$bytesProcessed = 0;
for ($r = 0; $r < $requests; $r++) {

    // 1) Ein paar Objekte bauen (wie hydratisierte Models/DTOs)
    $users = [];
    for ($i = 0; $i < 25; $i++) {
        $users[] = new FakeUser(
            id: $r * 100 + $i,
            name: 'User ' . $i,
            email: "user{$i}@example.test",
            roles: $i % 2 === 0 ? ['admin', 'editor'] : ['viewer'],
        );
    }

    // 2) Zu Arrays mappen (Resource/Transformer-Style)
    $payload = array_map(static fn (FakeUser $u) => $u->toArray(), $users);

    // 3) JSON encode + wieder decode (API-Response / Cache-Layer)
    $json    = json_encode($payload, JSON_THROW_ON_ERROR);
    $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
    $bytesProcessed += strlen($json);

    // 4) String-Verarbeitung (Templating / Sanitizing)
    foreach ($decoded as $row) {
        $line = sprintf('[%d] %s <%s> (%s)',
            $row['id'], $row['name'], $row['email'], implode(',', $row['roles']));
        $line = trim(htmlspecialchars($line, ENT_QUOTES));
        $bytesProcessed += strlen($line);
    }

    // 5) Fake DB-/Netzwerk-/Filesystem-Wartezeit.
    //    Das ist der Punkt: Hier wird NICHT gerechnet, hier wird gewartet.
    usleep($ioPerReq);
}

$duration = microtime(true) - $start;

printf("Requests:        %d%s", $requests, PHP_EOL);
printf("Fake-IO/Request: %d us%s", $ioPerReq, PHP_EOL);
printf("Verarbeitet:     %.1f KB%s", $bytesProcessed / 1024, PHP_EOL);
printf("Laufzeit:        %.3f s%s", $duration, PHP_EOL);
printf("Davon ca. IO:    %.3f s (reines usleep)%s", ($requests * $ioPerReq) / 1_000_000, PHP_EOL);
