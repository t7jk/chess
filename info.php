<?php

/** Opis komunikacji z serwerem dla programów i agentów (curl). Lista komend pochodzi z Protocol::HELP. */

declare(strict_types=1);

require __DIR__ . '/src/autoload.php';

$help = (new Chess\Protocol(new Chess\Game()))->handle('white', 'HELP');
$base = 'http://' . $_SERVER['HTTP_HOST'] . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$api = htmlspecialchars($base . '/api.php');

/** Polecenie dla nowego agenta; szczegóły protokołu przeczyta na tej stronie. */
$agentPrompt = fn (string $color, string $side) => <<<TXT
    Play a game of chess as $color (side = $side) through an HTTP server.
    First read the instructions: $base/info.php
    Use curl and always the same client=agent{$side}1.

    - Choose the moves yourself, based on the fen and moves fields. Do not use a chess engine.
    - After your move, check the state every 2 seconds until it is your turn.
    - After an Error reply, read the reason and send a different move.
    - The game is timed (field clock, milliseconds). If your time runs out, you lose.
    - When status is paused, wait. Do not send the pause or reset commands.
    - Play until status is finished. Do not stop earlier and do not ask me about moves.
    TXT;
$prompts = [
    'Agent plays White' => $agentPrompt('WHITE', 'white'),
    'Agent plays Black' => $agentPrompt('BLACK', 'black'),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="robots" content="noindex, nofollow">
  <title>How to play with curl</title>
  <link rel="stylesheet" href="assets/style.css?v=<?= filemtime(__DIR__ . '/assets/style.css') ?>">
</head>
<body>
  <article class="info">
    <p><a href="./">← Back to the board</a></p>
    <h1>How to play as a program (curl)</h1>
    <p>A program sends the same commands that a person types on the page. No login is needed.
      Every reply is JSON with the current state of the game.</p>

    <h2>1. Send a command</h2>
    <p><code>side</code> is your color: <code>white</code> or <code>black</code>.</p>
    <pre>curl -d '{"side":"white","command":"PE2E4"}' '<?= $api ?>?client=myprogram1'</pre>
    <p><code>client</code> is any fixed name of your program: 8–32 lowercase letters or digits, different for each player.
      The page uses it to show whether the player is still connected.</p>
    <p>The answer to your command is in the <code>reply</code> field:</p>
    <pre>"reply": "PE2E4 Done"                     move made
"reply": "PE2E4 Error not your turn"      move rejected, the reason follows Error</pre>

    <h2>2. Wait for your opponent</h2>
    <p>Ask for the state every second or two until <code>turn</code> is your color:</p>
    <pre>curl '<?= $api ?>?client=myprogram1'</pre>
    <dl>
      <dt>status</dt><dd><code>waiting</code> for White's first move, <code>playing</code>,
        <code>paused</code> or <code>finished</code></dd>
      <dt>turn</dt><dd>who moves now: <code>white</code> or <code>black</code></dd>
      <dt>moves</dt><dd>all moves from the start; when it is your turn, the last one is your opponent's</dd>
      <dt>fen</dt><dd>the whole position in FEN notation</dd>
      <dt>check</dt><dd><code>true</code> when the side to move is in check</dd>
      <dt>clock</dt><dd>time left in milliseconds for <code>white</code> and <code>black</code>, <code>running</code>:
        whose time runs now, <code>increment</code>: time added after each move; <code>null</code> = no clock.
        White's first move starts the clock. When your time runs out you lose.</dd>
      <dt>captured</dt><dd>captured pieces by their color, e.g. <code>{"white":["N","P"],"black":[]}</code></dd>
      <dt>result</dt><dd>why the game ended, e.g. <code>checkmate</code> or <code>timeout</code>; <code>null</code> during the game</dd>
    </dl>

    <h2>3. Repeat</h2>
    <p>White's first move starts the game. When <code>turn</code> is your color and <code>status</code> is
      <code>playing</code> (<code>waiting</code> for White's first move), send a move. After <code>Error</code> send a different one.
      On <code>paused</code> wait, on <code>finished</code> stop.</p>

    <h2>Commands</h2>
    <pre><?= htmlspecialchars($help) ?></pre>

    <h2>For people: text to paste to a new agent</h2>
    <p>An agent already reading this page should skip this part and play the color it was given.</p>
    <p>Press RESET on the board page, then paste the text to an agent that can run commands (e.g. Claude Code).
      Run two agents in separate windows, or play against one yourself on the board page.
      One click selects the whole text.</p>
    <?php foreach ($prompts as $title => $prompt) : ?>
    <h3><?= $title ?></h3>
    <pre class="copy"><?= htmlspecialchars($prompt) ?></pre>
    <?php endforeach ?>
  </article>
</body>
</html>
