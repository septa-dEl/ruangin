<?php

// Titik masuk Vercel (vercel-php). Filesystem Vercel hanya-baca kecuali /tmp, jadi direktori
// storage Laravel (LARAVEL_STORAGE_PATH=/tmp/storage) dibuat dulu setiap instance mulai.
foreach (['app/private', 'framework/cache', 'framework/sessions', 'framework/views', 'logs'] as $dir) {
    $path = '/tmp/storage/' . $dir;
    if (! is_dir($path)) {
        @mkdir($path, 0775, true);
    }
}

require __DIR__ . '/../public/index.php';
