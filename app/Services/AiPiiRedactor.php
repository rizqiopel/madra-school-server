<?php

namespace App\Services;

class AiPiiRedactor
{
    /**
     * Redact sensitive Indonesian PII (NIK 16-digit, phone numbers, email addresses)
     * before sending text to external cloud AI providers.
     *
     * @return array{text: string, redacted: bool}
     */
    public function redact(string $input): array
    {
        $text = $input;
        $redacted = false;

        $patterns = [
            // Email addresses
            '/[a-zA-Z0-9._%+\-]+@[a-zA-Z0-9.\-]+\.[a-zA-Z]{2,}/' => '[EMAIL_DISAMARKAN]',
            // NISM / NIP (18-digit Indonesian student/civil-servant ID)
            '/\b\d{18}\b/' => '[NISM_NIP_DISAMARKAN]',
            // NIK (16-digit national ID)
            '/\b\d{16}\b/' => '[NIK_DISAMARKAN]',
            // Labeled NISN (10-digit)
            '/\b(NISN)\s*[:#\-]?\s*\d{10}\b/i' => '$1 [NISN_DISAMARKAN]',
            // Indonesian phone numbers (+62 / 62 / 08..., with optional spaces/dashes/dots)
            '/(?<!\d)(?:\+62|62|0)[\s.\-]?8(?:\d[\s.\-]?){7,12}\b/' => '[HP_DISAMARKAN]',
        ];

        foreach ($patterns as $pattern => $replacement) {
            $result = preg_replace($pattern, $replacement, $text);
            if ($result !== null && $result !== $text) {
                $text = $result;
                $redacted = true;
            }
        }

        return [
            'text' => $text,
            'redacted' => $redacted,
        ];
    }
}
