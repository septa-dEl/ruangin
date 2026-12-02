<?php

// Titik masuk Vercel (vercel-php). Filesystem Vercel hanya-baca kecuali /tmp, jadi direktori
// storage Laravel (LARAVEL_STORAGE_PATH=/tmp/storage) dibuat dulu setiap instance mulai.
foreach (['app/private', 'framework/cache', 'framework/sessions', 'framework/views', 'logs'] as $dir) {
    $path = '/tmp/storage/' . $dir;
    if (! is_dir($path)) {
        @mkdir($path, 0775, true);
    }
}

try {
    require __DIR__ . '/../public/index.php';
} catch (\Throwable $e) {
    // Diagnosa sementara: pesan singkat hanya tampil bila APP_DEBUG=true. Hapus blok ini setelah deploy stabil.
    http_response_code(500);
    header('Content-Type: text/plain; charset=utf-8');
    if (filter_var(getenv('APP_DEBUG'), FILTER_VALIDATE_BOOLEAN)) {
        $prev = $e->getPrevious();
        echo get_class($e) . ': ' . mb_substr($e->getMessage(), 0, 400) . "\n"
            . 'di ' . basename($e->getFile()) . ':' . $e->getLine() . "\n"
            . ($prev ? 'sebab: ' . get_class($prev) . ': ' . mb_substr($prev->getMessage(), 0, 400) . "\n" : '');
    } else {
        echo "Server error\n";
    }
}
