import { Head, Link, router } from '@inertiajs/react';
import { BookMarked, Eye, Plus, Trash2 } from 'lucide-react';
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

type BankRow = {
    id: number;
    title: string;
    subject_id: number;
    subject_name: string;
    grade_level: string | null;
    description: string | null;
    questions_count: number;
    creator_name: string;
};

type SubjectOption = { id: number; kode: string; nama: string };

type Props = {
    banks: BankRow[];
    subjects: SubjectOption[];
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'CBT & LMS', href: '/cbt/question-banks' },
    { title: 'Bank Soal', href: '/cbt/question-banks' },
];

export default function QuestionBanksPage({
    banks,
    subjects,
    canManage,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [title, setTitle] = useState('');
    const [subjectId, setSubjectId] = useState(
        subjects[0] ? String(subjects[0].id) : '',
    );
    const [gradeLevel, setGradeLevel] = useState('');
    const [description, setDescription] = useState('');

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});
        router.post(
            '/cbt/question-banks',
            {
                title,
                subject_id: Number(subjectId),
                grade_level: gradeLevel || null,
                description: description || null,
            },
            {
                onSuccess: () => {
                    setOpen(false);
                    setTitle('');
                    setGradeLevel('');
                    setDescription('');
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Bank Soal — CBT & LMS" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <BookMarked className="h-6 w-6 text-primary" />
                        Bank Soal CBT
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola kumpulan soal Pilihan Ganda, Benar/Salah, dan
                        Esai serta impor massal via Excel (.xlsx).
                    </p>
                </div>
                {canManage && (
                    <Button onClick={() => setOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        Buat Bank Soal
                    </Button>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {banks.length === 0 ? (
                <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    Belum ada bank soal. Buat bank soal pertama untuk mulai
                    menyusun ujian CBT.
                </div>
            ) : (
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {banks.map((bank) => (
                        <div
                            key={bank.id}
                            className="flex flex-col justify-between rounded-xl border bg-card p-4"
                        >
                            <div className="space-y-2">
                                <div className="flex items-start justify-between gap-2">
                                    <Badge variant="outline">
                                        {bank.subject_name}
                                    </Badge>
                                    <Badge variant="secondary">
                                        {bank.questions_count} soal
                                    </Badge>
                                </div>
                                <h3 className="font-semibold">{bank.title}</h3>
                                <div className="text-xs text-muted-foreground">
                                    {bank.grade_level
                                        ? `Tingkat ${bank.grade_level} • `
                                        : ''}
                                    Oleh: {bank.creator_name}
                                </div>
                                {bank.description && (
                                    <p className="text-xs text-muted-foreground">
                                        {bank.description}
                                    </p>
                                )}
                            </div>
                            <div className="mt-4 flex items-center justify-between border-t pt-3">
                                <Button size="sm" variant="outline" asChild>
                                    <Link
                                        href={`/cbt/question-banks/${bank.id}`}
                                    >
                                        <Eye className="mr-1.5 h-3.5 w-3.5" />
                                        Kelola Soal
                                    </Link>
                                </Button>
                                {canManage && (
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus bank soal "${bank.title}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    `/cbt/question-banks/${bank.id}`,
                                                );
                                            }
                                        }}
                                    >
                                        <Trash2 className="h-4 w-4 text-destructive" />
                                    </Button>
                                )}
                            </div>
                        </div>
                    ))}
                </div>
            )}

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Buat Bank Soal Baru</DialogTitle>
                        <DialogDescription>
                            Setelah dibuat, Anda bisa menambah soal satu per
                            satu atau impor dari Excel.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Judul Bank Soal *</Label>
                            <Input
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                placeholder="PAS Ganjil Fiqih Kelas 7"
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
                                        <SelectValue placeholder="Pilih Mapel" />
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
                            <div className="space-y-1.5">
                                <Label>Tingkat (Opsional)</Label>
                                <Input
                                    value={gradeLevel}
                                    onChange={(e) =>
                                        setGradeLevel(e.target.value)
                                    }
                                    placeholder="7 / 8 / 9 / 10"
                                />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Deskripsi (Opsional)</Label>
                            <textarea
                                rows={2}
                                value={description}
                                onChange={(e) => setDescription(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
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
                                {submitting ? 'Menyimpan...' : 'Buat Bank Soal'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

QuestionBanksPage.layout = {
    breadcrumbs,
};
