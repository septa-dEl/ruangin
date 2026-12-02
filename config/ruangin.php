<?php

// Salin file ini ke config/ pada project Laravel. Isi NVIDIA_API_KEY di .env (kunci dari build.nvidia.com) untuk
// mengaktifkan pengurai kalimat via LLM; tanpa kunci, sistem memakai pengurai aturan (NF-06).
return [
    // Zona waktu untuk pantauan ruangan (jam sekarang dibandingkan dengan jam sesi kuliah).
    'timezone' => env('RUANGIN_TZ', 'Asia/Jakarta'),

    // Pakai jam peramban (cookie ruangin_clock) sebagai "sekarang"; matikan di produksi bila jam peladen sudah benar.
    'trust_browser_clock' => (bool) env('RUANGIN_TRUST_BROWSER_CLOCK', true),

    // Selisih terbesar (menit) jam peramban terhadap jam peladen yang masih dipercaya; lebih dari itu dianggap
    // palsu atau salah dan dipakai jam peladen. 0 = tanpa batas.
    'clock_max_drift_minutes' => (int) env('RUANGIN_CLOCK_MAX_DRIFT', 60),

    // Pemesanan hanya diterima sampai sekian hari ke depan.
    'booking_horizon_days' => (int) env('BOOKING_HORIZON_DAYS', 180),

    // Validator AI pemesanan (admin hanya memantau).
    'validation' => [
        // Batas pemesanan aktif (menunggu/disetujui) satu pengguna dalam satu minggu pada tanggal yang dipesan.
        'max_active_per_week' => (int) env('BOOKING_MAX_PER_WEEK', 5),
        // LLM hanya boleh menolak bila yakin; di bawah ini hanya ditandai "perlu perhatian".
        'llm_reject_confidence' => (float) env('BOOKING_LLM_REJECT_CONFIDENCE', 0.8),
    ],

    'ai' => [
        // NVIDIA API Catalog (build.nvidia.com), kompatibel OpenAI: POST {base_url}/chat/completions, kunci "nvapi-...".
        'key' => env('NVIDIA_API_KEY'),
        'model' => env('NVIDIA_MODEL', 'meta/llama-3.3-70b-instruct'),
        'base_url' => rtrim((string) env('NVIDIA_BASE_URL', 'https://integrate.api.nvidia.com/v1'), '/'),
        'timeout' => (int) env('AI_TIMEOUT', 8),
        // Narasi laporan bulanan lebih panjang dan jalan di latar belakang, jadi diberi waktu lebih lama.
        'report_timeout' => (int) env('AI_REPORT_TIMEOUT', 30),
        // Batas panggilan LLM per pengguna per menit; lewat batas memakai pengurai aturan.
        'per_minute' => (int) env('AI_PER_MINUTE', 20),
    ],
];
