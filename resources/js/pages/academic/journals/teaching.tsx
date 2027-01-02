import { Head, Link, router } from '@inertiajs/react';
import {
    BookOpenText,
    ClipboardList,
    FileDown,
    FileSpreadsheet,
    FileText,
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

type AssignmentItem = {
    id: number;
    class_name: string;
    tingkat: string;
    subject_name: string;
    teacher_name: string;
    hours_per_week: number;
};

type JournalItem = {
    id: number;
    journal_date: string;
    meeting_number: number | null;
    jam_ke: string | null;
    topic: string;
    activities: string | null;
    attendance_summary: string | null;
    notes: string | null;
};

type Props = {
    activePeriod: { id: number; label: string } | null;
    assignments: AssignmentItem[];
    selectedAssignmentId: number | null;
    journals: JournalItem[];
    isScopedTeacher: boolean;
    status?: string;
    error?: string;
};

export default function TeachingJournalsPage({
    activePeriod,
    assignments,
    selectedAssignmentId,
    journals,
    isScopedTeacher,
    status,
    error,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);
    const [journalDate, setJournalDate] = useState(today);
    const [meetingNumber, setMeetingNumber] = useState(
        String(journals.length + 1),
    );
    const [jamKe, setJamKe] = useState('1-2');
    const [topic, setTopic] = useState('');
    const [activities, setActivities] = useState('');
    const [attendanceSummary, setAttendanceSummary] = useState('');
    const [notes, setNotes] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const selected = assignments.find((a) => a.id === selectedAssignmentId);

    const handleSelectAssignment = (value: string) => {
        router.get(
            '/academic/teaching-journals',
            { assignment_id: value },
            { preserveState: false },
        );
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!selectedAssignmentId || !topic.trim()) return;
        setSubmitting(true);
        router.post(
            '/academic/teaching-journals',
            {
                teaching_assignment_id: selectedAssignmentId,
                journal_date: journalDate,
                meeting_number: meetingNumber ? Number(meetingNumber) : null,
                jam_ke: jamKe || null,
                topic,
                activities: activities || null,
                attendance_summary: attendanceSummary || null,
                notes: notes || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setTopic('');
                    setActivities('');
                    setAttendanceSummary('');
                    setNotes('');
                    setMeetingNumber(String(journals.length + 2));
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Jurnal Harian Guru" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <BookOpenText className="h-6 w-6 text-primary" />
                        Jurnal Harian Guru
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Dokumen administrasi harian mengajar (Cover, Daftar
                        Nilai, Daftar Hadir, Template & Catatan Jurnal Mengajar)
                        {activePeriod ? ` • ${activePeriod.label}` : ''}.
                    </p>
                </div>
                <Button variant="outline" size="sm" asChild>
                    <Link href="/academic/class-journals">
                        <ClipboardList className="mr-1.5 h-4 w-4" />
                        Buka Administrasi Kelas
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

            {assignments.length === 0 ? (
                <Card>
                    <CardContent className="py-10 text-center text-sm text-muted-foreground">
                        {isScopedTeacher
                            ? 'Anda belum memiliki penugasan mengajar pada periode aktif. Hubungi Operator/Kurikulum untuk menetapkan Tugas Mengajar.'
                            : 'Belum ada data Tugas Mengajar pada periode aktif. Tambahkan terlebih dahulu di menu Tugas Mengajar.'}
                    </CardContent>
                </Card>
            ) : (
                <>
                    <Card>
                        <CardHeader className="pb-3">
                            <CardTitle className="text-base">
                                Pilih Kelas & Mata Pelajaran + Cetak Paket
                                Administrasi Guru
                            </CardTitle>
                            <CardDescription>
                                Seluruh dokumen PDF otomatis terisi identitas
                                madrasah, guru, daftar siswa rombel, dan data
                                nilai/jurnal yang sudah diinput.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="max-w-lg">
                                <Label htmlFor="assignment_select">
                                    Penugasan Mengajar (Rombel — Mapel — Guru)
                                </Label>
                                <Select
                                    value={
                                        selectedAssignmentId
                                            ? String(selectedAssignmentId)
                                            : ''
                                    }
                                    onValueChange={handleSelectAssignment}
                                >
                                    <SelectTrigger
                                        id="assignment_select"
                                        className="mt-1.5"
                                    >
                                        <SelectValue placeholder="Pilih penugasan mengajar" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {assignments.map((a) => (
                                            <SelectItem
                                                key={a.id}
                                                value={String(a.id)}
                                            >
                                                {a.class_name} —{' '}
                                                {a.subject_name} (
                                                {a.teacher_name})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            {selected && (
                                <div className="flex flex-wrap gap-2 pt-1">
                                    <Button size="sm" asChild>
                                        <a
                                            href={`/academic/teaching-journals/${selected.id}/pdf/bundle`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Printer className="mr-1.5 h-4 w-4" />
                                            Cetak Paket Lengkap (4 Dokumen)
                                        </a>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={`/academic/teaching-journals/${selected.id}/pdf/cover`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <FileText className="mr-1.5 h-4 w-4" />
                                            Cover
                                        </a>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={`/academic/teaching-journals/${selected.id}/pdf/grades`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <FileSpreadsheet className="mr-1.5 h-4 w-4" />
                                            Daftar Nilai
                                        </a>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={`/academic/teaching-journals/${selected.id}/pdf/attendance`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <FileDown className="mr-1.5 h-4 w-4" />
                                            Daftar Hadir
                                        </a>
                                    </Button>
                                    <Button variant="outline" size="sm" asChild>
                                        <a
                                            href={`/academic/teaching-journals/${selected.id}/pdf/journal`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <BookOpenText className="mr-1.5 h-4 w-4" />
                                            Template Jurnal Mengajar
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
                                    Catat Jurnal Mengajar Harian
                                </CardTitle>
                                <CardDescription>
                                    Entri yang disimpan otomatis ikut tercetak
                                    di PDF Jurnal Mengajar.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <form
                                    onSubmit={handleSubmit}
                                    className="space-y-3"
                                >
                                    <div className="grid grid-cols-3 gap-2">
                                        <div className="col-span-1 grid gap-1.5">
                                            <Label htmlFor="j_date">
                                                Tanggal *
                                            </Label>
                                            <Input
                                                id="j_date"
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
                                            <Label htmlFor="j_pert">
                                                Pertemuan
                                            </Label>
                                            <Input
                                                id="j_pert"
                                                type="number"
                                                min={1}
                                                value={meetingNumber}
                                                onChange={(e) =>
                                                    setMeetingNumber(
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1.5">
                                            <Label htmlFor="j_jam">
                                                Jam Ke
                                            </Label>
                                            <Input
                                                id="j_jam"
                                                placeholder="1-2"
                                                value={jamKe}
                                                onChange={(e) =>
                                                    setJamKe(e.target.value)
                                                }
                                            />
                                        </div>
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="j_topic">
                                            Materi / Tujuan Pembelajaran *
                                        </Label>
                                        <Input
                                            id="j_topic"
                                            placeholder="Contoh: Tajwid — Hukum Nun Sukun & Tanwin"
                                            value={topic}
                                            onChange={(e) =>
                                                setTopic(e.target.value)
                                            }
                                            required
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="j_act">
                                            Kegiatan Pembelajaran
                                        </Label>
                                        <Input
                                            id="j_act"
                                            placeholder="Diskusi kelompok, latihan soal, praktik membaca..."
                                            value={activities}
                                            onChange={(e) =>
                                                setActivities(e.target.value)
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="j_att">
                                            Ringkasan Kehadiran
                                        </Label>
                                        <Input
                                            id="j_att"
                                            placeholder="Contoh: Hadir 28, Sakit 1, Izin 1"
                                            value={attendanceSummary}
                                            onChange={(e) =>
                                                setAttendanceSummary(
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </div>
                                    <div className="grid gap-1.5">
                                        <Label htmlFor="j_notes">
                                            Catatan / Refleksi
                                        </Label>
                                        <Input
                                            id="j_notes"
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
                                            : 'Simpan Catatan Jurnal'}
                                    </Button>
                                </form>
                            </CardContent>
                        </Card>

                        <Card className="lg:col-span-3">
                            <CardHeader>
                                <CardTitle className="text-base">
                                    Riwayat Jurnal Mengajar ({journals.length})
                                </CardTitle>
                                <CardDescription>
                                    {selected
                                        ? `${selected.class_name} • ${selected.subject_name} (${selected.teacher_name})`
                                        : 'Daftar catatan mengajar.'}
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                {journals.length === 0 ? (
                                    <p className="py-8 text-center text-sm text-muted-foreground">
                                        Belum ada entri jurnal digital. Anda
                                        tetap dapat mencetak Template Jurnal
                                        Mengajar kosong dari tombol di atas.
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
                                                        {item.meeting_number && (
                                                            <Badge variant="outline">
                                                                Pert.{' '}
                                                                {
                                                                    item.meeting_number
                                                                }
                                                            </Badge>
                                                        )}
                                                        {item.jam_ke && (
                                                            <Badge variant="outline">
                                                                Jam{' '}
                                                                {item.jam_ke}
                                                            </Badge>
                                                        )}
                                                    </div>
                                                    <p className="font-medium">
                                                        {item.topic}
                                                    </p>
                                                    {item.activities && (
                                                        <p className="text-xs text-muted-foreground">
                                                            {item.activities}
                                                        </p>
                                                    )}
                                                    {(item.attendance_summary ||
                                                        item.notes) && (
                                                        <p className="text-xs text-muted-foreground">
                                                            {item.attendance_summary
                                                                ? `Kehadiran: ${item.attendance_summary}`
                                                                : ''}
                                                            {item.attendance_summary &&
                                                            item.notes
                                                                ? ' • '
                                                                : ''}
                                                            {item.notes ?? ''}
                                                        </p>
                                                    )}
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() =>
                                                        router.delete(
                                                            `/academic/teaching-journals/${item.id}`,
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

TeachingJournalsPage.layout = {
    breadcrumbs: [
        { title: 'Akademik', href: '/academic/teaching-journals' },
        { title: 'Jurnal Harian Guru', href: '/academic/teaching-journals' },
    ] satisfies BreadcrumbItem[],
};
