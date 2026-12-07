import { Head, router } from '@inertiajs/react';
import { FileDown, FileText, Pencil } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

type StudentReportRow = {
    student_id: number;
    student_name: string;
    identifier: string;
    graded_subjects: number;
    average_grade: number;
    attitude_predicate: string;
    homeroom_note: string;
    promotion_status: string;
};

type MyGradeRow = {
    subject_name: string;
    kkm: number;
    final_grade: number;
    predicate: string;
    competency_note: string | null;
};

type PeriodOption = {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
};
type ClassOption = { id: number; nama: string; tingkat: string };

type Props = {
    isStudent: boolean;
    myStudentId: number | null;
    myGrades: MyGradeRow[];
    periods: PeriodOption[];
    selectedPeriodId: number | null;
    classes: ClassOption[];
    selectedClassId: number | null;
    students: StudentReportRow[];
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/academic/report-cards' },
    { title: 'Rapor PDF', href: '/academic/report-cards' },
];

export default function ReportCardsPage({
    isStudent,
    myStudentId,
    myGrades,
    periods,
    selectedPeriodId,
    classes,
    selectedClassId,
    students,
    canManage,
    status,
}: Props) {
    const [editing, setEditing] = useState<StudentReportRow | null>(null);
    const [attitude, setAttitude] = useState('Baik');
    const [homeroomNote, setHomeroomNote] = useState('');
    const [promotionStatus, setPromotionStatus] = useState('belum_ditentukan');
    const [saving, setSaving] = useState(false);

    const openEdit = (row: StudentReportRow) => {
        setEditing(row);
        setAttitude(row.attitude_predicate || 'Baik');
        setHomeroomNote(row.homeroom_note || '');
        setPromotionStatus(row.promotion_status || 'belum_ditentukan');
    };

    const handleSaveNote = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!editing || !selectedPeriodId) return;
        setSaving(true);
        router.post(
            '/academic/report-cards/notes',
            {
                academic_period_id: selectedPeriodId,
                class_id: selectedClassId,
                student_id: editing.student_id,
                attitude_predicate: attitude,
                homeroom_note: homeroomNote || null,
                promotion_status: promotionStatus,
            },
            {
                preserveScroll: true,
                onSuccess: () => setEditing(null),
                onFinish: () => setSaving(false),
            },
        );
    };

    if (isStudent) {
        return (
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <Head title="Rapor Saya — MADRA" />
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <FileText className="h-6 w-6 text-primary" />
                            Rapor Hasil Belajar Saya
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Ringkasan nilai semester &amp; unduh Rapor PDF.
                        </p>
                    </div>
                    {myStudentId && selectedPeriodId && (
                        <Button asChild>
                            <a
                                href={`/academic/report-cards/${myStudentId}/pdf?period_id=${selectedPeriodId}`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <FileDown className="mr-2 h-4 w-4" />
                                Unduh Rapor PDF
                            </a>
                        </Button>
                    )}
                </div>

                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="p-3">Mata Pelajaran</th>
                                <th className="p-3 text-center">KKM</th>
                                <th className="p-3 text-center">Nilai</th>
                                <th className="p-3 text-center">Predikat</th>
                                <th className="p-3">Deskripsi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {myGrades.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        Belum ada nilai pada periode ini.
                                    </td>
                                </tr>
                            ) : (
                                myGrades.map((g, i) => (
                                    <tr key={i}>
                                        <td className="p-3 font-medium">
                                            {g.subject_name}
                                        </td>
                                        <td className="p-3 text-center">
                                            {g.kkm}
                                        </td>
                                        <td className="p-3 text-center font-bold">
                                            {g.final_grade}
                                        </td>
                                        <td className="p-3 text-center">
                                            <Badge variant="outline">
                                                {g.predicate}
                                            </Badge>
                                        </td>
                                        <td className="p-3 text-xs text-muted-foreground">
                                            {g.competency_note ?? '—'}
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

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Rapor PDF Siswa — MADRA" />

            <div>
                <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                    <FileText className="h-6 w-6 text-primary" />
                    Rapor Siswa &amp; Cetak PDF
                </h1>
                <p className="text-sm text-muted-foreground">
                    Isi catatan wali kelas, predikat sikap, keputusan kenaikan
                    kelas, lalu cetak Rapor PDF berkop madrasah.
                </p>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="flex flex-wrap items-center gap-3">
                <Select
                    value={selectedPeriodId ? String(selectedPeriodId) : ''}
                    onValueChange={(v) =>
                        router.get(
                            '/academic/report-cards',
                            {
                                period_id: v,
                                ...(selectedClassId
                                    ? { class_id: selectedClassId }
                                    : {}),
                            },
                            { preserveState: true, replace: true },
                        )
                    }
                >
                    <SelectTrigger className="w-[220px]">
                        <SelectValue placeholder="Periode" />
                    </SelectTrigger>
                    <SelectContent>
                        {periods.map((p) => (
                            <SelectItem key={p.id} value={String(p.id)}>
                                {p.tahun_ajaran} ({p.semester})
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={selectedClassId ? String(selectedClassId) : ''}
                    onValueChange={(v) =>
                        router.get(
                            '/academic/report-cards',
                            {
                                ...(selectedPeriodId
                                    ? { period_id: selectedPeriodId }
                                    : {}),
                                class_id: v,
                            },
                            { preserveState: true, replace: true },
                        )
                    }
                >
                    <SelectTrigger className="w-[180px]">
                        <SelectValue placeholder="Pilih Kelas" />
                    </SelectTrigger>
                    <SelectContent>
                        {classes.map((c) => (
                            <SelectItem key={c.id} value={String(c.id)}>
                                Kelas {c.nama}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <div className="overflow-x-auto rounded-xl border bg-card">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="p-3">Siswa</th>
                            <th className="p-3 text-center">Mapel Dinilai</th>
                            <th className="p-3 text-center">Rata-rata</th>
                            <th className="p-3">Sikap &amp; Keputusan</th>
                            <th className="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {students.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="p-6 text-center text-muted-foreground"
                                >
                                    Tidak ada siswa pada kelas ini.
                                </td>
                            </tr>
                        ) : (
                            students.map((s) => (
                                <tr key={s.student_id}>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {s.student_name}
                                        </div>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {s.identifier}
                                        </div>
                                    </td>
                                    <td className="p-3 text-center">
                                        {s.graded_subjects}
                                    </td>
                                    <td className="p-3 text-center font-bold">
                                        {s.average_grade}
                                    </td>
                                    <td className="p-3 text-xs">
                                        <Badge variant="outline">
                                            {s.attitude_predicate}
                                        </Badge>{' '}
                                        <Badge variant="secondary">
                                            {s.promotion_status}
                                        </Badge>
                                    </td>
                                    <td className="p-3 text-right">
                                        <div className="flex justify-end gap-1">
                                            {canManage && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => openEdit(s)}
                                                >
                                                    <Pencil className="mr-1 h-3.5 w-3.5" />
                                                    Catatan
                                                </Button>
                                            )}
                                            <Button size="sm" asChild>
                                                <a
                                                    href={`/academic/report-cards/${s.student_id}/pdf?period_id=${selectedPeriodId ?? ''}`}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                >
                                                    <FileDown className="mr-1 h-3.5 w-3.5" />
                                                    Rapor PDF
                                                </a>
                                            </Button>
                                        </div>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <Dialog
                open={editing !== null}
                onOpenChange={(o) => {
                    if (!o) setEditing(null);
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            Catatan Wali Kelas — {editing?.student_name}
                        </DialogTitle>
                        <DialogDescription>
                            Akan tercetak langsung di Rapor PDF siswa.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleSaveNote} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Predikat Sikap</Label>
                                <Select
                                    value={attitude}
                                    onValueChange={setAttitude}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="Sangat Baik">
                                            Sangat Baik
                                        </SelectItem>
                                        <SelectItem value="Baik">
                                            Baik
                                        </SelectItem>
                                        <SelectItem value="Cukup">
                                            Cukup
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Keputusan Akhir</Label>
                                <Select
                                    value={promotionStatus}
                                    onValueChange={setPromotionStatus}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="belum_ditentukan">
                                            Belum Ditentukan
                                        </SelectItem>
                                        <SelectItem value="naik_kelas">
                                            Naik Kelas
                                        </SelectItem>
                                        <SelectItem value="lulus">
                                            Lulus
                                        </SelectItem>
                                        <SelectItem value="tinggal_kelas">
                                            Tinggal Kelas
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Catatan Wali Kelas</Label>
                            <textarea
                                rows={4}
                                value={homeroomNote}
                                onChange={(e) =>
                                    setHomeroomNote(e.target.value)
                                }
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setEditing(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={saving}>
                                {saving ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

ReportCardsPage.layout = {
    breadcrumbs,
};
