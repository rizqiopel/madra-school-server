import { Head, router } from '@inertiajs/react';
import { ArrowRight, GraduationCap } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

type PeriodOption = {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
};
type ClassOption = { id: number; nama: string; tingkat: string };
type StudentItem = {
    id: number;
    nama: string;
    identifier: string;
    jenis_kelamin: string;
};

type Props = {
    periods: PeriodOption[];
    sourcePeriodId: number | null;
    targetPeriodId: number | null;
    sourceClasses: ClassOption[];
    targetClasses: ClassOption[];
    sourceClassId: number | null;
    students: StudentItem[];
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/academic/promotions' },
    { title: 'Kenaikan Kelas Massal', href: '/academic/promotions' },
];

export default function ClassPromotionsPage({
    periods,
    sourcePeriodId,
    targetPeriodId,
    sourceClasses,
    targetClasses,
    sourceClassId,
    students,
    status,
}: Props) {
    const [selectedIds, setSelectedIds] = useState<number[]>(() =>
        students.map((s) => s.id),
    );
    const [targetClassId, setTargetClassId] = useState(
        targetClasses[0] ? String(targetClasses[0].id) : '',
    );
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    useEffect(() => {
        setSelectedIds(students.map((s) => s.id));
    }, [students]);

    useEffect(() => {
        if (targetClasses[0]) {
            setTargetClassId(String(targetClasses[0].id));
        } else {
            setTargetClassId('');
        }
    }, [targetClasses]);

    const navigate = (sp: string, sc: string, tp: string) => {
        router.get(
            '/academic/promotions',
            {
                ...(sp ? { source_period_id: sp } : {}),
                ...(sc ? { source_class_id: sc } : {}),
                ...(tp ? { target_period_id: tp } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const toggleId = (id: number) => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id],
        );
    };

    const handlePromote = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!targetPeriodId || !targetClassId || selectedIds.length === 0)
            return;
        setSubmitting(true);
        setErrors({});
        router.post(
            '/academic/promotions',
            {
                target_period_id: targetPeriodId,
                target_class_id: Number(targetClassId),
                student_ids: selectedIds,
            },
            {
                preserveScroll: true,
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Kenaikan Kelas Massal — MADRA" />

            <div>
                <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                    <GraduationCap className="h-6 w-6 text-primary" />
                    Kenaikan Kelas &amp; Pemindahan Rombel Massal
                </h1>
                <p className="text-sm text-muted-foreground">
                    Pindahkan siswa terpilih dari kelas asal ke kelas tujuan
                    pada periode akademik baru secara atomik.
                </p>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <form onSubmit={handlePromote} className="space-y-6">
                <div className="grid gap-4 rounded-xl border bg-card p-5 lg:grid-cols-2">
                    <div className="space-y-3">
                        <div className="text-sm font-semibold">
                            1. Sumber (Kelas Asal)
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Periode Asal</Label>
                                <Select
                                    value={
                                        sourcePeriodId
                                            ? String(sourcePeriodId)
                                            : ''
                                    }
                                    onValueChange={(v) =>
                                        navigate(
                                            v,
                                            '',
                                            targetPeriodId
                                                ? String(targetPeriodId)
                                                : '',
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {periods.map((p) => (
                                            <SelectItem
                                                key={p.id}
                                                value={String(p.id)}
                                            >
                                                {p.tahun_ajaran} ({p.semester})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Kelas Asal</Label>
                                <Select
                                    value={
                                        sourceClassId
                                            ? String(sourceClassId)
                                            : ''
                                    }
                                    onValueChange={(v) =>
                                        navigate(
                                            sourcePeriodId
                                                ? String(sourcePeriodId)
                                                : '',
                                            v,
                                            targetPeriodId
                                                ? String(targetPeriodId)
                                                : '',
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih Kelas" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {sourceClasses.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                Kelas {c.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    </div>

                    <div className="space-y-3">
                        <div className="text-sm font-semibold">
                            2. Tujuan (Kelas Baru)
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Periode Tujuan</Label>
                                <Select
                                    value={
                                        targetPeriodId
                                            ? String(targetPeriodId)
                                            : ''
                                    }
                                    onValueChange={(v) =>
                                        navigate(
                                            sourcePeriodId
                                                ? String(sourcePeriodId)
                                                : '',
                                            sourceClassId
                                                ? String(sourceClassId)
                                                : '',
                                            v,
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {periods.map((p) => (
                                            <SelectItem
                                                key={p.id}
                                                value={String(p.id)}
                                            >
                                                {p.tahun_ajaran} ({p.semester})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Kelas Tujuan</Label>
                                <Select
                                    value={targetClassId}
                                    onValueChange={setTargetClassId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih Kelas Tujuan" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {targetClasses.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                Kelas {c.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                    </div>
                </div>

                <div className="rounded-xl border bg-card">
                    <div className="flex items-center justify-between border-b p-4">
                        <div className="text-sm font-semibold">
                            Daftar Siswa ({selectedIds.length} /{' '}
                            {students.length} dipilih)
                        </div>
                        <Button
                            type="submit"
                            disabled={
                                submitting ||
                                selectedIds.length === 0 ||
                                !targetClassId
                            }
                        >
                            Proses Kenaikan Kelas
                            <ArrowRight className="ml-2 h-4 w-4" />
                        </Button>
                    </div>
                    <InputError message={errors.student_ids} />
                    <div className="divide-y">
                        {students.length === 0 ? (
                            <div className="p-6 text-center text-sm text-muted-foreground">
                                Tidak ada siswa aktif di kelas asal.
                            </div>
                        ) : (
                            students.map((s) => (
                                <label
                                    key={s.id}
                                    className="flex cursor-pointer items-center justify-between gap-3 px-4 py-2.5 text-sm hover:bg-muted/40"
                                >
                                    <div className="flex items-center gap-3">
                                        <input
                                            type="checkbox"
                                            checked={selectedIds.includes(s.id)}
                                            onChange={() => toggleId(s.id)}
                                        />
                                        <div>
                                            <div className="font-medium">
                                                {s.nama}
                                            </div>
                                            <div className="font-mono text-xs text-muted-foreground">
                                                {s.identifier}
                                            </div>
                                        </div>
                                    </div>
                                    <span className="text-xs text-muted-foreground">
                                        {s.jenis_kelamin}
                                    </span>
                                </label>
                            ))
                        )}
                    </div>
                </div>
            </form>
        </div>
    );
}

ClassPromotionsPage.layout = {
    breadcrumbs,
};
