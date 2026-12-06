import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import {
    Archive,
    CheckCircle2,
    FileDown,
    Pencil,
    Plus,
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

type OutgoingLetterRow = {
    id: number;
    letter_number: string | null;
    letter_date: string;
    classification_id: number | null;
    classification_label: string;
    template_id: number | null;
    template_name: string | null;
    recipient: string;
    subject: string;
    body_html: string;
    status: 'draft' | 'final' | 'sent' | 'archived';
    signed_by_name: string | null;
    signed_by_nip: string | null;
    signed_by_title: string | null;
    archive_document_id: number | null;
    creator_name: string;
};

type ClassificationOption = { id: number; code: string; name: string };
type TemplateOption = {
    id: number;
    code: string;
    name: string;
    category: string;
    classification_id: number | null;
    subject_template: string;
    body_template: string;
};
type StudentOption = {
    id: number;
    nama: string;
    nism: string | null;
    nisn: string;
};
type TeacherOption = {
    id: number;
    nama: string;
    nip: string | null;
    jabatan: string | null;
};

type Props = {
    letters: OutgoingLetterRow[];
    classifications: ClassificationOption[];
    templates: TemplateOption[];
    students: StudentOption[];
    teachers: TeacherOption[];
    defaultSigner: { name: string; nip: string; title: string };
    years: number[];
    filters: { status: string; year: number | null };
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Administrasi TU', href: '/administration/outgoing-letters' },
    { title: 'Surat Keluar', href: '/administration/outgoing-letters' },
];

const STATUS_LABEL: Record<string, string> = {
    draft: 'Draft',
    final: 'Terbit',
    sent: 'Terkirim',
    archived: 'Diarsipkan',
};

export default function OutgoingLettersPage({
    letters,
    classifications,
    templates,
    students,
    teachers,
    defaultSigner,
    years,
    filters,
    canManage,
    status,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);

    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<OutgoingLetterRow | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [templateId, setTemplateId] = useState('none');
    const [classificationId, setClassificationId] = useState('none');
    const [studentId, setStudentId] = useState('none');
    const [teacherId, setTeacherId] = useState('none');
    const [letterDate, setLetterDate] = useState(today);
    const [recipient, setRecipient] = useState('');
    const [subject, setSubject] = useState('');
    const [bodyHtml, setBodyHtml] = useState('');
    const [keperluan, setKeperluan] = useState('');
    const [acara, setAcara] = useState('');
    const [hariTanggal, setHariTanggal] = useState('');
    const [waktu, setWaktu] = useState('');
    const [tempat, setTempat] = useState('');
    const [signerName, setSignerName] = useState(defaultSigner.name);
    const [signerNip, setSignerNip] = useState(defaultSigner.nip);
    const [signerTitle, setSignerTitle] = useState(defaultSigner.title);
    const [issueNow, setIssueNow] = useState(true);
    const [editStatus, setEditStatus] = useState('final');

    const openCreate = () => {
        setEditing(null);
        setTemplateId('none');
        setClassificationId('none');
        setStudentId('none');
        setTeacherId('none');
        setLetterDate(today);
        setRecipient('');
        setSubject('');
        setBodyHtml(
            "<p><em>Assalamu'alaikum warahmatullahi wabarakatuh.</em></p><p>Dengan hormat, ...</p>",
        );
        setKeperluan('');
        setAcara('');
        setHariTanggal('');
        setWaktu('');
        setTempat('');
        setSignerName(defaultSigner.name);
        setSignerNip(defaultSigner.nip);
        setSignerTitle(defaultSigner.title);
        setIssueNow(true);
        setErrors({});
        setOpen(true);
    };

    const openEdit = (row: OutgoingLetterRow) => {
        setEditing(row);
        setTemplateId(row.template_id ? String(row.template_id) : 'none');
        setClassificationId(
            row.classification_id ? String(row.classification_id) : 'none',
        );
        setLetterDate(row.letter_date);
        setRecipient(row.recipient);
        setSubject(row.subject);
        setBodyHtml(row.body_html);
        setSignerName(row.signed_by_name ?? defaultSigner.name);
        setSignerNip(row.signed_by_nip ?? defaultSigner.nip);
        setSignerTitle(row.signed_by_title ?? defaultSigner.title);
        setEditStatus(row.status);
        setErrors({});
        setOpen(true);
    };

    const handleTemplateSelect = (val: string) => {
        setTemplateId(val);
        if (val === 'none') return;
        const found = templates.find((t) => String(t.id) === val);
        if (!found) return;
        setSubject(found.subject_template);
        setBodyHtml(found.body_template);
        if (found.classification_id) {
            setClassificationId(String(found.classification_id));
        }
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        if (editing) {
            router.put(
                `/administration/outgoing-letters/${editing.id}`,
                {
                    letter_date: letterDate,
                    classification_id:
                        classificationId !== 'none'
                            ? Number(classificationId)
                            : null,
                    recipient,
                    subject,
                    body_html: bodyHtml,
                    status: editStatus,
                    signed_by_name: signerName,
                    signed_by_nip: signerNip || null,
                    signed_by_title: signerTitle,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => setOpen(false),
                    onError: (errs: Record<string, string>) => setErrors(errs),
                    onFinish: () => setSubmitting(false),
                },
            );
        } else {
            router.post(
                '/administration/outgoing-letters',
                {
                    letter_date: letterDate,
                    classification_id:
                        classificationId !== 'none'
                            ? Number(classificationId)
                            : null,
                    template_id:
                        templateId !== 'none' ? Number(templateId) : null,
                    student_id: studentId !== 'none' ? Number(studentId) : null,
                    teacher_id: teacherId !== 'none' ? Number(teacherId) : null,
                    recipient,
                    subject,
                    body_html: bodyHtml,
                    keperluan: keperluan || null,
                    acara: acara || null,
                    hari_tanggal: hariTanggal || null,
                    waktu: waktu || null,
                    tempat: tempat || null,
                    signed_by_name: signerName,
                    signed_by_nip: signerNip || null,
                    signed_by_title: signerTitle,
                    issue_now: issueNow,
                },
                {
                    preserveScroll: true,
                    onSuccess: () => setOpen(false),
                    onError: (errs: Record<string, string>) => setErrors(errs),
                    onFinish: () => setSubmitting(false),
                },
            );
        }
    };

    const applyFilter = (nextStatus: string, nextYear: string) => {
        router.get(
            '/administration/outgoing-letters',
            {
                ...(nextStatus && nextStatus !== 'all'
                    ? { status: nextStatus }
                    : {}),
                ...(nextYear && nextYear !== 'all' ? { year: nextYear } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const columns: ColumnDef<OutgoingLetterRow>[] = [
        {
            accessorKey: 'letter_number',
            header: 'Nomor Surat',
            cell: ({ row }) => (
                <div>
                    <div className="font-mono text-xs font-semibold">
                        {row.original.letter_number ?? '(Draft)'}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.letter_date}
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'subject',
            header: 'Perihal & Tujuan',
            cell: ({ row }) => (
                <div className="max-w-md">
                    <div className="font-medium">{row.original.subject}</div>
                    <div className="text-xs text-muted-foreground">
                        Kepada: {row.original.recipient}
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge
                    variant={
                        row.original.status === 'draft'
                            ? 'outline'
                            : row.original.status === 'archived'
                              ? 'secondary'
                              : 'default'
                    }
                >
                    {STATUS_LABEL[row.original.status] ?? row.original.status}
                </Badge>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            cell: ({ row }) => (
                <div className="flex flex-wrap items-center gap-1">
                    <Button size="sm" variant="outline" asChild>
                        <a
                            href={`/administration/outgoing-letters/${row.original.id}/pdf`}
                            target="_blank"
                            rel="noreferrer"
                        >
                            <FileDown className="mr-1 h-3.5 w-3.5" />
                            PDF
                        </a>
                    </Button>
                    {canManage && row.original.status === 'draft' && (
                        <Button
                            size="sm"
                            onClick={() =>
                                router.post(
                                    `/administration/outgoing-letters/${row.original.id}/issue`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                            Terbitkan
                        </Button>
                    )}
                    {canManage &&
                        row.original.status !== 'draft' &&
                        !row.original.archive_document_id && (
                            <Button
                                size="icon"
                                variant="ghost"
                                title="Simpan ke Arsip Digital"
                                onClick={() =>
                                    router.post(
                                        `/administration/outgoing-letters/${row.original.id}/archive`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <Archive className="h-4 w-4" />
                            </Button>
                        )}
                    {canManage && (
                        <>
                            <Button
                                size="icon"
                                variant="ghost"
                                onClick={() => openEdit(row.original)}
                            >
                                <Pencil className="h-4 w-4" />
                            </Button>
                            <Button
                                size="icon"
                                variant="ghost"
                                onClick={() => {
                                    if (
                                        confirm(
                                            `Hapus surat keluar "${row.original.subject}"?`,
                                        )
                                    ) {
                                        router.delete(
                                            `/administration/outgoing-letters/${row.original.id}`,
                                            { preserveScroll: true },
                                        );
                                    }
                                }}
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
            <Head title="Surat Keluar — Administrasi TU" />

            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <Send className="h-6 w-6 text-primary" />
                            Surat Keluar & Cetak PDF
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Buat surat dinas dengan penomoran otomatis, kop
                            madrasah, QR verifikasi offline, dan arsip digital.
                        </p>
                    </div>
                    {canManage && (
                        <Button onClick={openCreate}>
                            <Plus className="mr-2 h-4 w-4" />
                            Buat Surat Keluar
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
                        <SelectTrigger className="w-[160px]">
                            <SelectValue placeholder="Semua Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Status</SelectItem>
                            <SelectItem value="draft">Draft</SelectItem>
                            <SelectItem value="final">Terbit</SelectItem>
                            <SelectItem value="sent">Terkirim</SelectItem>
                            <SelectItem value="archived">Diarsipkan</SelectItem>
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
                    searchPlaceholder="Cari perihal surat keluar..."
                />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Edit Surat Keluar'
                                : 'Buat Surat Keluar Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Pilih template surat agar variabel madrasah, siswa,
                            atau guru terisi otomatis.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        {!editing && (
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="space-y-1.5">
                                    <Label>Template Surat (Opsional)</Label>
                                    <Select
                                        value={templateId}
                                        onValueChange={handleTemplateSelect}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih Template" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                — Surat Bebas —
                                            </SelectItem>
                                            {templates.map((t) => (
                                                <SelectItem
                                                    key={t.id}
                                                    value={String(t.id)}
                                                >
                                                    {t.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="space-y-1.5">
                                    <Label>Tautkan Data Siswa</Label>
                                    <Select
                                        value={studentId}
                                        onValueChange={setStudentId}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Opsional" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                — Tidak ada —
                                            </SelectItem>
                                            {students.map((s) => (
                                                <SelectItem
                                                    key={s.id}
                                                    value={String(s.id)}
                                                >
                                                    {s.nama} ({s.nism ?? s.nisn}
                                                    )
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="space-y-1.5">
                                    <Label>Tautkan Data GTK</Label>
                                    <Select
                                        value={teacherId}
                                        onValueChange={setTeacherId}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Opsional" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                — Tidak ada —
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
                            </div>
                        )}

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Tanggal Surat *</Label>
                                <Input
                                    type="date"
                                    value={letterDate}
                                    onChange={(e) =>
                                        setLetterDate(e.target.value)
                                    }
                                    required
                                />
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
                                <Label>Tujuan / Penerima *</Label>
                                <Input
                                    value={recipient}
                                    onChange={(e) =>
                                        setRecipient(e.target.value)
                                    }
                                    placeholder="Wali Murid / Instansi"
                                    required
                                />
                                <InputError message={errors.recipient} />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Perihal Surat *</Label>
                            <Input
                                value={subject}
                                onChange={(e) => setSubject(e.target.value)}
                                required
                            />
                            <InputError message={errors.subject} />
                        </div>

                        {!editing && templateId !== 'none' && (
                            <div className="grid gap-3 rounded-lg border bg-muted/30 p-3 sm:grid-cols-2">
                                <div className="space-y-1">
                                    <Label className="text-xs">
                                        Keperluan / Keterangan
                                    </Label>
                                    <Input
                                        value={keperluan}
                                        onChange={(e) =>
                                            setKeperluan(e.target.value)
                                        }
                                        placeholder="Mengisi {{keperluan}}"
                                    />
                                </div>
                                <div className="space-y-1">
                                    <Label className="text-xs">
                                        Nama Acara / Agenda
                                    </Label>
                                    <Input
                                        value={acara}
                                        onChange={(e) =>
                                            setAcara(e.target.value)
                                        }
                                        placeholder="Mengisi {{acara}}"
                                    />
                                </div>
                                <div className="space-y-1">
                                    <Label className="text-xs">
                                        Hari, Tanggal
                                    </Label>
                                    <Input
                                        value={hariTanggal}
                                        onChange={(e) =>
                                            setHariTanggal(e.target.value)
                                        }
                                        placeholder="Senin, 14 Desember 2026"
                                    />
                                </div>
                                <div className="grid grid-cols-2 gap-2">
                                    <div className="space-y-1">
                                        <Label className="text-xs">Waktu</Label>
                                        <Input
                                            value={waktu}
                                            onChange={(e) =>
                                                setWaktu(e.target.value)
                                            }
                                            placeholder="08.00 WIB"
                                        />
                                    </div>
                                    <div className="space-y-1">
                                        <Label className="text-xs">
                                            Tempat
                                        </Label>
                                        <Input
                                            value={tempat}
                                            onChange={(e) =>
                                                setTempat(e.target.value)
                                            }
                                            placeholder="Aula Madrasah"
                                        />
                                    </div>
                                </div>
                            </div>
                        )}

                        <div className="space-y-1.5">
                            <Label>Isi Surat (HTML) *</Label>
                            <textarea
                                rows={8}
                                value={bodyHtml}
                                onChange={(e) => setBodyHtml(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-xs"
                                required
                            />
                            <InputError message={errors.body_html} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Jabatan Penandatangan</Label>
                                <Input
                                    value={signerTitle}
                                    onChange={(e) =>
                                        setSignerTitle(e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Nama Penandatangan</Label>
                                <Input
                                    value={signerName}
                                    onChange={(e) =>
                                        setSignerName(e.target.value)
                                    }
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>NIP Penandatangan (Opsional)</Label>
                                <Input
                                    value={signerNip}
                                    onChange={(e) =>
                                        setSignerNip(e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        {editing ? (
                            <div className="space-y-1.5">
                                <Label>Status Surat</Label>
                                <Select
                                    value={editStatus}
                                    onValueChange={setEditStatus}
                                >
                                    <SelectTrigger className="w-[200px]">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="draft">
                                            Draft
                                        </SelectItem>
                                        <SelectItem value="final">
                                            Terbit
                                        </SelectItem>
                                        <SelectItem value="sent">
                                            Terkirim
                                        </SelectItem>
                                        <SelectItem value="archived">
                                            Diarsipkan
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        ) : (
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={issueNow}
                                    onChange={(e) =>
                                        setIssueNow(e.target.checked)
                                    }
                                />
                                Terbitkan nomor surat resmi sekarang (jika tidak
                                dicentang, disimpan sebagai Draft)
                            </label>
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
                                {submitting
                                    ? 'Menyimpan...'
                                    : editing
                                      ? 'Simpan Perubahan'
                                      : issueNow
                                        ? 'Terbitkan Surat'
                                        : 'Simpan Draft'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
