import { zodResolver } from '@hookform/resolvers/zod';
import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { KeyRound, Pencil, Plus, Trash2, UserPlus, Users } from 'lucide-react';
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
    destroy as destroyStudent,
    generateAccount as generateStudentAccount,
    generateAllAccounts as generateAllStudentAccounts,
    index as studentsIndex,
    resetPassword as resetStudentPassword,
    store as storeStudent,
    update as updateStudent,
} from '@/routes/master/students';
import type { BreadcrumbItem } from '@/types';

type StudentItem = {
    id: number;
    nisn: string;
    nis: string | null;
    nama: string;
    jenis_kelamin: 'L' | 'P';
    status: 'aktif' | 'lulus' | 'pindah' | 'nonaktif';
    user_id: number | null;
    username: string | null;
};

type Props = {
    students: StudentItem[];
    status?: string;
};

const studentSchema = z.object({
    nisn: z.string().min(1, 'NISN wajib diisi').max(32),
    nis: z.string().max(32).optional(),
    nama: z.string().min(1, 'Nama siswa wajib diisi').max(150),
    jenis_kelamin: z.enum(['L', 'P']),
    status: z.enum(['aktif', 'lulus', 'pindah', 'nonaktif']),
});

type StudentFormValues = z.infer<typeof studentSchema>;

export default function StudentsIndex({ students, status }: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<StudentItem | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [serverErrors, setServerErrors] = useState<Record<string, string>>({});

    const [resetTarget, setResetTarget] = useState<StudentItem | null>(null);
    const [newPassword, setNewPassword] = useState('');
    const [resetError, setResetError] = useState<string | undefined>();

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
            nis: '',
            nama: '',
            jenis_kelamin: 'L',
            status: 'aktif',
        },
    });

    const openCreate = () => {
        setEditing(null);
        setServerErrors({});
        reset({
            nisn: '',
            nis: '',
            nama: '',
            jenis_kelamin: 'L',
            status: 'aktif',
        });
        setOpen(true);
    };

    const openEdit = (item: StudentItem) => {
        setEditing(item);
        setServerErrors({});
        reset({
            nisn: item.nisn,
            nis: item.nis ?? '',
            nama: item.nama,
            jenis_kelamin: item.jenis_kelamin,
            status: item.status,
        });
        setOpen(true);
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
            header: 'NISN / NIS',
            cell: ({ row }) => (
                <div className="font-mono text-xs">
                    <p className="font-medium">{row.original.nisn}</p>
                    {row.original.nis && (
                        <p className="text-muted-foreground">
                            {row.original.nis}
                        </p>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'nama',
            header: 'Nama Siswa',
            cell: ({ row }) => (
                <span className="font-medium">{row.original.nama}</span>
            ),
        },
        {
            accessorKey: 'jenis_kelamin',
            header: 'L/P',
            cell: ({ row }) =>
                row.original.jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan',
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
                                    `Hapus data siswa ${row.original.nama}?`,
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

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Data Siswa
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola master siswa, generate akun login massal (NISN),
                        dan reset kata sandi.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <ExcelImporter type="students" label="Siswa" />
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
                        Generate Akun Massal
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

            <DataTable
                columns={columns}
                data={students}
                searchPlaceholder="Cari nama, NISN, atau NIS..."
                emptyMessage="Belum ada data siswa."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            {editing ? 'Ubah Data Siswa' : 'Tambah Data Siswa'}
                        </DialogTitle>
                        <DialogDescription>
                            NISN bersifat unik dan digunakan sebagai username
                            login siswa.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        onSubmit={handleSubmit(onSubmit)}
                        className="space-y-4"
                    >
                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                                <Label htmlFor="nis">NIS</Label>
                                <Input id="nis" {...register('nis')} />
                                <InputError
                                    message={
                                        errors.nis?.message ?? serverErrors.nis
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="nama">Nama Lengkap *</Label>
                            <Input id="nama" {...register('nama')} />
                            <InputError
                                message={
                                    errors.nama?.message ?? serverErrors.nama
                                }
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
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
                                <Label htmlFor="status">Status *</Label>
                                <Select
                                    value={watch('status')}
                                    onValueChange={(v) =>
                                        setValue(
                                            'status',
                                            v as
                                                | 'aktif'
                                                | 'lulus'
                                                | 'pindah'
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
                                        <SelectItem value="pindah">
                                            Pindah
                                        </SelectItem>
                                        <SelectItem value="nonaktif">
                                            Nonaktif
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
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
                            <strong>{resetTarget?.nama}</strong> (username:{' '}
                            <code className="font-mono">
                                {resetTarget?.username}
                            </code>
                            ).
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
