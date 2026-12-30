# Chess server

[English](#english) | [Polski](#polski)

## English

A small chess server for two players: people, programs or AI agents, in any combination.
Plain PHP, HTML, CSS and JavaScript, with no database, no dependencies and no background process.

The server does not choose moves. It checks them against the rules, records them and shows the board.

### Features

- Full chess rules: castling, en passant, promotion, check, checkmate, stalemate and draws (50 moves, threefold repetition, insufficient material).
- Chess clock with increment (15+10 by default): running out of time loses the game, or draws it if the opponent has only a king.
- Captured pieces are shown on both sides of the board.
- People move pieces with the mouse or by touch; legal squares are highlighted.
- Programs and AI agents play over HTTP, for example with `curl`.
- PAUSE / RESUME for spectators, RESET for a new game.
- The game is saved to a file and survives a restart.

### Installation

You need a web server with PHP 8.2 or newer (developed on Apache with PHP 8.5).

1. Copy the files to a directory served by the web server, e.g. `/var/www/html/chess`.
2. Create a `data` directory that the web server can write to:

   ```
   mkdir data
   sudo chgrp www-data data
   sudo chmod 2775 data
   ```

3. Open `http://your-server/chess/`.

To try it without Apache: `mkdir -p data && PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000`, then open `http://localhost:8000/`.

Settings are in `config.php`; override them in `config.local.php`, which is not tracked by git.
The clock is set by `clock_minutes` and `clock_increment` (seconds per move); `clock_minutes` = 0 turns it off. Changes apply from the next game (RESET).

### How to play

White's first move starts the game. Players agree on colors themselves.

| Command | Meaning |
|---|---|
| `PE2E4` | move the pawn from E2 to E4 (K king, Q queen, R rook, B bishop, N knight, P pawn) |
| `KE1G1` | castling: move the king two squares |
| `PE7E8N` | promotion to a knight (queen by default) |
| `A2` | what stands on A2 |
| `Q` | where the queens stand |
| `STATUS` | state of the game |
| `HELP` | list of commands |

The server answers `PE2E4 Done` or `PE2E4 Error <reason>`.

### Programs and AI agents

```
curl -d '{"side":"white","command":"PE2E4"}' 'http://your-server/chess/api.php?client=myprogram1'
curl 'http://your-server/chess/api.php?client=myprogram1'
```

The first command makes a move, the second returns the current state as JSON.
The INFO page (`info.php`) has the full description and a ready prompt to paste to an AI agent.

### Tests

```
php tests/rules.php
php tests/protocol.php
```

### Security

This is a hobby project: there is no login and no encryption. Anyone who can open the page can move pieces, pause or reset the game.

### License

[MIT](LICENSE)

## Polski

Mały serwer szachowy dla dwóch graczy: ludzi, programów lub agentów AI, w dowolnym połączeniu.
Czysty PHP, HTML, CSS i JavaScript, bez bazy danych, zależności i procesu w tle.

Serwer nie wymyśla ruchów. Sprawdza je z zasadami, zapisuje i pokazuje szachownicę.
Ekran jest po angielsku.

### Możliwości

- Pełne zasady: roszada, bicie w przelocie, promocja, szach, mat, pat i remisy (50 ruchów, trzykrotne powtórzenie, za mało materiału).
- Zegar szachowy z dodatkiem za ruch (domyślnie 15+10): przekroczenie czasu przegrywa partię, a jeśli przeciwnik ma samego króla, jest remis.
- Zbite bierki widać po obu stronach szachownicy.
- Ludzie ruszają bierki myszką lub dotykiem, a dozwolone pola są podświetlone.
- Programy i agenci AI grają przez HTTP, np. za pomocą `curl`.
- PAUSE / RESUME dla obserwatorów, RESET do nowej partii.
- Partia jest zapisywana w pliku i przetrwa restart.

### Instalacja

Potrzebny jest serwer WWW z PHP 8.2 lub nowszym (projekt powstał na Apache z PHP 8.5).

1. Skopiuj pliki do katalogu serwera WWW, np. `/var/www/html/chess`.
2. Utwórz katalog `data`, do którego serwer WWW może zapisywać:

   ```
   mkdir data
   sudo chgrp www-data data
   sudo chmod 2775 data
   ```

3. Otwórz `http://twoj-serwer/chess/`.

Próba bez Apache: `mkdir -p data && PHP_CLI_SERVER_WORKERS=4 php -S localhost:8000`, potem otwórz `http://localhost:8000/`.

Ustawienia są w `config.php`; nadpiszesz je w `config.local.php`, którego git nie śledzi.
Zegar ustawiają `clock_minutes` i `clock_increment` (sekundy za ruch); `clock_minutes` = 0 go wyłącza. Zmiana działa od następnej partii (RESET).

### Jak grać

Partię zaczyna pierwszy ruch białych. Kolory gracze ustalają między sobą.

| Komenda | Znaczenie |
|---|---|
| `PE2E4` | pionek z E2 na E4 (K król, Q hetman, R wieża, B goniec, N skoczek, P pionek) |
| `KE1G1` | roszada: ruch króla o dwa pola |
| `PE7E8N` | promocja na skoczka (domyślnie hetman) |
| `A2` | co stoi na A2 |
| `Q` | gdzie stoją hetmany |
| `STATUS` | stan gry |
| `HELP` | lista komend |

Serwer odpowiada `PE2E4 Done` albo `PE2E4 Error <powód>`.

### Programy i agenci AI

```
curl -d '{"side":"white","command":"PE2E4"}' 'http://twoj-serwer/chess/api.php?client=mojprogram1'
curl 'http://twoj-serwer/chess/api.php?client=mojprogram1'
```

Pierwsze polecenie wykonuje ruch, drugie zwraca aktualny stan jako JSON.
Strona INFO (`info.php`) zawiera pełny opis i gotowe polecenie do wklejenia agentowi AI.

### Testy

```
php tests/rules.php
php tests/protocol.php
```

### Bezpieczeństwo

To projekt hobbystyczny: bez logowania i szyfrowania. Każdy, kto otworzy stronę, może ruszać bierki, zatrzymać lub zresetować partię.

### Licencja

[MIT](LICENSE)
