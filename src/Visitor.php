<?php

declare(strict_types=1);

namespace Chess;

/** Kto wysłał żądanie: identyfikator karty, adres i nazwa programu. */
final class Visitor
{
    public readonly string $id;
    public readonly string $address;
    public readonly string $program;

    /**
     * @param array<string,mixed> $server zwykle $_SERVER
     * @param mixed $id losowy identyfikator nadany karcie przez app.js
     */
    public function __construct(array $server, mixed $id, string $tunnelPort)
    {
        $agent = (string) ($server['HTTP_USER_AGENT'] ?? '');
        $ip = (string) ($server['REMOTE_ADDR'] ?? '?');
        // Tunel SSH podaje jako nadawcę tę maszynę; prawdziwego IP gościa tu nie ma.
        $isTunnel = $tunnelPort !== '' && str_ends_with((string) ($server['HTTP_HOST'] ?? ''), ':' . $tunnelPort);
        $this->address = $isTunnel ? 'internet (tunnel)' : $ip;
        $this->program = self::programName($agent);
        // Przedrostek "c" chroni przed zamianą kluczy z samych cyfr na liczby.
        $this->id = 'c' . (is_string($id) && preg_match('/^[a-z0-9]{8,32}$/', $id)
            ? $id
            : md5($this->address . $agent));
    }

    private static function programName(string $agent): string
    {
        // Kolejność ma znaczenie: Edge i Opera podają się też za Chrome, a Chrome za Safari.
        $browser = self::firstMatch($agent, [
            'HeadlessChrome' => 'headless Chrome', 'Edg' => 'Edge', 'OPR' => 'Opera',
            'Firefox' => 'Firefox', 'Chrome' => 'Chrome', 'CriOS' => 'Chrome', 'Safari' => 'Safari',
        ]);
        if ($browser === null) {
            return $agent === '' ? 'unknown program' : substr(preg_replace('/[^ -~]/', '?', $agent), 0, 40);
        }
        $system = self::firstMatch($agent, [
            'Android' => 'Android', 'iPhone' => 'iPhone', 'iPad' => 'iPad', 'CrOS' => 'ChromeOS',
            'Windows' => 'Windows', 'Mac OS' => 'macOS', 'Linux' => 'Linux',
        ]);

        return $browser . ($system === null ? '' : ", $system");
    }

    /** @param array<string,string> $names fragment nagłówka => nazwa */
    private static function firstMatch(string $agent, array $names): ?string
    {
        foreach ($names as $fragment => $name) {
            if (str_contains($agent, $fragment)) {
                return $name;
            }
        }

        return null;
    }
}
