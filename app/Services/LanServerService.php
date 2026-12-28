<?php

namespace App\Services;

use App\Models\SystemSetting;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Native\Desktop\Facades\ChildProcess;
use Symfony\Component\Process\Process;

class LanServerService
{
    public const DEFAULT_PORT = 3001;

    private const SETTING_PORT_KEY = 'lan_port';

    private const CHILD_PROCESS_ALIAS = 'frankenphp-lan';

    /**
     * Ekstensi dinamis Windows yang dibutuhkan FrankenPHP untuk melayani MADRA.
     *
     * @var list<string>
     */
    private const WINDOWS_REQUIRED_EXTENSIONS = [
        'pdo_sqlite',
        'sqlite3',
        'fileinfo',
        'zip',
        'mbstring',
        'openssl',
        'curl',
        'gd',
        'intl',
        'sodium',
    ];

    public function getPort(): int
    {
        $raw = SystemSetting::getValue(self::SETTING_PORT_KEY, (string) self::DEFAULT_PORT);
        $port = is_numeric($raw) ? (int) $raw : self::DEFAULT_PORT;

        return ($port >= 1024 && $port <= 65535) ? $port : self::DEFAULT_PORT;
    }

    public function setPort(int $port): void
    {
        SystemSetting::setValue(self::SETTING_PORT_KEY, (string) $port);
    }

    public function binaryPath(): string
    {
        $binaryName = PHP_OS_FAMILY === 'Windows' ? 'frankenphp.exe' : 'frankenphp';

        return base_path('bin'.DIRECTORY_SEPARATOR.$binaryName);
    }

    public function hasBinary(): bool
    {
        return File::exists($this->binaryPath());
    }

    public function detectLanIp(): string
    {
        $candidates = [];

        $hostIps = gethostbynamel(gethostname() ?: 'localhost');
        if (is_array($hostIps)) {
            $candidates = array_merge($candidates, $hostIps);
        }

        foreach ($candidates as $ip) {
            if ($this->isPrivateLanIpv4($ip)) {
                return $ip;
            }
        }

        foreach ($candidates as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && ! str_starts_with($ip, '127.')) {
                return $ip;
            }
        }

        return '127.0.0.1';
    }

    public function serverUrl(?string $ip = null, ?int $port = null): string
    {
        $resolvedIp = $ip ?? $this->detectLanIp();
        $resolvedPort = $port ?? $this->getPort();

        return "http://{$resolvedIp}:{$resolvedPort}";
    }

    public function generateQrCodeSvg(string $url): string
    {
        $options = new QROptions([
            'outputInterface' => QRMarkupSVG::class,
            'outputBase64' => true,
            'scale' => 6,
            'quietzoneSize' => 2,
        ]);

        return (string) (new QRCode($options))->render($url);
    }

    public function isRunning(?int $port = null): bool
    {
        $targetPort = $port ?? $this->getPort();

        $socket = @fsockopen('127.0.0.1', $targetPort, $errno, $errstr, 0.25);
        if (is_resource($socket)) {
            fclose($socket);

            return true;
        }

        return false;
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function start(): array
    {
        $port = $this->getPort();

        if ($this->isRunning($port)) {
            return [
                'ok' => true,
                'message' => "Server LAN sudah berjalan pada port {$port}.",
            ];
        }

        if (! $this->hasBinary()) {
            return [
                'ok' => false,
                'message' => 'Binary FrankenPHP belum ditemukan di '.$this->binaryPath().'. Unduh frankenphp.exe dan letakkan di folder bin/.',
            ];
        }

        $command = [
            $this->binaryPath(),
            'php-server',
            '--listen',
            "0.0.0.0:{$port}",
            '--root',
            public_path(),
        ];

        $env = $this->runtimeEnvironment();

        try {
            if ($this->isRunningInsideNativePhp()) {
                ChildProcess::start(
                    cmd: $command,
                    alias: self::CHILD_PROCESS_ALIAS,
                    cwd: base_path(),
                    env: $env,
                    persistent: true,
                );
            } else {
                $this->startDetachedFallback($command, $env);
            }

            return [
                'ok' => true,
                'message' => "Server LAN FrankenPHP berhasil dijalankan pada port {$port}.",
            ];
        } catch (\Throwable $e) {
            Log::error('Gagal menjalankan server LAN FrankenPHP.', [
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'Gagal menjalankan server LAN: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array{ok: bool, message: string}
     */
    public function stop(): array
    {
        try {
            if ($this->isRunningInsideNativePhp()) {
                ChildProcess::stop(self::CHILD_PROCESS_ALIAS);
            }

            $pidFile = $this->pidFilePath();
            if (File::exists($pidFile)) {
                $pid = trim((string) File::get($pidFile));
                if (ctype_digit($pid)) {
                    $killCmd = PHP_OS_FAMILY === 'Windows'
                        ? ['taskkill', '/PID', $pid, '/T', '/F']
                        : ['kill', '-15', $pid];
                    (new Process($killCmd))->run();
                }

                File::delete($pidFile);
            }

            return [
                'ok' => true,
                'message' => 'Server LAN FrankenPHP berhasil dihentikan.',
            ];
        } catch (\Throwable $e) {
            Log::error('Gagal menghentikan server LAN FrankenPHP.', [
                'message' => $e->getMessage(),
            ]);

            return [
                'ok' => false,
                'message' => 'Gagal menghentikan server LAN: '.$e->getMessage(),
            ];
        }
    }

    /**
     * @return array{
     *     running: bool,
     *     binary_available: bool,
     *     binary_path: string,
     *     ip: string,
     *     port: int,
     *     url: string,
     *     qr_svg: string,
     *     firewall_command: string,
     * }
     */
    public function status(): array
    {
        $ip = $this->detectLanIp();
        $port = $this->getPort();
        $url = $this->serverUrl($ip, $port);

        return [
            'running' => $this->isRunning($port),
            'binary_available' => $this->hasBinary(),
            'binary_path' => $this->binaryPath(),
            'ip' => $ip,
            'port' => $port,
            'url' => $url,
            'qr_svg' => $this->generateQrCodeSvg($url),
            'firewall_command' => "netsh advfirewall firewall add rule name=\"MADRA School Server (LAN {$port})\" dir=in action=allow protocol=TCP localport={$port}",
        ];
    }

    protected function isPrivateLanIpv4(string $ip): bool
    {
        if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            return false;
        }

        return str_starts_with($ip, '192.168.')
            || str_starts_with($ip, '10.')
            || (bool) preg_match('/^172\.(1[6-9]|2\d|3[0-1])\./', $ip);
    }

    protected function isRunningInsideNativePhp(): bool
    {
        return (bool) config('nativephp-internal.running', false);
    }

    /**
     * Siapkan environment runtime untuk proses FrankenPHP, termasuk php.ini
     * dinamis di Windows agar extension_dir selalu menunjuk ke folder bin/ext
     * instalasi aktif (bukan path hardcoded dari mesin build).
     *
     * @return array<string, string>
     */
    public function runtimeEnvironment(): array
    {
        $env = [
            'MADRA_LAN_SERVER' => '1',
        ];

        $iniDir = $this->ensureRuntimePhpIni();
        if ($iniDir !== null) {
            $env['PHPRC'] = $iniDir;
        }

        return $env;
    }

    public function ensureRuntimePhpIni(?string $extensionDir = null): ?string
    {
        $resolvedExtDir = $extensionDir ?? $this->extensionDirectory();
        if ($resolvedExtDir === '' || ! File::isDirectory($resolvedExtDir)) {
            return null;
        }

        $iniDir = $this->runtimePhpIniDirectory();
        File::ensureDirectoryExists($iniDir);

        $lines = [
            '; Auto-generated by MADRA LanServerService — do not hardcode build paths.',
            'extension_dir = "'.str_replace('"', '\"', $resolvedExtDir).'"',
        ];

        foreach (self::WINDOWS_REQUIRED_EXTENSIONS as $extension) {
            if (File::exists($resolvedExtDir.DIRECTORY_SEPARATOR."php_{$extension}.dll")) {
                $lines[] = "extension={$extension}";
            }
        }

        File::put(
            $iniDir.DIRECTORY_SEPARATOR.'php.ini',
            implode(PHP_EOL, $lines).PHP_EOL,
        );

        return $iniDir;
    }

    public function extensionDirectory(): string
    {
        return base_path('bin'.DIRECTORY_SEPARATOR.'ext');
    }

    protected function runtimePhpIniDirectory(): string
    {
        return storage_path('framework'.DIRECTORY_SEPARATOR.'frankenphp');
    }

    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $env
     */
    protected function startDetachedFallback(array $command, array $env = []): void
    {
        if (PHP_OS_FAMILY === 'Windows') {
            $binary = array_shift($command);
            $argString = implode(' ', array_map(fn (string $arg): string => '"'.str_replace('"', '\"', $arg).'"', $command));
            $envPrefix = '';
            foreach ($env as $key => $value) {
                if (preg_match('/^[A-Za-z_][A-Za-z0-9_]*$/', $key) === 1) {
                    $escapedValue = str_replace("'", "''", $value);
                    $envPrefix .= "\$env:{$key} = '{$escapedValue}'; ";
                }
            }
            $psCommand = "{$envPrefix}\$p = Start-Process -FilePath '{$binary}' -ArgumentList '{$argString}' -WorkingDirectory '".base_path()."' -WindowStyle Hidden -PassThru; \$p.Id";
            $process = new Process(['powershell', '-NoProfile', '-Command', $psCommand]);
            $process->run();

            $pid = trim($process->getOutput());
            if (ctype_digit($pid)) {
                File::put($this->pidFilePath(), $pid);
            }

            return;
        }

        $process = new Process($command, base_path(), $env);
        $process->disableOutput();
        $process->start();

        if ($process->getPid() !== null) {
            File::put($this->pidFilePath(), (string) $process->getPid());
        }
    }

    protected function pidFilePath(): string
    {
        return storage_path('framework'.DIRECTORY_SEPARATOR.'lan-server.pid');
    }
}
