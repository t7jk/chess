<?php

/** Komendy i stan partii: php tests/protocol.php */

declare(strict_types=1);

require __DIR__ . '/helpers.php';

use Chess\Board;
use Chess\Clock;
use Chess\Game;
use Chess\Protocol;
use Chess\Room;
use Chess\Visitor;

/** Rozgrywa ruchy na zmianę i zwraca odpowiedź na ostatni. */
function play(Protocol $protocol, string $moves): string
{
    $reply = '';
    foreach (explode(' ', $moves) as $i => $move) {
        $reply = $protocol->handle($i % 2 ? 'black' : 'white', $move);
    }

    return $reply;
}

function newGame(): array
{
    $game = new Game();

    return [$game, new Protocol($game)];
}

[$game, $protocol] = newGame();
check('przed startem', 'waiting', $game->status());
check('zła kolej', 'PE7E5 Error not your turn', $protocol->handle('black', 'PE7E5'));
check('ruch', 'PE2E4 Done', $protocol->handle('white', 'pe2e4'));
check('pierwszy ruch zaczyna partię', 'playing', $game->status());
check('zły ruch', 'QD8D5 Error illegal move', $protocol->handle('black', 'QD8D5'));
check('zła bierka', 'QE7E5 Error piece on E7 is not Q', $protocol->handle('black', 'QE7E5'));
check('cudza bierka', 'PE4E5 Error piece on E4 is not yours', $protocol->handle('black', 'PE4E5'));
check('pole', 'E4 white pawn', $protocol->handle('black', 'E4'));
check('puste pole', 'E2 empty', $protocol->handle('black', 'E2'));
check('bierka', 'Q white D1 black D8', $protocol->handle('white', 'q'));
check('status', true, str_starts_with(
    $protocol->handle('black', 'status'),
    'STATUS playing, move 1, turn black, you black, check no, fen '
));
check('nieznana komenda', 'FOO Error unknown command, type HELP', $protocol->handle('white', 'foo'));

$game->togglePause();
check('pauza', 'PE7E5 Error game is paused', $protocol->handle('black', 'PE7E5'));

[$game, $protocol] = newGame();
play($protocol, 'PF2F3 PE7E5 PG2G4');
check('mat', "QD8H4 Done\nEND checkmate winner black", $protocol->handle('black', 'QD8H4'));
check('po macie', 'PA2A3 Error game is finished', $protocol->handle('white', 'PA2A3'));
check('zapis i odczyt', $game->board()->fen(), Game::fromArray($game->toArray())->board()->fen());

[$game, $protocol] = newGame();
play($protocol, 'NG1F3 NG8F6 NF3G1 NF6G8 NG1F3 NG8F6 NF3G1 NF6G8');
check('powtórzenie', 'draw by repetition', $game->result());

[$game, $protocol] = newGame();
check('roszada', 'KE1G1 Done', play($protocol, 'PE2E4 PE7E5 NG1F3 NB8C6 BF1C4 BF8C5 KE1G1'));
check('wieża po roszadzie', 'F1 white rook', $protocol->handle('white', 'F1'));

[$game, $protocol] = newGame();
check('szach', "BF1B5 Done\nCHECK", play($protocol, 'PE2E4 PD7D5 BF1B5'));

check('pola dla skoczka', ['C3', 'A3'], (new Chess\Board())->targetNames(1));
check('promocja: jedno pole', ['A8'], (new Chess\Board('8/P6k/8/8/8/8/8/K7 w - - 0 1'))->targetNames(48));

$firefox = 'Mozilla/5.0 (X11; Linux x86_64; rv:145.0) Gecko/20100101 Firefox/145.0';
$lan = new Visitor(['REMOTE_ADDR' => '192.0.2.5', 'HTTP_HOST' => '192.0.2.1', 'HTTP_USER_AGENT' => $firefox], 'abcdefgh', '8080');
check('gość z LAN', ['192.0.2.5', 'Firefox, Linux'], [$lan->address, $lan->program]);
$remote = new Visitor(['REMOTE_ADDR' => '192.0.2.1', 'HTTP_HOST' => 'x:8080', 'HTTP_USER_AGENT' => 'curl/8'], null, '8080');
check('gość z tunelu', ['internet (tunnel)', 'curl/8'], [$remote->address, $remote->program]);

$room = new Room();
$room->visit('a', 'IP', 'Firefox', 1000);
$room->command('white', 'a', 'IP', 'Firefox', 'PE2E4');
$room = Room::fromArray(json_decode(json_encode($room->toArray()), true));
check('gracz białych', ['address' => 'IP', 'program' => 'Firefox', 'connected' => true, 'you' => true], $room->view('a')['players']['white']);
check('dla innego klienta to nie on', false, $room->view('b')['players']['white']['you']);
$room->visit('b', 'IP2', 'Chrome', 1100);
check('gracz rozłączony', false, $room->view()['players']['white']['connected']);
$room->reset();
check('RESET czyści graczy', ['white' => null, 'black' => null], $room->view()['players']);

/** Partia z zegarem 60 s + 10 s, bieżący czas 0. */
function timedGame(): array
{
    [$game, $protocol] = newGame();
    $game->tick(new Clock(60_000, 10_000), 0);

    return [$game, $protocol];
}

/** Gra z podaną pozycją i czasem białych, które są na posunięciu. */
function endgame(string $fen): Game
{
    [$game, $protocol] = timedGame();
    play($protocol, 'PE2E4 PE7E5');
    $data = $game->toArray();
    $data['board'] = (new Board($fen))->toArray();

    return Game::fromArray($data);
}

$times = fn (Game $game) => array_slice(array_values($game->clockView()), 0, 3);
$at = fn (Game $game, int $now) => $game->tick(new Clock(60_000, 10_000), $now);

[$game, $protocol] = timedGame();
$at($game, 5_000);
check('zegar stoi przed pierwszym ruchem', [60_000, 60_000, null], $times($game));
$protocol->handle('white', 'PE2E4');
$at($game, 8_000);
check('biegnie czas czarnych', [60_000, 57_000, 'black'], $times($game));
$protocol->handle('black', 'PE7E9');
$protocol->handle('black', 'PE7E5');
check('dodatek po ruchu', [60_000, 67_000, 'white'], $times($game));
$game = Game::fromArray(json_decode(json_encode($game->toArray()), true));
$at($game, 10_000);
$game->togglePause();
$at($game, 500_000);
check('pauza zatrzymuje zegar', [58_000, 67_000, null], $times($game));
$game->togglePause();
$at($game, 557_999);
check('tuż przed końcem czasu', ['playing', 1], [$game->status(), $game->clockView()['white']]);
$at($game, 558_000);
check('koniec czasu', ['finished', 'timeout', [0, 67_000, null]], [$game->status(), $game->result(), $times($game)]);
check('ruch po czasie', 'PD2D4 Error game is finished', (new Protocol($game))->handle('white', 'PD2D4'));
$game->reset();
check('RESET ustawia zegar', [60_000, 60_000, null], $times($game));

$game = endgame('4k3/8/8/8/8/8/8/4K2R w - - 0 9');
$at($game, 60_000);
check('przeciwnik ma samego króla: remis', 'draw by timeout, no mating material', $game->result());

[$game, $protocol] = timedGame();
play($protocol, 'PF2F3 PE7E5 PG2G4 QD8H4');
check('mat zatrzymuje zegar', null, $game->clockView()['running']);

$old = $game->toArray();
unset($old['clock']);
check('stary zapis bez zegara', null, Game::fromArray($old)->clockView());

[$game, $protocol] = newGame();
check('na starcie nic nie zbito', ['white' => [], 'black' => []], $game->captured());
play($protocol, 'PE2E4 PD7D5 PE4D5 QD8D5 NB1C3 QD5G2 BF1G2');
check('zbite bierki', ['white' => ['P', 'P'], 'black' => ['Q', 'P']], $game->captured());
[$game, $protocol] = newGame();
play($protocol, 'PE2E4 PA7A6 PE4E5 PD7D5 PE5D6');
check('zbite w przelocie', ['white' => [], 'black' => ['P']], $game->captured());
[$game, $protocol] = newGame();
play($protocol, 'PA2A4 PB7B5 PA4B5 PA7A6 PB5A6 NG8F6 PA6A7 NF6G8 PA7B8N');
check('promowany pionek nie jest zbity', ['white' => [], 'black' => ['N', 'P', 'P']], $game->captured());

finish();
