# Chess — zasady kodu

Szachy na stronie dla 2 graczy (ludzie albo maszyny/agenci sterujący stroną). Hobby: bez logowania i szyfrowania (decyzja użytkownika).
Stack: czysty PHP 8.5 + HTML/CSS/JS na Apache, bez bazy, zależności i demona.
**Bez własnych portów i nowych tuneli** (decyzja użytkownika): wszystko idzie przez Apache; port tunelu jest w `config.local.php`.
**Bez komend w adresie i bez "łączenia" graczy** (decyzja użytkownika): komendy wpisuje się w polach po lewej stronie szachownicy, górne = białe, dolne = czarne.
Teksty na ekranie (także INFO i komunikaty błędów) tylko po angielsku; komentarze w kodzie po polsku. README po angielsku i polsku.
Cała strona ma się mieścić na jednym ekranie bez przewijania (rozmiar szachownicy: `--board` w `assets/style.css`).
Partię zaczyna pierwszy ruch białych; nie ma PLAY ani wyboru koloru, gracze umawiają się sami.

- `index.php` + `assets/` strona; co 500 ms pyta `api.php` (format żądań opisany w tym pliku).
- Ruch myszką (`assets/app.js`) wysyła zwykłą komendę z pola danego koloru; koloru zajętego przez inny komputer myszką ruszyć nie można.
- `info.php` opis dla programów (curl); po zmianie API lub pól odpowiedzi popraw też tę stronę.
- `src/Board.php` zasady szachów, `src/Game.php` stan partii, `src/Clock.php` zegar (bez procesu w tle: koniec czasu sprawdza `Game::tick()` przy każdym żądaniu), `src/Protocol.php` komendy graczy (opis: stała `HELP`), `src/Room.php` partia + komputery graczy, `src/Visitor.php` IP i program gościa, `src/Store.php` plik z blokadą.
- `data/state.json` stan (poza gitem); katalog `data/` musi mieć zapis dla grupy www-data.
- `config.php` ustawienia; nadpisania w `config.local.php` (poza gitem).

Pułapka: przez tunel każdy gość ma REMOTE_ADDR tej maszyny, więc pokazujemy "internet (tunnel)" zamiast IP.

Testy (można równolegle): `php tests/rules.php`, `php tests/protocol.php`.
