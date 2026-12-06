import { Head, useForm } from '@inertiajs/react';
import { Building2, CheckCircle2, ShieldCheck } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import PasswordInput from '@/components/password-input';
import { Button } from '@/components/ui/button';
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
import { store } from '@/routes/setup';

type TimezoneOption = {
    value: string;
    label: string;
};

type Props = {
    jenjangOptions: string[];
    akreditasiOptions: string[];
    timezoneOptions: TimezoneOption[];
};

export default function SetupWizard({
    jenjangOptions,
    akreditasiOptions,
    timezoneOptions,
}: Props) {
    const [step, setStep] = useState<1 | 2>(1);
    const [logoPreview, setLogoPreview] = useState<string | null>(null);

    const { data, setData, post, processing, errors } = useForm<{
        nama_sekolah: string;
        nsm: string;
        npsn: string;
        jenjang: string;
        akreditasi: string;
        status_madrasah: string;
        alamat: string;
        telepon: string;
        timezone: string;
        logo: File | null;
        admin_name: string;
        admin_username: string;
        admin_email: string;
        admin_password: string;
        admin_password_confirmation: string;
    }>({
        nama_sekolah: '',
        nsm: '',
        npsn: '',
        jenjang: 'MTs',
        akreditasi: 'A',
        status_madrasah: 'Swasta',
        alamat: '',
        telepon: '',
        timezone: 'Asia/Jakarta',
        logo: null,
        admin_name: '',
        admin_username: 'admin',
        admin_email: '',
        admin_password: '',
        admin_password_confirmation: '',
    });

    const handleNext = () => {
        setStep(2);
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        post(store.url(), {
            forceFormData: true,
            onError: (formErrors) => {
                if (
                    formErrors.nama_sekolah ||
                    formErrors.npsn ||
                    formErrors.jenjang ||
                    formErrors.timezone ||
                    formErrors.logo
                ) {
                    setStep(1);
                }
            },
        });
    };

    return (
        <div className="flex min-h-screen flex-col items-center justify-center bg-muted/40 p-4 sm:p-6">
            <Head title="Setup Awal Server Sekolah" />

            <div className="w-full max-w-xl rounded-xl border bg-background p-6 shadow-sm sm:p-8">
                <div className="mb-6 space-y-2 text-center">
                    <div className="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary">
                        {step === 1 ? (
                            <Building2 className="h-6 w-6" />
                        ) : (
                            <ShieldCheck className="h-6 w-6" />
                        )}
                    </div>
                    <h1 className="text-xl font-semibold tracking-tight">
                        Setup Awal MADRA — Madrasah Management System
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {step === 1
                            ? 'Langkah 1 dari 2: Lengkapi identitas madrasah (NSM/NPSN) dan zona waktu.'
                            : 'Langkah 2 dari 2: Buat akun Super Admin pertama untuk mengelola MADRA.'}
                    </p>
                </div>

                <div className="mb-6 flex items-center justify-center gap-3 text-xs font-medium">
                    <button
                        type="button"
                        onClick={() => setStep(1)}
                        className={`flex items-center gap-1.5 rounded-full px-3 py-1 transition-colors ${
                            step === 1
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-muted text-muted-foreground'
                        }`}
                    >
                        <CheckCircle2 className="h-3.5 w-3.5" />
                        1. Profil Sekolah
                    </button>
                    <span className="text-muted-foreground">→</span>
                    <button
                        type="button"
                        onClick={() => setStep(2)}
                        className={`flex items-center gap-1.5 rounded-full px-3 py-1 transition-colors ${
                            step === 2
                                ? 'bg-primary text-primary-foreground'
                                : 'bg-muted text-muted-foreground'
                        }`}
                    >
                        <ShieldCheck className="h-3.5 w-3.5" />
                        2. Akun Admin
                    </button>
                </div>

                <form onSubmit={handleSubmit} className="space-y-5">
                    {step === 1 ? (
                        <div className="grid gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="nama_sekolah">
                                    Nama Sekolah *
                                </Label>
                                <Input
                                    id="nama_sekolah"
                                    value={data.nama_sekolah}
                                    onChange={(e) =>
                                        setData('nama_sekolah', e.target.value)
                                    }
                                    placeholder="Contoh: SMAN 1 Nusantara"
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.nama_sekolah} />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="nsm">
                                        NSM (12 Digit — Opsional)
                                    </Label>
                                    <Input
                                        id="nsm"
                                        maxLength={12}
                                        value={data.nsm}
                                        onChange={(e) =>
                                            setData('nsm', e.target.value)
                                        }
                                        placeholder="121235040001"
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
                                        placeholder="Contoh: 20581234"
                                        required
                                    />
                                    <InputError message={errors.npsn} />
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="jenjang">Jenjang *</Label>
                                    <Select
                                        value={data.jenjang}
                                        onValueChange={(value) =>
                                            setData('jenjang', value)
                                        }
                                    >
                                        <SelectTrigger id="jenjang">
                                            <SelectValue placeholder="Pilih jenjang" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {jenjangOptions.map((item) => (
                                                <SelectItem
                                                    key={item}
                                                    value={item}
                                                >
                                                    {item}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.jenjang} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="status_madrasah">
                                        Status Lembaga
                                    </Label>
                                    <Select
                                        value={data.status_madrasah}
                                        onValueChange={(value) =>
                                            setData('status_madrasah', value)
                                        }
                                    >
                                        <SelectTrigger id="status_madrasah">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="Swasta">
                                                Swasta
                                            </SelectItem>
                                            <SelectItem value="Negeri">
                                                Negeri
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="akreditasi">
                                        Akreditasi
                                    </Label>
                                    <Select
                                        value={data.akreditasi}
                                        onValueChange={(value) =>
                                            setData('akreditasi', value)
                                        }
                                    >
                                        <SelectTrigger id="akreditasi">
                                            <SelectValue placeholder="Pilih akreditasi" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {akreditasiOptions.map((item) => (
                                                <SelectItem
                                                    key={item}
                                                    value={item}
                                                >
                                                    {item}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <InputError message={errors.akreditasi} />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="timezone">
                                        Zona Waktu Sekolah *
                                    </Label>
                                    <Select
                                        value={data.timezone}
                                        onValueChange={(value) =>
                                            setData('timezone', value)
                                        }
                                    >
                                        <SelectTrigger id="timezone">
                                            <SelectValue placeholder="Pilih zona waktu" />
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
                                    <InputError message={errors.timezone} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="telepon">Nomor Telepon</Label>
                                <Input
                                    id="telepon"
                                    value={data.telepon}
                                    onChange={(e) =>
                                        setData('telepon', e.target.value)
                                    }
                                    placeholder="Contoh: (021) 5551234"
                                />
                                <InputError message={errors.telepon} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="alamat">Alamat Madrasah</Label>
                                <Input
                                    id="alamat"
                                    value={data.alamat}
                                    onChange={(e) =>
                                        setData('alamat', e.target.value)
                                    }
                                    placeholder="Jl. Pendidikan No. 1"
                                />
                                <InputError message={errors.alamat} />
                            </div>

                            <div className="grid gap-2 rounded-lg border bg-muted/30 p-3">
                                <Label htmlFor="logo">
                                    Logo Madrasah (Opsional — menggantikan
                                    branding aplikasi)
                                </Label>
                                <div className="flex items-center gap-3">
                                    {logoPreview && (
                                        <img
                                            src={logoPreview}
                                            alt="Pratinjau logo"
                                            className="h-12 w-12 rounded-md border bg-background object-contain p-1"
                                        />
                                    )}
                                    <Input
                                        id="logo"
                                        type="file"
                                        accept="image/png,image/jpeg,image/webp"
                                        onChange={(e) => {
                                            const file =
                                                e.target.files?.[0] ?? null;
                                            setData('logo', file);
                                            setLogoPreview(
                                                file
                                                    ? URL.createObjectURL(file)
                                                    : null,
                                            );
                                        }}
                                    />
                                </div>
                                <InputError message={errors.logo} />
                            </div>

                            <Button
                                type="button"
                                className="mt-2 w-full"
                                onClick={handleNext}
                                disabled={
                                    !data.nama_sekolah.trim() ||
                                    !data.npsn.trim()
                                }
                            >
                                Lanjut ke Akun Super Admin
                            </Button>
                        </div>
                    ) : (
                        <div className="grid gap-4">
                            <div className="grid gap-2">
                                <Label htmlFor="admin_name">
                                    Nama Lengkap Admin *
                                </Label>
                                <Input
                                    id="admin_name"
                                    value={data.admin_name}
                                    onChange={(e) =>
                                        setData('admin_name', e.target.value)
                                    }
                                    placeholder="Contoh: Operator Sekolah"
                                    required
                                    autoFocus
                                />
                                <InputError message={errors.admin_name} />
                            </div>

                            <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="admin_username">
                                        Username Login *
                                    </Label>
                                    <Input
                                        id="admin_username"
                                        value={data.admin_username}
                                        onChange={(e) =>
                                            setData(
                                                'admin_username',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="admin"
                                        required
                                    />
                                    <InputError
                                        message={errors.admin_username}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="admin_email">
                                        Email (Opsional)
                                    </Label>
                                    <Input
                                        id="admin_email"
                                        type="email"
                                        value={data.admin_email}
                                        onChange={(e) =>
                                            setData(
                                                'admin_email',
                                                e.target.value,
                                            )
                                        }
                                        placeholder="admin@sekolah.sch.id"
                                    />
                                    <InputError message={errors.admin_email} />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="admin_password">
                                    Kata Sandi *
                                </Label>
                                <PasswordInput
                                    id="admin_password"
                                    value={data.admin_password}
                                    onChange={(e) =>
                                        setData(
                                            'admin_password',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Minimal 8 karakter"
                                    required
                                />
                                <InputError message={errors.admin_password} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="admin_password_confirmation">
                                    Konfirmasi Kata Sandi *
                                </Label>
                                <PasswordInput
                                    id="admin_password_confirmation"
                                    value={data.admin_password_confirmation}
                                    onChange={(e) =>
                                        setData(
                                            'admin_password_confirmation',
                                            e.target.value,
                                        )
                                    }
                                    placeholder="Ulangi kata sandi"
                                    required
                                />
                            </div>

                            <div className="mt-2 flex items-center gap-3">
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="w-1/3"
                                    onClick={() => setStep(1)}
                                    disabled={processing}
                                >
                                    Kembali
                                </Button>
                                <Button
                                    type="submit"
                                    className="w-2/3"
                                    disabled={processing}
                                >
                                    {processing && <Spinner />}
                                    Simpan & Mulai Server
                                </Button>
                            </div>
                        </div>
                    )}
                </form>
            </div>
        </div>
    );
}
