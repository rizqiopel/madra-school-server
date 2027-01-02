import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Hash, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { generateNism, index as studentsIndex } from '@/routes/master/students';
import {
    destroy as destroyGuardian,
    store as storeGuardian,
} from '@/routes/master/students/guardians';
import type { BreadcrumbItem } from '@/types';

type StudentDetail = {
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
    status: string;
    tanggal_keluar: string | null;
    keterangan_keluar: string | null;
    username: string | null;
};

type GuardianItem = {
    id: number;
    full_name: string;
    nik: string | null;
    phone: string | null;
    occupation: string | null;
    address: string | null;
    relationship: string;
    is_primary: boolean;
};

type EnrollmentItem = {
    id: number;
    period: string;
    class_name: string;
    tingkat: string;
    jurusan: string | null;
    wali_kelas: string | null;
    is_active_period: boolean;
};

type Props = {
    student: StudentDetail;
    activeEnrollment: EnrollmentItem | null;
    guardians: GuardianItem[];
    enrollments: EnrollmentItem[];
    hasValidNsm: boolean;
    canViewNik: boolean;
    status?: string;
    error?: string;
};

export default function StudentShowPage({
    student,
    activeEnrollment,
    guardians,
    enrollments,
    hasValidNsm,
    canViewNik,
    status,
    error,
}: Props) {
    const [fullName, setFullName] = useState('');
    const [relationship, setRelationship] = useState('Ayah');
    const [phone, setPhone] = useState('');
    const [occupation, setOccupation] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const handleAddGuardian = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!fullName.trim()) return;
        setSubmitting(true);
        router.post(
            storeGuardian.url(student.id),
            {
                full_name: fullName,
                relationship,
                phone: phone || null,
                occupation: occupation || null,
                is_primary: guardians.length === 0,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setFullName('');
                    setPhone('');
                    setOccupation('');
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`Detail Siswa — ${student.nama}`} />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <Button
                        variant="ghost"
                        size="sm"
                        asChild
                        className="mb-1 px-0"
                    >
                        <Link href={studentsIndex()}>
                            <ArrowLeft className="mr-1 h-4 w-4" />
                            Kembali ke Data Siswa
                        </Link>
                    </Button>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {student.nama}
                    </h1>
                    <p className="font-mono text-xs text-muted-foreground">
                        NISN: {student.nisn}
                        {student.nism ? ` • NISM: ${student.nism}` : ''}
                    </p>
                    <div className="mt-1.5 flex flex-wrap items-center gap-2">
                        {activeEnrollment ? (
                            <>
                                <Badge variant="secondary">
                                    Kelas {activeEnrollment.tingkat}
                                </Badge>
                                <Badge variant="outline">
                                    Rombel {activeEnrollment.class_name}
                                    {activeEnrollment.jurusan
                                        ? ` • ${activeEnrollment.jurusan}`
                                        : ''}
                                </Badge>
                                {activeEnrollment.wali_kelas && (
                                    <span className="text-xs text-muted-foreground">
                                        Wali Kelas:{' '}
                                        <span className="font-medium text-foreground">
                                            {activeEnrollment.wali_kelas}
                                        </span>
                                    </span>
                                )}
                            </>
                        ) : (
                            <Badge
                                variant="outline"
                                className="text-muted-foreground"
                            >
                                Belum terdaftar pada kelas/rombel
                            </Badge>
                        )}
                    </div>
                </div>
                <div className="flex items-center gap-2">
                    {!student.nism && hasValidNsm && (
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                router.post(
                                    generateNism.url(student.id),
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <Hash className="mr-1.5 h-3.5 w-3.5" />
                            Terbitkan NISM (18 Digit)
                        </Button>
                    )}
                    <Badge>{student.status}</Badge>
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

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Profil Lengkap Siswa</CardTitle>
                        <CardDescription>
                            Identitas kependudukan, umur otomatis, dan info
                            masuk madrasah.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid grid-cols-2 gap-3 text-sm">
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Kelas / Tingkat
                            </p>
                            <p className="font-medium">
                                {activeEnrollment
                                    ? `Kelas ${activeEnrollment.tingkat}`
                                    : 'Belum ditempatkan'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Rombel Aktif
                            </p>
                            <p className="font-medium">
                                {activeEnrollment
                                    ? `${activeEnrollment.class_name}${activeEnrollment.jurusan ? ` (${activeEnrollment.jurusan})` : ''}`
                                    : 'Belum ditempatkan'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Wali Kelas
                            </p>
                            <p>{activeEnrollment?.wali_kelas ?? '—'}</p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Jenis Kelamin
                            </p>
                            <p>
                                {student.jenis_kelamin === 'L'
                                    ? 'Laki-laki'
                                    : 'Perempuan'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                NISM (18 Digit)
                            </p>
                            <p className="font-mono font-medium">
                                {student.nism ?? 'Belum diterbitkan'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">NIK</p>
                            <p className="font-mono">
                                {canViewNik ? (student.nik ?? '—') : 'Terbatas'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Tempat, Tanggal Lahir
                            </p>
                            <p>
                                {student.tempat_lahir ?? '—'},{' '}
                                {student.tanggal_lahir ?? '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Umur (Otomatis)
                            </p>
                            <p className="font-medium">
                                {student.umur_label ?? '—'}
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Tanggal Masuk
                            </p>
                            <p>
                                {student.tanggal_masuk ?? '—'} (
                                {student.status_masuk ?? 'Baru'})
                            </p>
                        </div>
                        <div>
                            <p className="text-xs text-muted-foreground">
                                Telepon / WA
                            </p>
                            <p>{student.telepon ?? '—'}</p>
                        </div>
                        <div className="col-span-2">
                            <p className="text-xs text-muted-foreground">
                                Alamat
                            </p>
                            <p>{student.alamat ?? '—'}</p>
                        </div>
                        {student.status !== 'aktif' && (
                            <>
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Tanggal Lulus / Mutasi
                                    </p>
                                    <p>{student.tanggal_keluar ?? '—'}</p>
                                </div>
                                <div>
                                    <p className="text-xs text-muted-foreground">
                                        Keterangan Keluar
                                    </p>
                                    <p>{student.keterangan_keluar ?? '—'}</p>
                                </div>
                            </>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Riwayat Kelas</CardTitle>
                        <CardDescription>
                            Histori penempatan kelas siswa per tahun pelajaran.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {enrollments.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Belum tercatat pada kelas manapun.
                            </p>
                        ) : (
                            <div className="divide-y rounded-lg border">
                                {enrollments.map((item) => (
                                    <div
                                        key={item.id}
                                        className="flex flex-wrap items-center justify-between gap-2 px-3 py-2.5 text-sm"
                                    >
                                        <div>
                                            <div className="flex items-center gap-2 font-medium">
                                                <span>
                                                    Rombel {item.class_name}{' '}
                                                    (Kelas {item.tingkat})
                                                </span>
                                                {item.is_active_period && (
                                                    <Badge className="h-5 px-1.5 text-[10px]">
                                                        Aktif
                                                    </Badge>
                                                )}
                                            </div>
                                            {item.wali_kelas && (
                                                <p className="text-xs text-muted-foreground">
                                                    Wali Kelas:{' '}
                                                    {item.wali_kelas}
                                                </p>
                                            )}
                                        </div>
                                        <Badge variant="secondary">
                                            {item.period}
                                        </Badge>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>
            </div>

            <Card>
                <CardHeader>
                    <CardTitle>Data Orang Tua / Wali</CardTitle>
                    <CardDescription>
                        Kontak resmi keluarga untuk keperluan administrasi dan
                        wali kelas.
                    </CardDescription>
                </CardHeader>
                <CardContent className="space-y-4">
                    {guardians.length > 0 && (
                        <div className="divide-y rounded-lg border">
                            {guardians.map((g) => (
                                <div
                                    key={g.id}
                                    className="flex items-center justify-between gap-3 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <span className="font-medium">
                                                {g.full_name}
                                            </span>
                                            <Badge variant="outline">
                                                {g.relationship}
                                            </Badge>
                                            {g.is_primary && (
                                                <Badge variant="secondary">
                                                    Utama
                                                </Badge>
                                            )}
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            {g.phone ?? 'Tanpa telepon'}
                                            {g.occupation
                                                ? ` • ${g.occupation}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="ghost"
                                        size="icon"
                                        onClick={() =>
                                            router.delete(
                                                destroyGuardian.url({
                                                    student: student.id,
                                                    guardian: g.id,
                                                }),
                                                { preserveScroll: true },
                                            )
                                        }
                                    >
                                        <Trash2 className="h-4 w-4 text-destructive" />
                                    </Button>
                                </div>
                            ))}
                        </div>
                    )}

                    <form
                        onSubmit={handleAddGuardian}
                        className="grid gap-3 rounded-lg border bg-muted/30 p-4 sm:grid-cols-4"
                    >
                        <div className="grid gap-1.5">
                            <Label htmlFor="g_name">
                                Nama Orang Tua/Wali *
                            </Label>
                            <Input
                                id="g_name"
                                value={fullName}
                                onChange={(e) => setFullName(e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="g_rel">Hubungan</Label>
                            <Select
                                value={relationship}
                                onValueChange={setRelationship}
                            >
                                <SelectTrigger id="g_rel">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="Ayah">Ayah</SelectItem>
                                    <SelectItem value="Ibu">Ibu</SelectItem>
                                    <SelectItem value="Wali">Wali</SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-1.5">
                            <Label htmlFor="g_phone">No. Telepon / WA</Label>
                            <Input
                                id="g_phone"
                                value={phone}
                                onChange={(e) => setPhone(e.target.value)}
                            />
                        </div>
                        <div className="flex items-end gap-2">
                            <div className="grid flex-1 gap-1.5">
                                <Label htmlFor="g_job">Pekerjaan</Label>
                                <Input
                                    id="g_job"
                                    value={occupation}
                                    onChange={(e) =>
                                        setOccupation(e.target.value)
                                    }
                                />
                            </div>
                            <Button type="submit" disabled={submitting}>
                                <Plus className="h-4 w-4" />
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}

StudentShowPage.layout = {
    breadcrumbs: [
        {
            title: 'Data Siswa',
            href: studentsIndex(),
        },
        {
            title: 'Detail Siswa',
            href: '#',
        },
    ] satisfies BreadcrumbItem[],
};
