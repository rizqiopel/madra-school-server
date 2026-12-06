import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { Download, FileArchive, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { DataTable } from '@/components/school/data-table';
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
import {
    destroy as destroyDocument,
    download as downloadDocument,
    index as documentsIndex,
    store as storeDocument,
} from '@/routes/archive/documents';
import type { BreadcrumbItem } from '@/types';

type DocumentRow = {
    id: number;
    title: string;
    document_number: string | null;
    document_date: string | null;
    category_id: number;
    category_name: string;
    period_label: string;
    uploader_name: string;
    file_name: string;
    file_size_human: string;
    visibility: 'private' | 'restricted' | 'shared';
    description: string | null;
};

type CategoryOption = { id: number; name: string };
type PeriodOption = { id: number; tahun_ajaran: string; semester: string };

type Props = {
    documents: DocumentRow[];
    categories: CategoryOption[];
    periods: PeriodOption[];
    selectedCategoryId: number | null;
    canManage: boolean;
    status?: string;
};

export default function ArchiveDocumentsPage({
    documents,
    categories,
    periods,
    selectedCategoryId,
    canManage,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [title, setTitle] = useState('');
    const [categoryId, setCategoryId] = useState(
        categories[0] ? String(categories[0].id) : '',
    );
    const [periodId, setPeriodId] = useState(
        periods[0] ? String(periods[0].id) : '',
    );
    const [docNumber, setDocNumber] = useState('');
    const [docDate, setDocDate] = useState('');
    const [visibility, setVisibility] = useState('restricted');
    const [description, setDescription] = useState('');
    const [file, setFile] = useState<File | null>(null);

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!file) return;
        setSubmitting(true);
        setErrors({});

        router.post(
            storeDocument.url(),
            {
                title,
                category_id: Number(categoryId),
                academic_period_id: periodId ? Number(periodId) : null,
                document_number: docNumber || null,
                document_date: docDate || null,
                visibility,
                description: description || null,
                file,
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setTitle('');
                    setDocNumber('');
                    setDocDate('');
                    setDescription('');
                    setFile(null);
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const columns: ColumnDef<DocumentRow>[] = [
        {
            accessorKey: 'title',
            header: 'Dokumen',
            cell: ({ row }) => (
                <div>
                    <p className="font-medium">{row.original.title}</p>
                    <p className="font-mono text-xs text-muted-foreground">
                        {row.original.document_number
                            ? `No: ${row.original.document_number} • `
                            : ''}
                        {row.original.file_name} ({row.original.file_size_human}
                        )
                    </p>
                </div>
            ),
        },
        {
            accessorKey: 'category_name',
            header: 'Kategori',
            cell: ({ row }) => (
                <Badge variant="secondary">{row.original.category_name}</Badge>
            ),
        },
        {
            accessorKey: 'visibility',
            header: 'Akses',
            cell: ({ row }) => (
                <Badge variant="outline">{row.original.visibility}</Badge>
            ),
        },
        {
            accessorKey: 'uploader_name',
            header: 'Diunggah Oleh',
            cell: ({ row }) => (
                <span className="text-xs text-muted-foreground">
                    {row.original.uploader_name}
                </span>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
                    <Button variant="outline" size="sm" asChild>
                        <a href={downloadDocument.url(row.original.id)}>
                            <Download className="mr-1.5 h-3.5 w-3.5" />
                            Unduh
                        </a>
                    </Button>
                    {canManage && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() => {
                                if (
                                    window.confirm(
                                        `Hapus dokumen "${row.original.title}"?`,
                                    )
                                ) {
                                    router.delete(
                                        destroyDocument.url(row.original.id),
                                        { preserveScroll: true },
                                    );
                                }
                            }}
                        >
                            <Trash2 className="h-4 w-4 text-destructive" />
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Arsip Digital Madrasah" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Arsip Digital Madrasah
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Penyimpanan dokumen terstruktur (storage privat dengan
                        kontrol hak akses).
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Select
                        value={
                            selectedCategoryId
                                ? String(selectedCategoryId)
                                : 'all'
                        }
                        onValueChange={(value) =>
                            router.get(
                                documentsIndex.url(),
                                value === 'all' ? {} : { category_id: value },
                                { preserveState: true },
                            )
                        }
                    >
                        <SelectTrigger className="w-[200px]">
                            <SelectValue placeholder="Semua Kategori" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Kategori</SelectItem>
                            {categories.map((cat) => (
                                <SelectItem key={cat.id} value={String(cat.id)}>
                                    {cat.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>

                    {canManage && (
                        <Button onClick={() => setOpen(true)}>
                            <Plus className="mr-2 h-4 w-4" />
                            Unggah Dokumen
                        </Button>
                    )}
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <DataTable
                columns={columns}
                data={documents}
                searchPlaceholder="Cari judul atau nomor dokumen..."
                emptyMessage="Belum ada dokumen di arsip digital."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <FileArchive className="h-4 w-4 text-primary" />
                            Unggah Dokumen Arsip
                        </DialogTitle>
                        <DialogDescription>
                            Format PDF, Word, Excel, atau gambar (maks. 10 MB).
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="doc_title">Judul Dokumen *</Label>
                            <Input
                                id="doc_title"
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                required
                            />
                            <InputError message={errors.title} />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="doc_cat">Kategori *</Label>
                                <Select
                                    value={categoryId}
                                    onValueChange={setCategoryId}
                                >
                                    <SelectTrigger id="doc_cat">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {categories.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                {c.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="doc_vis">
                                    Visibilitas Akses *
                                </Label>
                                <Select
                                    value={visibility}
                                    onValueChange={setVisibility}
                                >
                                    <SelectTrigger id="doc_vis">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="restricted">
                                            Restricted (Staf &amp; Guru)
                                        </SelectItem>
                                        <SelectItem value="private">
                                            Private (Pengunggah &amp; Admin)
                                        </SelectItem>
                                        <SelectItem value="shared">
                                            Shared (Semua Pengguna)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="doc_num">Nomor Dokumen</Label>
                                <Input
                                    id="doc_num"
                                    value={docNumber}
                                    onChange={(e) =>
                                        setDocNumber(e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="doc_date">
                                    Tanggal Dokumen
                                </Label>
                                <Input
                                    id="doc_date"
                                    type="date"
                                    value={docDate}
                                    onChange={(e) => setDocDate(e.target.value)}
                                />
                            </div>
                        </div>

                        {periods.length > 0 && (
                            <div className="grid gap-2">
                                <Label htmlFor="doc_period">
                                    Periode Akademik
                                </Label>
                                <Select
                                    value={periodId}
                                    onValueChange={setPeriodId}
                                >
                                    <SelectTrigger id="doc_period">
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
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="doc_file">File Dokumen *</Label>
                            <input
                                id="doc_file"
                                type="file"
                                accept=".pdf,.doc,.docx,.xls,.xlsx,.png,.jpg,.jpeg,.webp"
                                onChange={(e) =>
                                    setFile(e.target.files?.[0] ?? null)
                                }
                                required
                                className="block w-full text-sm file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-accent"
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
                            <Button
                                type="submit"
                                disabled={!file || submitting}
                            >
                                Unggah &amp; Arsipkan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

ArchiveDocumentsPage.layout = {
    breadcrumbs: [
        {
            title: 'Arsip Digital',
            href: documentsIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
