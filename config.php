<?php

/** Konfiguracja. Wartości zależne od maszyny można nadpisać w config.local.php (poza gitem). */
$config = [
    // Port publiczny tunelu, jeśli strona jest za tunelem (np. SSH): po nim w nagłówku Host
    // poznajemy gości z internetu. Pusty = bez tunelu. Ustaw w config.local.php.
    'tunnel_port' => '',
    // Stan partii. Katalog musi być zapisywalny dla Apache (grupa www-data).
    'state_file' => __DIR__ . '/data/state.json',
];

$local = __DIR__ . '/config.local.php';

return is_file($local) ? array_merge($config, require $local) : $config;
