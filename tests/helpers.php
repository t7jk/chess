<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    exit;
}

require __DIR__ . '/../src/autoload.php';

$failures = 0;

function check(string $name, mixed $expected, mixed $actual): void
{
    global $failures;
    $ok = $expected === $actual;
    $failures += $ok ? 0 : 1;
    echo ($ok ? 'OK    ' : 'BŁĄD  ') . $name . "\n";
    if (!$ok) {
        echo '      oczekiwano ' . json_encode($expected) . ', jest ' . json_encode($actual) . "\n";
    }
}

function finish(): never
{
    global $failures;
    echo $failures === 0 ? "Wszystko OK\n" : "Błędów: $failures\n";
    exit($failures === 0 ? 0 : 1);
}
