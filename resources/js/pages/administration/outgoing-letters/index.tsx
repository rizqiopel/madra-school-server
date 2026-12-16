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
import type { BreadcrumbItem } from '@/types';

type SignerInput = {
    prefix: string;
    title: string;
    name: string;
    nip: string;
};

type NumberingPreset = {
    key: string;
    label: string;
    description: string;
    format: string;
    example: string;
};

type NumberingConfig = {
    format: string;
    institution_code: string;
    sequence_padding: number;
    sequence_start: number;
    reset_mode: 'yearly' | 'never';
    default_nature: string;
    academic_year: string;
    next_sequence: number;
    presets: NumberingPreset[];
    nature_options: { code: string; label: string }[];
};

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
    signers: SignerInput[];
    sifat_code: string;
    sifat_label: string;
    numbering_mode: 'auto' | 'manual';
    number_format_override: string | null;
    custom_letter_number: string | null;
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
    numberingConfig: NumberingConfig;
    years: number[];
    filters: { status: string; year: number | null };
    canManage: boolean;
    status?: string;
};

const ROMAN_MONTHS = [
    'I',
    'II',
    'III',
    'IV',
    'V',
    'VI',
    'VII',
    'VIII',
    'IX',
    'X',
    'XI',
    'XII',
];

function getSignerSlotLabel(index: number, total: number): string {
    if (total === 1) {
        return 'Penandatangan (Kanan)';
    }
    if (total === 2) {
        return index === 0
            ? 'Penandatangan 1 (Kiri)'
            : 'Penandatangan 2 (Kanan)';
    }
    if (total === 3) {
        return index === 0
            ? 'Penandatangan 1 (Kiri)'
            : index === 1
              ? 'Penandatangan 2 (Kanan)'
              : 'Penandatangan 3 (Tengah Bawah / Mengetahui)';
    }
    return (
        [
            'Penandatangan 1 (Baris 1 Kiri)',
            'Penandatangan 2 (Baris 1 Kanan)',
            'Penandatangan 3 (Baris 2 Kiri)',
            'Penandatangan 4 (Baris 2 Kanan)',
        ][index] ?? `Penandatangan ${index + 1}`
    );
}

function getSignerLayoutDescription(total: number): string {
    if (total === 1) return '1 penandatangan: posisi kanan bawah';
    if (total === 2) return '2 penandatangan: kiri & kanan sejajar';
    if (total === 3)
        return '3 penandatangan: 2 sejajar di atas + 1 di tengah bawah';
    return '4 penandatangan: grid 2×2 sejajar';
}

function buildNumberPreview(
    format: string,
    sequence: number,
    padding: number,
    sifatCode: string,
    institutionCode: string,
    classificationCode: string,
    letterDate: string,
    academicYear: string,
): string {
    const parsed = letterDate ? new Date(`${letterDate}T00:00:00`) : new Date();
    const validDate = Number.isNaN(parsed.getTime()) ? new Date() : parsed;
    const month = validDate.getMonth() + 1;
    const year = validDate.getFullYear();

    return format
        .replace('{seq}', String(Math.max(1, sequence)).padStart(padding, '0'))
        .replace('{sifat}', sifatCode || 'B')
        .replace('{instansi}', institutionCode || 'MADRA')
        .replace('{klasifikasi}', classificationCode || 'UM.00')
        .replace('{bulan}', String(month).padStart(2, '0'))
        .replace('{bulan_romawi}', ROMAN_MONTHS[month - 1] ?? 'XII')
        .replace('{tahun}', String(year))
        .replace('{tahun_ajaran}', academicYear);
}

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
    numberingConfig,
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
    const [sifatCode, setSifatCode] = useState(
        numberingConfig.default_nature || 'B',
    );
    const [numberingMode, setNumberingMode] = useState<'auto' | 'manual'>(
        'auto',
    );
    const [numberFormatOverride, setNumberFormatOverride] = useState('default');
    const [customLetterNumber, setCustomLetterNumber] = useState('');
    const [editLetterNumber, setEditLetterNumber] = useState('');
    const [signers, setSigners] = useState<SignerInput[]>([
        {
            prefix: '',
            title: defaultSigner.title,
            name: defaultSigner.name,
            nip: defaultSigner.nip,
        },
    ]);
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
        setSifatCode(numberingConfig.default_nature || 'B');
        setNumberingMode('auto');
        setNumberFormatOverride('default');
        setCustomLetterNumber('');
        setEditLetterNumber('');
        setSigners([
            {
                prefix: '',
                title: defaultSigner.title || 'Kepala Madrasah',
                name: defaultSigner.name || '',
                nip: defaultSigner.nip || '',
            },
        ]);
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
        setSifatCode(row.sifat_code || numberingConfig.default_nature || 'B');
        setNumberingMode(row.numbering_mode || 'auto');
        setNumberFormatOverride(row.number_format_override || 'default');
        setCustomLetterNumber(row.custom_letter_number ?? '');
        setEditLetterNumber(row.letter_number ?? '');
        setSigners(
            row.signers && row.signers.length > 0
                ? row.signers.map((s) => ({ ...s }))
                : [
                      {
                          prefix: '',
                          title: row.signed_by_title ?? defaultSigner.title,
                          name: row.signed_by_name ?? defaultSigner.name,
                          nip: row.signed_by_nip ?? defaultSigner.nip,
                      },
                  ],
        );
        setEditStatus(row.status);
        setErrors({});
        setOpen(true);
    };

    const addSigner = () => {
        if (signers.length >= 4) return;
        setSigners((prev) => [
            ...prev,
            {
                prefix: prev.length === 2 ? 'Mengetahui,' : '',
                title: '',
                name: '',
                nip: '',
            },
        ]);
    };

    const removeSigner = (index: number) => {
        if (signers.length <= 1) return;
        setSigners((prev) => prev.filter((_, idx) => idx !== index));
    };

    const updateSigner = (
        index: number,
        field: keyof SignerInput,
        value: string,
    ) => {
        setSigners((prev) =>
            prev.map((item, idx) =>
                idx === index ? { ...item, [field]: value } : item,
            ),
        );
    };

    const fillSignerFromTeacher = (index: number, teacherIdVal: string) => {
        if (teacherIdVal === 'none') return;
        const found = teachers.find((t) => String(t.id) === teacherIdVal);
        if (!found) return;
        setSigners((prev) =>
            prev.map((item, idx) =>
                idx === index
                    ? {
                          ...item,
                          name: found.nama,
                          nip: found.nip ?? '',
                          title: found.jabatan?.trim()
                              ? found.jabatan
                              : item.title,
                      }
                    : item,
            ),
        );
    };

    const selectedClassificationCode =
        classifications.find((c) => String(c.id) === classificationId)?.code ??
        'UM.00';

    const activeFormatString =
        numberFormatOverride !== 'default'
            ? numberFormatOverride
            : numberingConfig.format;

    const liveAutoNumberPreview = buildNumberPreview(
        activeFormatString,
        numberingConfig.next_sequence,
        numberingConfig.sequence_padding,
        sifatCode,
        numberingConfig.institution_code,
        selectedClassificationCode,
        letterDate,
        numberingConfig.academic_year,
    );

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

        const primarySigner = signers[0] ?? {
            prefix: '',
            title: defaultSigner.title,
            name: defaultSigner.name,
            nip: defaultSigner.nip,
        };

        const resolvedFormatOverride =
            numberFormatOverride !== 'default' ? numberFormatOverride : null;

        if (editing) {
            router.put(
                `/administration/outgoing-letters/${editing.id}`,
                {
                    letter_date: letterDate,
                    classification_id:
                        classificationId !== 'none'
                            ? Number(classificationId)
                            : null,
                    letter_number: editing.letter_number
                        ? editLetterNumber || null
                        : null,
                    recipient,
                    subject,
                    body_html: bodyHtml,
                    status: editStatus,
                    sifat_code: sifatCode,
                    numbering_mode: numberingMode,
                    number_format_override: resolvedFormatOverride,
                    custom_letter_number:
                        !editing.letter_number && numberingMode === 'manual'
                            ? customLetterNumber || null
                            : null,
                    signed_by_name: primarySigner.name,
                    signed_by_nip: primarySigner.nip || null,
                    signed_by_title: primarySigner.title,
                    signers,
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
                    sifat_code: sifatCode,
                    numbering_mode: numberingMode,
                    number_format_override: resolvedFormatOverride,
                    custom_letter_number:
                        numberingMode === 'manual'
                            ? customLetterNumber || null
                            : null,
                    signed_by_name: primarySigner.name,
                    signed_by_nip: primarySigner.nip || null,
                    signed_by_title: primarySigner.title,
                    signers,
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
                        {row.original.signers.length > 1
                            ? ` • ${row.original.signers.length} penandatangan`
                            : ''}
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
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Surat Keluar — Administrasi TU" />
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
                                        <SelectTrigger className="w-full">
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
                                        <SelectTrigger className="w-full">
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
                                        <SelectTrigger className="w-full">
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

                        <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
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
                            <div className="min-w-0 space-y-1.5">
                                <Label>Sifat Surat</Label>
                                <Select
                                    value={sifatCode}
                                    onValueChange={setSifatCode}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {numberingConfig.nature_options.map(
                                            (opt) => (
                                                <SelectItem
                                                    key={opt.code}
                                                    value={opt.code}
                                                >
                                                    {opt.label} ({opt.code})
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Klasifikasi</Label>
                                <Select
                                    value={classificationId}
                                    onValueChange={setClassificationId}
                                >
                                    <SelectTrigger className="w-full">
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

                        {editing && editing.letter_number ? (
                            <div className="space-y-1.5 rounded-lg border bg-muted/30 p-3">
                                <Label>Nomor Surat Resmi</Label>
                                <Input
                                    value={editLetterNumber}
                                    onChange={(e) =>
                                        setEditLetterNumber(e.target.value)
                                    }
                                    className="font-mono text-sm"
                                />
                                <p className="text-xs text-muted-foreground">
                                    Anda dapat menyesuaikan nomor surat terbit
                                    jika madrasah memiliki penomoran khusus.
                                </p>
                                <InputError message={errors.letter_number} />
                            </div>
                        ) : (
                            <div className="space-y-3 rounded-lg border bg-muted/30 p-3">
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <div className="min-w-0 space-y-1.5">
                                        <Label>Mode Penomoran Surat</Label>
                                        <Select
                                            value={numberingMode}
                                            onValueChange={(v) =>
                                                setNumberingMode(
                                                    v as 'auto' | 'manual',
                                                )
                                            }
                                        >
                                            <SelectTrigger className="w-full">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="auto">
                                                    Otomatis (Format Madrasah)
                                                </SelectItem>
                                                <SelectItem value="manual">
                                                    Manual / Sesuaikan Sendiri
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>

                                    {numberingMode === 'auto' ? (
                                        <div className="min-w-0 space-y-1.5">
                                            <Label>Pola Format Nomor</Label>
                                            <Select
                                                value={numberFormatOverride}
                                                onValueChange={
                                                    setNumberFormatOverride
                                                }
                                            >
                                                <SelectTrigger className="w-full">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="default">
                                                        Format Bawaan Madrasah
                                                    </SelectItem>
                                                    {numberingConfig.presets.map(
                                                        (preset) => (
                                                            <SelectItem
                                                                key={preset.key}
                                                                value={
                                                                    preset.format
                                                                }
                                                            >
                                                                {preset.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                    {numberFormatOverride !==
                                                        'default' &&
                                                        !numberingConfig.presets.some(
                                                            (p) =>
                                                                p.format ===
                                                                numberFormatOverride,
                                                        ) && (
                                                            <SelectItem
                                                                value={
                                                                    numberFormatOverride
                                                                }
                                                            >
                                                                Kustom:{' '}
                                                                {
                                                                    numberFormatOverride
                                                                }
                                                            </SelectItem>
                                                        )}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    ) : (
                                        <div className="space-y-1.5">
                                            <Label>Nomor Surat Manual</Label>
                                            <Input
                                                value={customLetterNumber}
                                                onChange={(e) =>
                                                    setCustomLetterNumber(
                                                        e.target.value,
                                                    )
                                                }
                                                placeholder="Contoh: B-014/MTs.01/PP.00/12/2026"
                                                className="font-mono text-sm"
                                            />
                                            <InputError
                                                message={
                                                    errors.custom_letter_number
                                                }
                                            />
                                        </div>
                                    )}
                                </div>

                                {numberingMode === 'auto' && (
                                    <div className="text-xs text-muted-foreground">
                                        Perkiraan nomor otomatis:{' '}
                                        <code className="rounded bg-background px-1.5 py-0.5 font-mono font-semibold text-foreground">
                                            {liveAutoNumberPreview}
                                        </code>
                                    </div>
                                )}
                            </div>
                        )}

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

                        <div className="space-y-3 rounded-lg border bg-muted/20 p-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <Label className="text-sm font-semibold">
                                        Penandatangan Surat ({signers.length}/4)
                                    </Label>
                                    <p className="text-xs text-muted-foreground">
                                        {getSignerLayoutDescription(
                                            signers.length,
                                        )}
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={addSigner}
                                    disabled={signers.length >= 4}
                                >
                                    <Plus className="mr-1 h-3.5 w-3.5" />
                                    Tambah Penandatangan
                                </Button>
                            </div>

                            <div className="space-y-3">
                                {signers.map((signer, idx) => (
                                    <div
                                        key={idx}
                                        className="space-y-3 rounded-md border bg-background p-3"
                                    >
                                        <div className="flex flex-wrap items-center justify-between gap-2">
                                            <span className="text-xs font-semibold text-muted-foreground">
                                                {getSignerSlotLabel(
                                                    idx,
                                                    signers.length,
                                                )}
                                            </span>
                                            <div className="flex items-center gap-2">
                                                <Select
                                                    value="none"
                                                    onValueChange={(val) =>
                                                        fillSignerFromTeacher(
                                                            idx,
                                                            val,
                                                        )
                                                    }
                                                >
                                                    <SelectTrigger className="h-7 w-[190px] text-xs">
                                                        <SelectValue placeholder="Isi dari Data GTK" />
                                                    </SelectTrigger>
                                                    <SelectContent>
                                                        <SelectItem value="none">
                                                            — Isi dari Data GTK
                                                            —
                                                        </SelectItem>
                                                        {teachers.map((t) => (
                                                            <SelectItem
                                                                key={t.id}
                                                                value={String(
                                                                    t.id,
                                                                )}
                                                            >
                                                                {t.nama}
                                                            </SelectItem>
                                                        ))}
                                                    </SelectContent>
                                                </Select>
                                                {signers.length > 1 && (
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="ghost"
                                                        className="h-7 w-7"
                                                        title="Hapus penandatangan"
                                                        onClick={() =>
                                                            removeSigner(idx)
                                                        }
                                                    >
                                                        <Trash2 className="h-3.5 w-3.5 text-destructive" />
                                                    </Button>
                                                )}
                                            </div>
                                        </div>

                                        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                            <div className="space-y-1">
                                                <Label className="text-xs">
                                                    Keterangan Atas (Opsional)
                                                </Label>
                                                <Input
                                                    value={signer.prefix}
                                                    onChange={(e) =>
                                                        updateSigner(
                                                            idx,
                                                            'prefix',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Mengetahui,"
                                                />
                                            </div>
                                            <div className="space-y-1">
                                                <Label className="text-xs">
                                                    Jabatan *
                                                </Label>
                                                <Input
                                                    value={signer.title}
                                                    onChange={(e) =>
                                                        updateSigner(
                                                            idx,
                                                            'title',
                                                            e.target.value,
                                                        )
                                                    }
                                                    placeholder="Kepala Madrasah"
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `signers.${idx}.title`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="space-y-1">
                                                <Label className="text-xs">
                                                    Nama Penandatangan *
                                                </Label>
                                                <Input
                                                    value={signer.name}
                                                    onChange={(e) =>
                                                        updateSigner(
                                                            idx,
                                                            'name',
                                                            e.target.value,
                                                        )
                                                    }
                                                    required
                                                />
                                                <InputError
                                                    message={
                                                        errors[
                                                            `signers.${idx}.name`
                                                        ]
                                                    }
                                                />
                                            </div>
                                            <div className="space-y-1">
                                                <Label className="text-xs">
                                                    NIP (Opsional)
                                                </Label>
                                                <Input
                                                    value={signer.nip}
                                                    onChange={(e) =>
                                                        updateSigner(
                                                            idx,
                                                            'nip',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                        </div>
                                    </div>
                                ))}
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
        </div>
    );
}

OutgoingLettersPage.layout = {
    breadcrumbs,
};
