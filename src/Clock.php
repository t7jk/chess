<?php

declare(strict_types=1);

namespace Chess;

/**
 * Zegar szachowy z dodawaniem czasu po ruchu (np. 15+10). Czas w milisekundach.
 *
 * Nie ma procesu w tle: pamiętamy czas pozostały w chwili $since i liczymy resztę
 * przy odczycie, więc samo odpytywanie serwera nie zmienia zapisanego stanu.
 */
final class Clock
{
    /** @var array<string,int> kolor => czas pozostały w chwili $since */
    private array $remaining;
    /** Kolor, którego czas biegnie; null = zegar stoi. */
    private ?string $running = null;
    private int $since = 0;

    public function __construct(int $initial, private int $increment)
    {
        $this->remaining = ['white' => $initial, 'black' => $initial];
    }

    public function remaining(string $color, int $now): int
    {
        $used = $color === $this->running ? max(0, $now - $this->since) : 0;

        return max(0, $this->remaining[$color] - $used);
    }

    /** Kolor, któremu skończył się czas. */
    public function flagged(int $now): ?string
    {
        return $this->running !== null && $this->remaining($this->running, $now) === 0 ? $this->running : null;
    }

    public function start(string $color, int $now): void
    {
        $this->stop($now);
        $this->running = $color;
        $this->since = $now;
    }

    public function stop(int $now): void
    {
        if ($this->running !== null) {
            $this->remaining[$this->running] = $this->remaining($this->running, $now);
        }
        $this->running = null;
    }

    /** Gracz wykonał ruch: dostaje dodatek i rusza czas przeciwnika. */
    public function press(string $color, int $now): void
    {
        // Pierwszy ruch białych dopiero uruchamia zegar, więc nie ma za co dodawać czasu.
        if ($this->running === $color) {
            $this->stop($now);
            $this->remaining[$color] += $this->increment;
        }
        $this->start($color === 'white' ? 'black' : 'white', $now);
    }

    /** @return array{white:int,black:int,running:?string,increment:int} */
    public function view(int $now): array
    {
        return [
            'white' => $this->remaining('white', $now),
            'black' => $this->remaining('black', $now),
            'running' => $this->running,
            'increment' => $this->increment,
        ];
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'remaining' => $this->remaining,
            'running' => $this->running,
            'since' => $this->since,
            'increment' => $this->increment,
        ];
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $clock = new self(0, $data['increment']);
        $clock->remaining = $data['remaining'];
        $clock->running = $data['running'];
        $clock->since = $data['since'];

        return $clock;
    }
}
