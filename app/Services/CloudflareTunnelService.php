<?php

namespace App\Services;

use App\Models\SystemSetting;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;

class CloudflareTunnelService
{
    public const SETTING_MODE = 'tunnel_mode';

    public const SETTING_TOKEN = 'tunnel_token';

    public const SETTING_CUSTOM_URL = 'tunnel_custom_url';

    public const SETTING_LAST_URL = 'tunnel_last_url';

    public function binaryPath(): string
    {
        $name = PHP_OS_FAMILY === 'Windows' ? 'cloudflared.exe' : 'cloudflared';

        return base_path('bin'.DIRECTORY_SEPARATOR.$name);
    }

    public function hasBinary(): bool
    {
        return File::exists($this->binaryPath());
    }

    /**
     * @return array{
     *     binary_available: bool,
     *     binary_path: string,
     *     running: bool,
     *     mode: string,
     *     has_token: bool,
     *     custom_url: string,
     *     public_url: string|null
     * }
     */
    public function status(): array
    {
        $mode = SystemSetting::getValue(self::SETTING_MODE, 'quick') ?? 'quick';
        $token = SystemSetting::getValue(self::SETTING_TOKEN, '') ?? '';
        $customUrl = SystemSetting::getValue(self::SETTING_CUSTOM_URL, '') ?? '';
        $running = $this->isRunning();
        $publicUrl = $running ? $this->detectPublicUrl($mode, $customUrl) : null;

        return [
            'binary_available' => $this->hasBinary(),
            'binary_path' => $this->binaryPath(),
            'running' => $running,
            'mode' => in_array($mode, ['quick', 'token'], true) ? $mode : 'quick',
            'has_token' => trim($token) !== '',
            'custom_url' => $customUrl,
            'public_url' => $publicUrl,
        ];
    }

    public function saveConfig(string $mode, ?string $token = null, ?string $customUrl = null): void
    {
        SystemSetting::setValue(self::SETTING_MODE, in_array($mode, ['quick', 'token'], true) ? $mode : 'quick');
        if ($token !== null && trim($token) !== '') {
            SystemSetting::setValue(self::SETTING_TOKEN, trim($token));
        }
        if ($customUrl !== null) {
            SystemSetting::setValue(self::SETTING_CUSTOM_URL, trim($customUrl));
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function start(int $lanPort): array
    {
        if (! $this->hasBinary()) {
            return [
                'ok' => false,
                'message' => 'Binary cloudflared belum ditemukan di '.$this->binaryPath().'. Letakkan cloudflared.exe di folder bin/.',
            ];
        }

        if ($this->isRunning()) {
            return [
                'ok' => true,
                'message' => 'Cloudflare Tunnel sudah aktif.',
            ];
        }

        $mode = SystemSetting::getValue(self::SETTING_MODE, 'quick') ?? 'quick';
        $token = trim((string) (SystemSetting::getValue(self::SETTING_TOKEN, '') ?? ''));

        if ($mode === 'token' && $token === '') {
            return [
                'ok' => false,
                'message' => 'Token Cloudflare Named Tunnel belum diisi.',
            ];
        }

        $logPath = $this->logPath();
        File::ensureDirectoryExists(dirname($logPath));
        File::put($logPath, '');

        try {
            $binary = $this->binaryPath();
            if ($mode === 'token') {
                $args = "tunnel --no-autoupdate run --token {$token}";
            } else {
                $args = "tunnel --no-autoupdate --url http://127.0.0.1:{$lanPort}";
            }

            if (PHP_OS_FAMILY === 'Windows') {
                $cmd = sprintf('start /B "" "%s" %s > "%s" 2>&1', $binary, $args, $logPath);
                $handle = popen('cmd /C '.$cmd, 'r');
                if (is_resource($handle)) {
                    pclose($handle);
                }
            } else {
                $cmd = sprintf('nohup "%s" %s > "%s" 2>&1 &', $binary, $args, $logPath);
                shell_exec($cmd);
            }

            return [
                'ok' => true,
                'message' => 'Cloudflare Tunnel berhasil dijalankan. Refresh dalam beberapa detik untuk melihat URL publik.',
            ];
        } catch (\Throwable $e) {
            Log::error('Gagal menjalankan Cloudflare Tunnel.', ['error' => $e->getMessage()]);

            return [
                'ok' => false,
                'message' => 'Gagal menjalankan Cloudflare Tunnel: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function stop(): array
    {
        try {
            if (PHP_OS_FAMILY === 'Windows') {
                $process = new Process(['taskkill', '/F', '/IM', 'cloudflared.exe']);
                $process->run();
            } else {
                $process = new Process(['pkill', '-f', 'cloudflared']);
                $process->run();
            }

            SystemSetting::setValue(self::SETTING_LAST_URL, null);

            return [
                'ok' => true,
                'message' => 'Cloudflare Tunnel telah dihentikan.',
            ];
        } catch (\Throwable $e) {
            return [
                'ok' => false,
                'message' => 'Gagal menghentikan Cloudflare Tunnel: '.$e->getMessage(),
            ];
        }
    }

    public function isRunning(): bool
    {
        try {
            if (PHP_OS_FAMILY === 'Windows') {
                $process = new Process(['tasklist', '/FI', 'IMAGENAME eq cloudflared.exe', '/NH']);
                $process->run();

                return str_contains(strtolower($process->getOutput()), 'cloudflared.exe');
            }

            $process = new Process(['pgrep', '-f', 'cloudflared']);
            $process->run();

            return trim($process->getOutput()) !== '';
        } catch (\Throwable) {
            return false;
        }
    }

    private function detectPublicUrl(string $mode, string $customUrl): ?string
    {
        if ($mode === 'token' && trim($customUrl) !== '') {
            return trim($customUrl);
        }

        $logPath = $this->logPath();
        if (is_file($logPath)) {
            $contents = file_get_contents($logPath);
            if (is_string($contents) && preg_match('/https:\/\/[a-z0-9\-]+\.trycloudflare\.com/i', $contents, $matches) === 1) {
                SystemSetting::setValue(self::SETTING_LAST_URL, $matches[0]);

                return $matches[0];
            }
        }

        $cached = SystemSetting::getValue(self::SETTING_LAST_URL);

        return is_string($cached) && trim($cached) !== '' ? trim($cached) : null;
    }

    private function logPath(): string
    {
        return storage_path('logs/cloudflared.log');
    }
}
