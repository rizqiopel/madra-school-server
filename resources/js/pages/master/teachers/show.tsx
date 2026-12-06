import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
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
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as teachersIndex } from '@/routes/master/teachers';
import {
    destroy as destroyAssignment,
    store as storeAssignment,
} from '@/routes/master/teachers/assignments';
import type { BreadcrumbItem } from '@/types';

type TeacherDetail = {
    id: number;
    nip: string | null;
    nuptk: string | null;
    nik: string | null;
    nama: string;
    jenis_kelamin: string | null;
    tempat_lahir: string | null;
    tanggal_lahir: string | null;
    umur_label: string | null;
    tanggal_mulai_tugas: string | null;
    masa_tugas_label: string | null;
    telepon: string | null;
    email: string | null;
    jenis_kepegawaian: string | null;
    kategori_gtk: 'guru' | 'tenaga_kependidikan';
    jabatan: string | null;
    pendidikan: string | null;
    alamat: string | null;
    status: string;
    tanggal_keluar: string | null;
    keterangan_keluar: string | null;
    username: string | null;
};

type AssignmentItem = {
    id: number;
    position: string;
    assignment_type: string;
    start_date: string;
    end_date: string | null;
    period_label: string;
};

type PeriodOption = {
    id: number;
    tahun_ajaran: string;
    semester: string;
};

type Props = {
    teacher: TeacherDetail;
    assignments: AssignmentItem[];
    periods: PeriodOption[];
    canViewNik: boolean;
    status?: string;
};

export default function TeacherShowPage({
    teacher,
    assignments,
    periods,
    canViewNik,
    status,
}: Props) {
    const [position, setPosition] = useState('');
    const [assignmentType, setAssignmentType] = useState('Fungsional');
    const [periodId, setPeriodId] = useState(
        periods[0] ? String(periods[0].id) : '',
    );
    const [startDate, setStartDate] = useState(
        new Date().toISOString().slice(0, 10),
    );
    const [submitting, setSubmitting] = useState(false);

    const handleAddAssignment = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!position.trim()) return;
        setSubmitting(true);
        router.post(
            storeAssignment.url(teacher.id),
            {
                position,
                assignment_type: assignmentType,
                academic_period_id: periodId ? Number(periodId) : null,
                start_date: startDate,
            },
            {
                preserveScroll: true,
                onSuccess: () => setPosition(''),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`Detail Pegawai — ${teacher.nama}`} />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <Button
                        variant="ghost"
                        size="sm"
                        asChild
                        className="mb-1 px-0"
                    >
                        <Link href={teachersIndex()}>
                            <ArrowLeft className="mr-1 h-4 w-4" />
                            Kembali ke Data Guru &amp; Pegawai
                        </Link>
                    </Button>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {teacher.nama}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {teacher.kategori_gtk === 'tenaga_kependidikan'
                            ? 'Tenaga Kependidikan'
                            : 'Guru'}
                        {teacher.jabatan ? ` • ${teacher.jabatan}` : ''}
                        {teacher.jenis_kepegawaian
                            ? ` • ${teacher.jenis_kepegawaian}`
                            : ''}
                    </p>
                </div>
                <Badge>{teacher.status}</Badge>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>Profil Kepegawaian</CardTitle>
                    <CardDescription>
                        Umur dan lama tercatat sebagai warga madrasah dihitung
                        otomatis.
                    </CardDescription>
                </CardHeader>
                <CardContent className="grid grid-cols-2 gap-4 text-sm sm:grid-cols-3">
                    <div>
                        <p className="text-xs text-muted-foreground">NIP</p>
                        <p className="font-mono">{teacher.nip ?? '—'}</p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">NUPTK</p>
                        <p className="font-mono">{teacher.nuptk ?? '—'}</p>
                    </div>
                    {canViewNik && (
                        <div>
                            <p className="text-xs text-muted-foreground">NIK</p>
                            <p className="font-mono">{teacher.nik ?? '—'}</p>
                        </div>
                    )}
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Pendidikan
                        </p>
                        <p>{teacher.pendidikan ?? '—'}</p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Tempat, Tanggal Lahir &amp; Umur
                        </p>
                        <p className="font-medium">
                            {[teacher.tempat_lahir, teacher.tanggal_lahir]
                                .filter(Boolean)
                                .join(', ') || '—'}
                            {teacher.umur_label
                                ? ` (${teacher.umur_label})`
                                : ''}
                        </p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Mulai Tugas (TMT)
                        </p>
                        <p>{teacher.tanggal_mulai_tugas ?? '—'}</p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">
                            Lama Pengabdian di Madrasah
                        </p>
                        <p className="font-semibold text-primary">
                            {teacher.masa_tugas_label ?? '—'}
                        </p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">Telepon</p>
                        <p>{teacher.telepon ?? '—'}</p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">Email</p>
                        <p>{teacher.email ?? '—'}</p>
                    </div>
                    <div>
                        <p className="text-xs text-muted-foreground">Alamat</p>
                        <p>{teacher.alamat ?? '—'}</p>
                    </div>
                    {teacher.status !== 'aktif' && (
                        <>
                            <div>
                                <p className="text-xs text-muted-foreground">
                                    Tanggal Pensiun / Mutasi
                                </p>
                                <p>{teacher.tanggal_keluar ?? '—'}</p>
                            </div>
                            <div>
                                <p className="text-xs text-muted-foreground">
                                    Keterangan Keluar
                                </p>
                                <p>{teacher.keterangan_keluar ?? '—'}</p>
                            </div>
                        </>
                    )}
                </CardContent>
            </Card>

            <Card>
                <CardHeader>
                    <CardTitle>Riwayat Penugasan</CardTitle>
                    <CardDescription>
                        Catatan jabatan struktural/fungsional (Kepala Madrasah,
                        Wali Kelas, Operator, Bendahara, Guru Mapel, dll.).
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    {assignments.length > 0 && (
                        <div className="divide-y rounded-lg border">
                            {assignments.map((item) => (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <span className="font-medium">
                                                {item.position}
                                            </span>
                                            <Badge variant="outline">
                                                {item.assignment_type}
                                            </Badge>
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            Periode: {item.period_label} • Mulai{' '}
                                            {item.start_date}
                                            {item.end_date
                                                ? ` s.d. ${item.end_date}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        onClick={() =>
                                            router.delete(
                                                destroyAssignment.url({
                                                    teacher: teacher.id,
                                                    assignment: item.id,
                                                }),
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <Trash2 className="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}

                    <form
                        onSubmit={handleAddAssignment}
                        className="grid gap-3 rounded-lg border bg-muted/30 p-4 sm:grid-cols-4"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="pos">Jabatan / Penugasan *</Label>
                            <Input
                                id="pos"
                                placeholder="Wali Kelas VII-A / Bendahara"
                                value={position}
                                onChange={(e) => setPosition(e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="atype">Jenis</Label>
                            <Select
                                value={assignmentType}
                                onValueChange={setAssignmentType}
                            >
                                <SelectTrigger id="atype">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="Fungsional">
                                        Fungsional
                                    </SelectItem>
                                    <SelectItem value="Struktural">
                                        Struktural
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="aperiod">Periode Akademik</Label>
                            <Select
                                value={periodId}
                                onValueChange={setPeriodId}
                            >
                                <SelectTrigger id="aperiod">
                                    <SelectValue placeholder="Opsional" />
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
                        <div className="flex items-end gap-2">
                            <div className="grid flex-1 gap-1.5">
                                <Label htmlFor="sdate">Tanggal Mulai *</Label>
                                <Input
                                    id="sdate"
                                    type="date"
                                    value={startDate}
                                    onChange={(e) =>
                                        setStartDate(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <Button type="submit" disabled={submitting}>
                                <Plus className="h-4 w-4" />
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}

TeacherShowPage.layout = {
    breadcrumbs: [
        {
            title: 'Data Guru & Pegawai',
            href: teachersIndex(),
        },
        {
            title: 'Detail Pegawai',
            href: '#',
        },
    ] satisfies BreadcrumbItem[],
};
