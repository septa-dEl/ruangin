<?php

declare(strict_types=1);

namespace App\Support;

/** Pemeriksaan murah tanpa LLM: apakah teks keperluan jelas-jelas asal ketik. */
final class PurposeCheck
{
    public static function looksMeaningless(string $text): bool
    {
        $text = trim($text);
        $letters = (string) preg_replace('/[^\p{L}]/u', '', $text);
        $n = mb_strlen($letters);

        if ($n < 3) {
            return true;
        }
        // Satu karakter diulang: "aaaaaa", "!!!!!!".
        if (preg_match('/(.)\1{4,}/u', $text) === 1) {
            return true;
        }
        // Rangkaian huruf nyaris tanpa vokal ("qwrtpsdfgh"); teks Indonesia/Inggris wajar punya vokal ~35-45%.
        if ($n >= 8) {
            $vowels = preg_match_all('/[aiueoAIUEO]/u', $letters);

            return $vowels / $n < 0.2;
        }

        return false;
    }
}
