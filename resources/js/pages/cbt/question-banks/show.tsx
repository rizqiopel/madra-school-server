import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Download, Plus, Trash2, Upload } from 'lucide-react';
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

type QuestionRow = {
    id: number;
    type: 'multiple_choice' | 'true_false' | 'essay';
    question_text: string;
    options_json: { key: string; text: string }[];
    correct_answer: string | null;
    points: number;
};

type Props = {
    bank: {
        id: number;
        title: string;
        subject_name: string;
        grade_level: string | null;
        description: string | null;
    };
    questions: QuestionRow[];
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Bank Soal', href: '/cbt/question-banks' },
    { title: 'Detail Soal', href: '/cbt/question-banks' },
];

export default function QuestionBankShowPage({
    bank,
    questions,
    canManage,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [importOpen, setImportOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [type, setType] = useState<
        'multiple_choice' | 'true_false' | 'essay'
    >('multiple_choice');
    const [questionText, setQuestionText] = useState('');
    const [optA, setOptA] = useState('');
    const [optB, setOptB] = useState('');
    const [optC, setOptC] = useState('');
    const [optD, setOptD] = useState('');
    const [optE, setOptE] = useState('');
    const [correctAnswer, setCorrectAnswer] = useState('A');
    const [points, setPoints] = useState('2');
    const [importFile, setImportFile] = useState<File | null>(null);

    const handleAddQuestion = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        router.post(
            `/cbt/question-banks/${bank.id}/questions`,
            {
                type,
                question_text: questionText,
                option_a: optA,
                option_b: optB,
                option_c: optC,
                option_d: optD,
                option_e: optE,
                correct_answer: correctAnswer,
                points: Number(points),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setQuestionText('');
                    setOptA('');
                    setOptB('');
                    setOptC('');
                    setOptD('');
                    setOptE('');
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleImport = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!importFile) return;
        setSubmitting(true);
        router.post(
            `/cbt/question-banks/${bank.id}/import`,
            { file: importFile },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setImportOpen(false);
                    setImportFile(null);
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`${bank.title} — Bank Soal`} />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <Link
                        href="/cbt/question-banks"
                        className="mb-1 inline-flex items-center text-xs text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="mr-1 h-3.5 w-3.5" />
                        Kembali ke Bank Soal
                    </Link>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {bank.title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {bank.subject_name}
                        {bank.grade_level
                            ? ` • Tingkat ${bank.grade_level}`
                            : ''}{' '}
                        • {questions.length} butir soal
                    </p>
                </div>

                {canManage && (
                    <div className="flex flex-wrap gap-2">
                        <Button variant="outline" size="sm" asChild>
                            <a href="/cbt/question-banks/template">
                                <Download className="mr-1.5 h-4 w-4" />
                                Template Excel
                            </a>
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setImportOpen(true)}
                        >
                            <Upload className="mr-1.5 h-4 w-4" />
                            Impor Excel
                        </Button>
                        <Button size="sm" onClick={() => setOpen(true)}>
                            <Plus className="mr-1.5 h-4 w-4" />
                            Tambah Soal
                        </Button>
                    </div>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="space-y-3">
                {questions.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        Belum ada soal. Tambahkan manual atau impor langsung
                        dari file Excel (.xlsx).
                    </div>
                ) : (
                    questions.map((q, idx) => (
                        <div
                            key={q.id}
                            className="rounded-xl border bg-card p-4"
                        >
                            <div className="flex items-start justify-between gap-2">
                                <div className="flex items-center gap-2">
                                    <Badge variant="outline">
                                        No. {idx + 1}
                                    </Badge>
                                    <Badge variant="secondary">
                                        {q.type === 'multiple_choice'
                                            ? 'Pilihan Ganda'
                                            : q.type === 'true_false'
                                              ? 'Benar / Salah'
                                              : 'Esai'}
                                    </Badge>
                                    <span className="text-xs text-muted-foreground">
                                        Bobot: {q.points} poin
                                    </span>
                                </div>
                                {canManage && (
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        onClick={() => {
                                            if (
                                                confirm('Hapus butir soal ini?')
                                            ) {
                                                router.delete(
                                                    `/cbt/question-banks/${bank.id}/questions/${q.id}`,
                                                    { preserveScroll: true },
                                                );
                                            }
                                        }}
                                    >
                                        <Trash2 className="h-4 w-4 text-destructive" />
                                    </Button>
                                )}
                            </div>
                            <p className="mt-2 text-sm font-medium whitespace-pre-wrap">
                                {q.question_text}
                            </p>
                            {q.options_json.length > 0 && (
                                <div className="mt-2 grid gap-1 text-xs sm:grid-cols-2">
                                    {q.options_json.map((opt) => (
                                        <div
                                            key={opt.key}
                                            className={`rounded border px-2.5 py-1.5 ${
                                                q.correct_answer?.toLowerCase() ===
                                                opt.key.toLowerCase()
                                                    ? 'border-emerald-400 bg-emerald-50 font-semibold text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200'
                                                    : 'text-muted-foreground'
                                            }`}
                                        >
                                            <span className="font-mono font-bold">
                                                {opt.key.toUpperCase()}.
                                            </span>{' '}
                                            {opt.text}
                                        </div>
                                    ))}
                                </div>
                            )}
                            {q.type === 'essay' && q.correct_answer && (
                                <div className="mt-2 rounded bg-muted/40 p-2 text-xs text-muted-foreground">
                                    Rubrik / Kunci: {q.correct_answer}
                                </div>
                            )}
                        </div>
                    ))
                )}
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Tambah Butir Soal</DialogTitle>
                        <DialogDescription>
                            Pilih tipe soal (Pilihan Ganda, Benar/Salah, atau
                            Esai).
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleAddQuestion} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Tipe Soal</Label>
                                <Select
                                    value={type}
                                    onValueChange={(v) => {
                                        const next = v as
                                            | 'multiple_choice'
                                            | 'true_false'
                                            | 'essay';
                                        setType(next);
                                        if (next === 'true_false') {
                                            setCorrectAnswer('true');
                                        } else if (next === 'multiple_choice') {
                                            setCorrectAnswer('A');
                                        } else {
                                            setCorrectAnswer('');
                                        }
                                    }}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="multiple_choice">
                                            Pilihan Ganda
                                        </SelectItem>
                                        <SelectItem value="true_false">
                                            Benar / Salah
                                        </SelectItem>
                                        <SelectItem value="essay">
                                            Esai / Uraian
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Bobot Nilai *</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    max={100}
                                    value={points}
                                    onChange={(e) => setPoints(e.target.value)}
                                    required
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Pertanyaan *</Label>
                            <textarea
                                rows={3}
                                value={questionText}
                                onChange={(e) =>
                                    setQuestionText(e.target.value)
                                }
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                required
                            />
                            <InputError message={errors.question_text} />
                        </div>

                        {type === 'multiple_choice' && (
                            <div className="space-y-2">
                                <Label>Pilihan Jawaban</Label>
                                <Input
                                    placeholder="Opsi A *"
                                    value={optA}
                                    onChange={(e) => setOptA(e.target.value)}
                                    required
                                />
                                <Input
                                    placeholder="Opsi B *"
                                    value={optB}
                                    onChange={(e) => setOptB(e.target.value)}
                                    required
                                />
                                <Input
                                    placeholder="Opsi C"
                                    value={optC}
                                    onChange={(e) => setOptC(e.target.value)}
                                />
                                <Input
                                    placeholder="Opsi D"
                                    value={optD}
                                    onChange={(e) => setOptD(e.target.value)}
                                />
                                <Input
                                    placeholder="Opsi E (Opsional)"
                                    value={optE}
                                    onChange={(e) => setOptE(e.target.value)}
                                />
                                <div className="space-y-1.5 pt-1">
                                    <Label>Kunci Jawaban</Label>
                                    <Select
                                        value={correctAnswer}
                                        onValueChange={setCorrectAnswer}
                                    >
                                        <SelectTrigger className="w-full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="A">A</SelectItem>
                                            <SelectItem value="B">B</SelectItem>
                                            <SelectItem value="C">C</SelectItem>
                                            <SelectItem value="D">D</SelectItem>
                                            <SelectItem value="E">E</SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>
                        )}

                        {type === 'true_false' && (
                            <div className="space-y-1.5">
                                <Label>Kunci Jawaban</Label>
                                <Select
                                    value={correctAnswer}
                                    onValueChange={setCorrectAnswer}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="true">
                                            Benar
                                        </SelectItem>
                                        <SelectItem value="false">
                                            Salah
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        )}

                        {type === 'essay' && (
                            <div className="space-y-1.5">
                                <Label>
                                    Rubrik / Kunci Jawaban Esai (Opsional)
                                </Label>
                                <textarea
                                    rows={2}
                                    value={correctAnswer}
                                    onChange={(e) =>
                                        setCorrectAnswer(e.target.value)
                                    }
                                    className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                />
                            </div>
                        )}

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting ? 'Menyimpan...' : 'Simpan Soal'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={importOpen} onOpenChange={setImportOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Impor Soal dari Excel (.xlsx)</DialogTitle>
                        <DialogDescription>
                            Gunakan template Excel yang tersedia agar kolom tipe
                            soal, opsi, dan kunci jawaban sesuai.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleImport} className="space-y-4">
                        <Input
                            type="file"
                            accept=".xlsx"
                            onChange={(e) =>
                                setImportFile(e.target.files?.[0] ?? null)
                            }
                            required
                        />
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setImportOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={!importFile || submitting}
                            >
                                {submitting ? 'Mengimpor...' : 'Impor Sekarang'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

QuestionBankShowPage.layout = {
    breadcrumbs,
};
