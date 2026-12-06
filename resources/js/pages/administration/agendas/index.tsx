import { Head, router } from '@inertiajs/react';
import { CalendarDays, MapPin, Pencil, Plus, Trash2, User } from 'lucide-react';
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
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type AgendaRow = {
    id: number;
    title: string;
    category:
        | 'rapat'
        | 'akademik'
        | 'kegiatan_madrasah'
        | 'libur'
        | 'eksternal';
    start_at: string;
    start_display: string;
    end_at: string | null;
    end_display: string | null;
    location: string | null;
    pic_user_id: number | null;
    pic_name: string;
    description: string | null;
    visibility: 'all' | 'staff_only' | 'leaders_only';
    incoming_letter_id: number | null;
    incoming_letter_label: string | null;
    outgoing_letter_id: number | null;
    outgoing_letter_label: string | null;
};

type PicOption = { id: number; name: string };
type LetterOption = {
    id: number;
    agenda_number?: string;
    letter_number?: string | null;
    subject: string;
};

type Props = {
    agendas: AgendaRow[];
    pics: PicOption[];
    incomingLetters: LetterOption[];
    outgoingLetters: LetterOption[];
    categoryFilter: string;
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Administrasi TU', href: '/administration/agendas' },
    { title: 'Agenda Kegiatan', href: '/administration/agendas' },
];

const CATEGORY_LABELS: Record<string, string> = {
    rapat: 'Rapat',
    akademik: 'Akademik',
    kegiatan_madrasah: 'Kegiatan Madrasah',
    libur: 'Hari Libur',
    eksternal: 'Undangan Eksternal',
};

const VISIBILITY_LABELS: Record<string, string> = {
    all: 'Semua Warga Madrasah',
    staff_only: 'Guru & Staf',
    leaders_only: 'Pimpinan & TU',
};

export default function SchoolAgendasPage({
    agendas,
    pics,
    incomingLetters,
    outgoingLetters,
    categoryFilter,
    canManage,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<AgendaRow | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [title, setTitle] = useState('');
    const [category, setCategory] = useState('kegiatan_madrasah');
    const [startAt, setStartAt] = useState('');
    const [endAt, setEndAt] = useState('');
    const [location, setLocation] = useState('');
    const [picUserId, setPicUserId] = useState('none');
    const [visibility, setVisibility] = useState('all');
    const [description, setDescription] = useState('');
    const [incomingId, setIncomingId] = useState('none');
    const [outgoingId, setOutgoingId] = useState('none');

    const openCreate = () => {
        setEditing(null);
        setTitle('');
        setCategory('kegiatan_madrasah');
        setStartAt(new Date().toISOString().slice(0, 16));
        setEndAt('');
        setLocation('');
        setPicUserId('none');
        setVisibility('all');
        setDescription('');
        setIncomingId('none');
        setOutgoingId('none');
        setErrors({});
        setOpen(true);
    };

    const openEdit = (row: AgendaRow) => {
        setEditing(row);
        setTitle(row.title);
        setCategory(row.category);
        setStartAt(row.start_at);
        setEndAt(row.end_at ?? '');
        setLocation(row.location ?? '');
        setPicUserId(row.pic_user_id ? String(row.pic_user_id) : 'none');
        setVisibility(row.visibility);
        setDescription(row.description ?? '');
        setIncomingId(
            row.incoming_letter_id ? String(row.incoming_letter_id) : 'none',
        );
        setOutgoingId(
            row.outgoing_letter_id ? String(row.outgoing_letter_id) : 'none',
        );
        setErrors({});
        setOpen(true);
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        const payload = {
            title,
            category,
            start_at: startAt,
            end_at: endAt || null,
            location: location || null,
            pic_user_id: picUserId !== 'none' ? Number(picUserId) : null,
            description: description || null,
            visibility,
            incoming_letter_id:
                incomingId !== 'none' ? Number(incomingId) : null,
            outgoing_letter_id:
                outgoingId !== 'none' ? Number(outgoingId) : null,
        };

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(
                `/administration/agendas/${editing.id}`,
                payload,
                options,
            );
        } else {
            router.post('/administration/agendas', payload, options);
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Agenda Kegiatan — Administrasi TU" />

            <div className="flex flex-1 flex-col gap-6 p-6">
                <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div>
                        <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                            <CalendarDays className="h-6 w-6 text-primary" />
                            Agenda Kegiatan Madrasah
                        </h1>
                        <p className="text-sm text-muted-foreground">
                            Jadwal rapat, kegiatan akademik, acara madrasah, dan
                            undangan resmi terkait surat masuk/keluar.
                        </p>
                    </div>
                    {canManage && (
                        <Button onClick={openCreate}>
                            <Plus className="mr-2 h-4 w-4" />
                            Tambah Agenda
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
                        value={categoryFilter || 'all'}
                        onValueChange={(val) =>
                            router.get(
                                '/administration/agendas',
                                val !== 'all' ? { category: val } : {},
                                { preserveState: true, replace: true },
                            )
                        }
                    >
                        <SelectTrigger className="w-[200px]">
                            <SelectValue placeholder="Semua Kategori" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Kategori</SelectItem>
                            <SelectItem value="rapat">Rapat</SelectItem>
                            <SelectItem value="akademik">Akademik</SelectItem>
                            <SelectItem value="kegiatan_madrasah">
                                Kegiatan Madrasah
                            </SelectItem>
                            <SelectItem value="libur">Hari Libur</SelectItem>
                            <SelectItem value="eksternal">
                                Undangan Eksternal
                            </SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                {agendas.length === 0 ? (
                    <div className="rounded-xl border border-dashed p-10 text-center text-sm text-muted-foreground">
                        Belum ada agenda kegiatan yang terjadwal.
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        {agendas.map((a) => (
                            <div
                                key={a.id}
                                className="flex flex-col justify-between rounded-xl border bg-card p-4 shadow-xs"
                            >
                                <div className="space-y-2">
                                    <div className="flex items-start justify-between gap-2">
                                        <Badge variant="default">
                                            {CATEGORY_LABELS[a.category] ??
                                                a.category}
                                        </Badge>
                                        <Badge
                                            variant="outline"
                                            className="text-[11px]"
                                        >
                                            {VISIBILITY_LABELS[a.visibility] ??
                                                a.visibility}
                                        </Badge>
                                    </div>
                                    <h3 className="leading-snug font-semibold">
                                        {a.title}
                                    </h3>
                                    <div className="space-y-1 text-xs text-muted-foreground">
                                        <div className="flex items-center gap-1.5">
                                            <CalendarDays className="h-3.5 w-3.5" />
                                            <span>
                                                {a.start_display}
                                                {a.end_display
                                                    ? ` s.d. ${a.end_display}`
                                                    : ''}
                                            </span>
                                        </div>
                                        {a.location && (
                                            <div className="flex items-center gap-1.5">
                                                <MapPin className="h-3.5 w-3.5" />
                                                <span>{a.location}</span>
                                            </div>
                                        )}
                                        <div className="flex items-center gap-1.5">
                                            <User className="h-3.5 w-3.5" />
                                            <span>PIC: {a.pic_name}</span>
                                        </div>
                                    </div>
                                    {a.description && (
                                        <p className="text-xs text-muted-foreground">
                                            {a.description}
                                        </p>
                                    )}
                                    {(a.incoming_letter_label ||
                                        a.outgoing_letter_label) && (
                                        <div className="rounded bg-muted/50 px-2 py-1 text-[11px]">
                                            {a.incoming_letter_label && (
                                                <div>
                                                    Surat Masuk:{' '}
                                                    {a.incoming_letter_label}
                                                </div>
                                            )}
                                            {a.outgoing_letter_label && (
                                                <div>
                                                    Surat Keluar:{' '}
                                                    {a.outgoing_letter_label}
                                                </div>
                                            )}
                                        </div>
                                    )}
                                </div>

                                {canManage && (
                                    <div className="mt-4 flex justify-end gap-1 border-t pt-2">
                                        <Button
                                            size="sm"
                                            variant="ghost"
                                            onClick={() => openEdit(a)}
                                        >
                                            <Pencil className="mr-1 h-3.5 w-3.5" />
                                            Edit
                                        </Button>
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        `Hapus agenda "${a.title}"?`,
                                                    )
                                                ) {
                                                    router.delete(
                                                        `/administration/agendas/${a.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }
                                            }}
                                        >
                                            <Trash2 className="h-4 w-4 text-destructive" />
                                        </Button>
                                    </div>
                                )}
                            </div>
                        ))}
                    </div>
                )}
            </div>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Edit Agenda Kegiatan'
                                : 'Tambah Agenda Kegiatan'}
                        </DialogTitle>
                        <DialogDescription>
                            Agenda akan tampil di halaman ini dan di Dashboard
                            sesuai visibilitas.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Judul Kegiatan *</Label>
                            <Input
                                value={title}
                                onChange={(e) => setTitle(e.target.value)}
                                placeholder="Rapat Koordinasi Ujian Akhir Semester"
                                required
                            />
                            <InputError message={errors.title} />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Kategori</Label>
                                <Select
                                    value={category}
                                    onValueChange={setCategory}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="rapat">
                                            Rapat
                                        </SelectItem>
                                        <SelectItem value="akademik">
                                            Akademik
                                        </SelectItem>
                                        <SelectItem value="kegiatan_madrasah">
                                            Kegiatan Madrasah
                                        </SelectItem>
                                        <SelectItem value="libur">
                                            Hari Libur
                                        </SelectItem>
                                        <SelectItem value="eksternal">
                                            Undangan Eksternal
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Visibilitas</Label>
                                <Select
                                    value={visibility}
                                    onValueChange={setVisibility}
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            Semua Warga Madrasah
                                        </SelectItem>
                                        <SelectItem value="staff_only">
                                            Guru & Staf Saja
                                        </SelectItem>
                                        <SelectItem value="leaders_only">
                                            Pimpinan & TU Saja
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Mulai *</Label>
                                <Input
                                    type="datetime-local"
                                    value={startAt}
                                    onChange={(e) => setStartAt(e.target.value)}
                                    required
                                />
                                <InputError message={errors.start_at} />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Selesai (Opsional)</Label>
                                <Input
                                    type="datetime-local"
                                    value={endAt}
                                    onChange={(e) => setEndAt(e.target.value)}
                                />
                                <InputError message={errors.end_at} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Lokasi</Label>
                                <Input
                                    value={location}
                                    onChange={(e) =>
                                        setLocation(e.target.value)
                                    }
                                    placeholder="Aula Madrasah"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Penanggung Jawab (PIC)</Label>
                                <Select
                                    value={picUserId}
                                    onValueChange={setPicUserId}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih PIC" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Tidak ada —
                                        </SelectItem>
                                        {pics.map((p) => (
                                            <SelectItem
                                                key={p.id}
                                                value={String(p.id)}
                                            >
                                                {p.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Tautkan Surat Masuk (Opsional)</Label>
                                <Select
                                    value={incomingId}
                                    onValueChange={setIncomingId}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Tidak ada —
                                        </SelectItem>
                                        {incomingLetters.map((l) => (
                                            <SelectItem
                                                key={l.id}
                                                value={String(l.id)}
                                            >
                                                {l.agenda_number} — {l.subject}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Tautkan Surat Keluar (Opsional)</Label>
                                <Select
                                    value={outgoingId}
                                    onValueChange={setOutgoingId}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="Pilih" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Tidak ada —
                                        </SelectItem>
                                        {outgoingLetters.map((l) => (
                                            <SelectItem
                                                key={l.id}
                                                value={String(l.id)}
                                            >
                                                {l.letter_number ?? 'Draft'} —{' '}
                                                {l.subject}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Keterangan / Catatan</Label>
                            <textarea
                                rows={3}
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
                                {submitting ? 'Menyimpan...' : 'Simpan Agenda'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
