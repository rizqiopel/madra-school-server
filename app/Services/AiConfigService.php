<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

class AiConfigService
{
    public const SETTING_ENABLED = 'ai_enabled';

    public const SETTING_PROVIDER = 'ai_provider';

    public const SETTING_BASE_URL = 'ai_base_url';

    public const SETTING_MODEL = 'ai_model';

    public const SETTING_API_KEY = 'ai_api_key_encrypted';

    public const SETTING_REDACT_PII = 'ai_redact_pii';

    public const SETTING_MAX_TOKENS = 'ai_max_tokens';

    public const SETTING_TIMEOUT = 'ai_timeout_seconds';

    /**
     * @return array<string, array{label: string, base_url: string, default_model: string, is_local: bool}>
     */
    public function presets(): array
    {
        return [
            'ollama' => [
                'label' => 'Ollama (Local LLM di PC/LAN — 100% Offline)',
                'base_url' => 'http://127.0.0.1:11434/v1',
                'default_model' => 'llama3.2',
                'is_local' => true,
            ],
            'lmstudio' => [
                'label' => 'LM Studio (Local OpenAI-Compatible)',
                'base_url' => 'http://127.0.0.1:1234/v1',
                'default_model' => 'local-model',
                'is_local' => true,
            ],
            'openai' => [
                'label' => 'OpenAI (Cloud BYOK)',
                'base_url' => 'https://api.openai.com/v1',
                'default_model' => 'gpt-4o-mini',
                'is_local' => false,
            ],
            'gemini' => [
                'label' => 'Google Gemini (OpenAI-Compatible BYOK)',
                'base_url' => 'https://generativelanguage.googleapis.com/v1beta/openai',
                'default_model' => 'gemini-2.5-flash',
                'is_local' => false,
            ],
            'openrouter' => [
                'label' => 'OpenRouter (Multi-Model BYOK)',
                'base_url' => 'https://openrouter.ai/api/v1',
                'default_model' => 'google/gemini-2.5-flash',
                'is_local' => false,
            ],
            'groq' => [
                'label' => 'Groq (Fast Cloud Inference BYOK)',
                'base_url' => 'https://api.groq.com/openai/v1',
                'default_model' => 'llama-3.3-70b-versatile',
                'is_local' => false,
            ],
            'custom' => [
                'label' => 'Endpoint OpenAI-Compatible Kustom',
                'base_url' => 'http://127.0.0.1:11434/v1',
                'default_model' => 'llama3.2',
                'is_local' => false,
            ],
        ];
    }

    public function isEnabled(): bool
    {
        return (SystemSetting::getValue(self::SETTING_ENABLED, '0') ?? '0') === '1';
    }

    /**
     * @return array{
     *     enabled: bool,
     *     provider: string,
     *     base_url: string,
     *     model: string,
     *     has_api_key: bool,
     *     redact_pii: bool,
     *     max_tokens: int,
     *     timeout: int,
     *     is_local: bool
     * }
     */
    public function publicConfig(): array
    {
        $provider = SystemSetting::getValue(self::SETTING_PROVIDER, 'ollama') ?? 'ollama';
        $presets = $this->presets();
        if (! isset($presets[$provider])) {
            $provider = 'ollama';
        }

        $baseUrl = SystemSetting::getValue(self::SETTING_BASE_URL, $presets[$provider]['base_url'])
            ?? $presets[$provider]['base_url'];
        $model = SystemSetting::getValue(self::SETTING_MODEL, $presets[$provider]['default_model'])
            ?? $presets[$provider]['default_model'];
        $encryptedKey = SystemSetting::getValue(self::SETTING_API_KEY, '') ?? '';
        $redactPii = (SystemSetting::getValue(self::SETTING_REDACT_PII, '1') ?? '1') === '1';
        $maxTokens = max(256, min(4096, (int) (SystemSetting::getValue(self::SETTING_MAX_TOKENS, '1024') ?? '1024')));
        $timeout = max(10, min(120, (int) (SystemSetting::getValue(self::SETTING_TIMEOUT, '45') ?? '45')));

        return [
            'enabled' => $this->isEnabled(),
            'provider' => $provider,
            'base_url' => rtrim(trim($baseUrl), '/'),
            'model' => trim($model),
            'has_api_key' => trim($encryptedKey) !== '',
            'redact_pii' => $redactPii,
            'max_tokens' => $maxTokens,
            'timeout' => $timeout,
            'is_local' => $this->isLocalEndpoint($baseUrl),
        ];
    }

    public function decryptedApiKey(): string
    {
        $encrypted = SystemSetting::getValue(self::SETTING_API_KEY, '') ?? '';
        if (trim($encrypted) === '') {
            return '';
        }

        try {
            return Crypt::decryptString($encrypted);
        } catch (DecryptException) {
            return '';
        }
    }

    /**
     * @param  array{
     *     enabled: bool,
     *     provider: string,
     *     base_url: string,
     *     model: string,
     *     api_key?: string|null,
     *     clear_api_key?: bool,
     *     redact_pii: bool,
     *     max_tokens: int,
     *     timeout: int
     * }  $data
     */
    public function saveConfig(array $data): void
    {
        SystemSetting::setValue(self::SETTING_ENABLED, $data['enabled'] ? '1' : '0');
        SystemSetting::setValue(self::SETTING_PROVIDER, $data['provider']);
        SystemSetting::setValue(self::SETTING_BASE_URL, rtrim(trim($data['base_url']), '/'));
        SystemSetting::setValue(self::SETTING_MODEL, trim($data['model']));
        SystemSetting::setValue(self::SETTING_REDACT_PII, $data['redact_pii'] ? '1' : '0');
        SystemSetting::setValue(self::SETTING_MAX_TOKENS, (string) max(256, min(4096, $data['max_tokens'])));
        SystemSetting::setValue(self::SETTING_TIMEOUT, (string) max(10, min(120, $data['timeout'])));

        if (! empty($data['clear_api_key'])) {
            SystemSetting::setValue(self::SETTING_API_KEY, '');
        } elseif (isset($data['api_key']) && trim($data['api_key']) !== '') {
            SystemSetting::setValue(self::SETTING_API_KEY, Crypt::encryptString(trim($data['api_key'])));
        }
    }

    public function isLocalEndpoint(string $baseUrl): bool
    {
        $host = strtolower(trim((string) parse_url($baseUrl, PHP_URL_HOST), '[]'));
        if ($host === '') {
            return false;
        }

        if (in_array($host, ['localhost', '127.0.0.1', '::1'], true)) {
            return true;
        }

        return str_starts_with($host, '192.168.')
            || str_starts_with($host, '10.')
            || preg_match('/^172\.(1[6-9]|2\d|3[0-1])\./', $host) === 1;
    }
}
