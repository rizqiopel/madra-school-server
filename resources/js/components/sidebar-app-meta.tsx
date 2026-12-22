import { usePage } from '@inertiajs/react';
import { ArrowUpCircle, ExternalLink, Heart, RefreshCw } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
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
}

const UPDATE_CHECK_SESSION_KEY = 'madra_update_check_v1';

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

    if (!appMeta) {
        return null;
    }

    return (
        <div className="space-y-2 px-2 pb-1 group-data-[collapsible=icon]:hidden">
            {canCheckUpdates && updateInfo?.has_update && (
                <a
                    href={updateInfo.release_url}
                    target="_blank"
                    rel="noreferrer"
                    className="flex items-center justify-between gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-2 text-xs text-emerald-900 transition-colors hover:bg-emerald-100 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200 dark:hover:bg-emerald-950/80"
                >
                    <span className="flex min-w-0 items-center gap-1.5 font-medium">
                        <ArrowUpCircle className="h-3.5 w-3.5 shrink-0 text-emerald-600 dark:text-emerald-400" />
                        <span className="truncate">
                            Update v{updateInfo.latest_version} tersedia
                        </span>
                    </span>
                    <ExternalLink className="h-3 w-3 shrink-0 opacity-70" />
                </a>
            )}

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
