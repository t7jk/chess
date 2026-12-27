<?php

declare(strict_types=1);

namespace Chess;

/**
 * Zasady szachów: położenie bierek, legalność ruchów, koniec partii.
 *
 * Pole to liczba 0..63 (0 = A1, 7 = H1, 63 = H8). Bierka to litera jak w FEN:
 * wielka = biała, mała = czarna, '' = puste pole. Kolor: 'w' albo 'b'.
 */
final class Board
{
    public const START = 'rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR w KQkq - 0 1';

    private const STRAIGHT = [[1, 0], [-1, 0], [0, 1], [0, -1]];
    private const DIAGONAL = [[1, 1], [1, -1], [-1, 1], [-1, -1]];
    private const KNIGHT = [[1, 2], [2, 1], [2, -1], [1, -2], [-1, -2], [-2, -1], [-2, 1], [-1, 2]];

    /** @var string[] */
    private array $squares;
    private string $turn;
    private string $castling;
    /** Pole "za pionem", na którym można bić w przelocie. */
    private ?int $enPassant;
    /** Półruchy od ostatniego bicia lub ruchu pionem (reguła 50 ruchów). */
    private int $halfmoves;
    private int $moveNumber;
    /** @var array<string,int> ile razy wystąpiła pozycja (trzykrotne powtórzenie) */
    private array $repetitions = [];

    public function __construct(string $fen = self::START)
    {
        [$rows, $this->turn, $castling, $ep, $half, $full] = explode(' ', $fen);
        $this->squares = array_fill(0, 64, '');
        foreach (explode('/', $rows) as $i => $row) {
            $square = (7 - $i) * 8;
            foreach (str_split($row) as $char) {
                if (ctype_digit($char)) {
                    $square += (int) $char;
                } else {
                    $this->squares[$square++] = $char;
                }
            }
        }
        $this->castling = $castling === '-' ? '' : $castling;
        $this->enPassant = $ep === '-' ? null : self::square($ep);
        $this->halfmoves = (int) $half;
        $this->moveNumber = (int) $full;
        $this->repetitions[$this->positionKey()] = 1;
    }

    /** @return array<string,mixed> pozycja z historią powtórzeń (samego FEN nie wystarczy) */
    public function toArray(): array
    {
        return ['fen' => $this->fen(), 'repetitions' => $this->repetitions];
    }

    /** @param array<string,mixed> $data */
    public static function fromArray(array $data): self
    {
        $board = new self($data['fen']);
        $board->repetitions = $data['repetitions'];

        return $board;
    }

    /** "A2" -> 8 */
    public static function square(string $name): int
    {
        $name = strtoupper($name);

        return (ord($name[1]) - ord('1')) * 8 + ord($name[0]) - ord('A');
    }

    /** 8 -> "A2" */
    public static function name(int $square): string
    {
        return chr(ord('A') + $square % 8) . (intdiv($square, 8) + 1);
    }

    public function turn(): string
    {
        return $this->turn;
    }

    public function moveNumber(): int
    {
        return $this->moveNumber;
    }

    public function pieceAt(int $square): string
    {
        return $this->squares[$square];
    }

    /** @return int[] pola, na których stoi dana bierka (litera jak w FEN) */
    public function find(string $piece): array
    {
        return array_keys($this->squares, $piece, true);
    }

    /**
     * Wykonuje ruch strony, która jest na posunięciu.
     * Roszada = ruch króla o dwa pola. Promocja bez podanej figury = hetman.
     *
     * @param string $type litera bierki: K Q R B N P
     * @throws IllegalMove gdy ruch jest niezgodny z zasadami
     */
    public function move(string $type, int $from, int $to, string $promotion = ''): void
    {
        $piece = $this->squares[$from];
        if ($piece === '') {
            throw new IllegalMove(self::name($from) . ' is empty');
        }
        if (strtoupper($piece) !== $type) {
            throw new IllegalMove('piece on ' . self::name($from) . ' is not ' . $type);
        }
        if (self::color($piece) !== $this->turn) {
            throw new IllegalMove('piece on ' . self::name($from) . ' is not yours');
        }
        $promotes = $type === 'P' && in_array(intdiv($to, 8), [0, 7], true);
        if ($promotion !== '' && !$promotes) {
            throw new IllegalMove('promotion not allowed here');
        }
        if (!in_array($to, $this->targets($from), true)) {
            throw new IllegalMove('illegal move');
        }
        if (!$this->isSafe($from, $to)) {
            throw new IllegalMove('king would be in check');
        }

        $this->apply($from, $to, $promotion ?: 'Q');
        if ($this->halfmoves === 0) {
            // Po biciu lub ruchu pionem wcześniejsze pozycje nie mogą się powtórzyć.
            $this->repetitions = [];
        }
        $key = $this->positionKey();
        $this->repetitions[$key] = ($this->repetitions[$key] ?? 0) + 1;
    }

    /** @return array<array{int,int,string}> wszystkie legalne ruchy: [z, na, promocja] */
    public function legalMoves(): array
    {
        $moves = [];
        foreach ($this->squares as $from => $piece) {
            if ($piece === '' || self::color($piece) !== $this->turn) {
                continue;
            }
            foreach ($this->targets($from) as $to) {
                if (!$this->isSafe($from, $to)) {
                    continue;
                }
                $promotes = strtoupper($piece) === 'P' && in_array(intdiv($to, 8), [0, 7], true);
                foreach ($promotes ? ['Q', 'R', 'B', 'N'] : [''] as $promotion) {
                    $moves[] = [$from, $to, $promotion];
                }
            }
        }

        return $moves;
    }

    /** @return string[] nazwy pól, na które wolno teraz ruszyć bierką z danego pola */
    public function targetNames(int $square): array
    {
        $moves = array_filter($this->legalMoves(), fn (array $move) => $move[0] === $square);

        // Promocja daje cztery ruchy na to samo pole.
        return array_values(array_unique(array_map(fn (array $move) => self::name($move[1]), $moves)));
    }

    public function inCheck(): bool
    {
        return $this->kingAttacked($this->turn);
    }

    /** Powód zakończenia partii albo null, gdy gra toczy się dalej. */
    public function result(): ?string
    {
        if ($this->legalMoves() === []) {
            return $this->inCheck() ? 'checkmate' : 'stalemate';
        }

        return match (true) {
            $this->halfmoves >= 100 => 'draw by 50-move rule',
            max($this->repetitions) >= 3 => 'draw by repetition',
            $this->insufficientMaterial() => 'draw by insufficient material',
            default => null,
        };
    }

    public function fen(): string
    {
        $rows = [];
        for ($rank = 7; $rank >= 0; $rank--) {
            $row = '';
            for ($file = 0; $file < 8; $file++) {
                $row .= $this->squares[$rank * 8 + $file] ?: '1';
            }
            // Kolejne puste pola ("111") zapisuje się w FEN jako ich liczbę ("3").
            $rows[] = preg_replace_callback('/1+/', fn ($m) => (string) strlen($m[0]), $row);
        }

        return implode(' ', [
            implode('/', $rows),
            $this->turn,
            $this->castling ?: '-',
            $this->enPassant === null ? '-' : strtolower(self::name($this->enPassant)),
            $this->halfmoves,
            $this->moveNumber,
        ]);
    }

    private static function color(string $piece): string
    {
        return ctype_upper($piece) ? 'w' : 'b';
    }

    private static function opposite(string $color): string
    {
        return $color === 'w' ? 'b' : 'w';
    }

    /** Pole przesunięte o wektor albo null, gdy wychodzi poza szachownicę. */
    private static function shift(int $square, int $files, int $ranks): ?int
    {
        $file = $square % 8 + $files;
        $rank = intdiv($square, 8) + $ranks;

        return $file < 0 || $file > 7 || $rank < 0 || $rank > 7 ? null : $rank * 8 + $file;
    }

    /** @return int[] pola osiągalne wg ruchu bierki, bez sprawdzania szacha własnego króla */
    private function targets(int $from): array
    {
        $piece = $this->squares[$from];

        return match (strtoupper($piece)) {
            'P' => $this->pawnTargets($from),
            'N' => $this->pieceTargets($from, self::KNIGHT, false),
            'B' => $this->pieceTargets($from, self::DIAGONAL, true),
            'R' => $this->pieceTargets($from, self::STRAIGHT, true),
            'Q' => $this->pieceTargets($from, [...self::STRAIGHT, ...self::DIAGONAL], true),
            'K' => [
                ...$this->pieceTargets($from, [...self::STRAIGHT, ...self::DIAGONAL], false),
                ...$this->castlingTargets($from),
            ],
        };
    }

    /**
     * @param array<array{int,int}> $directions
     * @param bool $slides true = bierka idzie dowolnie daleko (goniec, wieża, hetman)
     * @return int[]
     */
    private function pieceTargets(int $from, array $directions, bool $slides): array
    {
        $own = self::color($this->squares[$from]);
        $targets = [];
        foreach ($directions as [$files, $ranks]) {
            $to = $from;
            while (($to = self::shift($to, $files, $ranks)) !== null) {
                $piece = $this->squares[$to];
                if ($piece === '' || self::color($piece) !== $own) {
                    $targets[] = $to;
                }
                if ($piece !== '' || !$slides) {
                    break;
                }
            }
        }

        return $targets;
    }

    /** @return int[] */
    private function pawnTargets(int $from): array
    {
        $color = self::color($this->squares[$from]);
        $step = $color === 'w' ? 1 : -1;
        $startRank = $color === 'w' ? 1 : 6;
        $targets = [];

        $one = self::shift($from, 0, $step);
        if ($one !== null && $this->squares[$one] === '') {
            $targets[] = $one;
            $two = self::shift($from, 0, 2 * $step);
            if (intdiv($from, 8) === $startRank && $this->squares[$two] === '') {
                $targets[] = $two;
            }
        }
        foreach ([-1, 1] as $side) {
            $to = self::shift($from, $side, $step);
            if ($to === null) {
                continue;
            }
            $piece = $this->squares[$to];
            if (($piece !== '' && self::color($piece) !== $color) || ($piece === '' && $to === $this->enPassant)) {
                $targets[] = $to;
            }
        }

        return $targets;
    }

    /** @return int[] pola docelowe króla przy roszadzie (prawo do roszady, wolna droga, brak szacha) */
    private function castlingTargets(int $from): array
    {
        $color = self::color($this->squares[$from]);
        $enemy = self::opposite($color);
        $targets = [];
        foreach (['K' => [1, [1, 2]], 'Q' => [-1, [-1, -2, -3]]] as $side => [$direction, $mustBeEmpty]) {
            $right = $color === 'w' ? $side : strtolower($side);
            if (!str_contains($this->castling, $right)) {
                continue;
            }
            foreach ($mustBeEmpty as $offset) {
                if ($this->squares[$from + $offset] !== '') {
                    continue 2;
                }
            }
            // Pole docelowe sprawdza później isSafe(), tu: pole startowe i pośrednie.
            if (!$this->isAttacked($from, $enemy) && !$this->isAttacked($from + $direction, $enemy)) {
                $targets[] = $from + 2 * $direction;
            }
        }

        return $targets;
    }

    /** Czy po ruchu własny król nie jest szachowany. */
    private function isSafe(int $from, int $to): bool
    {
        $after = clone $this;
        $after->apply($from, $to, 'Q');

        return !$after->kingAttacked($this->turn);
    }

    private function kingAttacked(string $color): bool
    {
        $king = $this->find($color === 'w' ? 'K' : 'k')[0];

        return $this->isAttacked($king, self::opposite($color));
    }

    /** Szuka napastnika, idąc od pola w kierunkach, z których mógłby uderzyć. */
    private function isAttacked(int $square, string $by): bool
    {
        $pawnRank = $by === 'w' ? -1 : 1;
        $pawns = [[-1, $pawnRank], [1, $pawnRank]];

        return $this->sees($square, $pawns, false, 'P', $by)
            || $this->sees($square, self::KNIGHT, false, 'N', $by)
            || $this->sees($square, self::DIAGONAL, true, 'BQ', $by)
            || $this->sees($square, self::STRAIGHT, true, 'RQ', $by)
            || $this->sees($square, [...self::STRAIGHT, ...self::DIAGONAL], false, 'K', $by);
    }

    /** @param array<array{int,int}> $directions */
    private function sees(int $square, array $directions, bool $slides, string $types, string $color): bool
    {
        foreach ($directions as [$files, $ranks]) {
            $at = $square;
            while (($at = self::shift($at, $files, $ranks)) !== null) {
                $piece = $this->squares[$at];
                if ($piece !== '') {
                    if (self::color($piece) === $color && str_contains($types, strtoupper($piece))) {
                        return true;
                    }
                    break;
                }
                if (!$slides) {
                    break;
                }
            }
        }

        return false;
    }

    /** Przestawia bierki bez sprawdzania zasad i oddaje posunięcie przeciwnikowi. */
    private function apply(int $from, int $to, string $promotion): void
    {
        $piece = $this->squares[$from];
        $type = strtoupper($piece);
        $isCapture = $this->squares[$to] !== '';

        $this->squares[$to] = $piece;
        $this->squares[$from] = '';

        if ($type === 'P') {
            if ($to === $this->enPassant) {
                // Zbity pion stoi obok: rząd pola startowego, kolumna docelowego.
                $this->squares[intdiv($from, 8) * 8 + $to % 8] = '';
            }
            if (in_array(intdiv($to, 8), [0, 7], true)) {
                $this->squares[$to] = $this->turn === 'w' ? $promotion : strtolower($promotion);
            }
        }
        if ($type === 'K' && abs($to - $from) === 2) {
            $rookFrom = $to > $from ? $from + 3 : $from - 4;
            $this->squares[intdiv($from + $to, 2)] = $this->squares[$rookFrom];
            $this->squares[$rookFrom] = '';
        }

        // Ruch z pola króla/wieży albo bicie na nim odbiera prawo do roszady.
        $rights = [0 => 'Q', 4 => 'KQ', 7 => 'K', 56 => 'q', 60 => 'kq', 63 => 'k'];
        $lost = str_split(($rights[$from] ?? '') . ($rights[$to] ?? ''));
        $this->castling = str_replace($lost, '', $this->castling);

        $this->enPassant = $type === 'P' && abs($to - $from) === 16 ? intdiv($from + $to, 2) : null;
        $this->halfmoves = $type === 'P' || $isCapture ? 0 : $this->halfmoves + 1;
        if ($this->turn === 'b') {
            $this->moveNumber++;
        }
        $this->turn = self::opposite($this->turn);
    }

    /** Pozycja bez liczników; bicie w przelocie liczy się tylko, gdy jest naprawdę możliwe. */
    private function positionKey(): string
    {
        $parts = array_slice(explode(' ', $this->fen()), 0, 3);
        foreach ($this->enPassant === null ? [] : $this->legalMoves() as [$from, $to]) {
            if ($to === $this->enPassant && strtoupper($this->squares[$from]) === 'P') {
                $parts[] = self::name($to);
                break;
            }
        }

        return implode(' ', $parts);
    }

    /** Król na króla, ewentualnie z jedną lekką figurą. */
    private function insufficientMaterial(): bool
    {
        $others = array_filter($this->squares, fn ($p) => $p !== '' && strtoupper($p) !== 'K');

        return $others === []
            || (count($others) === 1 && in_array(strtoupper(reset($others)), ['B', 'N'], true));
    }
}
