<?php

namespace App\Support;

class WhatsApp
{
    public static function digits(?string $phone): ?string
    {
        if (! filled($phone)) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8') && ! str_starts_with($digits, '62')) {
            $digits = '62'.$digits;
        }

        return $digits !== '' ? $digits : null;
    }

    public static function chatUrl(?string $phone, ?string $message = null): ?string
    {
        $digits = self::digits($phone);

        if (! $digits) {
            return null;
        }

        $url = 'https://wa.me/'.$digits;

        if (filled($message)) {
            $url .= '?text='.rawurlencode(self::sanitizeMessage($message));
        }

        return $url;
    }

    /**
     * Pastikan teks WA aman di URL (hindari emoji/simbol yang sering rusak di wa.me).
     */
    public static function sanitizeMessage(string $message): string
    {
        // Hapus emoji & simbol non-teks yang sering pecah encoding di WhatsApp Web/App.
        $clean = preg_replace('/[\x{1F300}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE00}-\x{FE0F}\x{200D}]/u', '', $message) ?? $message;

        // Ganti dash tipografi yang kadang bermasalah.
        $clean = str_replace(['—', '–', '•'], ['-', '-', '-'], $clean);

        // Rapikan spasi ganda akibat emoji yang dihapus.
        $clean = preg_replace('/[ \t]{2,}/', ' ', $clean) ?? $clean;
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;

        return trim($clean);
    }
}
