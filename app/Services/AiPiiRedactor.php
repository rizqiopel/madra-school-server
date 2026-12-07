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
            // NIK / 16-digit national ID
            '/\b\d{16}\b/' => '[NIK_DISAMARKAN]',
            // Indonesian phone numbers (+62 / 62 / 08...)
            '/(?:\+62|62|0)8\d{7,12}\b/' => '[HP_DISAMARKAN]',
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
