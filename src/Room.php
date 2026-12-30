<?php

declare(strict_types=1);

namespace Chess;

/**
 * Partia i komputery, które mają otwartą stronę.
 *
 * Strona odpytuje serwer co chwilę, więc komputer jest "połączony", dopóki pyta.
 * Graczem danego koloru jest ten, kto ostatnio wysłał komendę z pola tego koloru.
 */
final class Room
{
    /** Przeglądarki budzą karty w tle nawet tylko raz na minutę, stąd zapas. */
    private const TIMEOUT = 70;
    /** Rzadszy zapis czasu, żeby samo odpytywanie nie zapisywało pliku co pół sekundy. */
    private const REFRESH = 5;
    private const MAX_CLIENTS = 50;

    /** @var array<string,array{address:string,program:string,seen:int}> */
    private array $clients = [];
    /** @var array<string,?array{id:string,address:string,program:string}> kolor => gracz */
    private array $players = ['white' => null, 'black' => null];

    public function __construct(private Game $game = new Game())
    {
    }

    public function game(): Game
    {
        return $this->game;
    }

    public function visit(string $id, string $address, string $program, int $now): void
    {
        $this->clients = array_filter($this->clients, fn (array $c) => $now - $c['seen'] < self::TIMEOUT);
        $known = $this->clients[$id] ?? null;
        if ($known === null && count($this->clients) >= self::MAX_CLIENTS) {
            return;
        }
        if ($known === null || $now - $known['seen'] >= self::REFRESH) {
            $this->clients[$id] = ['address' => $address, 'program' => $program, 'seen' => $now];
        }
    }

    public function leave(string $id): void
    {
        unset($this->clients[$id]);
    }

    /** Komenda z pola danego koloru; zwraca tekst odpowiedzi. */
    public function command(string $color, string $id, string $address, string $program, string $line): string
    {
        $this->players[$color] = ['id' => $id, 'address' => $address, 'program' => $program];

        return (new Protocol($this->game))->handle($color, $line);
    }

    public function reset(): void
    {
        $this->game->reset();
        // W nowej partii gracze mogą zamienić się kolorami.
        $this->players = ['white' => null, 'black' => null];
    }

    /** @return array<string,mixed> stan do pokazania na stronie; "you" = tym kolorem gra klient $id */
    public function view(string $id = ''): array
    {
        $board = $this->game->board();

        return [
            'status' => $this->game->status(),
            'result' => $this->game->result(),
            'turn' => $this->game->turn(),
            'move_number' => $board->moveNumber(),
            'check' => $board->inCheck(),
            'fen' => $board->fen(),
            'moves' => $this->game->moves(),
            'captured' => $this->game->captured(),
            'clock' => $this->game->clockView(),
            'players' => array_map(fn (?array $player) => $player === null ? null : [
                'address' => $player['address'],
                'program' => $player['program'],
                'connected' => isset($this->clients[$player['id']]),
                'you' => $player['id'] === $id,
            ], $this->players),
        ];
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return ['game' => $this->game->toArray(), 'clients' => $this->clients, 'players' => $this->players];
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $room = new self(Game::fromArray($data['game']));
        $room->clients = $data['clients'];
        $room->players = $data['players'];

        return $room;
    }
}
