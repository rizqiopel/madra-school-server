import { usePage } from '@inertiajs/react';
import {
    ArrowUpCircle,
    CheckCircle2,
    Download,
    ExternalLink,
    FolderOpen,
    Heart,
    Loader2,
    Play,
    RefreshCw,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import type { Auth } from '@/types';

export interface AppMetaProps {
    version: string;
    release_tag: string;
    support_url: string;
    repository_url: string;
    releases_url: string;
}

export interface UpdateCheckResult {
    status: 'up_to_date' | 'update_available' | 'offline';
    has_update: boolean;
    current_version: string;
    latest_version: string | null;
    release_name: string | null;
    release_url: string;
    published_at: string | null;
    checked_at: string;
    asset_name?: string | null;
    asset_download_url?: string | null;
    asset_size?: number | null;
}

interface UpdateDownloadStatus {
    status: 'idle' | 'downloading' | 'completed' | 'failed';
    filename: string | null;
    downloaded_bytes: number;
    total_bytes: number;
    percent: number;
    saved_path: string | null;
    error: string | null;
    updated_at: string | null;
}

const UPDATE_CHECK_SESSION_KEY = 'madra_update_check_v2';

function formatBytes(bytes: number): string {
    if (!Number.isFinite(bytes) || bytes <= 0) return '0 MB';
    const mb = bytes / (1024 * 1024);
    if (mb >= 1) return `${mb.toFixed(1)} MB`;
    return `${Math.round(bytes / 1024)} KB`;
}

function getCsrfToken(): string {
    const meta = document.querySelector<HTMLMetaElement>(
        'meta[name="csrf-token"]',
    );
    return meta?.content ?? '';
}

export function SidebarAppMeta() {
    const { auth, appMeta } = usePage<{
        auth: Auth;
        appMeta?: AppMetaProps;
    }>().props;

    const roles = auth?.roles ?? (auth?.user?.role ? [auth.user.role] : []);
    const canCheckUpdates =
        roles.includes('super_admin') ||
        roles.includes('operator') ||
        roles.includes('headmaster') ||
        roles.includes('head_of_administration');

    const [updateInfo, setUpdateInfo] = useState<UpdateCheckResult | null>(
        null,
    );
    const [checking, setChecking] = useState(false);
    const [modalOpen, setModalOpen] = useState(false);
    const [downloadState, setDownloadState] =
        useState<UpdateDownloadStatus | null>(null);
    const [isDownloading, setIsDownloading] = useState(false);
    const pollTimerRef = useRef<number | null>(null);

    const stopPolling = useCallback(() => {
        if (pollTimerRef.current !== null) {
            window.clearInterval(pollTimerRef.current);
            pollTimerRef.current = null;
        }
    }, []);

    const fetchDownloadStatus = useCallback(async () => {
        try {
            const res = await fetch('/system/update-download/status', {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) return;
            const data = (await res.json()) as UpdateDownloadStatus;
            setDownloadState(data);
            if (data.status === 'completed' || data.status === 'failed') {
                stopPolling();
                setIsDownloading(false);
            }
        } catch {
            // Ignore transient polling error.
        }
    }, [stopPolling]);

    const runCheck = useCallback(async (force = false) => {
        setChecking(true);
        try {
            const url = force
                ? '/system/update-check?force=1'
                : '/system/update-check';
            const res = await fetch(url, {
                headers: { Accept: 'application/json' },
            });
            if (!res.ok) {
                if (force) {
                    toast.error('Gagal memeriksa pembaruan aplikasi.');
                }
                return;
            }
            const data = (await res.json()) as UpdateCheckResult;
            setUpdateInfo(data);
            try {
                sessionStorage.setItem(
                    UPDATE_CHECK_SESSION_KEY,
                    JSON.stringify(data),
                );
            } catch {
                // Ignore storage quota / private mode restrictions.
            }
            if (force) {
                if (data.has_update) {
                    toast.success(
                        `Pembaruan tersedia: ${data.release_name ?? `v${data.latest_version}`}.`,
                    );
                } else if (data.status === 'up_to_date') {
                    toast.info(
                        `MADRA sudah menggunakan versi terbaru (v${data.current_version}).`,
                    );
                } else {
                    toast.warning(
                        'Tidak dapat menghubungi GitHub (mode offline / tanpa koneksi internet).',
                    );
                }
            }
        } catch {
            if (force) {
                toast.warning(
                    'Tidak dapat menghubungi GitHub (mode offline / tanpa koneksi internet).',
                );
            }
        } finally {
            setChecking(false);
        }
    }, []);

    const startDownload = useCallback(async () => {
        if (isDownloading) return;

        setIsDownloading(true);
        setDownloadState({
            status: 'downloading',
            filename: updateInfo?.asset_name ?? 'installer.exe',
            downloaded_bytes: 0,
            total_bytes: updateInfo?.asset_size ?? 0,
            percent: 0,
            saved_path: null,
            error: null,
            updated_at: null,
        });

        toast.info(
            `Mulai mengunduh pembaruan ${updateInfo?.release_name ?? `v${updateInfo?.latest_version ?? ''}`}...`,
        );

        stopPolling();
        pollTimerRef.current = window.setInterval(() => {
            void fetchDownloadStatus();
        }, 500);

        try {
            const res = await fetch('/system/update-download', {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
            });

            stopPolling();

            if (!res.ok) {
                setIsDownloading(false);
                toast.error('Gagal memulai unduhan pembaruan aplikasi.');
                return;
            }

            const result = (await res.json()) as UpdateDownloadStatus;
            setDownloadState(result);
            setIsDownloading(false);

            if (result.status === 'completed') {
                toast.success(
                    `Unduhan pembaruan selesai: ${result.filename ?? 'installer.exe'}`,
                );
            } else if (result.status === 'failed') {
                toast.error(result.error ?? 'Unduhan pembaruan gagal.');
            }
        } catch {
            stopPolling();
            setIsDownloading(false);
            toast.error('Koneksi terputus saat mengunduh pembaruan aplikasi.');
        }
    }, [fetchDownloadStatus, isDownloading, stopPolling, updateInfo]);

    const handleOpenDownloaded = useCallback(async (runInstaller: boolean) => {
        try {
            const res = await fetch('/system/update-download/open', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ run: runInstaller }),
            });
            const data = (await res.json()) as { ok: boolean; message: string };
            if (data.ok) {
                toast.success(data.message);
            } else {
                toast.error(data.message);
            }
        } catch {
            toast.error('Gagal membuka berkas pembaruan.');
        }
    }, []);

    useEffect(() => {
        if (!canCheckUpdates) {
            return;
        }

        try {
            const cached = sessionStorage.getItem(UPDATE_CHECK_SESSION_KEY);
            if (cached) {
                const parsed = JSON.parse(cached) as UpdateCheckResult;
                setUpdateInfo(parsed);
                return;
            }
        } catch {
            // Fall through to live check.
        }

        void runCheck(false);
    }, [canCheckUpdates, runCheck]);

    useEffect(() => {
        return () => stopPolling();
    }, [stopPolling]);

    if (!appMeta) {
        return null;
    }

    return (
        <div className="space-y-2 px-2 pb-1 group-data-[collapsible=icon]:hidden">
            {canCheckUpdates && updateInfo?.has_update && (
                <button
                    type="button"
                    onClick={() => setModalOpen(true)}
                    className="flex w-full items-center justify-between gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-2 text-left text-xs text-emerald-900 transition-colors hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200 dark:hover:bg-emerald-950/80"
                >
                    <span className="flex min-w-0 items-center gap-1.5 font-medium">
                        {isDownloading ? (
                            <Loader2 className="h-3.5 w-3.5 shrink-0 animate-spin text-emerald-600 dark:text-emerald-400" />
                        ) : (
                            <ArrowUpCircle className="h-3.5 w-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        )}
                        <span className="truncate">
                            {isDownloading
                                ? `Mengunduh ${downloadState?.percent ?? 0}%...`
                                : `Update v${updateInfo.latest_version} tersedia`}
                        </span>
                    </span>
                    <Download className="h-3 w-3 shrink-0 opacity-70" />
                </button>
            )}

            <Dialog open={modalOpen} onOpenChange={setModalOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <ArrowUpCircle className="h-5 w-5 text-emerald-600" />
                            Pembaruan Aplikasi MADRA
                        </DialogTitle>
                        <DialogDescription>
                            Versi terbaru{' '}
                            <strong>v{updateInfo?.latest_version}</strong>{' '}
                            tersedia (saat ini{' '}
                            <strong>v{updateInfo?.current_version}</strong>).
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-3 text-sm">
                        <div className="rounded-lg border bg-muted/30 p-3 text-xs">
                            <p className="font-medium text-foreground">
                                {updateInfo?.release_name ??
                                    `MADRA School Server v${updateInfo?.latest_version ?? ''}`}
                            </p>
                            {updateInfo?.asset_name && (
                                <p className="mt-1 font-mono text-muted-foreground">
                                    {updateInfo.asset_name}
                                    {updateInfo.asset_size
                                        ? ` (${formatBytes(updateInfo.asset_size)})`
                                        : ''}
                                </p>
                            )}
                            <p className="mt-1.5 text-muted-foreground">
                                Data madrasah (database, unggahan, dan backup)
                                tetap aman saat upgrade.
                            </p>
                        </div>

                        {downloadState && downloadState.status !== 'idle' && (
                            <div className="space-y-2 rounded-lg border p-3">
                                <div className="flex items-center justify-between text-xs">
                                    <span className="font-medium">
                                        {downloadState.status === 'downloading'
                                            ? 'Sedang mengunduh installer...'
                                            : downloadState.status ===
                                                'completed'
                                              ? 'Unduhan selesai!'
                                              : 'Unduhan gagal'}
                                    </span>
                                    <span className="font-mono font-semibold tabular-nums">
                                        {downloadState.percent}%
                                    </span>
                                </div>
                                <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                    <div
                                        className={`h-full transition-all duration-300 ${
                                            downloadState.status === 'failed'
                                                ? 'bg-destructive'
                                                : 'bg-emerald-600'
                                        }`}
                                        style={{
                                            width: `${downloadState.percent}%`,
                                        }}
                                    />
                                </div>
                                <p className="text-[11px] text-muted-foreground tabular-nums">
                                    {formatBytes(
                                        downloadState.downloaded_bytes,
                                    )}
                                    {downloadState.total_bytes > 0
                                        ? ` / ${formatBytes(downloadState.total_bytes)}`
                                        : ''}
                                </p>
                                {downloadState.status === 'completed' &&
                                    downloadState.saved_path && (
                                        <div className="space-y-2 pt-1">
                                            <p className="flex items-start gap-1.5 text-xs text-emerald-700 dark:text-emerald-400">
                                                <CheckCircle2 className="mt-0.5 h-3.5 w-3.5 shrink-0" />
                                                <span className="break-all">
                                                    Tersimpan di:{' '}
                                                    {downloadState.saved_path}
                                                </span>
                                            </p>
                                            <div className="flex flex-wrap gap-2">
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    onClick={() =>
                                                        void handleOpenDownloaded(
                                                            true,
                                                        )
                                                    }
                                                >
                                                    <Play className="mr-1.5 h-3.5 w-3.5" />
                                                    Jalankan Installer
                                                </Button>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        void handleOpenDownloaded(
                                                            false,
                                                        )
                                                    }
                                                >
                                                    <FolderOpen className="mr-1.5 h-3.5 w-3.5" />
                                                    Buka Folder
                                                </Button>
                                            </div>
                                        </div>
                                    )}
                                {downloadState.status === 'failed' &&
                                    downloadState.error && (
                                        <p className="text-xs text-destructive">
                                            {downloadState.error}
                                        </p>
                                    )}
                            </div>
                        )}
                    </div>

                    <DialogFooter className="flex-col gap-2 sm:flex-row sm:justify-between">
                        <Button variant="outline" size="sm" asChild>
                            <a
                                href={
                                    updateInfo?.release_url ??
                                    appMeta.releases_url
                                }
                                target="_blank"
                                rel="noreferrer"
                            >
                                <ExternalLink className="mr-1.5 h-3.5 w-3.5" />
                                GitHub Releases
                            </a>
                        </Button>
                        {updateInfo?.asset_download_url && (
                            <Button
                                type="button"
                                size="sm"
                                onClick={() => void startDownload()}
                                disabled={isDownloading}
                            >
                                {isDownloading ? (
                                    <Loader2 className="mr-1.5 h-3.5 w-3.5 animate-spin" />
                                ) : (
                                    <Download className="mr-1.5 h-3.5 w-3.5" />
                                )}
                                {isDownloading
                                    ? `Mengunduh (${downloadState?.percent ?? 0}%)`
                                    : downloadState?.status === 'completed'
                                      ? 'Unduh Ulang (.exe)'
                                      : 'Unduh Pembaruan (.exe)'}
                            </Button>
                        )}
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            <div className="rounded-lg border border-sidebar-border/80 bg-sidebar-accent/40 px-2.5 py-2 text-xs">
                <div className="flex items-center justify-between gap-2">
                    <p className="text-[10px] leading-snug text-muted-foreground">
                        Dari Operator untuk Madrasah Indonesia
                    </p>
                    {canCheckUpdates && (
                        <button
                            type="button"
                            onClick={() => void runCheck(true)}
                            disabled={checking}
                            title="Cek pembaruan aplikasi"
                            className="inline-flex shrink-0 items-center gap-1 rounded px-1 py-0.5 text-[11px] text-muted-foreground transition-colors hover:bg-sidebar-accent hover:text-foreground disabled:opacity-50"
                        >
                            <RefreshCw
                                className={`h-3 w-3 ${checking ? 'animate-spin' : ''}`}
                            />
                            <span>Cek</span>
                        </button>
                    )}
                </div>

                <a
                    href={appMeta.support_url}
                    target="_blank"
                    rel="noreferrer"
                    className="mt-1.5 flex items-center justify-between gap-1.5 rounded-md border border-rose-200/80 bg-rose-50/70 px-2 py-1 text-[11px] font-medium text-rose-800 transition-colors hover:bg-rose-100/80 dark:border-rose-900/60 dark:bg-rose-950/30 dark:text-rose-200 dark:hover:bg-rose-950/60"
                >
                    <span className="flex items-center gap-1.5">
                        <Heart className="h-3 w-3 shrink-0 text-rose-500" />
                        <span>Dukung Pengembang</span>
                    </span>
                    <ExternalLink className="h-3 w-3 shrink-0 opacity-70" />
                </a>
            </div>

            <p className="px-0.5 text-center font-mono text-[10px] text-muted-foreground/80">
                MADRA {appMeta.release_tag}
            </p>
        </div>
    );
}
