<?php

/** Strona z szachownicą i polami komend. Stan i komendy obsługuje api.php. */
$version = fn (string $file) => $file . '?v=' . filemtime(__DIR__ . '/' . $file);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>Chess server</title>
  <link rel="stylesheet" href="<?= $version('assets/style.css') ?>">
</head>
<body>
  <main>
    <div class="panel">
      <?php foreach (['white' => ['White', 'Send_W'], 'black' => ['Black', 'Send_B']] as $color => [$name, $send]) : ?>
      <form class="console" id="console-<?= $color ?>" data-side="<?= $color ?>" autocomplete="off">
        <div class="heading">
          <label for="command-<?= $color ?>"><?= $name ?></label>
          <span class="clock" id="clock-<?= $color ?>" role="timer" aria-label="Time left: <?= $name ?>">–:––</span>
        </div>
        <p class="player" id="player-<?= $color ?>">…</p>
        <div class="row">
          <input id="command-<?= $color ?>" name="command" placeholder="Command / help"
            maxlength="20" autocapitalize="characters" spellcheck="false" required>
          <button type="submit"><?= $send ?></button>
        </div>
        <pre class="reply" role="log" aria-label="Replies: <?= $name ?>" tabindex="0"></pre>
      </form>
      <?php endforeach ?>

      <div class="buttons">
        <button type="button" id="pause" data-command="pause" disabled>PAUSE</button>
        <button type="button" id="reset" data-command="reset" disabled>RESET</button>
        <a href="info.php">INFO</a>
      </div>
      <p id="status" role="status">Connecting…</p>

      <ol id="moves" aria-label="Moves" tabindex="0"></ol>
    </div>

    <div id="table">
      <div class="captured" id="captured-white" role="img"></div>
      <div id="board" role="group" aria-label="Chessboard: move with the mouse or a command"></div>
      <div class="captured" id="captured-black" role="img"></div>
    </div>

    <dialog id="promotion" aria-label="Choose a piece">
      <form method="dialog">
        <?php foreach (['Q' => 'Queen', 'R' => 'Rook', 'B' => 'Bishop', 'N' => 'Knight'] as $letter => $name) : ?>
        <button value="<?= $letter ?>"><?= $name ?></button>
        <?php endforeach ?>
      </form>
    </dialog>
  </main>
  <script src="<?= $version('assets/app.js') ?>"></script>
</body>
</html>
