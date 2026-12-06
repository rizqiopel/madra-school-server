import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import {
    Download,
    Mail,
    Pencil,
    Plus,
    Printer,
    Send,
    Trash2,
} from 'lucide-react';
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
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type DispositionItem = {
    id: number;
    from_name: string;
    to_user_id: number;
    to_name: string;
    instruction: string;
    urgency: string;
    due_date: string | null;
    status: string;
    completion_note: string | null;
    completed_at: string | null;
};

type IncomingLetterRow = {
    id: number;
    agenda_number: string;
    agenda_year: number;
    letter_number: string;
    letter_date: string;
    received_date: string;
    sender: string;
    subject: string;
    summary: string | null;
    urgency: 'biasa' | 'penting' | 'segera' | 'rahasia';
    classification_id: number | null;
    classification_label: string;
    status: 'baru' | 'didisposisikan' | 'diproses' | 'selesai';
    has_file: boolean;
    file_name: string | null;
    creator_name: string;
    dispositions_count: number;
    dispositions: DispositionItem[];
};

type ClassificationOption = { id: number; code: string; name: string };
type RecipientOption = { id: number; name: string; role_label: string };

type Props = {
    letters: IncomingLetterRow[];
    classifications: ClassificationOption[];
    recipients: RecipientOption[];
    years: number[];
    filters: { status: string; year: number | null };
    canManage: boolean;
    canDispose: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Administrasi TU', href: '/administration/incoming-letters' },
    { title: 'Surat Masuk', href: '/administration/incoming-letters' },
];

const URGENCY_LABELS: Record<string, string> = {
    biasa: 'Biasa',
    penting: 'Penting',
    segera: 'Segera',
    rahasia: 'Rahasia',
};

const STATUS_LABELS: Record<string, string> = {
    baru: 'Baru',
    didisposisikan: 'Didisposisikan',
    diproses: 'Diproses',
    selesai: 'Selesai',
};

export default function IncomingLettersPage({
    letters,
    classifications,
    recipients,
    years,
    filters,
    canManage,
    canDispose,
    status,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);

    const [formOpen, setFormOpen] = useState(false);
    const [editing, setEditing] = useState<IncomingLetterRow | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [letterNumber, setLetterNumber] = useState('');
    const [letterDate, setLetterDate] = useState(today);
    const [receivedDate, setReceivedDate] = useState(today);
    const [sender, setSender] = useState('');
    const [subject, setSubject] = useState('');
    const [summary, setSummary] = useState('');
    const [urgency, setUrgency] = useState('biasa');
    const [classificationId, setClassificationId] = useState('none');
    const [letterStatus, setLetterStatus] = useState('baru');
    const [file, setFile] = useState<File | null>(null);

    const [disposeLetter, setDisposeLetter] =
        useState<IncomingLetterRow | null>(null);
    const [selectedRecipients, setSelectedRecipients] = useState<number[]>([]);
    const [instruction, setInstruction] = useState('');
    const [dispUrgency, setDispUrgency] = useState('biasa');
    const [dueDate, setDueDate] = useState('');
    const [dispSubmitting, setDispSubmitting] = useState(false);

    const openCreate = () => {
        setEditing(null);
        setLetterNumber('');
        setLetterDate(today);
        setReceivedDate(today);
        setSender('');
        setSubject('');
        setSummary('');
        setUrgency('biasa');
        setClassificationId('none');
        setLetterStatus('baru');
        setFile(null);
        setErrors({});
        setFormOpen(true);
    };

    const openEdit = (row: IncomingLetterRow) => {
        setEditing(row);
        setLetterNumber(row.letter_number);
        setLetterDate(row.letter_date);
        setReceivedDate(row.received_date);
        setSender(row.sender);
        setSubject(row.subject);
        setSummary(row.summary ?? '');
        setUrgency(row.urgency);
        setClassificationId(
            row.classification_id ? String(row.classification_id) : 'none',
        );
        setLetterStatus(row.status);
        setFile(null);
        setErrors({});
        setFormOpen(true);
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        const url = editing
            ? `/administration/incoming-letters/${editing.id}`
            : '/administration/incoming-letters';

        router.post(
            url,
            {
                letter_number: letterNumber,
                letter_date: letterDate,
                received_date: receivedDate,
                sender,
                subject,
                summary: summary || null,
                urgency,
                classification_id:
                    classificationId !== 'none'
                        ? Number(classificationId)
                        : null,
                status: letterStatus,
                ...(file ? { file } : {}),
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setFormOpen(false);
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleDisposeSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!disposeLetter) return;
        setDispSubmitting(true);
        setErrors({});

        router.post(
            `/administration/incoming-letters/${disposeLetter.id}/dispositions`,
            {
                to_user_ids: selectedRecipients,
                instruction,
                urgency: dispUrgency,
                due_date: dueDate || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setDisposeLetter(null);
                    setSelectedRecipients([]);
                    setInstruction('');
                    setDueDate('');
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setDispSubmitting(false),
            },
        );
    };

    const toggleRecipient = (id: number) => {
        setSelectedRecipients((prev) =>
            prev.includes(id)
                ? prev.filter((item) => item !== id)
                : [...prev, id],
        );
    };

    const applyFilter = (nextStatus: string, nextYear: string) => {
        router.get(
            '/administration/incoming-letters',
            {
                ...(nextStatus && nextStatus !== 'all'
                    ? { status: nextStatus }
                    : {}),
                ...(nextYear && nextYear !== 'all' ? { year: nextYear } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const columns: ColumnDef<IncomingLetterRow>[] = [
        {
            accessorKey: 'agenda_number',
            header: 'No. Agenda',
            cell: ({ row }) => (
                <div>
                    <div className="font-mono text-xs font-semibold">
                        {row.original.agenda_number}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        Tgl Terima: {row.original.received_date}
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'subject',
            header: 'Perihal & Asal Surat',
            cell: ({ row }) => (
                <div className="max-w-md">
                    <div className="font-medium">{row.original.subject}</div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.sender} • No: {row.original.letter_number}
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'urgency',
            header: 'Sifat',
            cell: ({ row }) => (
                <Badge
                    variant={
                        row.original.urgency === 'segera' ||
                        row.original.urgency === 'rahasia'
                            ? 'destructive'
                            : row.original.urgency === 'penting'
                              ? 'default'
                              : 'secondary'
                    }
                >
                    {URGENCY_LABELS[row.original.urgency] ??
                        row.original.urgency}
                </Badge>
            ),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <div className="space-y-1">
                    <Badge variant="outline">
                        {STATUS_LABELS[row.original.status] ??
                            row.original.status}
                    </Badge>
                    <div className="text-xs text-muted-foreground">
                        {row.original.dispositions_count} disposisi
                    </div>
                </div>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            cell: ({ row }) => (
                <div className="flex flex-wrap items-center gap-1">
                    {canDispose && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => {
                                setDisposeLetter(row.original);
                                setSelectedRecipients([]);
                                setInstruction('');
                                setDispUrgency('biasa');
                                setDueDate('');
                                setErrors({});
                            }}
                            title="Buat Disposisi"
                        >
                            <Send className="mr-1 h-3.5 w-3.5" />
                            Disposisi
                        </Button>
                    )}
                    <Button
                        size="icon"
                        variant="ghost"
                        asChild
                        title="Cetak Lembar Disposisi"
                    >
                        <a
                            href={`/administration/incoming-letters/${row.original.id}/disposition-sheet`}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <Printer className="h-4 w-4" />
                        </a>
                    </Button>
                    {row.original.has_file && (
                        <Button
                            size="icon"
                            variant="ghost"
                            asChild
                            title="Unduh Scan Surat"
                        >
                            <a
                                href={`/administration/incoming-letters/${row.original.id}/download`}
                            >
                                <Download className="h-4 w-4" />
                            </a>
                        </Button>
                    )}
                    {canManage && (
                        <>
                            <Button
                                size="icon"
                                variant="ghost"
                                onClick={() => openEdit(row.original)}
                                title="Edit"
                            >
                                <Pencil className="h-4 w-4" />
                            </Button>
                            <Button
                                size="icon"
                                variant="ghost"
                                onClick={() => {
                                    if (
                                        confirm(
                                            `Hapus surat masuk ${row.original.agenda_number}?`,
                                        )
                                    ) {
                                        router.delete(
                                            `/administration/incoming-letters/${row.original.id}`,
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
                                title="Hapus"
                            >
                                <Trash2 className="h-4 w-4 text-destructive" />
                            </Button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Surat Masuk — Administrasi TU" />

            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <Mail className="h-6 w-6 text-primary" />
                            Buku Agenda Surat Masuk
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Pencatatan surat masuk, penyimpanan scan arsip, dan
                            lembar disposisi Kepala Madrasah.
                        </p>
                    </div>
                    {canManage && (
                        <Button onClick={openCreate}>
                            <Plus className="mr-2 h-4 w-4" />
                            Catat Surat Masuk
                        </Button>
                    )}
                </div>

                {status && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {status}
                    </div>
                )}

                <div className="flex flex-wrap items-center gap-3">
                    <Select
                        value={filters.status || 'all'}
                        onValueChange={(val) =>
                            applyFilter(
                                val,
                                filters.year ? String(filters.year) : 'all',
                            )
                        }
                    >
                        <SelectTrigger className="w-[180px]">
                            <SelectValue placeholder="Semua Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Status</SelectItem>
                            <SelectItem value="baru">Baru</SelectItem>
                            <SelectItem value="didisposisikan">
                                Didisposisikan
                            </SelectItem>
                            <SelectItem value="diproses">Diproses</SelectItem>
                            <SelectItem value="selesai">Selesai</SelectItem>
                        </SelectContent>
                    </Select>

                    <Select
                        value={filters.year ? String(filters.year) : 'all'}
                        onValueChange={(val) =>
                            applyFilter(filters.status || 'all', val)
                        }
                    >
                        <SelectTrigger className="w-[140px]">
                            <SelectValue placeholder="Semua Tahun" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Tahun</SelectItem>
                            {years.map((y) => (
                                <SelectItem key={y} value={String(y)}>
                                    Tahun {y}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>

                <DataTable
                    columns={columns}
                    data={letters}
                    searchPlaceholder="Cari perihal surat masuk..."
                />
            </div>

            <Dialog open={formOpen} onOpenChange={setFormOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? `Edit Surat Masuk (${editing.agenda_number})`
                                : 'Catat Surat Masuk Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Nomor agenda akan dibuat otomatis berdasarkan tahun
                            tanggal terima.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="letter_number">
                                    Nomor Surat Asal *
                                </Label>
                                <Input
                                    id="letter_number"
                                    value={letterNumber}
                                    onChange={(e) =>
                                        setLetterNumber(e.target.value)
                                    }
                                    placeholder="B-123/Kk.10/PP.00/12/2026"
                                    required
                                />
                                <InputError message={errors.letter_number} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="sender">
                                    Asal / Pengirim *
                                </Label>
                                <Input
                                    id="sender"
                                    value={sender}
                                    onChange={(e) => setSender(e.target.value)}
                                    placeholder="Kantor Kemenag Kabupaten"
                                    required
                                />
                                <InputError message={errors.sender} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label htmlFor="letter_date">
                                    Tanggal Surat *
                                </Label>
                                <Input
                                    id="letter_date"
                                    type="date"
                                    value={letterDate}
                                    onChange={(e) =>
                                        setLetterDate(e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.letter_date} />
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="received_date">
                                    Tanggal Terima *
                                </Label>
                                <Input
                                    id="received_date"
                                    type="date"
                                    value={receivedDate}
                                    onChange={(e) =>
                                        setReceivedDate(e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.received_date} />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="subject">Perihal Surat *</Label>
                            <Input
                                id="subject"
                                value={subject}
                                onChange={(e) => setSubject(e.target.value)}
                                placeholder="Undangan Sosialisasi Kurikulum Madrasah"
                                required
                            />
                            <InputError message={errors.subject} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Sifat Surat</Label>
                                <Select
                                    value={urgency}
                                    onValueChange={setUrgency}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="biasa">
                                            Biasa
                                        </SelectItem>
                                        <SelectItem value="penting">
                                            Penting
                                        </SelectItem>
                                        <SelectItem value="segera">
                                            Segera
                                        </SelectItem>
                                        <SelectItem value="rahasia">
                                            Rahasia
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Klasifikasi</Label>
                                <Select
                                    value={classificationId}
                                    onValueChange={setClassificationId}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Umum —
                                        </SelectItem>
                                        {classifications.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                {c.code} — {c.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Status</Label>
                                <Select
                                    value={letterStatus}
                                    onValueChange={setLetterStatus}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="baru">
                                            Baru
                                        </SelectItem>
                                        <SelectItem value="didisposisikan">
                                            Didisposisikan
                                        </SelectItem>
                                        <SelectItem value="diproses">
                                            Diproses
                                        </SelectItem>
                                        <SelectItem value="selesai">
                                            Selesai
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="summary">
                                Ringkasan Isi (Opsional)
                            </Label>
                            <textarea
                                id="summary"
                                rows={3}
                                value={summary}
                                onChange={(e) => setSummary(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                placeholder="Catatan singkat isi surat..."
                            />
                            <InputError message={errors.summary} />
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="file">
                                Scan / File Lampiran (PDF / Gambar, maks 10 MB)
                            </Label>
                            <Input
                                id="file"
                                type="file"
                                accept=".pdf,.png,.jpg,.jpeg,.webp"
                                onChange={(e) =>
                                    setFile(e.target.files?.[0] ?? null)
                                }
                            />
                            {editing?.file_name && (
                                <p className="text-xs text-muted-foreground">
                                    Lampiran saat ini: {editing.file_name}
                                </p>
                            )}
                            <InputError message={errors.file} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setFormOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting
                                    ? 'Menyimpan...'
                                    : 'Simpan Surat Masuk'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={disposeLetter !== null}
                onOpenChange={(open) => {
                    if (!open) setDisposeLetter(null);
                }}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>
                            Disposisi — {disposeLetter?.agenda_number}
                        </DialogTitle>
                        <DialogDescription>
                            {disposeLetter?.subject} ({disposeLetter?.sender})
                        </DialogDescription>
                    </DialogHeader>

                    {disposeLetter && disposeLetter.dispositions.length > 0 && (
                        <div className="space-y-2 rounded-lg border bg-muted/30 p-3">
                            <div className="text-xs font-semibold text-muted-foreground">
                                Riwayat Disposisi Surat Ini:
                            </div>
                            {disposeLetter.dispositions.map((d) => (
                                <div
                                    key={d.id}
                                    className="flex items-start justify-between gap-2 border-b pb-2 text-xs last:border-b-0 last:pb-0"
                                >
                                    <div>
                                        <span className="font-medium">
                                            {d.to_name}
                                        </span>
                                        : {d.instruction}
                                        {d.completion_note && (
                                            <div className="text-muted-foreground">
                                                Tindak lanjut:{' '}
                                                {d.completion_note}
                                            </div>
                                        )}
                                    </div>
                                    <Badge variant="outline">{d.status}</Badge>
                                </div>
                            ))}
                        </div>
                    )}

                    <form onSubmit={handleDisposeSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>
                                Diteruskan Kepada (Pilih 1 atau lebih) *
                            </Label>
                            <div className="max-h-40 space-y-1.5 overflow-y-auto rounded-md border p-2">
                                {recipients.map((r) => (
                                    <label
                                        key={r.id}
                                        className="flex cursor-pointer items-center gap-2 rounded px-2 py-1 text-sm hover:bg-muted/50"
                                    >
                                        <input
                                            type="checkbox"
                                            checked={selectedRecipients.includes(
                                                r.id,
                                            )}
                                            onChange={() =>
                                                toggleRecipient(r.id)
                                            }
                                        />
                                        <span className="font-medium">
                                            {r.name}
                                        </span>
                                        <span className="text-xs text-muted-foreground">
                                            ({r.role_label})
                                        </span>
                                    </label>
                                ))}
                            </div>
                            <InputError message={errors.to_user_ids} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Prioritas</Label>
                                <Select
                                    value={dispUrgency}
                                    onValueChange={setDispUrgency}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="biasa">
                                            Biasa
                                        </SelectItem>
                                        <SelectItem value="penting">
                                            Penting
                                        </SelectItem>
                                        <SelectItem value="segera">
                                            Segera
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label htmlFor="due_date">
                                    Batas Waktu (Opsional)
                                </Label>
                                <Input
                                    id="due_date"
                                    type="date"
                                    value={dueDate}
                                    onChange={(e) => setDueDate(e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="instruction">
                                Instruksi / Catatan *
                            </Label>
                            <textarea
                                id="instruction"
                                rows={3}
                                value={instruction}
                                onChange={(e) => setInstruction(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                placeholder="Mohon ditindaklanjuti dan siapkan berkas pendukung..."
                                required
                            />
                            <InputError message={errors.instruction} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setDisposeLetter(null)}
                            >
                                Tutup
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    dispSubmitting ||
                                    selectedRecipients.length === 0
                                }
                            >
                                {dispSubmitting
                                    ? 'Mengirim...'
                                    : 'Kirim Disposisi'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
