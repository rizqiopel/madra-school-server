import { Head, router, useForm } from '@inertiajs/react';
import { Building2, Upload } from 'lucide-react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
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
import { Spinner } from '@/components/ui/spinner';
import {
    edit as institutionEdit,
    update as institutionUpdate,
} from '@/routes/master/institution';
import type { BreadcrumbItem } from '@/types';

type TimezoneOption = {
    value: string;
    label: string;
};

type TeacherOption = {
    id: number;
    nama: string;
    jabatan: string | null;
};

type InstitutionData = {
    nama_sekolah: string;
    nsm: string;
    npsn: string;
    jenjang: string;
    akreditasi: string;
    status_madrasah: string;
    nama_kepala_madrasah: string;
    headmaster_teacher_id: number | null;
    alamat: string;
    desa: string;
    kecamatan: string;
    kabupaten: string;
    provinsi: string;
    kode_pos: string;
    telepon: string;
    email: string;
    timezone: string;
    logo_url: string | null;
};

type Props = {
    institution: InstitutionData;
    jenjangOptions: string[];
    teacherOptions: TeacherOption[];
    akreditasiOptions: string[];
    statusOptions: string[];
    timezoneOptions: TimezoneOption[];
    status?: string;
};

export default function InstitutionEditPage({
    institution,
    jenjangOptions,
    teacherOptions,
    akreditasiOptions,
    statusOptions,
    timezoneOptions,
    status,
}: Props) {
    const { data, setData, processing, errors } = useForm<{
        nama_sekolah: string;
        nsm: string;
        npsn: string;
        jenjang: string;
        akreditasi: string;
        status_madrasah: string;
        nama_kepala_madrasah: string;
        headmaster_teacher_id: string;
        alamat: string;
        desa: string;
        kecamatan: string;
        kabupaten: string;
        provinsi: string;
        kode_pos: string;
        telepon: string;
        email: string;
        timezone: string;
        logo: File | null;
    }>({
        nama_sekolah: institution.nama_sekolah,
        nsm: institution.nsm,
        npsn: institution.npsn,
        jenjang: institution.jenjang,
        akreditasi: institution.akreditasi,
        status_madrasah: institution.status_madrasah,
        nama_kepala_madrasah: institution.nama_kepala_madrasah,
        headmaster_teacher_id: institution.headmaster_teacher_id
            ? String(institution.headmaster_teacher_id)
            : '',
        alamat: institution.alamat,
        desa: institution.desa,
        kecamatan: institution.kecamatan,
        kabupaten: institution.kabupaten,
        provinsi: institution.provinsi,
        kode_pos: institution.kode_pos,
        telepon: institution.telepon,
        email: institution.email,
        timezone: institution.timezone,
        logo: null,
    });

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.post(institutionUpdate.url(), data, {
            forceFormData: true,
            preserveScroll: true,
        });
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Identitas Madrasah" />

            <div>
                <h1 className="text-2xl font-semibold tracking-tight">
                    Identitas Madrasah
                </h1>
                <p className="text-sm text-muted-foreground">
                    Kelola profil lembaga, NSM (12 digit untuk generator NISM),
                    kepala madrasah, alamat lengkap, dan logo resmi.
                </p>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <form onSubmit={handleSubmit} className="grid gap-6 lg:grid-cols-3">
                <Card className="lg:col-span-2">
                    <CardHeader>
                        <div className="flex items-center gap-2">
                            <Building2 className="h-5 w-5 text-primary" />
                            <CardTitle>Data Kelembagaan</CardTitle>
                        </div>
                        <CardDescription>
                            Informasi ini tampil pada dashboard, kop surat, dan
                            laporan resmi madrasah.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="grid gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="nama_sekolah">
                                Nama Madrasah / Sekolah *
                            </Label>
                            <Input
                                id="nama_sekolah"
                                value={data.nama_sekolah}
                                onChange={(e) =>
                                    setData('nama_sekolah', e.target.value)
                                }
                                required
                            />
                            <InputError message={errors.nama_sekolah} />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="nsm">
                                    NSM (12 Digit — Kemenag)
                                </Label>
                                <Input
                                    id="nsm"
                                    value={data.nsm}
                                    maxLength={12}
                                    placeholder="121235040001"
                                    onChange={(e) =>
                                        setData('nsm', e.target.value)
                                    }
                                />
                                <InputError message={errors.nsm} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="npsn">NPSN *</Label>
                                <Input
                                    id="npsn"
                                    value={data.npsn}
                                    onChange={(e) =>
                                        setData('npsn', e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.npsn} />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="jenjang">Jenjang *</Label>
                                <Select
                                    value={data.jenjang}
                                    onValueChange={(v) => setData('jenjang', v)}
                                >
                                    <SelectTrigger id="jenjang">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {jenjangOptions.map((item) => (
                                            <SelectItem key={item} value={item}>
                                                {item}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="status_madrasah">
                                    Status *
                                </Label>
                                <Select
                                    value={data.status_madrasah}
                                    onValueChange={(v) =>
                                        setData('status_madrasah', v)
                                    }
                                >
                                    <SelectTrigger id="status_madrasah">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {statusOptions.map((item) => (
                                            <SelectItem key={item} value={item}>
                                                {item}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="akreditasi">Akreditasi</Label>
                                <Select
                                    value={data.akreditasi}
                                    onValueChange={(v) =>
                                        setData('akreditasi', v)
                                    }
                                >
                                    <SelectTrigger id="akreditasi">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {akreditasiOptions.map((item) => (
                                            <SelectItem key={item} value={item}>
                                                {item}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="headmaster_teacher_id">
                                    Kepala Madrasah (dari Data Guru)
                                </Label>
                                <Select
                                    value={
                                        data.headmaster_teacher_id || 'manual'
                                    }
                                    onValueChange={(v) => {
                                        if (v === 'manual') {
                                            setData(
                                                'headmaster_teacher_id',
                                                '',
                                            );
                                        } else {
                                            const picked = teacherOptions.find(
                                                (t) => String(t.id) === v,
                                            );
                                            setData((prev) => ({
                                                ...prev,
                                                headmaster_teacher_id: v,
                                                nama_kepala_madrasah:
                                                    picked?.nama ??
                                                    prev.nama_kepala_madrasah,
                                            }));
                                        }
                                    }}
                                >
                                    <SelectTrigger id="headmaster_teacher_id">
                                        <SelectValue placeholder="Pilih dari data guru atau ketik manual" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="manual">
                                            — Input Manual —
                                        </SelectItem>
                                        {teacherOptions.map((t) => (
                                            <SelectItem
                                                key={t.id}
                                                value={String(t.id)}
                                            >
                                                {t.nama}
                                                {t.jabatan
                                                    ? ` (${t.jabatan})`
                                                    : ''}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="nama_kepala_madrasah">
                                    Nama Kepala Madrasah (Tercetak)
                                </Label>
                                <Input
                                    id="nama_kepala_madrasah"
                                    value={data.nama_kepala_madrasah}
                                    readOnly={data.headmaster_teacher_id !== ''}
                                    onChange={(e) =>
                                        setData(
                                            'nama_kepala_madrasah',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="timezone">Zona Waktu *</Label>
                            <Select
                                value={data.timezone}
                                onValueChange={(v) => setData('timezone', v)}
                            >
                                <SelectTrigger id="timezone">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {timezoneOptions.map((tz) => (
                                        <SelectItem
                                            key={tz.value}
                                            value={tz.value}
                                        >
                                            {tz.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="alamat">Alamat Jalan</Label>
                            <Input
                                id="alamat"
                                value={data.alamat}
                                onChange={(e) =>
                                    setData('alamat', e.target.value)
                                }
                            />
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="desa">Desa / Kelurahan</Label>
                                <Input
                                    id="desa"
                                    value={data.desa}
                                    onChange={(e) =>
                                        setData('desa', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="kecamatan">Kecamatan</Label>
                                <Input
                                    id="kecamatan"
                                    value={data.kecamatan}
                                    onChange={(e) =>
                                        setData('kecamatan', e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                            <div className="grid gap-2">
                                <Label htmlFor="kabupaten">
                                    Kabupaten / Kota
                                </Label>
                                <Input
                                    id="kabupaten"
                                    value={data.kabupaten}
                                    onChange={(e) =>
                                        setData('kabupaten', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="provinsi">Provinsi</Label>
                                <Input
                                    id="provinsi"
                                    value={data.provinsi}
                                    onChange={(e) =>
                                        setData('provinsi', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="kode_pos">Kode Pos</Label>
                                <Input
                                    id="kode_pos"
                                    value={data.kode_pos}
                                    onChange={(e) =>
                                        setData('kode_pos', e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="telepon">Nomor Telepon</Label>
                                <Input
                                    id="telepon"
                                    value={data.telepon}
                                    onChange={(e) =>
                                        setData('telepon', e.target.value)
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="email">Email Madrasah</Label>
                                <Input
                                    id="email"
                                    type="email"
                                    value={data.email}
                                    onChange={(e) =>
                                        setData('email', e.target.value)
                                    }
                                />
                                <InputError message={errors.email} />
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <Card className="h-fit">
                    <CardHeader>
                        <CardTitle>Logo Madrasah</CardTitle>
                        <CardDescription>
                            Format PNG/JPG/WebP maksimal 2 MB.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <div className="flex h-40 items-center justify-center rounded-lg border bg-muted/30 p-4">
                            {institution.logo_url ? (
                                <img
                                    src={institution.logo_url}
                                    alt="Logo Madrasah"
                                    className="max-h-32 object-contain"
                                />
                            ) : (
                                <span className="text-xs text-muted-foreground">
                                    Belum ada logo
                                </span>
                            )}
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="logo">Unggah Logo Baru</Label>
                            <input
                                id="logo"
                                type="file"
                                accept="image/png,image/jpeg,image/webp"
                                onChange={(e) =>
                                    setData('logo', e.target.files?.[0] ?? null)
                                }
                                className="block w-full text-xs file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-xs file:font-medium hover:file:bg-accent"
                            />
                            <InputError message={errors.logo} />
                        </div>

                        <Button
                            type="submit"
                            className="w-full"
                            disabled={processing}
                        >
                            {processing ? (
                                <Spinner />
                            ) : (
                                <Upload className="mr-2 h-4 w-4" />
                            )}
                            Simpan Perubahan
                        </Button>
                    </CardContent>
                </Card>
            </form>
        </div>
    );
}

InstitutionEditPage.layout = {
    breadcrumbs: [
        {
            title: 'Identitas Madrasah',
            href: institutionEdit(),
        },
    ] satisfies BreadcrumbItem[],
};
