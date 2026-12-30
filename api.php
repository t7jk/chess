<?php

/**
 * API strony. Każda odpowiedź zawiera aktualny stan (JSON, Room::view()).
 * Parametr ?client=ID odróżnia karty przeglądarek (czy gracz jest nadal połączony).
 *
 * GET                                               stan
 * GET  ...&from=E2                                   stan i pole "targets": dozwolone pola (ruch myszką)
 * POST {"command": "pause|reset|leave"}             przyciski; leave = zamknięcie strony
 * POST {"side": "white|black", "command": "PE2E4"}  komenda gracza, odpowiedź w polu "reply"
 */

declare(strict_types=1);

require __DIR__ . '/src/autoload.php';

use Chess\Board;
use Chess\Clock;
use Chess\Room;
use Chess\Store;
use Chess\Visitor;

function respond(int $code, array $data): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    exit(json_encode($data));
}

$config = require __DIR__ . '/config.php';
$input = json_decode(file_get_contents('php://input'), true);
$command = $input['command'] ?? null;
$side = $input['side'] ?? null;
$isValid = $side === null
    ? in_array($command, ['pause', 'reset', 'leave'], true)
    : in_array($side, ['white', 'black'], true) && is_string($command);
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isValid) {
    respond(400, ['error' => 'Invalid request.']);
}

$from = $_GET['from'] ?? null;
$from = is_string($from) && preg_match('/^[A-H][1-8]$/', $from) ? $from : null;
$newClock = $config['clock_minutes'] > 0
    ? new Clock((int) ($config['clock_minutes'] * 60_000), (int) ($config['clock_increment'] * 1000))
    : null;
$visitor = new Visitor($_SERVER, $_GET['client'] ?? null, $config['tunnel_port']);

try {
    $store = new Store($config['state_file']);
    respond(200, $store->update(function (Room $room) use ($visitor, $command, $side, $from, $newClock): array {
        // Czas dopiero tutaj, czyli po uzyskaniu blokady pliku: zawsze późniejszy niż w poprzednim żądaniu.
        $room->game()->tick($newClock, (int) (microtime(true) * 1000));
        $room->visit($visitor->id, $visitor->address, $visitor->program, time());
        $reply = [];
        if ($side !== null) {
            $reply['reply'] = $room->command($side, $visitor->id, $visitor->address, $visitor->program, $command);
        } elseif ($command === 'leave') {
            $room->leave($visitor->id);
        } elseif ($command === 'reset') {
            $room->reset();
        } elseif ($command === 'pause') {
            $room->game()->togglePause();
        } elseif ($from !== null) {
            $reply['targets'] = $room->game()->board()->targetNames(Board::square($from));
        }

        return $reply + $room->view($visitor->id);
    }));
} catch (RuntimeException $e) {
    error_log($e->getMessage());
    respond(500, ['error' => 'The server cannot save the game.']);
}
