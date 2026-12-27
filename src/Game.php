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

    /** Klawisz PAUSE / RESUME; przed pierwszym ruchem i po końcu partii nic nie robi. */
    public function togglePause(): void
    {
        $this->status = match ($this->status) {
            self::PLAYING => self::PAUSED,
            self::PAUSED => self::PLAYING,
            default => $this->status,
        };
    }

    /** Klawisz RESET: bierki na start. */
    public function reset(): void
    {
        $this->board = new Board();
        $this->status = self::WAITING;
        $this->moves = [];
        $this->result = null;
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
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'status' => $this->status,
            'result' => $this->result,
            'moves' => $this->moves,
            'board' => $this->board->toArray(),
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

        return $game;
    }
}
