<?php

declare(strict_types=1);

namespace Chess;

/**
 * Komendy graczy: tekst z pola białych lub czarnych -> tekst odpowiedzi.
 * Wielkość liter bez znaczenia.
 */
final class Protocol
{
    private const PIECES = [
        'K' => 'king', 'Q' => 'queen', 'R' => 'rook', 'B' => 'bishop', 'N' => 'knight', 'P' => 'pawn',
    ];

    private const HELP = <<<'TXT'
        Pieces: K king, Q queen, R rook, B bishop, N knight, P pawn.
        QA2A3  - move queen from A2 to A3. Reply: "QA2A3 Done" or "QA2A3 Error <reason>".
        KE1G1  - castling: move the king two squares.
        PE7E8N - promotion: add Q, R, B or N (default Q).
        PE5D6  - en passant: move the pawn to the square behind the captured pawn.
        A2     - what stands on A2.
        Q      - where queens stand ("-" = none).
        STATUS - state, move number, side to move, check, position (FEN).
        HELP   - this text.
        TXT;

    public function __construct(private Game $game)
    {
    }

    /** @param string $color kolor gracza, który wysłał komendę: 'white' albo 'black' */
    public function handle(string $color, string $line): string
    {
        $command = strtoupper(trim($line));

        return match (true) {
            $command === 'HELP' => self::HELP,
            $command === 'STATUS' => $this->status($color),
            isset(self::PIECES[$command]) => $this->whereIs($command),
            preg_match('/^[A-H][1-8]$/', $command) === 1 => $this->whatIsOn($command),
            preg_match('/^[KQRBNP]([A-H][1-8]){2}[QRBN]?$/', $command) === 1 => $this->move($color, $command),
            // Obcy tekst odsyłamy skrócony i tylko z czytelnych znaków ASCII.
            default => substr(preg_replace('/[^ -~]/', '?', $command), 0, 20) . ' Error unknown command, type HELP',
        };
    }

    private function status(string $color): string
    {
        $board = $this->game->board();

        return sprintf(
            'STATUS %s, move %d, turn %s, you %s, check %s, fen %s',
            $this->game->status(),
            $board->moveNumber(),
            $this->game->turn(),
            $color,
            $board->inCheck() ? 'yes' : 'no',
            $board->fen()
        );
    }

    private function move(string $color, string $command): string
    {
        try {
            $this->game->move($color, $command);
        } catch (IllegalMove $e) {
            return "$command Error " . $e->getMessage();
        }

        $result = $this->game->result();
        if ($result !== null) {
            return "$command Done\nEND $result winner " . ($result === 'checkmate' ? $color : 'none');
        }

        return "$command Done" . ($this->game->board()->inCheck() ? "\nCHECK" : '');
    }

    private function whatIsOn(string $square): string
    {
        $piece = $this->game->board()->pieceAt(Board::square($square));
        if ($piece === '') {
            return "$square empty";
        }

        return sprintf(
            '%s %s %s',
            $square,
            ctype_upper($piece) ? 'white' : 'black',
            self::PIECES[strtoupper($piece)]
        );
    }

    private function whereIs(string $type): string
    {
        $squares = fn (string $piece) => implode(
            ' ',
            array_map(Board::name(...), $this->game->board()->find($piece))
        ) ?: '-';

        return sprintf('%s white %s black %s', $type, $squares($type), $squares(strtolower($type)));
    }
}
