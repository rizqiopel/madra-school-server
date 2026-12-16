import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowUpCircle,
    Check,
    Cloud,
    Copy,
    ExternalLink,
    Heart,
    Info,
    Play,
    QrCode,
    RefreshCw,
    Server,
    ShieldAlert,
    Square,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import type {
    AppMetaProps,
    UpdateCheckResult,
} from '@/components/sidebar-app-meta';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import {
    index as serverIndex,
    port as serverPort,
    start as serverStart,
    stop as serverStop,
} from '@/routes/system/server';
import type { BreadcrumbItem } from '@/types';

type ServerStatus = {
    running: boolean;
    binary_available: boolean;
    binary_path: string;
    ip: string;
    port: number;
    url: string;
    qr_svg: string;
    firewall_command: string;
};

type TunnelStatus = {
    binary_available: boolean;
    binary_path: string;
    running: boolean;
    mode: string;
    has_token: boolean;
    custom_url: string;
    public_url: string | null;
};

type Props = {
    server: ServerStatus;
    tunnel: TunnelStatus;
    status?: string;
    error?: string;
};

export default function ServerPanel({ server, tunnel, status, error }: Props) {
    const [copiedUrl, setCopiedUrl] = useState(false);
    const [copiedFirewall, setCopiedFirewall] = useState(false);
    const [copiedTunnelUrl, setCopiedTunnelUrl] = useState(false);
    const [busyAction, setBusyAction] = useState<
        'start' | 'stop' | 'tunnel-start' | 'tunnel-stop' | null
    >(null);
    const { appMeta } = usePage<{ appMeta?: AppMetaProps }>().props;
    const [updateResult, setUpdateResult] = useState<UpdateCheckResult | null>(
        null,
    );
    const [checkingUpdate, setCheckingUpdate] = useState(false);

    const handleCheckUpdate = async () => {
        setCheckingUpdate(true);
        try {
            const res = await fetch('/system/update-check?force=1', {
                headers: { Accept: 'application/json' },
            });
            if (res.ok) {
                const data = (await res.json()) as UpdateCheckResult;
                setUpdateResult(data);
            }
        } catch {
            setUpdateResult({
                status: 'offline',
                has_update: false,
                current_version: appMeta?.version ?? '0.1.0-beta.2',
                latest_version: null,
                release_name: null,
                release_url: appMeta?.releases_url ?? '#',
                published_at: null,
                checked_at: new Date().toISOString(),
            });
        } finally {
            setCheckingUpdate(false);
        }
    };

    const { data, setData, patch, processing, errors } = useForm({
        port: String(server.port),
    });

    const tunnelForm = useForm({
        mode: tunnel.mode === 'token' ? 'token' : 'quick',
        token: '',
        custom_url: tunnel.custom_url ?? '',
    });

    const copyText = async (
        text: string,
        type: 'url' | 'firewall' | 'tunnel',
    ) => {
        try {
            await navigator.clipboard.writeText(text);
            if (type === 'url') {
                setCopiedUrl(true);
                setTimeout(() => setCopiedUrl(false), 2000);
            } else if (type === 'tunnel') {
                setCopiedTunnelUrl(true);
                setTimeout(() => setCopiedTunnelUrl(false), 2000);
            } else {
                setCopiedFirewall(true);
                setTimeout(() => setCopiedFirewall(false), 2000);
            }
        } catch {
            // Clipboard API may be restricted in non-HTTPS LAN browsers.
        }
    };

    const handleStart = () => {
        setBusyAction('start');
        router.post(
            serverStart.url(),
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusyAction(null),
            },
        );
    };

    const handleStop = () => {
        setBusyAction('stop');
        router.post(
            serverStop.url(),
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusyAction(null),
            },
        );
    };

    const handlePortSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        patch(serverPort.url(), { preserveScroll: true });
    };

    const handleTunnelConfigSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        tunnelForm.post('/system/server/tunnel/config', {
            preserveScroll: true,
            onSuccess: () => tunnelForm.setData('token', ''),
        });
    };

    const handleTunnelStart = () => {
        setBusyAction('tunnel-start');
        router.post(
            '/system/server/tunnel/start',
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusyAction(null),
            },
        );
    };

    const handleTunnelStop = () => {
        setBusyAction('tunnel-stop');
        router.post(
            '/system/server/tunnel/stop',
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusyAction(null),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Panel Server LAN" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Panel Server LAN
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola akses multi-user Wi-Fi sekolah (FrankenPHP) dan
                        bagikan alamat server ke guru &amp; siswa.
                    </p>
                </div>
                <Button
                    variant="outline"
                    size="sm"
                    onClick={() =>
                        router.reload({ only: ['server'], preserveUrl: true })
                    }
                >
                    <RefreshCw className="mr-2 h-4 w-4" />
                    Muat Ulang Status
                </Button>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            {error && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    {error}
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <div className="flex items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <Server className="h-5 w-5 text-primary" />
                                <CardTitle>Status Server FrankenPHP</CardTitle>
                            </div>
                            <Badge
                                variant={
                                    server.running ? 'default' : 'secondary'
                                }
                            >
                                {server.running ? 'Aktif (LAN)' : 'Berhenti'}
                            </Badge>
                        </div>
                        <CardDescription>
                            Server HTTP paralel untuk melayani HP siswa &amp;
                            laptop guru di jaringan Wi-Fi sekolah.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-5">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="rounded-lg border p-3.5">
                                <p className="text-xs text-muted-foreground">
                                    IP LAN Terdeteksi
                                </p>
                                <p className="mt-1 font-mono text-lg font-semibold">
                                    {server.ip}
                                </p>
                            </div>
                            <div className="rounded-lg border p-3.5">
                                <p className="text-xs text-muted-foreground">
                                    Alamat Akses Guru / Siswa
                                </p>
                                <div className="mt-1 flex items-center justify-between gap-2">
                                    <span className="truncate font-mono text-sm font-semibold">
                                        {server.url}
                                    </span>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="sm"
                                        onClick={() =>
                                            copyText(server.url, 'url')
                                        }
                                    >
                                        {copiedUrl ? (
                                            <Check className="h-4 w-4 text-green-600" />
                                        ) : (
                                            <Copy className="h-4 w-4" />
                                        )}
                                    </Button>
                                </div>
                            </div>
                        </div>

                        {!server.binary_available && (
                            <div className="rounded-lg border border-amber-500/40 bg-amber-500/10 p-3.5 text-sm text-amber-800 dark:text-amber-300">
                                <p className="font-medium">
                                    Binary FrankenPHP belum ditemukan
                                </p>
                                <p className="mt-1 text-xs">
                                    Letakkan file binary di:{' '}
                                    <code className="font-mono">
                                        {server.binary_path}
                                    </code>
                                </p>
                            </div>
                        )}

                        <div className="flex flex-wrap items-center gap-3">
                            <Button
                                type="button"
                                onClick={handleStart}
                                disabled={
                                    server.running ||
                                    !server.binary_available ||
                                    busyAction !== null
                                }
                            >
                                {busyAction === 'start' ? (
                                    <Spinner />
                                ) : (
                                    <Play className="mr-2 h-4 w-4" />
                                )}
                                Mulai Server LAN
                            </Button>

                            <Button
                                type="button"
                                variant="destructive"
                                onClick={handleStop}
                                disabled={
                                    !server.running || busyAction !== null
                                }
                            >
                                {busyAction === 'stop' ? (
                                    <Spinner />
                                ) : (
                                    <Square className="mr-2 h-4 w-4" />
                                )}
                                Hentikan Server
                            </Button>
                        </div>

                        <form
                            onSubmit={handlePortSubmit}
                            className="flex flex-col gap-3 border-t pt-4 sm:flex-row sm:items-end"
                        >
                            <div className="grid flex-1 gap-2">
                                <Label htmlFor="port">
                                    Port Server LAN (Default: 3001)
                                </Label>
                                <Input
                                    id="port"
                                    type="number"
                                    min={1024}
                                    max={65535}
                                    value={data.port}
                                    onChange={(e) =>
                                        setData('port', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.port} />
                            </div>
                            <Button type="submit" disabled={processing}>
                                {processing && <Spinner />}
                                Simpan Port
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <QrCode className="h-5 w-5 text-primary" />
                            <CardTitle>QR Code Akses LAN</CardTitle>
                        </div>
                        <CardDescription>
                            Scan dari kamera HP guru/siswa yang terhubung ke
                            Wi-Fi sekolah.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="flex flex-col items-center gap-3">
                        <div className="rounded-xl border bg-white p-3">
                            <img
                                src={server.qr_svg}
                                alt={`QR Code ${server.url}`}
                                className="h-48 w-48"
                            />
                        </div>
                        <p className="font-mono text-xs text-muted-foreground">
                            {server.url}
                        </p>
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <div className="flex flex-wrap items-center justify-between gap-2">
                        <div className="flex items-center gap-2">
                            <Cloud className="h-5 w-5 text-sky-600" />
                            <CardTitle>
                                Cloudflare Tunnel (Akses Internet Opsional)
                            </CardTitle>
                        </div>
                        <Badge
                            variant={tunnel.running ? 'default' : 'secondary'}
                        >
                            {tunnel.running ? 'Tunnel Aktif' : 'Nonaktif'}
                        </Badge>
                    </div>
                    <CardDescription>
                        Buka akses sementara dari luar jaringan sekolah tanpa IP
                        Publik / port forwarding router menggunakan sidecar{' '}
                        <code className="font-mono">cloudflared</code>. Server
                        LAN tetap berjalan offline-first saat tunnel dimatikan.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    {!tunnel.binary_available && (
                        <div className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-xs text-amber-900 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-200">
                            Binary{' '}
                            <code className="font-mono">
                                {tunnel.binary_path}
                            </code>{' '}
                            belum tersedia. Letakkan file{' '}
                            <code className="font-mono">cloudflared.exe</code>{' '}
                            di folder <code className="font-mono">bin/</code>{' '}
                            untuk mengaktifkan tunnel.
                        </div>
                    )}

                    {tunnel.running && tunnel.public_url && (
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-sky-300 bg-sky-50 p-3 dark:border-sky-800 dark:bg-sky-950/30">
                            <div className="min-w-0">
                                <div className="text-xs text-muted-foreground">
                                    URL Publik Aktif
                                </div>
                                <a
                                    href={tunnel.public_url}
                                    target="_blank"
                                    rel="noreferrer"
                                    className="inline-flex items-center gap-1 font-mono text-sm font-semibold text-sky-700 hover:underline dark:text-sky-300"
                                >
                                    {tunnel.public_url}
                                    <ExternalLink className="h-3.5 w-3.5" />
                                </a>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    copyText(tunnel.public_url ?? '', 'tunnel')
                                }
                            >
                                {copiedTunnelUrl ? (
                                    <>
                                        <Check className="mr-1.5 h-3.5 w-3.5 text-green-600" />
                                        Tersalin
                                    </>
                                ) : (
                                    <>
                                        <Copy className="mr-1.5 h-3.5 w-3.5" />
                                        Salin URL
                                    </>
                                )}
                            </Button>
                        </div>
                    )}

                    <form
                        onSubmit={handleTunnelConfigSubmit}
                        className="grid gap-4 md:grid-cols-3"
                    >
                        <div className="min-w-0 space-y-1.5">
                            <Label>Mode Tunnel</Label>
                            <Select
                                value={tunnelForm.data.mode}
                                onValueChange={(v) =>
                                    tunnelForm.setData('mode', v)
                                }
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="quick">
                                        Quick Tunnel (Gratis trycloudflare.com)
                                    </SelectItem>
                                    <SelectItem value="token">
                                        Named Tunnel (Domain Madrasah + Token)
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <InputError message={tunnelForm.errors.mode} />
                        </div>

                        {tunnelForm.data.mode === 'token' && (
                            <>
                                <div className="min-w-0 space-y-1.5">
                                    <Label htmlFor="tunnel_token">
                                        Token Cloudflare{' '}
                                        {tunnel.has_token && (
                                            <span className="text-xs text-emerald-600">
                                                (tersimpan)
                                            </span>
                                        )}
                                    </Label>
                                    <Input
                                        id="tunnel_token"
                                        type="password"
                                        placeholder={
                                            tunnel.has_token
                                                ? 'Kosongkan jika tidak diubah'
                                                : 'eyJhIjoi...'
                                        }
                                        value={tunnelForm.data.token}
                                        onChange={(e) =>
                                            tunnelForm.setData(
                                                'token',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={tunnelForm.errors.token}
                                    />
                                </div>
                                <div className="min-w-0 space-y-1.5">
                                    <Label htmlFor="tunnel_custom_url">
                                        URL Domain Publik (Opsional)
                                    </Label>
                                    <Input
                                        id="tunnel_custom_url"
                                        placeholder="https://madra.sekolah.sch.id"
                                        value={tunnelForm.data.custom_url}
                                        onChange={(e) =>
                                            tunnelForm.setData(
                                                'custom_url',
                                                e.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={tunnelForm.errors.custom_url}
                                    />
                                </div>
                            </>
                        )}

                        <div className="flex flex-wrap items-end gap-2 md:col-span-3">
                            <Button
                                type="submit"
                                variant="outline"
                                disabled={tunnelForm.processing}
                            >
                                Simpan Konfigurasi Tunnel
                            </Button>
                            {!tunnel.running ? (
                                <Button
                                    type="button"
                                    onClick={handleTunnelStart}
                                    disabled={
                                        !tunnel.binary_available ||
                                        busyAction !== null
                                    }
                                >
                                    {busyAction === 'tunnel-start' ? (
                                        <Spinner className="mr-2 h-4 w-4" />
                                    ) : (
                                        <Play className="mr-2 h-4 w-4" />
                                    )}
                                    Nyalakan Tunnel
                                </Button>
                            ) : (
                                <Button
                                    type="button"
                                    variant="destructive"
                                    onClick={handleTunnelStop}
                                    disabled={busyAction !== null}
                                >
                                    {busyAction === 'tunnel-stop' ? (
                                        <Spinner className="mr-2 h-4 w-4" />
                                    ) : (
                                        <Square className="mr-2 h-4 w-4" />
                                    )}
                                    Matikan Tunnel
                                </Button>
                            )}
                        </div>
                    </form>
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <div className="flex items-center gap-2">
                        <ShieldAlert className="h-5 w-5 text-amber-600" />
                        <CardTitle>
                            Panduan Izin Windows Firewall (Port {server.port})
                        </CardTitle>
                    </div>
                    <CardDescription>
                        Jika HP di Wi-Fi sekolah tidak dapat membuka{' '}
                        <code className="font-mono">{server.url}</code>,
                        jalankan perintah berikut di Command Prompt / PowerShell
                        (Run as Administrator):
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <div className="flex items-center justify-between gap-2 rounded-lg bg-muted p-3 font-mono text-xs">
                        <code className="overflow-x-auto">
                            {server.firewall_command}
                        </code>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                copyText(server.firewall_command, 'firewall')
                            }
                        >
                            {copiedFirewall ? (
                                <>
                                    <Check className="mr-1.5 h-3.5 w-3.5 text-green-600" />
                                    Tersalin
                                </>
                            ) : (
                                <>
                                    <Copy className="mr-1.5 h-3.5 w-3.5" />
                                    Salin
                                </>
                            )}
                        </Button>
                    </div>
                </CardContent>
            </Card>

            {appMeta && (
                <Card>
                    <CardHeader>
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <div className="flex items-center gap-2">
                                <Info className="h-5 w-5 text-primary" />
                                <CardTitle>
                                    Versi Aplikasi, Pembaruan &amp; Dukungan
                                </CardTitle>
                            </div>
                            <Badge variant="outline" className="font-mono">
                                MADRA {appMeta.release_tag}
                            </Badge>
                        </div>
                        <CardDescription>
                            Dari Operator untuk Madrasah Indonesia. Pemeriksaan
                            pembaruan bersifat opsional (membutuhkan koneksi
                            internet) — aplikasi tetap berjalan 100% offline
                            tanpa pengecekan ini.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {updateResult && (
                            <div
                                className={`flex flex-wrap items-center justify-between gap-3 rounded-lg border p-3 text-sm ${
                                    updateResult.has_update
                                        ? 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200'
                                        : 'border-border bg-muted/40 text-foreground'
                                }`}
                            >
                                <div className="flex items-center gap-2">
                                    {updateResult.has_update ? (
                                        <ArrowUpCircle className="h-4 w-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                                    ) : (
                                        <Check className="h-4 w-4 shrink-0 text-muted-foreground" />
                                    )}
                                    <span>
                                        {updateResult.status ===
                                        'update_available'
                                            ? `Pembaruan tersedia: ${updateResult.release_name ?? `v${updateResult.latest_version}`} (versi terpasang: v${updateResult.current_version}).`
                                            : updateResult.status ===
                                                'up_to_date'
                                              ? `Aplikasi sudah menggunakan versi terbaru (v${updateResult.current_version}).`
                                              : 'Tidak dapat menghubungi GitHub (mode offline / tanpa koneksi internet).'}
                                    </span>
                                </div>
                                {updateResult.has_update && (
                                    <Button asChild size="sm" variant="default">
                                        <a
                                            href={updateResult.release_url}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            Unduh Pembaruan
                                            <ExternalLink className="ml-1.5 h-3.5 w-3.5" />
                                        </a>
                                    </Button>
                                )}
                            </div>
                        )}

                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => void handleCheckUpdate()}
                                disabled={checkingUpdate}
                            >
                                <RefreshCw
                                    className={`mr-1.5 h-3.5 w-3.5 ${checkingUpdate ? 'animate-spin' : ''}`}
                                />
                                {checkingUpdate
                                    ? 'Memeriksa...'
                                    : 'Cek Pembaruan'}
                            </Button>

                            <Button asChild variant="outline" size="sm">
                                <a
                                    href={appMeta.releases_url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Halaman Rilis GitHub
                                    <ExternalLink className="ml-1.5 h-3.5 w-3.5" />
                                </a>
                            </Button>

                            <Button
                                asChild
                                size="sm"
                                variant="secondary"
                                className="border border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200 dark:hover:bg-rose-950/70"
                            >
                                <a
                                    href={appMeta.support_url}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Heart className="mr-1.5 h-3.5 w-3.5 text-rose-500" />
                                    Dukung Pengembang (Trakteer)
                                    <ExternalLink className="ml-1.5 h-3.5 w-3.5" />
                                </a>
                            </Button>
                        </div>
                    </CardContent>
                </Card>
            )}
        </div>
    );
}

ServerPanel.layout = {
    breadcrumbs: [
        {
            title: 'Panel Server LAN',
            href: serverIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
