<?php

/** Generator ruchów (kilka sekund): php tests/rules.php */

declare(strict_types=1);

require __DIR__ . '/helpers.php';

use Chess\Board;

/** Liczba pozycji po N półruchach; wartości wzorcowe są powszechnie znane ("perft"). */
function perft(Board $board, int $depth): int
{
    if ($depth === 0) {
        return 1;
    }
    $count = 0;
    foreach ($board->legalMoves() as [$from, $to, $promotion]) {
        $next = clone $board;
        $next->move(strtoupper($board->pieceAt($from)), $from, $to, $promotion);
        $count += perft($next, $depth - 1);
    }

    return $count;
}

check('perft: start', 8902, perft(new Board(), 3));
check('perft: roszady, związania', 2039, perft(new Board(
    'r3k2r/p1ppqpb1/bn2pnp1/3PN3/1p2P3/2N2Q1p/PPPBBPPP/R3K2R w KQkq - 0 1'
), 2));
check('perft: bicie w przelocie', 2812, perft(new Board('8/2p5/3p4/KP5r/1R3p1k/8/4P1P1/8 w - - 0 1'), 3));
check('perft: promocje', 9467, perft(new Board(
    'r3k2r/Pppp1ppp/1b3nbN/nP6/BBP1P3/q4N2/Pp1P2PP/R2Q1RK1 w kq - 0 1'
), 3));

finish();
