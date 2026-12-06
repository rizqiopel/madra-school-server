import { Head } from '@inertiajs/react';
import { BrowserQRCodeReader } from '@zxing/browser';
import {
    Camera,
    CameraOff,
    CheckCircle2,
    Keyboard,
    QrCode,
    XCircle,
} from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import type { BreadcrumbItem } from '@/types';

type RecentScan = {
    id: string;
    type: string;
    name: string;
    detail: string;
    status: string;
    check_in: string | null;
    check_out: string | null;
};

type ScanFeedback = {
    ok: boolean;
    action: string;
    status: string;
    message: string;
    person: {
        type: string;
        name: string;
        identifier: string;
        detail: string;
    } | null;
    time: string;
};

type Props = {
    today: string;
    config: {
        student_check_in: string;
        teacher_check_in: string;
        late_tolerance_minutes: number;
    };
    recentScans: RecentScan[];
    todayCounts: { students: number; teachers: number };
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/attendance/scanner' },
    { title: 'Scan Presensi QR', href: '/attendance/scanner' },
];

export default function AttendanceScannerPage({
    today,
    config,
    recentScans: initialScans,
    todayCounts: initialCounts,
}: Props) {
    const [manualCode, setManualCode] = useState('');
    const [processing, setProcessing] = useState(false);
    const [feedback, setFeedback] = useState<ScanFeedback | null>(null);
    const [recentScans, setRecentScans] = useState<RecentScan[]>(initialScans);
    const [counts, setCounts] = useState(initialCounts);
    const [cameraActive, setCameraActive] = useState(false);
    const [cameraError, setCameraError] = useState<string | null>(null);

    const videoRef = useRef<HTMLVideoElement | null>(null);
    const inputRef = useRef<HTMLInputElement | null>(null);
    const controlsRef = useRef<{ stop: () => void } | null>(null);
    const lastScanRef = useRef<{ code: string; at: number }>({
        code: '',
        at: 0,
    });

    const getCsrfToken = () => {
        const meta = document.querySelector<HTMLMetaElement>(
            'meta[name="csrf-token"]',
        );
        return meta?.content ?? '';
    };

    const submitCode = async (rawCode: string) => {
        const code = rawCode.trim();
        if (!code || processing) return;

        const nowMs = Date.now();
        if (
            lastScanRef.current.code === code &&
            nowMs - lastScanRef.current.at < 3000
        ) {
            return;
        }
        lastScanRef.current = { code, at: nowMs };

        setProcessing(true);
        try {
            const res = await fetch('/attendance/scanner/process', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ code }),
            });

            const data = (await res.json()) as ScanFeedback;
            setFeedback(data);

            if (data.ok && data.person) {
                const newEntry: RecentScan = {
                    id: `live-${Date.now()}`,
                    type: data.person.type,
                    name: data.person.name,
                    detail: data.person.detail,
                    status: data.status,
                    check_in: data.action === 'check_in' ? data.time : null,
                    check_out: data.action === 'check_out' ? data.time : null,
                };
                setRecentScans((prev) => [newEntry, ...prev].slice(0, 15));
                if (data.action === 'check_in') {
                    setCounts((prev) => ({
                        students:
                            prev.students +
                            (data.person?.type === 'Siswa' ? 1 : 0),
                        teachers:
                            prev.teachers +
                            (data.person?.type === 'GTK' ? 1 : 0),
                    }));
                }
            }
        } catch {
            setFeedback({
                ok: false,
                action: 'error',
                status: 'error',
                message:
                    'Gagal menghubungi server presensi. Periksa koneksi LAN.',
                person: null,
                time: new Date().toTimeString().slice(0, 5),
            });
        } finally {
            setProcessing(false);
            setManualCode('');
            inputRef.current?.focus();
        }
    };

    const stopCamera = () => {
        controlsRef.current?.stop();
        controlsRef.current = null;
        setCameraActive(false);
    };

    const startCamera = async () => {
        setCameraError(null);
        if (!navigator.mediaDevices?.getUserMedia) {
            setCameraError(
                'Kamera tidak tersedia di browser ini (akses HTTP LAN non-HTTPS dibatasi browser). Gunakan mode USB Scanner / Input Manual di samping.',
            );
            return;
        }

        try {
            setCameraActive(true);
            const reader = new BrowserQRCodeReader();
            const controls = await reader.decodeFromVideoDevice(
                undefined,
                videoRef.current ?? undefined,
                (result) => {
                    if (result) {
                        void submitCode(result.getText());
                    }
                },
            );
            controlsRef.current = controls;
        } catch {
            setCameraActive(false);
            setCameraError(
                'Tidak dapat membuka kamera. Pastikan izin kamera aktif atau gunakan USB Barcode/QR Scanner.',
            );
        }
    };

    useEffect(() => {
        inputRef.current?.focus();
        return () => {
            controlsRef.current?.stop();
        };
    }, []);

    const handleManualSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        void submitCode(manualCode);
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Scan Presensi QR — Akademik & Presensi" />

            <div className="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <QrCode className="h-6 w-6 text-primary" />
                        Scanner Presensi QR (Siswa &amp; GTK)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Tanggal {today} • Jam Masuk Siswa{' '}
                        {config.student_check_in} / GTK{' '}
                        {config.teacher_check_in} (toleransi{' '}
                        {config.late_tolerance_minutes} menit)
                    </p>
                </div>
                <div className="flex gap-2">
                    <Badge variant="default" className="px-3 py-1">
                        Siswa Hadir: {counts.students}
                    </Badge>
                    <Badge variant="secondary" className="px-3 py-1">
                        GTK Hadir: {counts.teachers}
                    </Badge>
                </div>
            </div>

            {feedback && (
                <div
                    className={`flex items-start gap-3 rounded-xl border p-4 ${
                        feedback.ok
                            ? 'border-emerald-300 bg-emerald-50 text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-100'
                            : 'border-amber-300 bg-amber-50 text-amber-900 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-100'
                    }`}
                >
                    {feedback.ok ? (
                        <CheckCircle2 className="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" />
                    ) : (
                        <XCircle className="mt-0.5 h-5 w-5 shrink-0 text-amber-600" />
                    )}
                    <div className="min-w-0 flex-1">
                        <div className="font-semibold">{feedback.message}</div>
                        {feedback.person && (
                            <div className="text-xs opacity-80">
                                {feedback.person.type} •{' '}
                                {feedback.person.identifier} •{' '}
                                {feedback.person.detail}
                            </div>
                        )}
                    </div>
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <div className="space-y-4 rounded-xl border bg-card p-5">
                    <div className="flex items-center justify-between">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <Camera className="h-4 w-4 text-primary" />
                            Kamera QR Scanner
                        </h2>
                        {cameraActive ? (
                            <Button
                                size="sm"
                                variant="destructive"
                                onClick={stopCamera}
                            >
                                <CameraOff className="mr-1.5 h-4 w-4" />
                                Matikan Kamera
                            </Button>
                        ) : (
                            <Button
                                size="sm"
                                onClick={() => void startCamera()}
                            >
                                <Camera className="mr-1.5 h-4 w-4" />
                                Aktifkan Kamera
                            </Button>
                        )}
                    </div>

                    <div className="relative aspect-video overflow-hidden rounded-lg border bg-muted/40">
                        <video
                            ref={videoRef}
                            className={`h-full w-full object-cover ${cameraActive ? 'block' : 'hidden'}`}
                            muted
                            playsInline
                        />
                        {!cameraActive && (
                            <div className="flex h-full flex-col items-center justify-center p-4 text-center text-xs text-muted-foreground">
                                <QrCode className="mb-2 h-10 w-10 opacity-40" />
                                Klik &ldquo;Aktifkan Kamera&rdquo; untuk
                                memindai kartu QR, atau gunakan USB Barcode/QR
                                Scanner di bawah.
                            </div>
                        )}
                    </div>

                    {cameraError && (
                        <p className="text-xs text-amber-600 dark:text-amber-400">
                            {cameraError}
                        </p>
                    )}

                    <form
                        onSubmit={handleManualSubmit}
                        className="space-y-2 border-t pt-4"
                    >
                        <div className="flex items-center gap-1.5 text-sm font-medium">
                            <Keyboard className="h-4 w-4 text-primary" />
                            Mode USB Barcode Scanner / Input Manual
                        </div>
                        <div className="flex gap-2">
                            <Input
                                ref={inputRef}
                                value={manualCode}
                                onChange={(e) => setManualCode(e.target.value)}
                                placeholder="Arahkan USB scanner atau ketik NISM / NISN / NIP lalu Enter..."
                                autoComplete="off"
                            />
                            <Button type="submit" disabled={processing}>
                                {processing ? '...' : 'Catat'}
                            </Button>
                        </div>
                    </form>
                </div>

                <div className="space-y-3 rounded-xl border bg-card p-5">
                    <h2 className="font-semibold">
                        Aktivitas Presensi Hari Ini (Terbaru)
                    </h2>
                    <div className="max-h-[420px] divide-y overflow-y-auto rounded-lg border">
                        {recentScans.length === 0 ? (
                            <div className="p-6 text-center text-sm text-muted-foreground">
                                Belum ada presensi tercatat hari ini.
                            </div>
                        ) : (
                            recentScans.map((scan) => (
                                <div
                                    key={scan.id}
                                    className="flex items-center justify-between gap-2 p-3 text-sm"
                                >
                                    <div className="min-w-0">
                                        <div className="flex items-center gap-1.5">
                                            <Badge
                                                variant="outline"
                                                className="text-[10px]"
                                            >
                                                {scan.type}
                                            </Badge>
                                            <span className="truncate font-medium">
                                                {scan.name}
                                            </span>
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {scan.detail}
                                        </div>
                                    </div>
                                    <div className="shrink-0 text-right">
                                        <Badge
                                            variant={
                                                scan.status === 'terlambat'
                                                    ? 'destructive'
                                                    : 'default'
                                            }
                                        >
                                            {scan.status}
                                        </Badge>
                                        <div className="mt-0.5 font-mono text-[11px] text-muted-foreground">
                                            {scan.check_in
                                                ? `IN ${scan.check_in}`
                                                : ''}
                                            {scan.check_out
                                                ? ` • OUT ${scan.check_out}`
                                                : ''}
                                        </div>
                                    </div>
                                </div>
                            ))
                        )}
                    </div>
                </div>
            </div>
        </div>
    );
}

AttendanceScannerPage.layout = {
    breadcrumbs,
};
