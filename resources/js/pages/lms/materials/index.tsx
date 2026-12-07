import { Head, router } from '@inertiajs/react';
import { BookOpen, Download, Plus, Trash2 } from 'lucide-react';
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

type MaterialRow = {
    id: number;
    title: string;
    subject_name: string;
    class_name: string;
    content: string | null;
    has_file: boolean;
    file_name: string | null;
    creator_name: string;
    created_at: string | null;
};

type SubjectOption = { id: number; kode: string; nama: string };
type ClassOption = { id: number; nama: string };

type Props = {
    materials: MaterialRow[];
    subjects: SubjectOption[];
    classes: ClassOption[];
    selectedSubjectId: number | null;
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'CBT & LMS', href: '/lms/materials' },
    { title: 'Materi Pembelajaran', href: '/lms/materials' },
];

export default function LmsMaterialsPage({
    materials,
    subjects,
    classes,
    selectedSubjectId,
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
    const [classId, setClassId] = useState('all');
    const [content, setContent] = useState('');
    const [file, setFile] = useState<File | null>(null);

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        router.post(
            '/lms/materials',
            {
                title,
                subject_id: Number(subjectId),
                class_id: classId !== 'all' ? Number(classId) : null,
                content: content || null,
                ...(file ? { file } : {}),
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setTitle('');
                    setContent('');
                    setFile(null);
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Materi Pembelajaran — LMS" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <BookOpen className="h-6 w-6 text-primary" />
                        Materi Pembelajaran (LMS)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Bagikan bahan ajar, modul PDF/PPT, dan catatan belajar
                        yang dapat diakses siswa via LAN.
                    </p>
                </div>
                {canManage && (
                    <Button onClick={() => setOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        Unggah Materi
                    </Button>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="flex items-center gap-3">
                <Select
                    value={
                        selectedSubjectId ? String(selectedSubjectId) : 'all'
                    }
                    onValueChange={(val) =>
                        router.get(
                            '/lms/materials',
                            val !== 'all' ? { subject_id: val } : {},
                            { preserveState: true, replace: true },
                        )
                    }
                >
                    <SelectTrigger className="w-[220px]">
                        <SelectValue placeholder="Semua Mata Pelajaran" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">
                            Semua Mata Pelajaran
                        </SelectItem>
                        {subjects.map((s) => (
                            <SelectItem key={s.id} value={String(s.id)}>
                                {s.nama}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            {materials.length === 0 ? (
                <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                    Belum ada materi pembelajaran tersedia.
                </div>
            ) : (
                <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                    {materials.map((m) => (
                        <div
                            key={m.id}
                            className="flex flex-col justify-between rounded-xl border bg-card p-4"
                        >
                            <div className="space-y-2">
                                <div className="flex items-center justify-between gap-2">
                                    <Badge variant="outline">
                                        {m.subject_name}
                                    </Badge>
                                    <Badge variant="secondary">
                                        {m.class_name}
                                    </Badge>
                                </div>
                                <h3 className="font-semibold">{m.title}</h3>
                                {m.content && (
                                    <p className="line-clamp-3 text-xs whitespace-pre-wrap text-muted-foreground">
                                        {m.content}
                                    </p>
                                )}
                                <div className="text-[11px] text-muted-foreground">
                                    Oleh {m.creator_name} • {m.created_at}
                                </div>
                            </div>

                            <div className="mt-4 flex items-center justify-between border-t pt-3">
                                {m.has_file ? (
                                    <Button size="sm" variant="outline" asChild>
                                        <a
                                            href={`/lms/materials/${m.id}/download`}
                                        >
                                            <Download className="mr-1.5 h-3.5 w-3.5" />
                                            Unduh Berkas
                                        </a>
                                    </Button>
                                ) : (
                                    <span className="text-xs text-muted-foreground">
                                        Tanpa lampiran
                                    </span>
                                )}
                                {canManage && (
                                    <Button
                                        size="icon"
                                        variant="ghost"
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    `Hapus materi "${m.title}"?`,
                                                )
                                            ) {
                                                router.delete(
                                                    `/lms/materials/${m.id}`,
                                                    { preserveScroll: true },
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
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Unggah Materi Pembelajaran</DialogTitle>
                        <DialogDescription>
                            Siswa dapat membaca ringkasan dan mengunduh file
                            materi langsung di jaringan sekolah.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Judul Materi *</Label>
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
                        <div className="space-y-1.5">
                            <Label>Ringkasan / Catatan Materi</Label>
                            <textarea
                                rows={4}
                                value={content}
                                onChange={(e) => setContent(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label>
                                Lampiran File (PDF/Word/PPT/Gambar, maks 15 MB)
                            </Label>
                            <Input
                                type="file"
                                accept=".pdf,.doc,.docx,.ppt,.pptx,.xls,.xlsx,.png,.jpg,.jpeg,.webp"
                                onChange={(e) =>
                                    setFile(e.target.files?.[0] ?? null)
                                }
                            />
                            <InputError message={errors.file} />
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
                                {submitting ? 'Mengunggah...' : 'Publikasikan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

LmsMaterialsPage.layout = {
    breadcrumbs,
};
