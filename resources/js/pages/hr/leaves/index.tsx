import { Head, router } from '@inertiajs/react';
import {
    CalendarCheck2,
    CheckCircle2,
    Download,
    Plus,
    XCircle,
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

type LeaveRow = {
    id: number;
    teacher_name: string;
    teacher_jabatan: string;
    type: string;
    start_date: string;
    end_date: string;
    days_count: number;
    reason: string;
    has_attachment: boolean;
    attachment_name: string | null;
    status: 'pending' | 'approved' | 'rejected';
    reviewer_name: string | null;
    review_note: string | null;
};

type TeacherOption = { id: number; nama: string };

type Props = {
    leaves: LeaveRow[];
    teachers: TeacherOption[];
    myTeacherId: number | null;
    canApprove: boolean;
    statusFilter: string;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Administrasi TU', href: '/hr/leaves' },
    { title: 'Cuti & Izin GTK', href: '/hr/leaves' },
];

const TYPE_LABELS: Record<string, string> = {
    sakit: 'Sakit',
    izin: 'Izin',
    cuti_tahunan: 'Cuti Tahunan',
    cuti_melahirkan: 'Cuti Melahirkan',
    dinas_luar: 'Dinas Luar',
};

export default function EmployeeLeavesPage({
    leaves,
    teachers,
    myTeacherId,
    canApprove,
    statusFilter,
    status,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);

    const [open, setOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [teacherId, setTeacherId] = useState(
        myTeacherId
            ? String(myTeacherId)
            : teachers[0]
              ? String(teachers[0].id)
              : '',
    );
    const [type, setType] = useState('izin');
    const [startDate, setStartDate] = useState(today);
    const [endDate, setEndDate] = useState(today);
    const [reason, setReason] = useState('');
    const [attachment, setAttachment] = useState<File | null>(null);

    const [rejectRow, setRejectRow] = useState<LeaveRow | null>(null);
    const [rejectNote, setRejectNote] = useState('');

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        router.post(
            '/hr/leaves',
            {
                ...(canApprove && teacherId
                    ? { teacher_id: Number(teacherId) }
                    : {}),
                type,
                start_date: startDate,
                end_date: endDate,
                reason,
                ...(attachment ? { attachment } : {}),
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setReason('');
                    setAttachment(null);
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
            `/hr/leaves/${rejectRow.id}/reject`,
            { review_note: rejectNote },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setRejectRow(null);
                    setRejectNote('');
                },
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Cuti & Izin GTK — Kepegawaian" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <CalendarCheck2 className="h-6 w-6 text-primary" />
                        Cuti, Izin &amp; Dinas Luar GTK
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Pengajuan cuti/izin pegawai yang otomatis tersinkron ke
                        presensi harian GTK saat disetujui.
                    </p>
                </div>
                <Button onClick={() => setOpen(true)}>
                    <Plus className="mr-2 h-4 w-4" />
                    Ajukan Cuti / Izin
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
                            '/hr/leaves',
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
                        <SelectItem value="pending">Menunggu</SelectItem>
                        <SelectItem value="approved">Disetujui</SelectItem>
                        <SelectItem value="rejected">Ditolak</SelectItem>
                    </SelectContent>
                </Select>
            </div>

            <div className="overflow-x-auto rounded-xl border bg-card">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="p-3">Pegawai / GTK</th>
                            <th className="p-3">Jenis &amp; Tanggal</th>
                            <th className="p-3">Alasan</th>
                            <th className="p-3">Status</th>
                            <th className="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {leaves.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada pengajuan cuti/izin.
                                </td>
                            </tr>
                        ) : (
                            leaves.map((l) => (
                                <tr key={l.id}>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {l.teacher_name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {l.teacher_jabatan}
                                        </div>
                                    </td>
                                    <td className="p-3">
                                        <Badge variant="outline">
                                            {TYPE_LABELS[l.type] ?? l.type}
                                        </Badge>
                                        <div className="mt-1 font-mono text-xs text-muted-foreground">
                                            {l.start_date} s.d. {l.end_date} (
                                            {l.days_count} hari)
                                        </div>
                                    </td>
                                    <td className="max-w-xs p-3 text-xs">
                                        <div>{l.reason}</div>
                                        {l.review_note && (
                                            <div className="mt-1 text-muted-foreground">
                                                Catatan: {l.review_note}
                                            </div>
                                        )}
                                    </td>
                                    <td className="p-3">
                                        <Badge
                                            variant={
                                                l.status === 'approved'
                                                    ? 'default'
                                                    : l.status === 'rejected'
                                                      ? 'destructive'
                                                      : 'secondary'
                                            }
                                        >
                                            {l.status}
                                        </Badge>
                                    </td>
                                    <td className="p-3 text-right">
                                        <div className="flex justify-end gap-1">
                                            {l.has_attachment && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    asChild
                                                    title="Unduh Lampiran"
                                                >
                                                    <a
                                                        href={`/hr/leaves/${l.id}/attachment`}
                                                    >
                                                        <Download className="h-4 w-4" />
                                                    </a>
                                                </Button>
                                            )}
                                            {canApprove &&
                                                l.status === 'pending' && (
                                                    <>
                                                        <Button
                                                            size="sm"
                                                            onClick={() =>
                                                                router.post(
                                                                    `/hr/leaves/${l.id}/approve`,
                                                                    {},
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                                                            Setujui
                                                        </Button>
                                                        <Button
                                                            size="sm"
                                                            variant="ghost"
                                                            onClick={() => {
                                                                setRejectRow(l);
                                                                setRejectNote(
                                                                    '',
                                                                );
                                                            }}
                                                        >
                                                            <XCircle className="mr-1 h-3.5 w-3.5 text-destructive" />
                                                            Tolak
                                                        </Button>
                                                    </>
                                                )}
                                        </div>
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Ajukan Cuti / Izin GTK</DialogTitle>
                        <DialogDescription>
                            Lampirkan surat dokter atau surat tugas bila
                            diperlukan.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleSubmit} className="space-y-4">
                        {canApprove && teachers.length > 0 && (
                            <div className="space-y-1.5">
                                <Label>Pilih Pegawai / GTK *</Label>
                                <Select
                                    value={teacherId}
                                    onValueChange={setTeacherId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue placeholder="Pilih GTK" />
                                    </SelectTrigger>
                                    <SelectContent>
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
                                <InputError message={errors.teacher_id} />
                            </div>
                        )}

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Jenis</Label>
                                <Select value={type} onValueChange={setType}>
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="izin">
                                            Izin
                                        </SelectItem>
                                        <SelectItem value="sakit">
                                            Sakit
                                        </SelectItem>
                                        <SelectItem value="dinas_luar">
                                            Dinas Luar
                                        </SelectItem>
                                        <SelectItem value="cuti_tahunan">
                                            Cuti Tahunan
                                        </SelectItem>
                                        <SelectItem value="cuti_melahirkan">
                                            Cuti Melahirkan
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Mulai *</Label>
                                <Input
                                    type="date"
                                    value={startDate}
                                    onChange={(e) =>
                                        setStartDate(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Selesai *</Label>
                                <Input
                                    type="date"
                                    value={endDate}
                                    onChange={(e) => setEndDate(e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <InputError message={errors.end_date} />

                        <div className="space-y-1.5">
                            <Label>Alasan / Keterangan *</Label>
                            <textarea
                                rows={3}
                                value={reason}
                                onChange={(e) => setReason(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                required
                            />
                            <InputError message={errors.reason} />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Lampiran (PDF/Gambar, maks 5 MB)</Label>
                            <Input
                                type="file"
                                accept=".pdf,.png,.jpg,.jpeg,.webp"
                                onChange={(e) =>
                                    setAttachment(e.target.files?.[0] ?? null)
                                }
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
                                {submitting ? 'Mengirim...' : 'Kirim Pengajuan'}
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
                        <DialogTitle>Tolak Pengajuan Cuti/Izin</DialogTitle>
                        <DialogDescription>
                            {rejectRow?.teacher_name} ({rejectRow?.start_date})
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleReject} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Alasan Penolakan *</Label>
                            <textarea
                                rows={3}
                                value={rejectNote}
                                onChange={(e) => setRejectNote(e.target.value)}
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
                                Tolak
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

EmployeeLeavesPage.layout = {
    breadcrumbs,
};
