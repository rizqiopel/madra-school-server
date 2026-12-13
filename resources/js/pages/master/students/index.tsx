import { zodResolver } from '@hookform/resolvers/zod';
import { Head, Link, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import {
    Eye,
    GraduationCap,
    Hash,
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
import { Checkbox } from '@/components/ui/checkbox';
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
    destroy as destroyStudent,
    generateAccount as generateStudentAccount,
    generateAllAccounts as generateAllStudentAccounts,
    generateAllNism,
    generateNism as generateStudentNism,
    index as studentsIndex,
    resetPassword as resetStudentPassword,
    show as showStudent,
    store as storeStudent,
    update as updateStudent,
} from '@/routes/master/students';
import type { BreadcrumbItem } from '@/types';

type ClassOption = {
    id: number;
    nama: string;
    tingkat: string;
};

type StudentItem = {
    id: number;
    nisn: string;
    nism: string | null;
    nik: string | null;
    nama: string;
    jenis_kelamin: 'L' | 'P';
    tempat_lahir: string | null;
    tanggal_lahir: string | null;
    umur_tahun: number | null;
    umur_label: string | null;
    agama: string | null;
    alamat: string | null;
    telepon: string | null;
    tanggal_masuk: string | null;
    status_masuk: string | null;
    status: 'aktif' | 'lulus' | 'mutasi' | 'nonaktif';
    tanggal_keluar: string | null;
    keterangan_keluar: string | null;
    user_id: number | null;
    username: string | null;
};

type Props = {
    students: StudentItem[];
    classes: ClassOption[];
    statusFilter: string;
    hasValidNsm: boolean;
    status?: string;
    error?: string;
};

const studentSchema = z.object({
    nisn: z.string().min(1, 'NISN wajib diisi').max(32),
    nism: z.string().max(18).optional(),
    nik: z.string().max(30).optional(),
    nama: z.string().min(1, 'Nama siswa wajib diisi').max(150),
    jenis_kelamin: z.enum(['L', 'P']),
    tempat_lahir: z.string().max(100).optional(),
    tanggal_lahir: z.string().optional(),
    agama: z.string().max(30).optional(),
    alamat: z.string().max(500).optional(),
    telepon: z.string().max(32).optional(),
    tanggal_masuk: z.string().optional(),
    status_masuk: z.string().max(30).optional(),
    status: z.enum(['aktif', 'lulus', 'mutasi', 'nonaktif']),
    tanggal_keluar: z.string().optional(),
    keterangan_keluar: z.string().max(255).optional(),
    auto_generate_nism: z.boolean().optional(),
});

type StudentFormValues = z.infer<typeof studentSchema>;

export default function StudentsIndex({
    students,
    classes,
    statusFilter,
    hasValidNsm,
    status,
    error,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<StudentItem | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>(
        {},
    );

    const [resetTarget, setResetTarget] = useState<StudentItem | null>(null);
    const [newPassword, setNewPassword] = useState('');
    const [resetError, setResetError] = useState<string | undefined>();

    const [graduateOpen, setGraduateOpen] = useState(false);
    const [graduateClassId, setGraduateClassId] = useState(
        classes[0] ? String(classes[0].id) : '',
    );
    const [graduateDate, setGraduateDate] = useState(
        new Date().toISOString().slice(0, 10),
    );
    const [graduateNote, setGraduateNote] = useState('Lulus madrasah');
    const [graduating, setGraduating] = useState(false);

    const {
        register,
        handleSubmit,
        reset,
        setValue,
        watch,
        formState: { errors },
    } = useForm<StudentFormValues>({
        resolver: zodResolver(studentSchema),
        defaultValues: {
            nisn: '',
            nism: '',
            nik: '',
            nama: '',
            jenis_kelamin: 'L',
            tempat_lahir: '',
            tanggal_lahir: '',
            agama: 'Islam',
            alamat: '',
            telepon: '',
            tanggal_masuk: new Date().toISOString().slice(0, 10),
            status_masuk: 'Baru',
            status: 'aktif',
            tanggal_keluar: '',
            keterangan_keluar: '',
            auto_generate_nism: hasValidNsm,
        },
    });

    const openCreate = () => {
        setEditing(null);
        setServerErrors({});
        reset({
            nisn: '',
            nism: '',
            nik: '',
            nama: '',
            jenis_kelamin: 'L',
            tempat_lahir: '',
            tanggal_lahir: '',
            agama: 'Islam',
            alamat: '',
            telepon: '',
            tanggal_masuk: new Date().toISOString().slice(0, 10),
            status_masuk: 'Baru',
            status: 'aktif',
            tanggal_keluar: '',
            keterangan_keluar: '',
            auto_generate_nism: hasValidNsm,
        });
        setOpen(true);
    };

    const openEdit = (item: StudentItem) => {
        setEditing(item);
        setServerErrors({});
        reset({
            nisn: item.nisn,
            nism: item.nism ?? '',
            nik: item.nik ?? '',
            nama: item.nama,
            jenis_kelamin: item.jenis_kelamin,
            tempat_lahir: item.tempat_lahir ?? '',
            tanggal_lahir: item.tanggal_lahir ?? '',
            agama: item.agama ?? 'Islam',
            alamat: item.alamat ?? '',
            telepon: item.telepon ?? '',
            tanggal_masuk: item.tanggal_masuk ?? '',
            status_masuk: item.status_masuk ?? 'Baru',
            status: item.status,
            tanggal_keluar: item.tanggal_keluar ?? '',
            keterangan_keluar: item.keterangan_keluar ?? '',
            auto_generate_nism: false,
        });
        setOpen(true);
    };

    const handleBulkGraduate = () => {
        if (!graduateClassId) return;
        setGraduating(true);
        router.post(
            '/master/students/bulk-graduate',
            {
                class_id: Number(graduateClassId),
                tanggal_keluar: graduateDate,
                keterangan_keluar: graduateNote || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => setGraduateOpen(false),
                onFinish: () => setGraduating(false),
            },
        );
    };

    const onSubmit = (values: StudentFormValues) => {
        setSubmitting(true);
        setServerErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setServerErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(updateStudent.url(editing.id), values, options);
        } else {
            router.post(storeStudent.url(), values, options);
        }
    };

    const handleResetPassword = () => {
        if (!resetTarget) return;
        setResetError(undefined);
        router.post(
            resetStudentPassword.url(resetTarget.id),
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

    const columns: ColumnDef<StudentItem>[] = [
        {
            accessorKey: 'nisn',
            header: 'NISN / NISM',
            cell: ({ row }) => (
                <div className="font-mono text-xs">
                    <p className="font-medium">{row.original.nisn}</p>
                    {row.original.nism ? (
                        <p className="text-muted-foreground">
                            NISM: {row.original.nism}
                        </p>
                    ) : hasValidNsm ? (
                        <button
                            type="button"
                            onClick={() =>
                                router.post(
                                    generateStudentNism.url(row.original.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                            className="text-primary underline-offset-2 hover:underline"
                        >
                            + Generate NISM
                        </button>
                    ) : (
                        <p className="text-muted-foreground">NISM: —</p>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'nama',
            header: 'Nama Siswa',
            cell: ({ row }) => (
                <div>
                    <Link
                        href={showStudent(row.original.id)}
                        className="font-medium hover:underline"
                    >
                        {row.original.nama}
                    </Link>
                    <p className="text-xs text-muted-foreground">
                        {row.original.jenis_kelamin === 'L'
                            ? 'Laki-laki'
                            : 'Perempuan'}
                        {row.original.umur_label
                            ? ` • ${row.original.umur_label}`
                            : ''}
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
                                generateStudentAccount.url(row.original.id),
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
                    {row.original.status}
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
                        title="Detail & Orang Tua"
                    >
                        <Link href={showStudent(row.original.id)}>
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
                                    `Arsipkan (soft delete) data siswa ${row.original.nama}?`,
                                )
                            ) {
                                router.delete(
                                    destroyStudent.url(row.original.id),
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
            <Head title="Data Siswa" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Data Siswa
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola identitas siswa, NISM 18 digit, deteksi umur,
                        orang tua/wali, dan akun login.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Select
                        value={statusFilter}
                        onValueChange={(value) =>
                            router.get(
                                studentsIndex.url(),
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
                            <SelectItem value="lulus">Lulus</SelectItem>
                            <SelectItem value="mutasi">Mutasi</SelectItem>
                            <SelectItem value="nonaktif">Nonaktif</SelectItem>
                        </SelectContent>
                    </Select>
                    <ExcelImporter type="students" label="Siswa" />
                    {classes.length > 0 && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setGraduateOpen(true)}
                        >
                            <GraduationCap className="mr-2 h-4 w-4" />
                            Luluskan Rombel
                        </Button>
                    )}
                    {hasValidNsm && (
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() =>
                                router.post(
                                    generateAllNism.url(),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Hash className="mr-2 h-4 w-4" />
                            Generate NISM Massal
                        </Button>
                    )}
                    <Button
                        type="button"
                        variant="outline"
                        onClick={() =>
                            router.post(
                                generateAllStudentAccounts.url(),
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <Users className="mr-2 h-4 w-4" />
                        Generate Akun
                    </Button>
                    <Button onClick={openCreate}>
                        <Plus className="mr-2 h-4 w-4" />
                        Tambah Siswa
                    </Button>
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            {error && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    {error}
                </div>
            )}

            <DataTable
                columns={columns}
                data={students}
                searchPlaceholder="Cari nama, NISN, atau NISM..."
                emptyMessage="Belum ada data siswa."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Ubah Data Siswa' : 'Tambah Data Siswa'}
                        </DialogTitle>
                        <DialogDescription>
                            Lengkapi identitas siswa. NISM 18 digit dapat diisi
                            manual atau di-generate otomatis jika NSM 12 digit
                            telah diatur.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleSubmit(onSubmit)}
                        className="space-y-4"
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="nisn">NISN *</Label>
                                <Input id="nisn" {...register('nisn')} />
                                <InputError
                                    message={
                                        errors.nisn?.message ??
                                        serverErrors.nisn
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="nism">NISM (18 Digit)</Label>
                                <Input
                                    id="nism"
                                    maxLength={18}
                                    placeholder="Kosongkan untuk otomatis"
                                    {...register('nism')}
                                />
                                <InputError
                                    message={
                                        errors.nism?.message ??
                                        serverErrors.nism
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="nik">NIK</Label>
                                <Input id="nik" {...register('nik')} />
                                <InputError message={serverErrors.nik} />
                            </div>
                        </div>

                        {!editing && hasValidNsm && (
                            <label className="flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                                <Checkbox
                                    checked={Boolean(
                                        watch('auto_generate_nism'),
                                    )}
                                    onCheckedChange={(v) =>
                                        setValue(
                                            'auto_generate_nism',
                                            Boolean(v),
                                        )
                                    }
                                />
                                <span>
                                    Generate NISM 18 digit otomatis jika kolom
                                    NISM dikosongkan
                                </span>
                            </label>
                        )}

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
                                <Label htmlFor="jenis_kelamin">
                                    Jenis Kelamin *
                                </Label>
                                <Select
                                    value={watch('jenis_kelamin')}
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
                                            Laki-laki (L)
                                        </SelectItem>
                                        <SelectItem value="P">
                                            Perempuan (P)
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
                                    {...register('tempat_lahir')}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="tanggal_lahir">
                                    Tanggal Lahir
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
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="tanggal_masuk">
                                    Tanggal Masuk
                                </Label>
                                <Input
                                    id="tanggal_masuk"
                                    type="date"
                                    {...register('tanggal_masuk')}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="telepon">Telepon / WA</Label>
                                <Input id="telepon" {...register('telepon')} />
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
                                                | 'lulus'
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
                                        <SelectItem value="lulus">
                                            Lulus
                                        </SelectItem>
                                        <SelectItem value="mutasi">
                                            Mutasi / Pindah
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
                                        Tanggal Lulus / Mutasi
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
                                        placeholder="Contoh: Lulus 2026 / Pindah ke MTs..."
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
                        <DialogTitle>Reset Kata Sandi Siswa</DialogTitle>
                        <DialogDescription>
                            Masukkan kata sandi baru untuk{' '}
                            <strong>{resetTarget?.nama}</strong>.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="new_student_password">
                            Kata Sandi Baru (min. 8 karakter)
                        </Label>
                        <PasswordInput
                            id="new_student_password"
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

            <Dialog open={graduateOpen} onOpenChange={setGraduateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Luluskan Siswa per Rombel</DialogTitle>
                        <DialogDescription>
                            Seluruh siswa berstatus aktif pada rombel terpilih
                            akan diubah statusnya menjadi <strong>Lulus</strong>{' '}
                            dan akun loginnya dinonaktifkan.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="grad_class">Pilih Rombel *</Label>
                            <Select
                                value={graduateClassId}
                                onValueChange={setGraduateClassId}
                            >
                                <SelectTrigger id="grad_class">
                                    <SelectValue placeholder="Pilih rombel" />
                                </SelectTrigger>
                                <SelectContent>
                                    {classes.map((c) => (
                                        <SelectItem
                                            key={c.id}
                                            value={String(c.id)}
                                        >
                                            {c.nama} ({c.tingkat})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="grad_date">
                                Tanggal Kelulusan *
                            </Label>
                            <Input
                                id="grad_date"
                                type="date"
                                value={graduateDate}
                                onChange={(e) =>
                                    setGraduateDate(e.target.value)
                                }
                            />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="grad_note">Keterangan</Label>
                            <Input
                                id="grad_note"
                                value={graduateNote}
                                onChange={(e) =>
                                    setGraduateNote(e.target.value)
                                }
                                placeholder="Lulus Tahun Ajaran 2026/2027"
                            />
                        </div>
                    </div>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setGraduateOpen(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="button"
                            disabled={!graduateClassId || graduating}
                            onClick={handleBulkGraduate}
                        >
                            Luluskan Sekarang
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

StudentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Data Siswa',
            href: studentsIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
