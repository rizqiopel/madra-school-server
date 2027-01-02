import { Head, router } from '@inertiajs/react';
import { CheckCircle2, RotateCcw, Save, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { BreadcrumbItem } from '@/types';

type ModuleCatalogItem = {
    key: string;
    label: string;
    description: string;
    category: string;
    enabled: boolean;
};

type Props = {
    modules: ModuleCatalogItem[];
    status?: string;
    error?: string;
};

export default function SystemModulesPage({ modules, status, error }: Props) {
    const [states, setStates] = useState<Record<string, boolean>>(() => {
        const initial: Record<string, boolean> = {};
        for (const item of modules) {
            initial[item.key] = item.enabled;
        }
        return initial;
    });
    const [saving, setSaving] = useState(false);

    const categories = Array.from(new Set(modules.map((m) => m.category)));
    const enabledCount = Object.values(states).filter(Boolean).length;

    const handleToggle = (key: string) => {
        setStates((prev) => ({ ...prev, [key]: !prev[key] }));
    };

    const handleEnableAll = () => {
        const next: Record<string, boolean> = {};
        for (const item of modules) {
            next[item.key] = true;
        }
        setStates(next);
    };

    const handleSubmit = () => {
        setSaving(true);
        router.post(
            '/system/modules',
            { modules: states },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Kelola Modul" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <SlidersHorizontal className="h-6 w-6 text-primary" />
                        Kelola Modul Aplikasi
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Aktifkan atau nonaktifkan modul opsional sesuai
                        kebutuhan madrasah. Modul yang dinonaktifkan otomatis
                        disembunyikan dari sidebar, dashboard, dan rute akses.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant="secondary" className="h-8 px-3 text-xs">
                        {enabledCount} / {modules.length} modul aktif
                    </Badge>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={handleEnableAll}
                        disabled={saving}
                    >
                        <RotateCcw className="mr-1.5 h-3.5 w-3.5" />
                        Aktifkan Semua
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        onClick={handleSubmit}
                        disabled={saving}
                    >
                        <Save className="mr-1.5 h-3.5 w-3.5" />
                        {saving ? 'Menyimpan...' : 'Simpan Pengaturan'}
                    </Button>
                </div>
            </div>

            {status && (
                <div className="flex items-center gap-2 rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                    <span>{status}</span>
                </div>
            )}
            {error && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    {error}
                </div>
            )}

            <div className="rounded-lg border bg-muted/30 px-4 py-3 text-xs text-muted-foreground">
                <strong>Modul Inti (Selalu Aktif):</strong> Dashboard, Data
                Master (Identitas Madrasah, Periode Akademik, GTK, Siswa,
                Kelas/Rombel, Mata Pelajaran), serta Sistem & Server (Pengguna &
                Peran, Panel Server LAN, Backup & Restore, Audit Log). Data pada
                modul yang dinonaktifkan <strong>tidak dihapus</strong> dan akan
                tampil kembali saat modul diaktifkan lagi.
            </div>

            <div className="space-y-6">
                {categories.map((category) => {
                    const items = modules.filter(
                        (m) => m.category === category,
                    );
                    return (
                        <Card key={category}>
                            <CardHeader className="pb-3">
                                <CardTitle className="text-base">
                                    {category}
                                </CardTitle>
                                <CardDescription>
                                    Pilih modul dalam kelompok {category} yang
                                    ingin digunakan.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="grid gap-3 md:grid-cols-2">
                                {items.map((item) => {
                                    const active = states[item.key] ?? true;
                                    return (
                                        <label
                                            key={item.key}
                                            className={`flex cursor-pointer items-start justify-between gap-4 rounded-lg border p-4 transition-colors ${
                                                active
                                                    ? 'border-primary/30 bg-primary/5'
                                                    : 'border-border bg-muted/20 opacity-80'
                                            }`}
                                        >
                                            <div className="space-y-1">
                                                <div className="flex items-center gap-2">
                                                    <span className="text-sm font-medium">
                                                        {item.label}
                                                    </span>
                                                    <Badge
                                                        variant={
                                                            active
                                                                ? 'default'
                                                                : 'outline'
                                                        }
                                                        className="h-5 px-1.5 text-[10px]"
                                                    >
                                                        {active
                                                            ? 'Aktif'
                                                            : 'Nonaktif'}
                                                    </Badge>
                                                </div>
                                                <p className="text-xs leading-relaxed text-muted-foreground">
                                                    {item.description}
                                                </p>
                                            </div>
                                            <input
                                                type="checkbox"
                                                checked={active}
                                                onChange={() =>
                                                    handleToggle(item.key)
                                                }
                                                className="mt-1 h-4 w-4 shrink-0 rounded border-input accent-primary"
                                            />
                                        </label>
                                    );
                                })}
                            </CardContent>
                        </Card>
                    );
                })}
            </div>
        </div>
    );
}

SystemModulesPage.layout = {
    breadcrumbs: [
        {
            title: 'Sistem & Server',
            href: '/system/modules',
        },
        {
            title: 'Kelola Modul',
            href: '/system/modules',
        },
    ] satisfies BreadcrumbItem[],
};
