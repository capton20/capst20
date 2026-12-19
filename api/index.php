<?php

// Pintu masuk aplikasi di Vercel. Hanya folder /tmp yang bisa ditulis di sana,
// jadi penyimpanan sementara dan cache Laravel diarahkan ke /tmp.
$storage = '/tmp/jogokopi';

foreach (['framework/views', 'framework/cache/data', 'framework/sessions', 'logs', 'bootstrap'] as $dir) {
    if (! is_dir("$storage/$dir")) {
        mkdir("$storage/$dir", 0755, true);
    }
}

$_ENV['LARAVEL_STORAGE_PATH'] = $storage;

foreach (['SERVICES', 'PACKAGES', 'CONFIG', 'ROUTES', 'EVENTS'] as $cache) {
    $_ENV["APP_{$cache}_CACHE"] = "$storage/bootstrap/" . strtolower($cache) . '.php';
}

// Laravel menghitung alamat dari SCRIPT_NAME; samakan dengan public/index.php
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = __DIR__ . '/../public/index.php';

require __DIR__ . '/../public/index.php';
