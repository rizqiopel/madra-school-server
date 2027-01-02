import { Head, Link, router } from '@inertiajs/react';
import {
    BookOpenText,
    ClipboardCheck,
    ClipboardList,
    Plus,
    Printer,
    Trash2,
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

type ClassItem = {
    id: number;
    nama: string;
    tingkat: string;
    wali_kelas: string | null;
};

type ClassJournalItem = {
    id: number;
    journal_date: string;
    jam_ke: string;
    subject_name: string | null;
    teacher_name: string | null;
    topic: string;
    teacher_present: boolean;
    absent_students: string | null;
    notes: string | null;
};

type Props = {
    activePeriod: { id: number; label: string } | null;
    classes: ClassItem[];
    subjects: { id: number; nama: string }[];
    teachers: { id: number; nama: string }[];
    selectedClassId: number | null;
    selectedMonth: string;
    journals: ClassJournalItem[];
    isScopedTeacher: boolean;
    status?: string;
    error?: string;
};

export default function ClassJournalsPage({
    activePeriod,
    classes,
    subjects,
    teachers,
    selectedClassId,
    selectedMonth,
    journals,
    isScopedTeacher,
    status,
    error,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);
    const [month, setMonth] = useState(selectedMonth);
    const [journalDate, setJournalDate] = useState(today);
    const [jamKe, setJamKe] = useState('1-2');
    const [subjectId, setSubjectId] = useState('none');
    const [teacherId, setTeacherId] = useState('none');
    const [topic, setTopic] = useState('');
    const [teacherPresent, setTeacherPresent] = useState(true);
    const [absentStudents, setAbsentStudents] = useState('');
    const [notes, setNotes] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const selectedClass = classes.find((c) => c.id === selectedClassId);

    const handleSelectClass = (value: string) => {
        router.get(
            '/academic/class-journals',
            { class_id: value, month },
            { preserveState: false },
        );
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedClassId || !topic.trim()) return;
        setSubmitting(true);
        router.post(
            '/academic/class-journals',
            {
                class_id: selectedClassId,
                journal_date: journalDate,
                jam_ke: jamKe,
                subject_id: subjectId !== 'none' ? Number(subjectId) : null,
                teacher_id: teacherId !== 'none' ? Number(teacherId) : null,
                topic,
                teacher_present: teacherPresent,
                absent_students: absentStudents || null,
                notes: notes || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setTopic('');
                    setAbsentStudents('');
                    setNotes('');
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Administrasi Kelas" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <ClipboardList className="h-6 w-6 text-primary" />
                        Administrasi Kelas
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Template & rekap Buku Jurnal Kelas Harian serta Absensi
                        Siswa per rombel
                        {activePeriod ? ` • ${activePeriod.label}` : ''}.
                    </p>
                </div>
                <Button variant="outline" size="sm" asChild>
                    <Link href="/academic/teaching-journals">
                        <BookOpenText className="mr-1.5 h-4 w-4" />
                        Buka Jurnal Harian Guru
                    </Link>
                </Button>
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

            {classes.length === 0 ? (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {isScopedTeacher
                            ? 'Belum ada kelas/rombel yang berada dalam cakupan tugas mengajar atau wali kelas Anda.'
                            : 'Belum ada data kelas/rombel pada periode aktif.'}
                    </CardContent>
                </Card>
            ) : (
                <>
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">
                                Pilih Rombel & Cetak Dokumen Administrasi Kelas
                            </CardTitle>
                            <CardDescription>
                                Absensi siswa otomatis menarik data kehadiran
                                harian bulan terpilih (atau siap tulis tangan
                                jika masih kosong).
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="grid max-w-2xl gap-3 sm:grid-cols-2">
                                <div>
                                    <Label htmlFor="class_select">
                                        Kelas / Rombel
                                    </Label>
                                    <Select
                                        value={
                                            selectedClassId
                                                ? String(selectedClassId)
                                                : ''
                                        }
                                        onValueChange={handleSelectClass}
                                    >
                                        <SelectTrigger
                                            id="class_select"
                                            className="mt-1.5"
                                        >
                                            <SelectValue placeholder="Pilih rombel" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {classes.map((c) => (
                                                <SelectItem
                                                    key={c.id}
                                                    value={String(c.id)}
                                                >
                                                    {c.nama} (Kelas {c.tingkat})
                                                    {c.wali_kelas
                                                        ? ` — Wali: ${c.wali_kelas}`
                                                        : ''}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div>
                                    <Label htmlFor="month_select">
                                        Bulan Absensi Siswa
                                    </Label>
                                    <Input
                                        id="month_select"
                                        type="month"
                                        className="mt-1.5"
                                        value={month}
                                        onChange={(e) =>
                                            setMonth(e.target.value)
                                        }
                                    />
                                </div>
                            </div>

                            {selectedClass && (
                                <div className="flex flex-wrap gap-2 pt-1">
                                    <Button size="sm" asChild>
                                        <a
                                            href={`/academic/class-journals/${selectedClass.id}/pdf/class_bundle?month=${encodeURIComponent(month)}`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Printer className="mr-1.5 h-4 w-4" />
                                            Cetak Paket Lengkap Kelas (PDF)
                                        </a>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={`/academic/class-journals/${selectedClass.id}/pdf/class_journal?month=${encodeURIComponent(month)}`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <ClipboardList className="mr-1.5 h-4 w-4" />
                                            Template Jurnal Kelas
                                        </a>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={`/academic/class-journals/${selectedClass.id}/pdf/class_attendance?month=${encodeURIComponent(month)}`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <ClipboardCheck className="mr-1.5 h-4 w-4" />
                                            Absensi Siswa ({month})
                                        </a>
                                    </Button>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <div className="grid gap-6 lg:grid-cols-5">
                        <Card className="lg:col-span-2">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Catat Jurnal Kelas Harian
                                </CardTitle>
                                <CardDescription>
                                    Rekam aktivitas KBM per jam pelajaran di
                                    rombel {selectedClass?.nama}.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={handleSubmit}
                                    className="space-y-3"
                                >
                                    <div className="grid grid-cols-2 gap-2">
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="cj_date">
                                                Tanggal *
                                            </Label>
                                            <Input
                                                id="cj_date"
                                                type="date"
                                                value={journalDate}
                                                onChange={(e) =>
                                                    setJournalDate(
                                                        e.target.value,
                                                    )
                                                }
                                                required
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="cj_jam">
                                                Jam Ke *
                                            </Label>
                                            <Input
                                                id="cj_jam"
                                                value={jamKe}
                                                onChange={(e) =>
                                                    setJamKe(e.target.value)
                                                }
                                                required
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="cj_subj">
                                            Mata Pelajaran
                                        </Label>
                                        <Select
                                            value={subjectId}
                                            onValueChange={setSubjectId}
                                        >
                                            <SelectTrigger id="cj_subj">
                                                <SelectValue placeholder="Pilih mapel" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="none">
                                                    — Opsional —
                                                </SelectItem>
                                                {subjects.map((s) => (
                                                    <SelectItem
                                                        key={s.id}
                                                        value={String(s.id)}
                                                    >
                                                        {s.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="cj_teacher">
                                            Guru Pengajar
                                        </Label>
                                        <Select
                                            value={teacherId}
                                            onValueChange={setTeacherId}
                                        >
                                            <SelectTrigger id="cj_teacher">
                                                <SelectValue placeholder="Pilih guru" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="none">
                                                    — Opsional —
                                                </SelectItem>
                                                {teachers.map((t) => (
                                                    <SelectItem
                                                        key={t.id}
                                                        value={String(t.id)}
                                                    >
                                                        {t.nama}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="cj_topic">
                                            Materi / Kegiatan *
                                        </Label>
                                        <Input
                                            id="cj_topic"
                                            placeholder="Ringkasan materi yang diajarkan"
                                            value={topic}
                                            onChange={(e) =>
                                                setTopic(e.target.value)
                                            }
                                            required
                                        />
                                    </div>
                                    <label className="flex items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={teacherPresent}
                                            onChange={(e) =>
                                                setTeacherPresent(
                                                    e.target.checked,
                                                )
                                            }
                                            className="h-4 w-4 rounded border-input accent-primary"
                                        />
                                        <span>
                                            Guru pengajar hadir di kelas
                                        </span>
                                    </label>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="cj_absent">
                                            Siswa Tidak Hadir
                                        </Label>
                                        <Input
                                            id="cj_absent"
                                            placeholder="Contoh: Ahmad (S), Siti (I)"
                                            value={absentStudents}
                                            onChange={(e) =>
                                                setAbsentStudents(
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="cj_notes">
                                            Catatan Kelas
                                        </Label>
                                        <Input
                                            id="cj_notes"
                                            placeholder="Opsional"
                                            value={notes}
                                            onChange={(e) =>
                                                setNotes(e.target.value)
                                            }
                                        />
                                    </div>
                                    <Button
                                        type="submit"
                                        className="w-full"
                                        disabled={submitting}
                                    >
                                        <Plus className="mr-1.5 h-4 w-4" />
                                        {submitting
                                            ? 'Menyimpan...'
                                            : 'Simpan Jurnal Kelas'}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>

                        <Card className="lg:col-span-3">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Riwayat Jurnal Kelas ({journals.length})
                                </CardTitle>
                                <CardDescription>
                                    Rombel {selectedClass?.nama}
                                    {selectedClass?.wali_kelas
                                        ? ` • Wali Kelas: ${selectedClass.wali_kelas}`
                                        : ''}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {journals.length === 0 ? (
                                    <p className="py-8 text-center text-sm text-muted-foreground">
                                        Belum ada catatan jurnal kelas. Anda
                                        tetap dapat mencetak Template Jurnal
                                        Kelas & Absensi Siswa dari tombol di
                                        atas.
                                    </p>
                                ) : (
                                    <div className="divide-y rounded-lg border">
                                        {journals.map((item) => (
                                            <div
                                                key={item.id}
                                                className="flex items-start justify-between gap-3 p-3 text-sm"
                                            >
                                                <div className="space-y-1">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        <Badge variant="secondary">
                                                            {item.journal_date}
                                                        </Badge>
                                                        <Badge variant="outline">
                                                            Jam {item.jam_ke}
                                                        </Badge>
                                                        {item.subject_name && (
                                                            <Badge variant="outline">
                                                                {
                                                                    item.subject_name
                                                                }
                                                            </Badge>
                                                        )}
                                                        {!item.teacher_present && (
                                                            <Badge variant="destructive">
                                                                Guru Tidak Hadir
                                                            </Badge>
                                                        )}
                                                    </div>
                                                    <p className="font-medium">
                                                        {item.topic}
                                                    </p>
                                                    <p className="text-xs text-muted-foreground">
                                                        {item.teacher_name
                                                            ? `Guru: ${item.teacher_name}`
                                                            : 'Tanpa nama guru'}
                                                        {item.absent_students
                                                            ? ` • Tidak hadir: ${item.absent_students}`
                                                            : ''}
                                                    </p>
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() =>
                                                        router.delete(
                                                            `/academic/class-journals/${item.id}`,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <Trash2 className="h-4 w-4 text-destructive" />
                                                </Button>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </CardContent>
                        </Card>
                    </div>
                </>
            )}
        </div>
    );
}

ClassJournalsPage.layout = {
    breadcrumbs: [
        { title: 'Akademik', href: '/academic/class-journals' },
        { title: 'Administrasi Kelas', href: '/academic/class-journals' },
    ] satisfies BreadcrumbItem[],
};
