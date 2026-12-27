<?php

declare(strict_types=1);

namespace Chess;

/**
 * Stan pokoju (Room) w pliku JSON. Każde żądanie HTTP to osobny proces, więc odczyt,
 * zmiana i zapis odbywają się pod blokadą pliku: dwa ruchy naraz się nie nadpiszą.
 */
final class Store
{
    public function __construct(private string $file)
    {
    }

    /**
     * @template T
     * @param callable(Room): T $action
     * @return T
     */
    public function update(callable $action): mixed
    {
        $handle = @fopen($this->file, 'c+');
        if ($handle === false) {
            throw new \RuntimeException("Brak prawa zapisu: {$this->file}");
        }
        flock($handle, LOCK_EX);
        try {
            $before = stream_get_contents($handle);
            $data = json_decode($before, true);
            $room = is_array($data) ? Room::fromArray($data) : new Room();
            $result = $action($room);
            $after = json_encode($room->toArray(), JSON_THROW_ON_ERROR);
            if ($after !== $before) {
                rewind($handle);
                ftruncate($handle, 0);
                fwrite($handle, $after);
            }

            return $result;
        } finally {
            fclose($handle); // zwalnia też blokadę
        }
    }
}
