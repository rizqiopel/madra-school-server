import { Head, router } from '@inertiajs/react';
import {
    CheckCircle2,
    ClipboardEdit,
    Download,
    Plus,
    Trash2,
    Upload,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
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

type SubmissionRow = {
    id: number;
    student_name: string;
    student_identifier: string;
    submission_text: string | null;
    has_file: boolean;
    file_name: string | null;
    submitted_at: string;
    score: number | null;
    feedback: string | null;
};

type AssignmentRow = {
    id: number;
    title: string;
    subject_name: string;
    class_name: string;
    instructions: string;
    due_at: string | null;
    max_score: number;
    creator_name: string;
    submissions_count: number;
    my_submission: {
        id: number;
        submission_text: string | null;
        file_name: string | null;
        submitted_at: string;
        score: number | null;
        feedback: string | null;
    } | null;
    submissions: SubmissionRow[];
};

type SubjectOption = { id: number; nama: string };
type ClassOption = { id: number; nama: string };

type Props = {
    assignments: AssignmentRow[];
    subjects: SubjectOption[];
    classes: ClassOption[];
    canManage: boolean;
    isStudent: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'CBT & LMS', href: '/lms/assignments' },
    { title: 'Tugas Siswa', href: '/lms/assignments' },
];

export default function LmsAssignmentsPage({
    assignments,
    subjects,
    classes,
    canManage,
    isStudent,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [title, setTitle] = useState('');
    const [subjectId, setSubjectId] = useState(
        subjects[0] ? String(subjects[0].id) : '',
    );
    const [classId, setClassId] = useState('all');
    const [instructions, setInstructions] = useState('');
    const [dueAt, setDueAt] = useState('');
    const [maxScore, setMaxScore] = useState('100');

    const [submitTarget, setSubmitTarget] = useState<AssignmentRow | null>(
        null,
    );
    const [subText, setSubText] = useState('');
    const [subFile, setSubFile] = useState<File | null>(null);

    const [viewSubmissions, setViewSubmissions] =
        useState<AssignmentRow | null>(null);
    const [gradeScores, setGradeScores] = useState<Record<number, string>>({});
    const [gradeFeedbacks, setGradeFeedbacks] = useState<
        Record<number, string>
    >({});

    const handleCreate = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        router.post(
            '/lms/assignments',
            {
                title,
                subject_id: Number(subjectId),
                class_id: classId !== 'all' ? Number(classId) : null,
                instructions,
                due_at: dueAt || null,
                max_score: Number(maxScore),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setTitle('');
                    setInstructions('');
                    setDueAt('');
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleStudentSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!submitTarget) return;
        setSubmitting(true);
        setErrors({});

        router.post(
            `/lms/assignments/${submitTarget.id}/submit`,
            {
                submission_text: subText || null,
                ...(subFile ? { file: subFile } : {}),
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setSubmitTarget(null);
                    setSubText('');
                    setSubFile(null);
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const openSubmissions = (a: AssignmentRow) => {
        setViewSubmissions(a);
        const sMap: Record<number, string> = {};
        const fMap: Record<number, string> = {};
        for (const s of a.submissions) {
            sMap[s.id] = s.score !== null ? String(s.score) : '';
            fMap[s.id] = s.feedback ?? '';
        }
        setGradeScores(sMap);
        setGradeFeedbacks(fMap);
    };

    const handleGrade = (e: FormEvent, submissionId: number) => {
        e.preventDefault();
        router.post(
            `/lms/submissions/${submissionId}/grade`,
            {
                score: Number(gradeScores[submissionId] ?? 0),
                feedback: gradeFeedbacks[submissionId] || null,
            },
            { preserveScroll: true },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Tugas Siswa — LMS" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <ClipboardEdit className="h-6 w-6 text-primary" />
                        Tugas &amp; Pengumpulan (LMS)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {isStudent
                            ? 'Kumpulkan tugas kelas secara online via LAN dan pantau nilai serta umpan balik guru.'
                            : 'Berikan tugas kelas, terima pengumpulan jawaban siswa, dan berikan penilaian.'}
                    </p>
                </div>
                {canManage && (
                    <Button onClick={() => setOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        Buat Tugas
                    </Button>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {assignments.length === 0 ? (
                <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    Belum ada tugas yang diberikan.
                </div>
            ) : (
                <div className="grid gap-4 md:grid-cols-2">
                    {assignments.map((a) => (
                        <div
                            key={a.id}
                            className="flex flex-col justify-between rounded-xl border bg-card p-4"
                        >
                            <div className="space-y-2">
                                <div className="flex items-center justify-between gap-2">
                                    <Badge variant="outline">
                                        {a.subject_name}
                                    </Badge>
                                    <Badge variant="secondary">
                                        {a.class_name}
                                    </Badge>
                                </div>
                                <h3 className="font-semibold">{a.title}</h3>
                                <p className="text-xs whitespace-pre-wrap text-muted-foreground">
                                    {a.instructions}
                                </p>
                                <div className="text-xs text-muted-foreground">
                                    {a.due_at ? `Tenggat: ${a.due_at} • ` : ''}
                                    Skor Maks: {a.max_score}
                                </div>

                                {isStudent && a.my_submission && (
                                    <div className="rounded-lg border border-emerald-200 bg-emerald-50/70 p-2.5 text-xs dark:border-emerald-900 dark:bg-emerald-950/30">
                                        <div className="flex items-center gap-1 font-semibold text-emerald-800 dark:text-emerald-300">
                                            <CheckCircle2 className="h-3.5 w-3.5" />
                                            Terkumpul (
                                            {a.my_submission.submitted_at})
                                        </div>
                                        {a.my_submission.score !== null && (
                                            <div className="mt-1">
                                                Nilai:{' '}
                                                <strong>
                                                    {a.my_submission.score} /{' '}
                                                    {a.max_score}
                                                </strong>
                                            </div>
                                        )}
                                        {a.my_submission.feedback && (
                                            <div className="mt-0.5 text-muted-foreground">
                                                Catatan Guru:{' '}
                                                {a.my_submission.feedback}
                                            </div>
                                        )}
                                    </div>
                                )}
                            </div>

                            <div className="mt-4 flex items-center justify-between border-t pt-3">
                                {isStudent ? (
                                    <Button
                                        size="sm"
                                        onClick={() => {
                                            setSubmitTarget(a);
                                            setSubText(
                                                a.my_submission
                                                    ?.submission_text ?? '',
                                            );
                                            setSubFile(null);
                                            setErrors({});
                                        }}
                                    >
                                        <Upload className="mr-1.5 h-3.5 w-3.5" />
                                        {a.my_submission
                                            ? 'Perbarui Jawaban'
                                            : 'Kumpulkan Tugas'}
                                    </Button>
                                ) : (
                                    <>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => openSubmissions(a)}
                                        >
                                            Pengumpulan ({a.submissions_count})
                                        </Button>
                                        {canManage && (
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                onClick={() => {
                                                    if (
                                                        confirm(
                                                            `Hapus tugas "${a.title}"?`,
                                                        )
                                                    ) {
                                                        router.delete(
                                                            `/lms/assignments/${a.id}`,
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        );
                                                    }
                                                }}
                                            >
                                                <Trash2 className="h-4 w-4 text-destructive" />
                                            </Button>
                                        )}
                                    </>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            )}

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Buat Tugas Siswa</DialogTitle>
                        <DialogDescription>
                            Tugas akan muncul pada halaman LMS siswa di kelas
                            target.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleCreate} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Judul Tugas *</Label>
                            <Input
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                required
                            />
                            <InputError message={errors.title} />
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Mata Pelajaran *</Label>
                                <Select
                                    value={subjectId}
                                    onValueChange={setSubjectId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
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
                            <div className="min-w-0 space-y-1.5">
                                <Label>Target Kelas</Label>
                                <Select
                                    value={classId}
                                    onValueChange={setClassId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            Semua Kelas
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
                        </div>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Batas Waktu (Opsional)</Label>
                                <Input
                                    type="datetime-local"
                                    value={dueAt}
                                    onChange={(e) => setDueAt(e.target.value)}
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Skor Maksimal</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    max={1000}
                                    value={maxScore}
                                    onChange={(e) =>
                                        setMaxScore(e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Instruksi Tugas *</Label>
                            <textarea
                                rows={4}
                                value={instructions}
                                onChange={(e) =>
                                    setInstructions(e.target.value)
                                }
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                required
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting ? 'Menyimpan...' : 'Buat Tugas'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={submitTarget !== null}
                onOpenChange={(o) => {
                    if (!o) setSubmitTarget(null);
                }}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            Kumpulkan Tugas — {submitTarget?.title}
                        </DialogTitle>
                        <DialogDescription>
                            Tulis jawaban langsung atau unggah berkas hasil
                            tugas (PDF/Word/Gambar).
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleStudentSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Jawaban Teks</Label>
                            <textarea
                                rows={5}
                                value={subText}
                                onChange={(e) => setSubText(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                            <InputError message={errors.submission_text} />
                        </div>
                        <div className="space-y-1.5">
                            <Label>Lampiran File (Opsional, maks 10 MB)</Label>
                            <Input
                                type="file"
                                accept=".pdf,.doc,.docx,.png,.jpg,.jpeg,.webp,.zip"
                                onChange={(e) =>
                                    setSubFile(e.target.files?.[0] ?? null)
                                }
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSubmitTarget(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting ? 'Mengirim...' : 'Kirim Tugas'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={viewSubmissions !== null}
                onOpenChange={(o) => {
                    if (!o) setViewSubmissions(null);
                }}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            Pengumpulan — {viewSubmissions?.title}
                        </DialogTitle>
                        <DialogDescription>
                            Periksa jawaban siswa dan berikan nilai serta
                            catatan.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-4">
                        {viewSubmissions?.submissions.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Belum ada siswa yang mengumpulkan tugas ini.
                            </p>
                        ) : (
                            viewSubmissions?.submissions.map((sub) => (
                                <form
                                    key={sub.id}
                                    onSubmit={(e) => handleGrade(e, sub.id)}
                                    className="space-y-2 rounded-lg border p-3"
                                >
                                    <div className="flex items-center justify-between">
                                        <div>
                                            <div className="font-medium">
                                                {sub.student_name}
                                            </div>
                                            <div className="text-xs text-muted-foreground">
                                                {sub.student_identifier} •
                                                Dikumpulkan {sub.submitted_at}
                                            </div>
                                        </div>
                                        {sub.has_file && (
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="outline"
                                                asChild
                                            >
                                                <a
                                                    href={`/lms/submissions/${sub.id}/download`}
                                                >
                                                    <Download className="mr-1 h-3.5 w-3.5" />
                                                    Berkas
                                                </a>
                                            </Button>
                                        )}
                                    </div>
                                    {sub.submission_text && (
                                        <div className="rounded bg-muted/40 p-2 text-xs whitespace-pre-wrap">
                                            {sub.submission_text}
                                        </div>
                                    )}
                                    {canManage && (
                                        <div className="grid gap-2 pt-1 sm:grid-cols-4">
                                            <Input
                                                type="number"
                                                step="0.5"
                                                min={0}
                                                max={viewSubmissions.max_score}
                                                placeholder="Nilai"
                                                value={
                                                    gradeScores[sub.id] ?? ''
                                                }
                                                onChange={(e) =>
                                                    setGradeScores((prev) => ({
                                                        ...prev,
                                                        [sub.id]:
                                                            e.target.value,
                                                    }))
                                                }
                                                required
                                            />
                                            <Input
                                                className="sm:col-span-2"
                                                placeholder="Umpan balik guru (opsional)"
                                                value={
                                                    gradeFeedbacks[sub.id] ?? ''
                                                }
                                                onChange={(e) =>
                                                    setGradeFeedbacks(
                                                        (prev) => ({
                                                            ...prev,
                                                            [sub.id]:
                                                                e.target.value,
                                                        }),
                                                    )
                                                }
                                            />
                                            <Button type="submit" size="sm">
                                                Simpan
                                            </Button>
                                        </div>
                                    )}
                                </form>
                            ))
                        )}
                    </div>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setViewSubmissions(null)}
                        >
                            Tutup
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

LmsAssignmentsPage.layout = {
    breadcrumbs,
};
