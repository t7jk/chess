<?php

declare(strict_types=1);

namespace Chess;

/**
 * Partia: stan (oczekiwanie/gra/pauza/koniec) i lista ruchów.
 * Gracz to kolor: 'white' albo 'black'. Partię zaczyna pierwszy ruch białych.
 */
final class Game
{
    public const WAITING = 'waiting';
    public const PLAYING = 'playing';
    public const PAUSED = 'paused';
    public const FINISHED = 'finished';

    private Board $board;
    private string $status = self::WAITING;
    /** @var string[] ruchy w zapisie protokołu, np. "PE2E4" */
    private array $moves = [];
    private ?string $result = null;
    /** null = partia bez zegara (wyłączony w config.php albo zaczęta przed jego dodaniem) */
    private ?Clock $clock = null;
    /** Zegar dla nowych partii i czas żądania, patrz tick(); nie są zapisywane. */
    private ?Clock $newClock = null;
    private int $now = 0;

    public function __construct()
    {
        $this->board = new Board();
    }

    public function board(): Board
    {
        return $this->board;
    }

    public function status(): string
    {
        return $this->status;
    }

    public function result(): ?string
    {
        return $this->result;
    }

    /** @return string[] */
    public function moves(): array
    {
        return $this->moves;
    }

    /** Kolor na posunięciu. */
    public function turn(): string
    {
        return $this->board->turn() === 'w' ? 'white' : 'black';
    }

    /**
     * Wywołaj na początku każdego żądania, przed ruchem: ustala bieżący czas i kończy partię,
     * jeśli komuś skończył się czas (nie ma procesu w tle, który by to zrobił).
     *
     * @param ?Clock $newClock ustawiony zegar dla nowych partii; null = gra bez zegara
     * @param int $now czas w milisekundach
     */
    public function tick(?Clock $newClock, int $now): void
    {
        $this->newClock = $newClock;
        $this->now = $now;
        if ($this->status === self::WAITING) {
            $this->clock = $newClock === null ? null : clone $newClock;
        }
        $flagged = $this->clock?->flagged($now);
        if ($flagged !== null) {
            $this->clock->stop($now);
            $this->status = self::FINISHED;
            $this->result = $this->hasBareKing($flagged === 'white' ? 'black' : 'white')
                ? 'draw by timeout, no mating material'
                : 'timeout';
        }
    }

    /** @return ?array<string,mixed> */
    public function clockView(): ?array
    {
        return $this->clock?->view($this->now);
    }

    /**
     * Zbite bierki według ich koloru, od najcenniejszych, np. ['white' => ['N', 'P'], 'black' => []].
     * Liczone z pozycji i promocji (promowany pionek nie jest zbity), więc nie trzeba ich zapisywać.
     *
     * @return array<string,string[]>
     */
    public function captured(): array
    {
        $start = ['Q' => 1, 'R' => 2, 'B' => 2, 'N' => 2, 'P' => 8];
        $expected = ['white' => $start, 'black' => $start];
        foreach ($this->moves as $i => $move) {
            if ($move[0] === 'P' && in_array($move[4], ['1', '8'], true)) {
                $color = $i % 2 === 0 ? 'white' : 'black';
                $expected[$color]['P']--;
                $expected[$color][$move[5] ?? 'Q']++;
            }
        }

        $captured = ['white' => [], 'black' => []];
        foreach ($expected as $color => $counts) {
            foreach ($counts as $type => $count) {
                $left = count($this->board->find($color === 'white' ? $type : strtolower($type)));
                array_push($captured[$color], ...array_fill(0, max(0, $count - $left), $type));
            }
        }

        return $captured;
    }

    /** Sam król nie może dać mata, więc przekroczenie czasu przez przeciwnika to remis (FIDE 6.9). */
    private function hasBareKing(string $color): bool
    {
        foreach (['Q', 'R', 'B', 'N', 'P'] as $type) {
            if ($this->board->find($color === 'white' ? $type : strtolower($type)) !== []) {
                return false;
            }
        }

        return true;
    }

    /** Klawisz PAUSE / RESUME; przed pierwszym ruchem i po końcu partii nic nie robi. */
    public function togglePause(): void
    {
        $this->status = match ($this->status) {
            self::PLAYING => self::PAUSED,
            self::PAUSED => self::PLAYING,
            default => $this->status,
        };
        if ($this->status === self::PLAYING) {
            $this->clock?->start($this->turn(), $this->now);
        } else {
            $this->clock?->stop($this->now);
        }
    }

    /** Klawisz RESET: bierki na start. */
    public function reset(): void
    {
        $this->board = new Board();
        $this->status = self::WAITING;
        $this->moves = [];
        $this->result = null;
        $this->clock = $this->newClock === null ? null : clone $this->newClock;
    }

    /**
     * @param string $move np. "QA2A3", promocja "PE7E8N"
     * @throws IllegalMove
     */
    public function move(string $color, string $move): void
    {
        if (!in_array($this->status, [self::WAITING, self::PLAYING], true)) {
            throw new IllegalMove('game is ' . $this->status);
        }
        if ($color !== $this->turn()) {
            throw new IllegalMove('not your turn');
        }
        $this->board->move(
            $move[0],
            Board::square(substr($move, 1, 2)),
            Board::square(substr($move, 3, 2)),
            substr($move, 5)
        );
        $this->moves[] = $move;
        $this->result = $this->board->result();
        $this->status = $this->result === null ? self::PLAYING : self::FINISHED;
        if ($this->status === self::PLAYING) {
            $this->clock?->press($color, $this->now);
        } else {
            $this->clock?->stop($this->now);
        }
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'result' => $this->result,
            'moves' => $this->moves,
            'board' => $this->board->toArray(),
            'clock' => $this->clock?->toArray(),
        ];
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $game = new self();
        $game->status = $data['status'];
        $game->result = $data['result'];
        $game->moves = $data['moves'];
        $game->board = Board::fromArray($data['board']);
        // Stan zapisany przed dodaniem zegara nie ma tego pola.
        $game->clock = isset($data['clock']) ? Clock::fromArray($data['clock']) : null;

        return $game;
    }
}
