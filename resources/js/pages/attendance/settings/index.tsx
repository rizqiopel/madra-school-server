import { Head, router } from '@inertiajs/react';
import {
    CalendarOff,
    Clock,
    Plus,
    Printer,
    QrCode,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

type AttendanceConfig = {
    student_check_in: string;
    teacher_check_in: string;
    late_tolerance_minutes: number;
    min_check_out: string;
    double_scan_cooldown_minutes: number;
    active_days: number[];
};

type HolidayRow = {
    id: number;
    date: string;
    name: string;
    type: string;
    description: string | null;
};

type ClassOption = { id: number; nama: string; tingkat: string };

type MyCard = {
    type: string;
    name: string;
    identifier: string;
    token: string;
    qr_svg: string;
};

type Props = {
    config: AttendanceConfig;
    holidays: HolidayRow[];
    classes: ClassOption[];
    myCard: MyCard | null;
    canManage: boolean;
    canPrintBatch: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/attendance/settings' },
    { title: 'Pengaturan & Kartu QR', href: '/attendance/settings' },
];

const DAY_LIST = [
    { id: 1, label: 'Senin' },
    { id: 2, label: 'Selasa' },
    { id: 3, label: 'Rabu' },
    { id: 4, label: 'Kamis' },
    { id: 5, label: 'Jumat' },
    { id: 6, label: 'Sabtu' },
];

export default function AttendanceSettingsPage({
    config,
    holidays,
    classes,
    myCard,
    canManage,
    canPrintBatch,
    status,
}: Props) {
    const [studentIn, setStudentIn] = useState(config.student_check_in);
    const [teacherIn, setTeacherIn] = useState(config.teacher_check_in);
    const [tolerance, setTolerance] = useState(
        String(config.late_tolerance_minutes),
    );
    const [minOut, setMinOut] = useState(config.min_check_out);
    const [cooldown, setCooldown] = useState(
        String(config.double_scan_cooldown_minutes),
    );
    const [activeDays, setActiveDays] = useState<number[]>(config.active_days);
    const [savingCfg, setSavingCfg] = useState(false);

    const [holDate, setHolDate] = useState('');
    const [holName, setHolName] = useState('');
    const [holType, setHolType] = useState('madrasah');
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [printClassId, setPrintClassId] = useState('all');

    const toggleDay = (id: number) => {
        setActiveDays((prev) =>
            prev.includes(id) ? prev.filter((d) => d !== id) : [...prev, id],
        );
    };

    const handleSaveConfig = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSavingCfg(true);
        router.post(
            '/attendance/settings',
            {
                student_check_in: studentIn,
                teacher_check_in: teacherIn,
                late_tolerance_minutes: Number(tolerance),
                min_check_out: minOut,
                double_scan_cooldown_minutes: Number(cooldown),
                active_days: activeDays,
            },
            {
                preserveScroll: true,
                onFinish: () => setSavingCfg(false),
            },
        );
    };

    const handleAddHoliday = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setErrors({});
        router.post(
            '/attendance/holidays',
            { date: holDate, name: holName, type: holType },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setHolDate('');
                    setHolName('');
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Pengaturan Presensi & Kartu QR" />

            <div>
                <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                    <QrCode className="h-6 w-6 text-primary" />
                    Kartu QR, Jam Masuk & Hari Libur
                </h1>
                <p className="text-sm text-muted-foreground">
                    Cetak kartu presensi QR offline, atur jam masuk/toleransi
                    keterlambatan, dan kelola hari libur madrasah.
                </p>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                {canPrintBatch && (
                    <div className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <Printer className="h-4 w-4 text-primary" />
                            Cetak Kartu QR Presensi Massal
                        </h2>
                        <p className="text-sm text-muted-foreground">
                            Cetak kartu QR siap potong & laminasi dalam format
                            A4 (3 kolom).
                        </p>
                        <div className="flex flex-wrap items-end gap-3">
                            <div className="min-w-[200px] flex-1 space-y-1.5">
                                <Label>Pilih Kelas Siswa</Label>
                                <Select
                                    value={printClassId}
                                    onValueChange={setPrintClassId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            Semua Siswa Aktif
                                        </SelectItem>
                                        {classes.map((c) => (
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
                            <Button asChild>
                                <a
                                    href={`/attendance/qr-cards?type=students${printClassId !== 'all' ? `&class_id=${printClassId}` : ''}`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="mr-2 h-4 w-4" />
                                    Cetak Kartu Siswa
                                </a>
                            </Button>
                        </div>
                        <div className="border-t pt-3">
                            <Button variant="outline" asChild>
                                <a
                                    href="/attendance/qr-cards?type=teachers"
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <Printer className="mr-2 h-4 w-4" />
                                    Cetak Kartu QR Guru & Tendik
                                </a>
                            </Button>
                        </div>
                    </div>
                )}

                {myCard && (
                    <div className="flex flex-col items-center justify-center rounded-xl border bg-card p-5 text-center">
                        <Badge variant="default" className="mb-2">
                            Kartu QR {myCard.type} Saya
                        </Badge>
                        <img
                            src={myCard.qr_svg}
                            alt="QR Saya"
                            className="h-40 w-40 rounded border bg-white p-2"
                        />
                        <div className="mt-2 font-semibold">{myCard.name}</div>
                        <div className="font-mono text-xs text-muted-foreground">
                            {myCard.identifier}
                        </div>
                    </div>
                )}
            </div>

            {canManage && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <form
                        onSubmit={handleSaveConfig}
                        className="space-y-4 rounded-xl border bg-card p-5"
                    >
                        <h2 className="flex items-center gap-2 font-semibold">
                            <Clock className="h-4 w-4 text-primary" />
                            Aturan Jam Masuk & Keterlambatan
                        </h2>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Jam Masuk Siswa</Label>
                                <Input
                                    type="time"
                                    value={studentIn}
                                    onChange={(e) =>
                                        setStudentIn(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Jam Masuk GTK</Label>
                                <Input
                                    type="time"
                                    value={teacherIn}
                                    onChange={(e) =>
                                        setTeacherIn(e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Toleransi Telat (menit)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    max={120}
                                    value={tolerance}
                                    onChange={(e) =>
                                        setTolerance(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Jam Pulang Minimal</Label>
                                <Input
                                    type="time"
                                    value={minOut}
                                    onChange={(e) => setMinOut(e.target.value)}
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Jeda Anti-Double (mnt)</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    max={60}
                                    value={cooldown}
                                    onChange={(e) =>
                                        setCooldown(e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Hari Masuk Efektif</Label>
                            <div className="flex flex-wrap gap-2">
                                {DAY_LIST.map((d) => (
                                    <label
                                        key={d.id}
                                        className="flex cursor-pointer items-center gap-1.5 rounded-md border px-2.5 py-1 text-xs"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={activeDays.includes(d.id)}
                                            onChange={() => toggleDay(d.id)}
                                        />
                                        {d.label}
                                    </label>
                                ))}
                            </div>
                        </div>
                        <Button type="submit" disabled={savingCfg}>
                            {savingCfg ? 'Menyimpan...' : 'Simpan Pengaturan'}
                        </Button>
                    </form>

                    <div className="space-y-4 rounded-xl border bg-card p-5">
                        <h2 className="flex items-center gap-2 font-semibold">
                            <CalendarOff className="h-4 w-4 text-primary" />
                            Daftar Hari Libur Madrasah
                        </h2>
                        <form
                            onSubmit={handleAddHoliday}
                            className="grid gap-3 sm:grid-cols-3"
                        >
                            <Input
                                type="date"
                                value={holDate}
                                onChange={(e) => setHolDate(e.target.value)}
                                required
                            />
                            <Input
                                value={holName}
                                onChange={(e) => setHolName(e.target.value)}
                                placeholder="Nama hari libur"
                                required
                            />
                            <div className="flex gap-2">
                                <Select
                                    value={holType}
                                    onValueChange={setHolType}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="madrasah">
                                            Madrasah
                                        </SelectItem>
                                        <SelectItem value="nasional">
                                            Nasional
                                        </SelectItem>
                                        <SelectItem value="cuti_bersama">
                                            Cuti Bersama
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                                <Button type="submit" size="icon">
                                    <Plus className="h-4 w-4" />
                                </Button>
                            </div>
                        </form>
                        <InputError message={errors.date || errors.name} />

                        <div className="max-h-64 divide-y overflow-y-auto rounded-lg border">
                            {holidays.length === 0 ? (
                                <div className="p-4 text-center text-xs text-muted-foreground">
                                    Belum ada hari libur tercatat.
                                </div>
                            ) : (
                                holidays.map((h) => (
                                    <div
                                        key={h.id}
                                        className="flex items-center justify-between gap-2 p-2.5 text-sm"
                                    >
                                        <div>
                                            <span className="font-mono text-xs font-semibold">
                                                {h.date}
                                            </span>{' '}
                                            — {h.name}
                                        </div>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            onClick={() =>
                                                router.delete(
                                                    `/attendance/holidays/${h.id}`,
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            <Trash2 className="h-3.5 w-3.5 text-destructive" />
                                        </Button>
                                    </div>
                                ))
                            )}
                        </div>
                    </div>
                </div>
            )}
        </div>
    );
}

AttendanceSettingsPage.layout = {
    breadcrumbs,
};
