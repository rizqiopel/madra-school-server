import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { CheckCircle2, ClipboardList, Download, Printer } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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

type DispositionRow = {
    id: number;
    incoming_letter_id: number;
    agenda_number: string;
    letter_number: string;
    letter_sender: string;
    letter_subject: string;
    has_file: boolean;
    from_name: string;
    to_user_id: number;
    to_name: string;
    instruction: string;
    urgency: string;
    due_date: string | null;
    status: 'pending' | 'in_progress' | 'completed';
    completion_note: string | null;
    completed_at: string | null;
    created_at: string | null;
    can_update: boolean;
};

type Props = {
    dispositions: DispositionRow[];
    scope: string;
    statusFilter: string;
    canMonitorAll: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Administrasi TU', href: '/administration/dispositions' },
    { title: 'Disposisi', href: '/administration/dispositions' },
];

const STATUS_LABEL: Record<string, string> = {
    pending: 'Menunggu',
    in_progress: 'Sedang Diproses',
    completed: 'Selesai',
};

export default function DispositionsPage({
    dispositions,
    scope,
    statusFilter,
    canMonitorAll,
    status,
}: Props) {
    const [active, setActive] = useState<DispositionRow | null>(null);
    const [nextStatus, setNextStatus] = useState('in_progress');
    const [completionNote, setCompletionNote] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const openUpdate = (row: DispositionRow) => {
        setActive(row);
        setNextStatus(row.status === 'pending' ? 'in_progress' : row.status);
        setCompletionNote(row.completion_note ?? '');
    };

    const handleUpdate = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!active) return;
        setSubmitting(true);

        router.patch(
            `/administration/dispositions/${active.id}`,
            {
                status: nextStatus,
                completion_note: completionNote || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => setActive(null),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const applyFilter = (newScope: string, newStatus: string) => {
        router.get(
            '/administration/dispositions',
            {
                scope: newScope,
                ...(newStatus && newStatus !== 'all'
                    ? { status: newStatus }
                    : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const columns: ColumnDef<DispositionRow>[] = [
        {
            accessorKey: 'agenda_number',
            header: 'Surat Masuk',
            cell: ({ row }) => (
                <div className="max-w-xs">
                    <div className="font-mono text-xs font-semibold">
                        {row.original.agenda_number}
                    </div>
                    <div className="font-medium">
                        {row.original.letter_subject}
                    </div>
                    <div className="text-xs text-muted-foreground">
                        {row.original.letter_sender}
                    </div>
                </div>
            ),
        },
        {
            accessorKey: 'instruction',
            header: 'Instruksi Disposisi',
            cell: ({ row }) => (
                <div className="max-w-sm">
                    <div className="text-sm">{row.original.instruction}</div>
                    <div className="text-xs text-muted-foreground">
                        Dari: {row.original.from_name} → Kepada:{' '}
                        {row.original.to_name}
                    </div>
                    {row.original.completion_note && (
                        <div className="mt-1 text-xs text-emerald-700 dark:text-emerald-300">
                            Catatan: {row.original.completion_note}
                        </div>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'due_date',
            header: 'Batas Waktu',
            cell: ({ row }) => (
                <div className="text-xs">
                    <div>{row.original.due_date ?? '—'}</div>
                    <Badge
                        variant={
                            row.original.urgency === 'segera'
                                ? 'destructive'
                                : 'secondary'
                        }
                        className="mt-1"
                    >
                        {row.original.urgency}
                    </Badge>
                </div>
            ),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge
                    variant={
                        row.original.status === 'completed'
                            ? 'default'
                            : row.original.status === 'in_progress'
                              ? 'secondary'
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
                <div className="flex items-center gap-1">
                    {row.original.can_update && (
                        <Button
                            size="sm"
                            variant="outline"
                            onClick={() => openUpdate(row.original)}
                        >
                            <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                            Tindak Lanjut
                        </Button>
                    )}
                    <Button
                        size="icon"
                        variant="ghost"
                        asChild
                        title="Cetak Lembar Disposisi"
                    >
                        <a
                            href={`/administration/incoming-letters/${row.original.incoming_letter_id}/disposition-sheet`}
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
                            title="Unduh Lampiran"
                        >
                            <a
                                href={`/administration/incoming-letters/${row.original.incoming_letter_id}/download`}
                            >
                                <Download className="h-4 w-4" />
                            </a>
                        </Button>
                    )}
                </div>
            ),
        },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Disposisi Surat — Administrasi TU" />

            <div className="flex flex-1 flex-col gap-6 p-6">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <ClipboardList className="h-6 w-6 text-primary" />
                        Disposisi Surat Masuk
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Pantau dan tindak lanjuti instruksi disposisi dari
                        Kepala Madrasah.
                    </p>
                </div>

                {status && (
                    <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                        {status}
                    </div>
                )}

                <div className="flex flex-wrap items-center gap-3">
                    {canMonitorAll && (
                        <div className="flex items-center gap-1 rounded-lg border p-1">
                            <Button
                                size="sm"
                                variant={scope === 'all' ? 'default' : 'ghost'}
                                onClick={() => applyFilter('all', statusFilter)}
                            >
                                Semua Disposisi
                            </Button>
                            <Button
                                size="sm"
                                variant={scope === 'mine' ? 'default' : 'ghost'}
                                onClick={() =>
                                    applyFilter('mine', statusFilter)
                                }
                            >
                                Disposisi Saya
                            </Button>
                        </div>
                    )}

                    <Select
                        value={statusFilter || 'all'}
                        onValueChange={(val) => applyFilter(scope, val)}
                    >
                        <SelectTrigger className="w-[180px]">
                            <SelectValue placeholder="Semua Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Status</SelectItem>
                            <SelectItem value="pending">Menunggu</SelectItem>
                            <SelectItem value="in_progress">
                                Sedang Diproses
                            </SelectItem>
                            <SelectItem value="completed">Selesai</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <DataTable
                    columns={columns}
                    data={dispositions}
                    searchPlaceholder="Cari perihal surat..."
                />
            </div>

            <Dialog
                open={active !== null}
                onOpenChange={(open) => {
                    if (!open) setActive(null);
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tindak Lanjut Disposisi</DialogTitle>
                        <DialogDescription>
                            {active?.agenda_number} — {active?.letter_subject}
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleUpdate} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Status Tindak Lanjut</Label>
                            <Select
                                value={nextStatus}
                                onValueChange={setNextStatus}
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="pending">
                                        Menunggu
                                    </SelectItem>
                                    <SelectItem value="in_progress">
                                        Sedang Diproses
                                    </SelectItem>
                                    <SelectItem value="completed">
                                        Selesai
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="space-y-1.5">
                            <Label htmlFor="completion_note">
                                Catatan Penyelesaian / Progres
                            </Label>
                            <textarea
                                id="completion_note"
                                rows={3}
                                value={completionNote}
                                onChange={(e) =>
                                    setCompletionNote(e.target.value)
                                }
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                placeholder="Tuliskan ringkasan tindak lanjut..."
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setActive(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting ? 'Menyimpan...' : 'Simpan Status'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
