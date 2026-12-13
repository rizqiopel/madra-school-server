import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { KeyRound, Pencil, Plus, Shield } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { DataTable } from '@/components/school/data-table';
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
    index as usersIndex,
    resetPassword as resetUserPassword,
    store as storeUser,
    update as updateUser,
} from '@/routes/system/users';
import type { BreadcrumbItem } from '@/types';

type RoleOption = {
    value: string;
    label: string;
};

type TeacherOption = {
    id: number;
    user_id: number | null;
    nama: string;
    jabatan: string | null;
    email: string | null;
};

type UserRow = {
    id: number;
    username: string;
    name: string;
    email: string | null;
    role: string;
    roles: string[];
    is_active: boolean;
    last_login_at: string | null;
    teacher_id: number | null;
    linked_profile: string | null;
};

type Props = {
    users: UserRow[];
    teachers: TeacherOption[];
    roleOptions: RoleOption[];
    status?: string;
    error?: string;
};

export default function UsersManagementPage({
    users,
    teachers,
    roleOptions,
    status,
    error,
}: Props) {
    const [open, setOpen] = useState(false);
    const [editing, setEditing] = useState<UserRow | null>(null);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [name, setName] = useState('');
    const [username, setUsername] = useState('');
    const [email, setEmail] = useState('');
    const [password, setPassword] = useState('');
    const [teacherId, setTeacherId] = useState('');
    const [selectedRoles, setSelectedRoles] = useState<string[]>(['operator']);
    const [isActive, setIsActive] = useState(true);

    const [resetTarget, setResetTarget] = useState<UserRow | null>(null);
    const [newPassword, setNewPassword] = useState('');
    const [resetError, setResetError] = useState<string | undefined>();

    const roleLabelMap = Object.fromEntries(
        roleOptions.map((r) => [r.value, r.label]),
    );

    const openCreate = () => {
        setEditing(null);
        setErrors({});
        setName('');
        setUsername('');
        setEmail('');
        setPassword('');
        setTeacherId('');
        setSelectedRoles(['staff']);
        setIsActive(true);
        setOpen(true);
    };

    const openEdit = (item: UserRow) => {
        setEditing(item);
        setErrors({});
        setName(item.name);
        setUsername(item.username);
        setEmail(item.email ?? '');
        setPassword('');
        setTeacherId(item.teacher_id ? String(item.teacher_id) : '');
        setSelectedRoles(item.roles.length > 0 ? item.roles : [item.role]);
        setIsActive(item.is_active);
        setOpen(true);
    };

    const selectableTeachers = teachers.filter(
        (t) =>
            t.user_id === null ||
            (editing !== null && t.user_id === editing.id),
    );

    const toggleRole = (roleValue: string) => {
        setSelectedRoles((prev) =>
            prev.includes(roleValue)
                ? prev.filter((r) => r !== roleValue)
                : [...prev, roleValue],
        );
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});

        const options = {
            preserveScroll: true,
            onSuccess: () => setOpen(false),
            onError: (errs: Record<string, string>) => setErrors(errs),
            onFinish: () => setSubmitting(false),
        };

        if (editing) {
            router.put(
                updateUser.url(editing.id),
                {
                    name,
                    username,
                    email: email || null,
                    roles: selectedRoles,
                    is_active: isActive,
                    teacher_id: teacherId ? Number(teacherId) : null,
                },
                options,
            );
        } else {
            router.post(
                storeUser.url(),
                {
                    name,
                    username,
                    email: email || null,
                    password,
                    roles: selectedRoles,
                    is_active: isActive,
                    teacher_id: teacherId ? Number(teacherId) : null,
                },
                options,
            );
        }
    };

    const handleResetPassword = () => {
        if (!resetTarget) return;
        setResetError(undefined);
        router.post(
            resetUserPassword.url(resetTarget.id),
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

    const columns: ColumnDef<UserRow>[] = [
        {
            accessorKey: 'name',
            header: 'Nama',
            cell: ({ row }) => (
                <div>
                    <p className="font-medium">{row.original.name}</p>
                    <p className="font-mono text-xs text-muted-foreground">
                        @{row.original.username}
                    </p>
                    {row.original.linked_profile && (
                        <p className="text-xs text-primary">
                            {row.original.linked_profile}
                        </p>
                    )}
                </div>
            ),
        },
        {
            id: 'roles',
            header: 'Peran (Multi-Role)',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex flex-wrap gap-1">
                    {row.original.roles.map((r) => (
                        <Badge key={r} variant="secondary">
                            {roleLabelMap[r] ?? r}
                        </Badge>
                    ))}
                </div>
            ),
        },
        {
            accessorKey: 'is_active',
            header: 'Status',
            cell: ({ row }) => (
                <Badge
                    variant={row.original.is_active ? 'default' : 'destructive'}
                >
                    {row.original.is_active ? 'Aktif' : 'Nonaktif'}
                </Badge>
            ),
        },
        {
            accessorKey: 'last_login_at',
            header: 'Login Terakhir',
            cell: ({ row }) => (
                <span className="font-mono text-xs text-muted-foreground">
                    {row.original.last_login_at ?? '—'}
                </span>
            ),
        },
        {
            id: 'actions',
            header: 'Aksi',
            enableSorting: false,
            cell: ({ row }) => (
                <div className="flex items-center gap-1">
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
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon"
                        onClick={() => openEdit(row.original)}
                        aria-label="Ubah"
                    >
                        <Pencil className="h-4 w-4" />
                    </Button>
                </div>
            ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Manajemen Pengguna & Peran" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Manajemen Pengguna &amp; Peran
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola akun login madrasah dan penetapan multi-role
                        untuk rangkap jabatan staf.
                    </p>
                </div>
                <Button onClick={openCreate}>
                    <Plus className="mr-2 h-4 w-4" />
                    Tambah Pengguna
                </Button>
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
                data={users}
                searchPlaceholder="Cari nama atau username..."
                emptyMessage="Belum ada pengguna."
            />

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <Shield className="h-4 w-4 text-primary" />
                            {editing ? 'Ubah Pengguna' : 'Tambah Pengguna Baru'}
                        </DialogTitle>
                        <DialogDescription>
                            Satu pengguna dapat memiliki lebih dari satu peran
                            (mis. Guru + Bendahara atau Operator).
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSubmit} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="teacher_id">
                                Tautkan ke Data Guru / Tendik (Opsional)
                            </Label>
                            <Select
                                value={teacherId || 'none'}
                                onValueChange={(v) => {
                                    if (v === 'none') {
                                        setTeacherId('');
                                    } else {
                                        setTeacherId(v);
                                        const picked = selectableTeachers.find(
                                            (t) => String(t.id) === v,
                                        );
                                        if (picked) {
                                            if (!name) setName(picked.nama);
                                            if (!email && picked.email)
                                                setEmail(picked.email);
                                        }
                                    }
                                }}
                            >
                                <SelectTrigger id="teacher_id">
                                    <SelectValue placeholder="Tidak tertaut" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">
                                        — Tidak tertaut ke pegawai —
                                    </SelectItem>
                                    {selectableTeachers.map((t) => (
                                        <SelectItem
                                            key={t.id}
                                            value={String(t.id)}
                                        >
                                            {t.nama}
                                            {t.jabatan ? ` (${t.jabatan})` : ''}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="name">Nama Lengkap *</Label>
                            <Input
                                id="name"
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                                required
                            />
                            <InputError message={errors.name} />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="username">Username *</Label>
                                <Input
                                    id="username"
                                    value={username}
                                    onChange={(e) =>
                                        setUsername(e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.username} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email (Opsional)</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={email}
                                    onChange={(e) => setEmail(e.target.value)}
                                />
                                <InputError message={errors.email} />
                            </div>
                        </div>

                        {!editing && (
                            <div className="grid gap-2">
                                <Label htmlFor="password">
                                    Kata Sandi Awal (min. 8 karakter) *
                                </Label>
                                <PasswordInput
                                    id="password"
                                    value={password}
                                    onChange={(e) =>
                                        setPassword(e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.password} />
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label>Peran / Jabatan Akses *</Label>
                            <div className="grid grid-cols-1 gap-2 rounded-lg border p-3 sm:grid-cols-2">
                                {roleOptions.map((opt) => (
                                    <label
                                        key={opt.value}
                                        className="flex cursor-pointer items-center gap-2 text-sm"
                                    >
                                        <Checkbox
                                            checked={selectedRoles.includes(
                                                opt.value,
                                            )}
                                            onCheckedChange={() =>
                                                toggleRole(opt.value)
                                            }
                                        />
                                        <span>{opt.label}</span>
                                    </label>
                                ))}
                            </div>
                            <InputError message={errors.roles} />
                        </div>

                        <label className="flex cursor-pointer items-center gap-2 text-sm">
                            <Checkbox
                                checked={isActive}
                                onCheckedChange={(v) => setIsActive(Boolean(v))}
                            />
                            <span>Akun aktif (diizinkan login)</span>
                        </label>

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
                        <DialogTitle>Reset Kata Sandi Pengguna</DialogTitle>
                        <DialogDescription>
                            Atur kata sandi baru untuk{' '}
                            <strong>{resetTarget?.name}</strong>.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="grid gap-2">
                        <Label htmlFor="reset_user_pw">Kata Sandi Baru</Label>
                        <PasswordInput
                            id="reset_user_pw"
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

UsersManagementPage.layout = {
    breadcrumbs: [
        {
            title: 'Manajemen Pengguna',
            href: usersIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
