import { Head, router, useForm } from '@inertiajs/react';
import {
    Check,
    Copy,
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

type Props = {
    server: ServerStatus;
    status?: string;
    error?: string;
};

export default function ServerPanel({ server, status, error }: Props) {
    const [copiedUrl, setCopiedUrl] = useState(false);
    const [copiedFirewall, setCopiedFirewall] = useState(false);
    const [busyAction, setBusyAction] = useState<'start' | 'stop' | null>(null);

    const { data, setData, patch, processing, errors } = useForm({
        port: String(server.port),
    });

    const copyText = async (text: string, type: 'url' | 'firewall') => {
        try {
            await navigator.clipboard.writeText(text);
            if (type === 'url') {
                setCopiedUrl(true);
                setTimeout(() => setCopiedUrl(false), 2000);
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
