import { Head, router } from '@inertiajs/react';
import { BarChart3, FileSpreadsheet } from 'lucide-react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

type RecapRow = {
    id: number;
    name: string;
    identifier: string;
    hadir: number;
    terlambat: number;
    sakit: number;
    izin: number;
    alpa: number;
    dinas_luar?: number;
    total: number;
    attendance_rate: number;
};

type ClassOption = { id: number; nama: string; tingkat: string };

type Props = {
    type: 'students' | 'teachers';
    year: number;
    month: number;
    classId: number | null;
    classes: ClassOption[];
    rows: RecapRow[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/attendance/recap' },
    { title: 'Rekap Kehadiran', href: '/attendance/recap' },
];

const MONTHS = [
    'Januari',
    'Februari',
    'Maret',
    'April',
    'Mei',
    'Juni',
    'Juli',
    'Agustus',
    'September',
    'Oktober',
    'November',
    'Desember',
];

export default function AttendanceRecapPage({
    type,
    year,
    month,
    classId,
    classes,
    rows,
}: Props) {
    const applyFilter = (
        nextType: string,
        nextYear: number,
        nextMonth: number,
        nextClass: string,
    ) => {
        router.get(
            '/attendance/recap',
            {
                type: nextType,
                year: nextYear,
                month: nextMonth,
                ...(nextType === 'students' && nextClass !== 'all'
                    ? { class_id: nextClass }
                    : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const exportUrl = `/attendance/recap/export?type=${type}&year=${year}&month=${month}${type === 'students' && classId ? `&class_id=${classId}` : ''}`;

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Rekap Kehadiran Bulanan — Presensi" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <BarChart3 className="h-6 w-6 text-primary" />
                        Rekap Kehadiran Bulanan
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Ringkasan bulanan kehadiran Siswa &amp; GTK serta ekspor
                        Excel (`.xlsx`).
                    </p>
                </div>
                <Button asChild>
                    <a href={exportUrl}>
                        <FileSpreadsheet className="mr-2 h-4 w-4" />
                        Ekspor Excel (.xlsx)
                    </a>
                </Button>
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <div className="flex gap-1 rounded-lg border p-1">
                    <Button
                        size="sm"
                        variant={type === 'students' ? 'default' : 'ghost'}
                        onClick={() =>
                            applyFilter(
                                'students',
                                year,
                                month,
                                classId ? String(classId) : 'all',
                            )
                        }
                    >
                        Rekap Siswa
                    </Button>
                    <Button
                        size="sm"
                        variant={type === 'teachers' ? 'default' : 'ghost'}
                        onClick={() =>
                            applyFilter('teachers', year, month, 'all')
                        }
                    >
                        Rekap GTK
                    </Button>
                </div>

                <Select
                    value={String(month)}
                    onValueChange={(val) =>
                        applyFilter(
                            type,
                            year,
                            Number(val),
                            classId ? String(classId) : 'all',
                        )
                    }
                >
                    <SelectTrigger className="w-[150px]">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {MONTHS.map((m, idx) => (
                            <SelectItem key={m} value={String(idx + 1)}>
                                {m}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={String(year)}
                    onValueChange={(val) =>
                        applyFilter(
                            type,
                            Number(val),
                            month,
                            classId ? String(classId) : 'all',
                        )
                    }
                >
                    <SelectTrigger className="w-[110px]">
                        <SelectValue />
                    </SelectTrigger>
                    <SelectContent>
                        {[year - 1, year, year + 1].map((y) => (
                            <SelectItem key={y} value={String(y)}>
                                {y}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                {type === 'students' && (
                    <Select
                        value={classId ? String(classId) : 'all'}
                        onValueChange={(val) =>
                            applyFilter('students', year, month, val)
                        }
                    >
                        <SelectTrigger className="w-[180px]">
                            <SelectValue placeholder="Semua Kelas" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Kelas</SelectItem>
                            {classes.map((c) => (
                                <SelectItem key={c.id} value={String(c.id)}>
                                    Kelas {c.nama}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </div>

            <div className="overflow-x-auto rounded-xl border bg-card">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="p-3">Nama</th>
                            <th className="p-3 text-center">Hadir</th>
                            <th className="p-3 text-center">Telat</th>
                            {type === 'teachers' && (
                                <th className="p-3 text-center">Dinas Luar</th>
                            )}
                            <th className="p-3 text-center">Sakit</th>
                            <th className="p-3 text-center">Izin</th>
                            <th className="p-3 text-center">Alpa</th>
                            <th className="p-3 text-right">Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={type === 'teachers' ? 8 : 7}
                                    className="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada data untuk filter ini.
                                </td>
                            </tr>
                        ) : (
                            rows.map((r) => (
                                <tr key={r.id}>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {r.name}
                                        </div>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {r.identifier}
                                        </div>
                                    </td>
                                    <td className="p-3 text-center font-semibold text-emerald-600">
                                        {r.hadir}
                                    </td>
                                    <td className="p-3 text-center text-amber-600">
                                        {r.terlambat}
                                    </td>
                                    {type === 'teachers' && (
                                        <td className="p-3 text-center">
                                            {r.dinas_luar ?? 0}
                                        </td>
                                    )}
                                    <td className="p-3 text-center">
                                        {r.sakit}
                                    </td>
                                    <td className="p-3 text-center">
                                        {r.izin}
                                    </td>
                                    <td className="p-3 text-center font-semibold text-destructive">
                                        {r.alpa}
                                    </td>
                                    <td className="p-3 text-right">
                                        <Badge
                                            variant={
                                                r.attendance_rate >= 85
                                                    ? 'default'
                                                    : 'secondary'
                                            }
                                        >
                                            {r.attendance_rate}%
                                        </Badge>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

AttendanceRecapPage.layout = {
    breadcrumbs,
};
