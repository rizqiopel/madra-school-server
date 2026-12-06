import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import {
    CheckCircle2,
    FileCheck2,
    FileDown,
    Plus,
    XCircle,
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

type LetterRequestRow = {
    id: number;
    request_number: string;
    template_id: number;
    template_name: string;
    requester_name: string;
    subject_person: string;
    purpose: string;
    status: 'pending' | 'approved' | 'rejected';
    rejection_reason: string | null;
    processor_name: string | null;
    processed_at: string | null;
    outgoing_letter_id: number | null;
    letter_number: string | null;
    created_at: string | null;
};

type TemplateOption = {
    id: number;
    code: string;
    name: string;
    target_role: string;
    variables_json: string[] | null;
};
type StudentOption = {
    id: number;
    nama: string;
    nism: string | null;
    nisn: string;
};
type TeacherOption = { id: number; nama: string; nip: string | null };

type Props = {
    requests: LetterRequestRow[];
    templates: TemplateOption[];
    students: StudentOption[];
    teachers: TeacherOption[];
    canProcess: boolean;
    statusFilter: string;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Administrasi TU', href: '/administration/letter-requests' },
    { title: 'Layanan Surat', href: '/administration/letter-requests' },
];

const STATUS_LABEL: Record<string, string> = {
    pending: 'Menunggu Proses',
    approved: 'Terbit / Disetujui',
    rejected: 'Ditolak',
};

export default function LetterRequestsPage({
    requests,
    templates,
    students,
    teachers,
    canProcess,
    statusFilter,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [templateId, setTemplateId] = useState(
        templates[0] ? String(templates[0].id) : '',
    );
    const [studentId, setStudentId] = useState('none');
    const [teacherId, setTeacherId] = useState('none');
    const [purpose, setPurpose] = useState('');
    const [hariTanggal, setHariTanggal] = useState('');
    const [tempat, setTempat] = useState('');
    const [quickIssue, setQuickIssue] = useState(canProcess);

    const [rejectRow, setRejectRow] = useState<LetterRequestRow | null>(null);
    const [rejectReason, setRejectReason] = useState('');

    const selectedTemplate = templates.find((t) => String(t.id) === templateId);

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        router.post(
            '/administration/letter-requests',
            {
                template_id: Number(templateId),
                student_id: studentId !== 'none' ? Number(studentId) : null,
                teacher_id: teacherId !== 'none' ? Number(teacherId) : null,
                purpose,
                hari_tanggal: hariTanggal || null,
                tempat: tempat || null,
                quick_issue: canProcess ? quickIssue : false,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setPurpose('');
                    setHariTanggal('');
                    setTempat('');
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleReject = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!rejectRow) return;
        router.post(
            `/administration/letter-requests/${rejectRow.id}/reject`,
            { rejection_reason: rejectReason },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setRejectRow(null);
                    setRejectReason('');
                },
            },
        );
    };

    const columns: ColumnDef<LetterRequestRow>[] = [
        {
            accessorKey: 'request_number',
            header: 'No. Layanan',
            cell: ({ row }) => (
                <div>
                    <div className="font-mono text-xs font-semibold">
                        {row.original.request_number}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.created_at}
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'template_name',
            header: 'Jenis Surat & Pemohon',
            cell: ({ row }) => (
                <div className="max-w-md">
                    <div className="font-medium">
                        {row.original.template_name}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        Untuk: {row.original.subject_person} • Keperluan:{' '}
                        {row.original.purpose}
                    </div>
                    {row.original.letter_number && (
                        <div className="font-mono text-xs text-emerald-700 dark:text-emerald-300">
                            No. Surat: {row.original.letter_number}
                        </div>
                    )}
                    {row.original.rejection_reason && (
                        <div className="text-xs text-destructive">
                            Alasan ditolak: {row.original.rejection_reason}
                        </div>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge
                    variant={
                        row.original.status === 'approved'
                            ? 'default'
                            : row.original.status === 'rejected'
                              ? 'destructive'
                              : 'outline'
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
                    {row.original.outgoing_letter_id && (
                        <Button size="sm" variant="outline" asChild>
                            <a
                                href={`/administration/outgoing-letters/${row.original.outgoing_letter_id}/pdf`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <FileDown className="mr-1 h-3.5 w-3.5" />
                                Unduh PDF
                            </a>
                        </Button>
                    )}
                    {canProcess && row.original.status === 'pending' && (
                        <>
                            <Button
                                size="sm"
                                onClick={() =>
                                    router.post(
                                        `/administration/letter-requests/${row.original.id}/approve`,
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                                Terbitkan
                            </Button>
                            <Button
                                size="sm"
                                variant="ghost"
                                onClick={() => {
                                    setRejectRow(row.original);
                                    setRejectReason('');
                                }}
                            >
                                <XCircle className="mr-1 h-3.5 w-3.5 text-destructive" />
                                Tolak
                            </Button>
                        </>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Layanan Surat — Administrasi TU" />

            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <FileCheck2 className="h-6 w-6 text-primary" />
                            Layanan Surat Madrasah
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            {canProcess
                                ? 'Terbitkan surat keterangan/tugas secara cepat atau proses pengajuan surat dari siswa dan guru.'
                                : 'Ajukan surat keterangan aktif, surat keterangan, atau surat tugas secara mandiri.'}
                        </p>
                    </div>
                    <Button onClick={() => setOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        {canProcess
                            ? 'Terbitkan / Buat Layanan'
                            : 'Ajukan Surat'}
                    </Button>
                </div>

                {status && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {status}
                    </div>
                )}

                <div className="flex items-center gap-3">
                    <Select
                        value={statusFilter || 'all'}
                        onValueChange={(val) =>
                            router.get(
                                '/administration/letter-requests',
                                val !== 'all' ? { status: val } : {},
                                { preserveState: true, replace: true },
                            )
                        }
                    >
                        <SelectTrigger className="w-[180px]">
                            <SelectValue placeholder="Semua Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Status</SelectItem>
                            <SelectItem value="pending">
                                Menunggu Proses
                            </SelectItem>
                            <SelectItem value="approved">
                                Terbit / Disetujui
                            </SelectItem>
                            <SelectItem value="rejected">Ditolak</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <DataTable
                    columns={columns}
                    data={requests}
                    searchPlaceholder="Cari jenis surat..."
                />
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {canProcess
                                ? 'Layanan Surat Cepat'
                                : 'Ajukan Permohonan Surat'}
                        </DialogTitle>
                        <DialogDescription>
                            Pilih jenis surat yang dibutuhkan dan isi keperluan
                            dengan jelas.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Jenis Surat *</Label>
                            <Select
                                value={templateId}
                                onValueChange={setTemplateId}
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih Jenis Surat" />
                                </SelectTrigger>
                                <SelectContent>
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
                            <InputError message={errors.template_id} />
                        </div>

                        {canProcess &&
                            selectedTemplate?.target_role !== 'staff' && (
                                <div className="space-y-1.5">
                                    <Label>Pilih Siswa</Label>
                                    <Select
                                        value={studentId}
                                        onValueChange={setStudentId}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih Siswa" />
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
                            )}

                        {canProcess &&
                            selectedTemplate?.target_role === 'staff' && (
                                <div className="space-y-1.5">
                                    <Label>Pilih Guru / Pegawai</Label>
                                    <Select
                                        value={teacherId}
                                        onValueChange={setTeacherId}
                                    >
                                        <SelectTrigger>
                                            <SelectValue placeholder="Pilih GTK" />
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
                            )}

                        <div className="space-y-1.5">
                            <Label>Keperluan / Uraian Tugas *</Label>
                            <textarea
                                rows={3}
                                value={purpose}
                                onChange={(e) => setPurpose(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                placeholder="Contoh: Persyaratan pendaftaran beasiswa PIP / Mengikuti pelatihan KKG..."
                                required
                            />
                            <InputError message={errors.purpose} />
                        </div>

                        {selectedTemplate?.target_role === 'staff' && (
                            <div className="grid gap-3 sm:grid-cols-2">
                                <div className="space-y-1.5">
                                    <Label>Hari / Tanggal Tugas</Label>
                                    <Input
                                        value={hariTanggal}
                                        onChange={(e) =>
                                            setHariTanggal(e.target.value)
                                        }
                                        placeholder="Rabu, 16 Desember 2026"
                                    />
                                </div>
                                <div className="space-y-1.5">
                                    <Label>Tempat Tugas</Label>
                                    <Input
                                        value={tempat}
                                        onChange={(e) =>
                                            setTempat(e.target.value)
                                        }
                                        placeholder="Kantor Kemenag Kab."
                                    />
                                </div>
                            </div>
                        )}

                        {canProcess && (
                            <label className="flex items-center gap-2 text-sm">
                                <input
                                    type="checkbox"
                                    checked={quickIssue}
                                    onChange={(e) =>
                                        setQuickIssue(e.target.checked)
                                    }
                                />
                                Langsung terbitkan nomor surat & siapkan PDF
                                sekarang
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
                                    ? 'Memproses...'
                                    : canProcess && quickIssue
                                      ? 'Terbitkan Sekarang'
                                      : 'Kirim Pengajuan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={rejectRow !== null}
                onOpenChange={(o) => {
                    if (!o) setRejectRow(null);
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tolak Pengajuan Surat</DialogTitle>
                        <DialogDescription>
                            {rejectRow?.request_number} —{' '}
                            {rejectRow?.template_name}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleReject} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Alasan Penolakan *</Label>
                            <textarea
                                rows={3}
                                value={rejectReason}
                                onChange={(e) =>
                                    setRejectReason(e.target.value)
                                }
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                required
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setRejectRow(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" variant="destructive">
                                Tolak Pengajuan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
