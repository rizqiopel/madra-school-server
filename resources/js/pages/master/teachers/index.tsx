import { zodResolver } from '@hookform/resolvers/zod';
import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import {
    Eye,
    KeyRound,
    Pencil,
    Plus,
    Trash2,
    UserPlus,
    Users,
} from 'lucide-react';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { z } from 'zod';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { DataTable } from '@/components/school/data-table';
import { ExcelImporter } from '@/components/school/excel-importer';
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
    destroy as destroyTeacher,
    generateAccount as generateTeacherAccount,
    generateAllAccounts as generateAllTeacherAccounts,
    index as teachersIndex,
    resetPassword as resetTeacherPassword,
    show as showTeacher,
    store as storeTeacher,
    update as updateTeacher,
} from '@/routes/master/teachers';
import type { BreadcrumbItem } from '@/types';

type TeacherItem = {
    id: number;
    nip: string | null;
    nuptk: string | null;
    nik: string | null;
    nama: string;
    jenis_kelamin: 'L' | 'P' | null;
    tempat_lahir: string | null;
    tanggal_lahir: string | null;
    umur_tahun: number | null;
    umur_label: string | null;
    tanggal_mulai_tugas: string | null;
    masa_tugas_label: string | null;
    telepon: string | null;
    email: string | null;
    jenis_kepegawaian: string | null;
    kategori_gtk: 'guru' | 'tenaga_kependidikan';
    jabatan: string | null;
    pendidikan: string | null;
    alamat: string | null;
    status: 'aktif' | 'pensiun' | 'mutasi' | 'nonaktif';
    tanggal_keluar: string | null;
    keterangan_keluar: string | null;
    user_id: number | null;
    username: string | null;
};

type Props = {
    teachers: TeacherItem[];
    statusFilter: string;
    canViewNik: boolean;
    status?: string;
};

const teacherSchema = z.object({
    nip: z.string().max(32).optional(),
    nuptk: z.string().max(32).optional(),
    nik: z.string().max(16).optional(),
    nama: z.string().min(1, 'Nama guru/pegawai wajib diisi').max(150),
    jenis_kelamin: z.enum(['L', 'P']).optional(),
    tempat_lahir: z.string().max(100).optional(),
    tanggal_lahir: z.string().optional(),
    tanggal_mulai_tugas: z.string().optional(),
    telepon: z.string().max(32).optional(),
    email: z.string().max(150).optional(),
    jenis_kepegawaian: z.string().max(50).optional(),
    kategori_gtk: z.enum(['guru', 'tenaga_kependidikan']),
    jabatan: z.string().max(120).optional(),
    pendidikan: z.string().max(100).optional(),
    alamat: z.string().max(500).optional(),
    status: z.enum(['aktif', 'pensiun', 'mutasi', 'nonaktif']),
    tanggal_keluar: z.string().optional(),
    keterangan_keluar: z.string().max(255).optional(),
});

type TeacherFormValues = z.infer<typeof teacherSchema>;

export default function TeachersIndex({
    teachers,
    statusFilter,
    canViewNik,
    status,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<TeacherItem | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>(
        {},
    );

    const [resetTarget, setResetTarget] = useState<TeacherItem | null>(null);
    const [newPassword, setNewPassword] = useState('');
    const [resetError, setResetError] = useState<string | undefined>();

    const {
        register,
        handleSubmit,
        reset,
        setValue,
        watch,
        formState: { errors },
    } = useForm<TeacherFormValues>({
        resolver: zodResolver(teacherSchema),
        defaultValues: {
            nip: '',
            nuptk: '',
            nik: '',
            nama: '',
            jenis_kelamin: 'L',
            tempat_lahir: '',
            tanggal_lahir: '',
            tanggal_mulai_tugas: '',
            telepon: '',
            email: '',
            jenis_kepegawaian: 'Non-ASN',
            kategori_gtk: 'guru',
            jabatan: 'Guru',
            pendidikan: 'S1',
            alamat: '',
            status: 'aktif',
            tanggal_keluar: '',
            keterangan_keluar: '',
        },
    });

    const openCreate = () => {
        setEditing(null);
        setServerErrors({});
        reset({
            nip: '',
            nuptk: '',
            nik: '',
            nama: '',
            jenis_kelamin: 'L',
            tempat_lahir: '',
            tanggal_lahir: '',
            tanggal_mulai_tugas: '',
            telepon: '',
            email: '',
            jenis_kepegawaian: 'Non-ASN',
            kategori_gtk: 'guru',
            jabatan: 'Guru',
            pendidikan: 'S1',
            alamat: '',
            status: 'aktif',
            tanggal_keluar: '',
            keterangan_keluar: '',
        });
        setOpen(true);
    };

    const openEdit = (item: TeacherItem) => {
        setEditing(item);
        setServerErrors({});
        reset({
            nip: item.nip ?? '',
            nuptk: item.nuptk ?? '',
            nik: item.nik ?? '',
            nama: item.nama,
            jenis_kelamin: item.jenis_kelamin ?? 'L',
            tempat_lahir: item.tempat_lahir ?? '',
            tanggal_lahir: item.tanggal_lahir ?? '',
            tanggal_mulai_tugas: item.tanggal_mulai_tugas ?? '',
            telepon: item.telepon ?? '',
            email: item.email ?? '',
            jenis_kepegawaian: item.jenis_kepegawaian ?? 'Non-ASN',
            kategori_gtk: item.kategori_gtk ?? 'guru',
            jabatan: item.jabatan ?? '',
            pendidikan: item.pendidikan ?? '',
            alamat: item.alamat ?? '',
            status: item.status,
            tanggal_keluar: item.tanggal_keluar ?? '',
            keterangan_keluar: item.keterangan_keluar ?? '',
        });
        setOpen(true);
    };

    const onSubmit = (values: TeacherFormValues) => {
        setSubmitting(true);
        setServerErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setServerErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(updateTeacher.url(editing.id), values, options);
        } else {
            router.post(storeTeacher.url(), values, options);
        }
    };

    const handleResetPassword = () => {
        if (!resetTarget) return;
        setResetError(undefined);
        router.post(
            resetTeacherPassword.url(resetTarget.id),
            { password: newPassword },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setResetTarget(null);
                    setNewPassword('');
                },
                onError: (errs) => setResetError(errs.password),
            },
        );
    };

    const columns: ColumnDef<TeacherItem>[] = [
        {
            accessorKey: 'nama',
            header: 'Nama & Jabatan',
            cell: ({ row }) => (
                <div>
                    <Link
                        href={showTeacher(row.original.id)}
                        className="font-medium hover:underline"
                    >
                        {row.original.nama}
                    </Link>
                    <p className="text-xs text-muted-foreground">
                        {row.original.kategori_gtk === 'tenaga_kependidikan'
                            ? 'Tendik'
                            : 'Guru'}
                        {row.original.jabatan
                            ? ` • ${row.original.jabatan}`
                            : ''}
                        {row.original.jenis_kepegawaian
                            ? ` • ${row.original.jenis_kepegawaian}`
                            : ''}
                    </p>
                </div>
            ),
        },
        {
            id: 'umur_masa_tugas',
            header: 'Umur & Masa Tugas',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="text-xs">
                    <p>Umur: {row.original.umur_label ?? '—'}</p>
                    <p className="text-muted-foreground">
                        Masa tugas: {row.original.masa_tugas_label ?? '—'}
                    </p>
                </div>
            ),
        },
        {
            accessorKey: 'username',
            header: 'Akun Login',
            cell: ({ row }) =>
                row.original.username ? (
                    <Badge variant="outline" className="font-mono">
                        {row.original.username}
                    </Badge>
                ) : (
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        onClick={() =>
                            router.post(
                                generateTeacherAccount.url(row.original.id),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <UserPlus className="mr-1 h-3.5 w-3.5" />
                        Buat Akun
                    </Button>
                ),
        },
        {
            accessorKey: 'status',
            header: 'Status',
            cell: ({ row }) => (
                <Badge
                    variant={
                        row.original.status === 'aktif'
                            ? 'default'
                            : 'secondary'
                    }
                >
                    {row.original.status === 'aktif'
                        ? 'Aktif'
                        : row.original.status === 'pensiun'
                          ? 'Pensiun'
                          : row.original.status === 'mutasi'
                            ? 'Mutasi'
                            : 'Nonaktif'}
                </Badge>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
                    <Button
                        variant="ghost"
                        size="icon"
                        asChild
                        title="Detail & Riwayat Penugasan"
                    >
                        <Link href={showTeacher(row.original.id)}>
                            <Eye className="h-4 w-4" />
                        </Link>
                    </Button>
                    {row.original.user_id && (
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            onClick={() => {
                                setResetTarget(row.original);
                                setNewPassword('');
                                setResetError(undefined);
                            }}
                            title="Reset Kata Sandi"
                        >
                            <KeyRound className="h-4 w-4" />
                        </Button>
                    )}
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => openEdit(row.original)}
                        aria-label="Ubah"
                    >
                        <Pencil className="h-4 w-4" />
                    </Button>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => {
                            if (
                                window.confirm(
                                    `Arsipkan (soft delete) data ${row.original.nama}?`,
                                )
                            ) {
                                router.delete(
                                    destroyTeacher.url(row.original.id),
                                    { preserveScroll: true },
                                );
                            }
                        }}
                        aria-label="Hapus"
                    >
                        <Trash2 className="h-4 w-4 text-destructive" />
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Data Guru & Pegawai" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Data Guru &amp; Tendik
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola identitas pegawai, deteksi umur, lama pengabdian
                        di madrasah, dan riwayat penugasan.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Select
                        value={statusFilter}
                        onValueChange={(value) =>
                            router.get(
                                teachersIndex.url(),
                                { status: value },
                                { preserveState: true },
                            )
                        }
                    >
                        <SelectTrigger className="w-[140px]">
                            <SelectValue />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="semua">Semua Status</SelectItem>
                            <SelectItem value="aktif">Aktif</SelectItem>
                            <SelectItem value="pensiun">Pensiun</SelectItem>
                            <SelectItem value="mutasi">Mutasi</SelectItem>
                            <SelectItem value="nonaktif">Nonaktif</SelectItem>
                        </SelectContent>
                    </Select>
                    <ExcelImporter type="teachers" label="Guru" />
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() =>
                            router.post(
                                generateAllTeacherAccounts.url(),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Users className="mr-2 h-4 w-4" />
                        Generate Akun Massal
                    </Button>
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Tambah Pegawai
                    </Button>
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <DataTable
                columns={columns}
                data={teachers}
                searchPlaceholder="Cari nama, NIP, jabatan..."
                emptyMessage="Belum ada data guru/pegawai."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editing
                                ? 'Ubah Data Guru / Pegawai'
                                : 'Tambah Data Guru / Pegawai'}
                        </DialogTitle>
                        <DialogDescription>
                            Isi tanggal lahir (untuk deteksi umur otomatis) dan
                            tanggal mulai tugas (untuk menghitung lama
                            pengabdian di madrasah).
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleSubmit(onSubmit)}
                        className="space-y-4"
                    >
                        <div className="grid gap-2">
                            <Label htmlFor="nama">Nama Lengkap *</Label>
                            <Input id="nama" {...register('nama')} />
                            <InputError
                                message={
                                    errors.nama?.message ?? serverErrors.nama
                                }
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="nip">NIP</Label>
                                <Input id="nip" {...register('nip')} />
                                <InputError message={serverErrors.nip} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="nuptk">NUPTK</Label>
                                <Input id="nuptk" {...register('nuptk')} />
                                <InputError message={serverErrors.nuptk} />
                            </div>
                            {canViewNik ? (
                                <div className="grid gap-2">
                                    <Label htmlFor="nik">NIK (16 Digit)</Label>
                                    <Input
                                        id="nik"
                                        maxLength={16}
                                        {...register('nik')}
                                    />
                                    <InputError message={serverErrors.nik} />
                                </div>
                            ) : (
                                <div className="grid gap-2">
                                    <Label htmlFor="kategori_gtk">
                                        Kategori GTK *
                                    </Label>
                                    <Select
                                        value={watch('kategori_gtk')}
                                        onValueChange={(v) =>
                                            setValue(
                                                'kategori_gtk',
                                                v as
                                                    | 'guru'
                                                    | 'tenaga_kependidikan',
                                            )
                                        }
                                    >
                                        <SelectTrigger id="kategori_gtk">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="guru">
                                                Guru
                                            </SelectItem>
                                            <SelectItem value="tenaga_kependidikan">
                                                Tenaga Kependidikan
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="jenis_kelamin">
                                    Jenis Kelamin
                                </Label>
                                <Select
                                    value={watch('jenis_kelamin') ?? 'L'}
                                    onValueChange={(v) =>
                                        setValue(
                                            'jenis_kelamin',
                                            v as 'L' | 'P',
                                        )
                                    }
                                >
                                    <SelectTrigger id="jenis_kelamin">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="L">
                                            Laki-laki
                                        </SelectItem>
                                        <SelectItem value="P">
                                            Perempuan
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tempat_lahir">
                                    Tempat Lahir
                                </Label>
                                <Input
                                    id="tempat_lahir"
                                    placeholder="Kota / Kabupaten"
                                    {...register('tempat_lahir')}
                                />
                            </div>
                            {canViewNik && (
                                <div className="grid gap-2">
                                    <Label htmlFor="kategori_gtk_full">
                                        Kategori GTK *
                                    </Label>
                                    <Select
                                        value={watch('kategori_gtk')}
                                        onValueChange={(v) =>
                                            setValue(
                                                'kategori_gtk',
                                                v as
                                                    | 'guru'
                                                    | 'tenaga_kependidikan',
                                            )
                                        }
                                    >
                                        <SelectTrigger id="kategori_gtk_full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="guru">
                                                Guru
                                            </SelectItem>
                                            <SelectItem value="tenaga_kependidikan">
                                                Tenaga Kependidikan
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            )}
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="tanggal_lahir">
                                    Tanggal Lahir (Deteksi Umur)
                                </Label>
                                <Input
                                    id="tanggal_lahir"
                                    type="date"
                                    {...register('tanggal_lahir')}
                                />
                                <InputError
                                    message={serverErrors.tanggal_lahir}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tanggal_mulai_tugas">
                                    Mulai Tugas di Madrasah (TMT)
                                </Label>
                                <Input
                                    id="tanggal_mulai_tugas"
                                    type="date"
                                    {...register('tanggal_mulai_tugas')}
                                />
                                <InputError
                                    message={serverErrors.tanggal_mulai_tugas}
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="jabatan">Jabatan</Label>
                                <Input
                                    id="jabatan"
                                    placeholder="Guru Mapel / Staf TU"
                                    {...register('jabatan')}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="jenis_kepegawaian">
                                    Kepegawaian
                                </Label>
                                <Input
                                    id="jenis_kepegawaian"
                                    placeholder="ASN / PPPK / GTY / GTT"
                                    {...register('jenis_kepegawaian')}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="pendidikan">Pendidikan</Label>
                                <Input
                                    id="pendidikan"
                                    placeholder="S1 / S2"
                                    {...register('pendidikan')}
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="telepon">Nomor Telepon</Label>
                                <Input id="telepon" {...register('telepon')} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    {...register('email')}
                                />
                                <InputError message={serverErrors.email} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="status">Status *</Label>
                                <Select
                                    value={watch('status')}
                                    onValueChange={(v) =>
                                        setValue(
                                            'status',
                                            v as
                                                | 'aktif'
                                                | 'pensiun'
                                                | 'mutasi'
                                                | 'nonaktif',
                                        )
                                    }
                                >
                                    <SelectTrigger id="status">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="aktif">
                                            Aktif
                                        </SelectItem>
                                        <SelectItem value="pensiun">
                                            Pensiun
                                        </SelectItem>
                                        <SelectItem value="mutasi">
                                            Mutasi / Pindah Tugas
                                        </SelectItem>
                                        <SelectItem value="nonaktif">
                                            Nonaktif
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {watch('status') !== 'aktif' && (
                            <div className="grid grid-cols-1 gap-4 rounded-lg border bg-muted/30 p-3 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="tanggal_keluar">
                                        Tanggal Pensiun / Mutasi
                                    </Label>
                                    <Input
                                        id="tanggal_keluar"
                                        type="date"
                                        {...register('tanggal_keluar')}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="keterangan_keluar">
                                        Keterangan / Tujuan Mutasi
                                    </Label>
                                    <Input
                                        id="keterangan_keluar"
                                        placeholder="Contoh: Pensiun / Mutasi ke MAN..."
                                        {...register('keterangan_keluar')}
                                    />
                                </div>
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="alamat">Alamat</Label>
                            <Input id="alamat" {...register('alamat')} />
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
                                Simpan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={resetTarget !== null}
                onOpenChange={(v) => !v && setResetTarget(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Reset Kata Sandi Pegawai</DialogTitle>
                        <DialogDescription>
                            Masukkan kata sandi baru untuk{' '}
                            <strong>{resetTarget?.nama}</strong>.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="new_password">
                            Kata Sandi Baru (min. 8 karakter)
                        </Label>
                        <PasswordInput
                            id="new_password"
                            value={newPassword}
                            onChange={(e) => setNewPassword(e.target.value)}
                            placeholder="Minimal 8 karakter"
                        />
                        <InputError message={resetError} />
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setResetTarget(null)}
                        >
                            Batal
                        </Button>
                        <Button type="button" onClick={handleResetPassword}>
                            Simpan Kata Sandi
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

TeachersIndex.layout = {
    breadcrumbs: [
        {
            title: 'Data Guru & Pegawai',
            href: teachersIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
