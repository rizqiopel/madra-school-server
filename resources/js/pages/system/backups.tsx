import { Head, router } from '@inertiajs/react';
import {
    DatabaseBackup,
    Download,
    FolderOutput,
    HardDriveUpload,
    Trash2,
    Upload,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Spinner } from '@/components/ui/spinner';
import {
    destroy as destroyBackup,
    download as downloadBackup,
    exportNative,
    importNative,
    index as backupsIndex,
    restore as restoreBackup,
    store as storeBackup,
} from '@/routes/system/backups';
import type { BreadcrumbItem } from '@/types';

type BackupArchive = {
    filename: string;
    size: number;
    size_human: string;
    modified_at: string;
    type: 'zip' | 'sqlite';
};

type Props = {
    backups: BackupArchive[];
    backupDirectory: string;
    isNativeDesktop: boolean;
    status?: string;
    error?: string;
};

export default function BackupsPage({
    backups,
    backupDirectory,
    isNativeDesktop,
    status,
    error,
}: Props) {
    const [busy, setBusy] = useState(false);
    const [selectedFile, setSelectedFile] = useState<File | null>(null);

    const handleCreateBackup = () => {
        setBusy(true);
        router.post(
            storeBackup.url(),
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusy(false),
            },
        );
    };

    const handleExportNative = () => {
        setBusy(true);
        router.post(
            exportNative.url(),
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusy(false),
            },
        );
    };

    const handleImportNative = () => {
        if (
            !window.confirm(
                'Restore akan mengganti database aktif saat ini (safety backup dibuat otomatis sebelum restore). Lanjutkan?',
            )
        ) {
            return;
        }
        setBusy(true);
        router.post(
            importNative.url(),
            {},
            {
                preserveScroll: true,
                onFinish: () => setBusy(false),
            },
        );
    };

    const handleRestoreUpload = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedFile) return;

        if (
            !window.confirm(
                `Pulihkan database dari file "${selectedFile.name}"? Safety backup otomatis akan dibuat terlebih dahulu.`,
            )
        ) {
            return;
        }

        setBusy(true);
        router.post(
            restoreBackup.url(),
            { backup_file: selectedFile },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => setSelectedFile(null),
                onFinish: () => setBusy(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Backup & Restore" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Backup &amp; Restore Database
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Cadangkan database SQLite &amp; folder upload secara
                        aman, atau pulihkan dari arsip backup sebelumnya.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    {isNativeDesktop && (
                        <Button
                            type="button"
                            variant="outline"
                            disabled={busy}
                            onClick={handleExportNative}
                        >
                            <FolderOutput className="mr-2 h-4 w-4" />
                            Simpan ke Folder (Desktop)
                        </Button>
                    )}
                    <Button
                        type="button"
                        disabled={busy}
                        onClick={handleCreateBackup}
                    >
                        {busy ? (
                            <Spinner />
                        ) : (
                            <DatabaseBackup className="mr-2 h-4 w-4" />
                        )}
                        Buat Backup Sekarang
                    </Button>
                </div>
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
                        <CardTitle>Riwayat Backup Lokal</CardTitle>
                        <CardDescription>
                            Lokasi penyimpanan:{' '}
                            <code className="font-mono text-xs">
                                {backupDirectory}
                            </code>
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {backups.length === 0 ? (
                            <p className="py-8 text-center text-sm text-muted-foreground">
                                Belum ada file backup. Klik{' '}
                                <strong>Buat Backup Sekarang</strong> untuk
                                mencadangkan data sekolah.
                            </p>
                        ) : (
                            <div className="divide-y rounded-lg border">
                                {backups.map((item) => (
                                    <div
                                        key={item.filename}
                                        className="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                                    >
                                        <div className="min-w-0">
                                            <div className="flex items-center gap-2">
                                                <p className="truncate font-mono text-sm font-medium">
                                                    {item.filename}
                                                </p>
                                                <Badge variant="secondary">
                                                    .{item.type}
                                                </Badge>
                                            </div>
                                            <p className="text-xs text-muted-foreground">
                                                {item.size_human} •{' '}
                                                {item.modified_at}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-1">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <a
                                                    href={downloadBackup.url(
                                                        item.filename,
                                                    )}
                                                >
                                                    <Download className="mr-1.5 h-3.5 w-3.5" />
                                                    Unduh
                                                </a>
                                            </Button>
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="icon"
                                                onClick={() => {
                                                    if (
                                                        window.confirm(
                                                            `Hapus file backup ${item.filename}?`,
                                                        )
                                                    ) {
                                                        router.delete(
                                                            destroyBackup.url(
                                                                item.filename,
                                                            ),
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }
                                                }}
                                                aria-label="Hapus backup"
                                            >
                                                <Trash2 className="h-4 w-4 text-destructive" />
                                            </Button>
                                        </div>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <HardDriveUpload className="h-5 w-5 text-amber-600" />
                            <CardTitle>Restore Database</CardTitle>
                        </div>
                        <CardDescription>
                            Pulihkan dari file <code>.zip</code> hasil backup
                            MADRA atau file <code>.sqlite</code>. Safety backup
                            dibuat otomatis sebelum menimpa database.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {isNativeDesktop && (
                            <Button
                                type="button"
                                variant="outline"
                                className="w-full"
                                disabled={busy}
                                onClick={handleImportNative}
                            >
                                <FolderOutput className="mr-2 h-4 w-4" />
                                Pilih File dari Komputer (Desktop)
                            </Button>
                        )}

                        <form
                            onSubmit={handleRestoreUpload}
                            className="space-y-3"
                        >
                            <input
                                type="file"
                                accept=".zip,.sqlite"
                                onChange={(e) =>
                                    setSelectedFile(e.target.files?.[0] ?? null)
                                }
                                disabled={busy}
                                className="block w-full text-sm file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-accent"
                            />
                            <Button
                                type="submit"
                                variant="destructive"
                                className="w-full"
                                disabled={!selectedFile || busy}
                            >
                                <Upload className="mr-2 h-4 w-4" />
                                Restore dari File Terpilih
                            </Button>
                        </form>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

BackupsPage.layout = {
    breadcrumbs: [
        {
            title: 'Backup & Restore',
            href: backupsIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
