<?php

/** Konfiguracja. Wartości zależne od maszyny można nadpisać w config.local.php (poza gitem). */
$config = [
    // Port publiczny tunelu, jeśli strona jest za tunelem (np. SSH): po nim w nagłówku Host
    // poznajemy gości z internetu. Pusty = bez tunelu. Ustaw w config.local.php.
    'tunnel_port' => '',
    // Stan partii. Katalog musi być zapisywalny dla Apache (grupa www-data).
    'state_file' => __DIR__ . '/data/state.json',
    // Zegar: minuty na gracza i sekundy dodawane po każdym ruchu (15+10 = szachy szybkie FIDE,
    // 90+30 = klasyczne, 3+2 = błyskawiczne). 0 minut = gra bez zegara. Działa od nowej partii (RESET).
    'clock_minutes' => 15,
    'clock_increment' => 10,
];

$local = __DIR__ . '/config.local.php';

return is_file($local) ? array_merge($config, require $local) : $config;
