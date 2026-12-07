import { Head, Link, router } from '@inertiajs/react';
import { BarChart2, Laptop, Play, Plus, Trash2 } from 'lucide-react';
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

type ExamRow = {
    id: number;
    title: string;
    subject_name: string;
    class_name: string;
    question_bank_title: string;
    duration_minutes: number;
    start_at: string | null;
    end_at: string | null;
    has_token: boolean;
    token: string | null;
    max_tab_switches: number;
    status: 'draft' | 'published' | 'closed';
    attempts_count: number;
    my_attempt: {
        id: number;
        status: string;
        total_score: number;
    } | null;
};

type BankOption = {
    id: number;
    title: string;
    subject_id: number;
    questions_count: number;
};
type SubjectOption = { id: number; nama: string };
type ClassOption = { id: number; nama: string };

type Props = {
    exams: ExamRow[];
    banks: BankOption[];
    subjects: SubjectOption[];
    classes: ClassOption[];
    canManage: boolean;
    isStudent: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'CBT & LMS', href: '/cbt/exams' },
    { title: 'Ujian CBT', href: '/cbt/exams' },
];

export default function CbtExamsPage({
    exams,
    banks,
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
    const [bankId, setBankId] = useState(banks[0] ? String(banks[0].id) : '');
    const [subjectId, setSubjectId] = useState(
        banks[0]
            ? String(banks[0].subject_id)
            : subjects[0]
              ? String(subjects[0].id)
              : '',
    );
    const [classId, setClassId] = useState('all');
    const [duration, setDuration] = useState('60');
    const [token, setToken] = useState('');
    const [maxTabs, setMaxTabs] = useState('3');
    const [shuffleQ, setShuffleQ] = useState(true);
    const [shuffleO, setShuffleO] = useState(false);
    const [showResult, setShowResult] = useState(true);
    const [examStatus, setExamStatus] = useState('published');

    const [startExam, setStartExam] = useState<ExamRow | null>(null);
    const [inputToken, setInputToken] = useState('');

    const handleBankChange = (val: string) => {
        setBankId(val);
        const found = banks.find((b) => String(b.id) === val);
        if (found) setSubjectId(String(found.subject_id));
    };

    const handleCreate = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        router.post(
            '/cbt/exams',
            {
                title,
                question_bank_id: Number(bankId),
                subject_id: Number(subjectId),
                class_id: classId !== 'all' ? Number(classId) : null,
                duration_minutes: Number(duration),
                token: token || null,
                shuffle_questions: shuffleQ,
                shuffle_options: shuffleO,
                show_result_immediately: showResult,
                max_tab_switches: Number(maxTabs),
                status: examStatus,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setTitle('');
                    setToken('');
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleStartExam = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!startExam) return;
        router.post(
            `/cbt/exams/${startExam.id}/start`,
            { token: inputToken },
            {
                onError: (errs: Record<string, string>) => setErrors(errs),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Ujian CBT — CBT & LMS" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Laptop className="h-6 w-6 text-primary" />
                        Ujian Berbasis Komputer (CBT)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {isStudent
                            ? 'Pilih ujian yang tersedia untuk mulai mengerjakan dengan timer dan auto-save.'
                            : 'Jadwalkan ujian CBT, pantau peserta & log pindah tab, serta koreksi nilai.'}
                    </p>
                </div>
                {canManage && (
                    <Button onClick={() => setOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        Buat Ujian CBT
                    </Button>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {exams.length === 0 ? (
                <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    Belum ada ujian CBT yang tersedia.
                </div>
            ) : (
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {exams.map((exam) => (
                        <div
                            key={exam.id}
                            className="flex flex-col justify-between rounded-xl border bg-card p-4"
                        >
                            <div className="space-y-2">
                                <div className="flex items-center justify-between gap-2">
                                    <Badge
                                        variant={
                                            exam.status === 'published'
                                                ? 'default'
                                                : 'secondary'
                                        }
                                    >
                                        {exam.status}
                                    </Badge>
                                    <span className="text-xs text-muted-foreground">
                                        {exam.duration_minutes} menit
                                    </span>
                                </div>
                                <h3 className="font-semibold">{exam.title}</h3>
                                <div className="text-xs text-muted-foreground">
                                    {exam.subject_name} • {exam.class_name}
                                </div>
                                {!isStudent && (
                                    <div className="text-xs text-muted-foreground">
                                        Bank: {exam.question_bank_title} •{' '}
                                        {exam.attempts_count} peserta
                                        {exam.token && (
                                            <div>
                                                Token:{' '}
                                                <span className="font-mono font-bold text-primary">
                                                    {exam.token}
                                                </span>
                                            </div>
                                        )}
                                    </div>
                                )}
                                {isStudent && exam.my_attempt && (
                                    <div className="rounded bg-muted/50 px-2.5 py-1.5 text-xs">
                                        Status:{' '}
                                        <strong>
                                            {exam.my_attempt.status}
                                        </strong>
                                        {exam.my_attempt.status !==
                                            'in_progress' && (
                                            <>
                                                {' '}
                                                • Nilai:{' '}
                                                <strong>
                                                    {
                                                        exam.my_attempt
                                                            .total_score
                                                    }
                                                </strong>
                                            </>
                                        )}
                                    </div>
                                )}
                            </div>

                            <div className="mt-4 flex flex-wrap items-center justify-between gap-2 border-t pt-3">
                                {isStudent ? (
                                    exam.my_attempt?.status ===
                                    'in_progress' ? (
                                        <Button
                                            size="sm"
                                            asChild
                                            className="w-full"
                                        >
                                            <Link
                                                href={`/cbt/exams/${exam.id}/take`}
                                            >
                                                <Play className="mr-1.5 h-3.5 w-3.5" />
                                                Lanjutkan Ujian
                                            </Link>
                                        </Button>
                                    ) : exam.my_attempt ? (
                                        <Badge variant="outline">
                                            Sudah Selesai
                                        </Badge>
                                    ) : (
                                        <Button
                                            size="sm"
                                            className="w-full"
                                            onClick={() => {
                                                if (exam.has_token) {
                                                    setStartExam(exam);
                                                    setInputToken('');
                                                    setErrors({});
                                                } else {
                                                    router.post(
                                                        `/cbt/exams/${exam.id}/start`,
                                                    );
                                                }
                                            }}
                                        >
                                            <Play className="mr-1.5 h-3.5 w-3.5" />
                                            Mulai Ujian
                                        </Button>
                                    )
                                ) : (
                                    <>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            asChild
                                        >
                                            <Link
                                                href={`/cbt/exams/${exam.id}/results`}
                                            >
                                                <BarChart2 className="mr-1.5 h-3.5 w-3.5" />
                                                Hasil &amp; Koreksi
                                            </Link>
                                        </Button>
                                        {canManage && (
                                            <div className="flex items-center gap-1">
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        router.patch(
                                                            `/cbt/exams/${exam.id}/status`,
                                                            {
                                                                status:
                                                                    exam.status ===
                                                                    'published'
                                                                        ? 'closed'
                                                                        : 'published',
                                                            },
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    {exam.status === 'published'
                                                        ? 'Tutup'
                                                        : 'Buka'}
                                                </Button>
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                `Hapus ujian "${exam.title}"?`,
                                                            )
                                                        ) {
                                                            router.delete(
                                                                `/cbt/exams/${exam.id}`,
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            );
                                                        }
                                                    }}
                                                >
                                                    <Trash2 className="h-4 w-4 text-destructive" />
                                                </Button>
                                            </div>
                                        )}
                                    </>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            )}

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Buat Ujian CBT Baru</DialogTitle>
                        <DialogDescription>
                            Hubungkan bank soal dan atur durasi serta pengawasan
                            anti-contek.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleCreate} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Judul Ujian *</Label>
                            <Input
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                placeholder="Ujian Tengah Semester Matematika"
                                required
                            />
                            <InputError message={errors.title} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Bank Soal *</Label>
                                <Select
                                    value={bankId}
                                    onValueChange={handleBankChange}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih Bank Soal" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {banks.map((b) => (
                                            <SelectItem
                                                key={b.id}
                                                value={String(b.id)}
                                            >
                                                {b.title} ({b.questions_count}{' '}
                                                soal)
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

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Durasi (menit)</Label>
                                <Input
                                    type="number"
                                    min={5}
                                    max={360}
                                    value={duration}
                                    onChange={(e) =>
                                        setDuration(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Token (Opsional)</Label>
                                <Input
                                    value={token}
                                    onChange={(e) => setToken(e.target.value)}
                                    placeholder="ABC123"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Batas Pindah Tab</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    max={20}
                                    value={maxTabs}
                                    onChange={(e) => setMaxTabs(e.target.value)}
                                    required
                                />
                            </div>
                        </div>

                        <div className="space-y-2 text-sm">
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={shuffleQ}
                                    onChange={(e) =>
                                        setShuffleQ(e.target.checked)
                                    }
                                />
                                Acak urutan soal per siswa
                            </label>
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={shuffleO}
                                    onChange={(e) =>
                                        setShuffleO(e.target.checked)
                                    }
                                />
                                Acak urutan pilihan jawaban (PG)
                            </label>
                            <label className="flex items-center gap-2">
                                <input
                                    type="checkbox"
                                    checked={showResult}
                                    onChange={(e) =>
                                        setShowResult(e.target.checked)
                                    }
                                />
                                Tampilkan nilai otomatis segera setelah submit
                            </label>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Status Publikasi</Label>
                            <Select
                                value={examStatus}
                                onValueChange={setExamStatus}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="published">
                                        Terbitkan Sekarang (Aktif)
                                    </SelectItem>
                                    <SelectItem value="draft">Draft</SelectItem>
                                </SelectContent>
                            </Select>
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
                                {submitting ? 'Menyimpan...' : 'Simpan Ujian'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={startExam !== null}
                onOpenChange={(o) => {
                    if (!o) setStartExam(null);
                }}
            >
                <DialogContent className="sm:max-w-sm">
                    <DialogHeader>
                        <DialogTitle>Masukkan Token Ujian</DialogTitle>
                        <DialogDescription>
                            {startExam?.title}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleStartExam} className="space-y-4">
                        <Input
                            value={inputToken}
                            onChange={(e) => setInputToken(e.target.value)}
                            placeholder="Ketik token dari pengawas..."
                            required
                        />
                        <InputError message={errors.token} />
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setStartExam(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit">Masuk Ujian</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

CbtExamsPage.layout = {
    breadcrumbs,
};
