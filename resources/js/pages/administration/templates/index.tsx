import { Head, router } from '@inertiajs/react';
import {
    FileText,
    Hash,
    Image as ImageIcon,
    Pencil,
    Plus,
    RefreshCw,
    Sparkles,
    Trash2,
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

type Classification = {
    id: number;
    code: string;
    name: string;
    description: string | null;
    is_active: boolean;
};

type TemplateRow = {
    id: number;
    code: string;
    name: string;
    category: string;
    classification_id: number | null;
    classification_code: string | null;
    subject_template: string;
    body_template: string;
    variables_json: string[];
    is_service_available: boolean;
    target_role: 'all' | 'siswa' | 'staff';
    is_active: boolean;
};

type LetterheadConfig = {
    mode: 'text' | 'image';
    preset: 'negeri' | 'swasta';
    line1: string;
    line2: string;
    institution_name: string;
    line3: string;
    show_identity_line: boolean;
    identity_line: string;
    address_line: string;
    logo_layout: 'left' | 'both' | 'none';
    left_logo_data_uri: string | null;
    right_logo_data_uri: string | null;
    banner_image_data_uri: string | null;
};

type PlaceholderGroup = {
    group: string;
    items: { token: string; label: string }[];
};

type NumberingPreset = {
    key: string;
    label: string;
    description: string;
    format: string;
    example: string;
};

type NatureOption = {
    code: string;
    label: string;
};

const ROMAN_MONTHS = [
    'I',
    'II',
    'III',
    'IV',
    'V',
    'VI',
    'VII',
    'VIII',
    'IX',
    'X',
    'XI',
    'XII',
];

const NUMBERING_TOKENS = [
    { token: '{seq}', label: 'Nomor Urut' },
    { token: '{kode_jabatan}', label: 'Kode Jabatan (PMA 12/2026)' },
    { token: '{kode_naskah}', label: 'Kode Naskah (BA/ST/SD)' },
    { token: '{sifat}', label: 'Kode Sifat' },
    { token: '{instansi}', label: 'Kode Madrasah' },
    { token: '{klasifikasi}', label: 'Klasifikasi' },
    { token: '{bulan}', label: 'Bulan (01-12)' },
    { token: '{bulan_romawi}', label: 'Bulan Romawi' },
    { token: '{tahun}', label: 'Tahun' },
    { token: '{tahun_ajaran}', label: 'Tahun Pelajaran' },
];

type Props = {
    classifications: Classification[];
    templates: TemplateRow[];
    numberingSettings: {
        format: string;
        institution_code: string;
        position_code?: string;
        document_type_code?: string;
        standard?: 'pma_2026' | 'klasik';
        paper_size?: 'A4' | 'F4';
        sequence_padding: number;
        sequence_start: number;
        reset_mode: 'yearly' | 'never';
        default_nature: string;
        academic_year: string;
        preview: string;
    };
    numberingPresets: NumberingPreset[];
    natureOptions: NatureOption[];
    letterhead: LetterheadConfig;
    letterheadPresets: {
        negeri: Partial<LetterheadConfig>;
        swasta: Partial<LetterheadConfig>;
    };
    schoolStatus: string;
    placeholders: PlaceholderGroup[];
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Administrasi TU', href: '/administration/templates' },
    {
        title: 'Kop Surat, Template & Klasifikasi',
        href: '/administration/templates',
    },
];

export default function LetterTemplatesPage({
    classifications,
    templates,
    numberingSettings,
    numberingPresets,
    natureOptions,
    letterhead,
    letterheadPresets,
    placeholders,
    canManage,
    status,
}: Props) {
    const [tab, setTab] = useState<'letterhead' | 'templates' | 'numbering'>(
        'letterhead',
    );
    const [errors, setErrors] = useState<Record<string, string>>({});

    // Letterhead state
    const [lhMode, setLhMode] = useState<'text' | 'image'>(letterhead.mode);
    const [lhPreset, setLhPreset] = useState<'negeri' | 'swasta'>(
        letterhead.preset,
    );
    const [lhLine1, setLhLine1] = useState(letterhead.line1);
    const [lhLine2, setLhLine2] = useState(letterhead.line2);
    const [lhInstName, setLhInstName] = useState(letterhead.institution_name);
    const [lhLine3, setLhLine3] = useState(letterhead.line3);
    const [lhShowIdentity, setLhShowIdentity] = useState(
        letterhead.show_identity_line,
    );
    const [lhIdentity, setLhIdentity] = useState(letterhead.identity_line);
    const [lhAddress, setLhAddress] = useState(letterhead.address_line);
    const [lhLogoLayout, setLhLogoLayout] = useState<'left' | 'both' | 'none'>(
        letterhead.logo_layout,
    );
    const [leftLogoFile, setLeftLogoFile] = useState<File | null>(null);
    const [rightLogoFile, setRightLogoFile] = useState<File | null>(null);
    const [bannerFile, setBannerFile] = useState<File | null>(null);
    const [savingLh, setSavingLh] = useState(false);

    // Numbering state
    const [numFormat, setNumFormat] = useState(numberingSettings.format);
    const [numInstCode, setNumInstCode] = useState(
        numberingSettings.institution_code,
    );
    const [numPosCode, setNumPosCode] = useState(
        numberingSettings.position_code ?? numberingSettings.institution_code,
    );
    const [numDocTypeCode, setNumDocTypeCode] = useState(
        numberingSettings.document_type_code ?? 'SD',
    );
    const [numStandard, setNumStandard] = useState<'pma_2026' | 'klasik'>(
        numberingSettings.standard ?? 'pma_2026',
    );
    const [numPaperSize, setNumPaperSize] = useState<'A4' | 'F4'>(
        numberingSettings.paper_size ?? 'A4',
    );
    const [numPadding, setNumPadding] = useState(
        String(numberingSettings.sequence_padding),
    );
    const [numSeqStart, setNumSeqStart] = useState(
        String(numberingSettings.sequence_start ?? 1),
    );
    const [numResetMode, setNumResetMode] = useState<'yearly' | 'never'>(
        numberingSettings.reset_mode ?? 'yearly',
    );
    const [numDefaultNature, setNumDefaultNature] = useState(
        numberingSettings.default_nature ?? 'B',
    );
    const [savingNum, setSavingNum] = useState(false);

    // Classification modal
    const [classOpen, setClassOpen] = useState(false);
    const [classCode, setClassCode] = useState('');
    const [className, setClassName] = useState('');
    const [classDesc, setClassDesc] = useState('');

    // Template modal
    const [tplOpen, setTplOpen] = useState(false);
    const [editingTpl, setEditingTpl] = useState<TemplateRow | null>(null);
    const [tplCode, setTplCode] = useState('');
    const [tplName, setTplName] = useState('');
    const [tplCategory, setTplCategory] = useState('umum');
    const [tplClassId, setTplClassId] = useState('none');
    const [tplSubject, setTplSubject] = useState('');
    const [tplBody, setTplBody] = useState('');
    const [tplService, setTplService] = useState(false);
    const [tplTargetRole, setTplTargetRole] = useState<
        'all' | 'siswa' | 'staff'
    >('all');
    const [savingTpl, setSavingTpl] = useState(false);

    const applyPreset = (presetType: 'negeri' | 'swasta') => {
        const p = letterheadPresets[presetType];
        setLhMode('text');
        setLhPreset(presetType);
        setLhLine1(p.line1 ?? '');
        setLhLine2(p.line2 ?? '');
        setLhInstName(p.institution_name ?? '');
        setLhLine3(p.line3 ?? '');
        setLhShowIdentity(Boolean(p.show_identity_line));
        setLhIdentity(p.identity_line ?? '');
        setLhAddress(p.address_line ?? '');
        setLhLogoLayout((p.logo_layout as 'left' | 'both' | 'none') ?? 'left');
    };

    const handleSaveLetterhead = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSavingLh(true);
        setErrors({});

        router.post(
            '/administration/templates/letterhead',
            {
                mode: lhMode,
                preset: lhPreset,
                line1: lhLine1,
                line2: lhLine2,
                institution_name: lhInstName,
                line3: lhLine3,
                show_identity_line: lhShowIdentity,
                identity_line: lhIdentity,
                address_line: lhAddress,
                logo_layout: lhLogoLayout,
                ...(leftLogoFile ? { left_logo: leftLogoFile } : {}),
                ...(rightLogoFile ? { right_logo: rightLogoFile } : {}),
                ...(bannerFile ? { banner_image: bannerFile } : {}),
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSavingLh(false),
            },
        );
    };

    const handleSaveNumbering = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSavingNum(true);
        setErrors({});
        router.post(
            '/administration/templates/numbering',
            {
                format: numFormat,
                institution_code: numInstCode,
                position_code: numPosCode,
                document_type_code: numDocTypeCode,
                standard: numStandard,
                paper_size: numPaperSize,
                sequence_padding: Number(numPadding),
                sequence_start: Number(numSeqStart),
                reset_mode: numResetMode,
                default_nature: numDefaultNature,
            },
            {
                preserveScroll: true,
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSavingNum(false),
            },
        );
    };

    const handleCreateClassification = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.post(
            '/administration/templates/classifications',
            {
                code: classCode,
                name: className,
                description: classDesc || null,
                is_active: true,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setClassOpen(false);
                    setClassCode('');
                    setClassName('');
                    setClassDesc('');
                },
            },
        );
    };

    const openNewTemplate = () => {
        setEditingTpl(null);
        setTplCode('');
        setTplName('');
        setTplCategory('umum');
        setTplClassId('none');
        setTplSubject('');
        setTplBody('<p>Isi surat...</p>');
        setTplService(false);
        setTplTargetRole('all');
        setErrors({});
        setTplOpen(true);
    };

    const openEditTemplate = (t: TemplateRow) => {
        setEditingTpl(t);
        setTplCode(t.code);
        setTplName(t.name);
        setTplCategory(t.category);
        setTplClassId(
            t.classification_id ? String(t.classification_id) : 'none',
        );
        setTplSubject(t.subject_template);
        setTplBody(t.body_template);
        setTplService(t.is_service_available);
        setTplTargetRole(t.target_role);
        setErrors({});
        setTplOpen(true);
    };

    const handleSaveTemplate = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSavingTpl(true);
        setErrors({});

        const payload = {
            code: tplCode,
            name: tplName,
            category: tplCategory,
            classification_id:
                tplClassId !== 'none' ? Number(tplClassId) : null,
            subject_template: tplSubject,
            body_template: tplBody,
            is_service_available: tplService,
            target_role: tplTargetRole,
            is_active: true,
        };

        const options = {
            preserveScroll: true,
            onSuccess: () => setTplOpen(false),
            onError: (errs: Record<string, string>) => setErrors(errs),
            onFinish: () => setSavingTpl(false),
        };

        if (editingTpl) {
            router.put(
                `/administration/templates/${editingTpl.id}`,
                payload,
                options,
            );
        } else {
            router.post('/administration/templates', payload, options);
        }
    };

    const nowDate = new Date();
    const currentMonth = nowDate.getMonth() + 1;
    const liveNumberPreview = numFormat
        .replace(
            '{seq}',
            String(Math.max(1, Number(numSeqStart) || 1)).padStart(
                Math.max(1, Math.min(6, Number(numPadding) || 3)),
                '0',
            ),
        )
        .replace('{sifat}', numDefaultNature || 'B')
        .replace('{instansi}', numInstCode || 'MADRA')
        .replace('{kode_jabatan}', numPosCode || numInstCode || 'Ma.01')
        .replace('{kode_naskah}', numDocTypeCode || 'SD')
        .replace('{klasifikasi}', 'PP.00')
        .replace('{bulan}', String(currentMonth).padStart(2, '0'))
        .replace('{bulan_romawi}', ROMAN_MONTHS[currentMonth - 1] ?? 'XII')
        .replace('{tahun}', String(nowDate.getFullYear()))
        .replace('{tahun_ajaran}', numberingSettings.academic_year);

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Kop Surat, Template & Klasifikasi — Administrasi TU" />
            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <FileText className="h-6 w-6 text-primary" />
                        Kop Surat, Template & Klasifikasi
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Atur kop surat madrasah (Negeri/Swasta), format
                        penomoran otomatis, dan template surat dinas.
                    </p>
                </div>
                {canManage && (
                    <Button
                        variant="outline"
                        onClick={() =>
                            router.post(
                                '/administration/templates/seed-defaults',
                                {},
                                { preserveScroll: true },
                            )
                        }
                    >
                        <RefreshCw className="mr-2 h-4 w-4" />
                        Muat Preset Kemenag
                    </Button>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="flex flex-wrap gap-2 border-b pb-2">
                <Button
                    variant={tab === 'letterhead' ? 'default' : 'ghost'}
                    size="sm"
                    onClick={() => setTab('letterhead')}
                >
                    <ImageIcon className="mr-2 h-4 w-4" />
                    Kop Surat & Pratinjau
                </Button>
                <Button
                    variant={tab === 'templates' ? 'default' : 'ghost'}
                    size="sm"
                    onClick={() => setTab('templates')}
                >
                    <FileText className="mr-2 h-4 w-4" />
                    Template Surat ({templates.length})
                </Button>
                <Button
                    variant={tab === 'numbering' ? 'default' : 'ghost'}
                    size="sm"
                    onClick={() => setTab('numbering')}
                >
                    <Hash className="mr-2 h-4 w-4" />
                    Penomoran & Klasifikasi ({classifications.length})
                </Button>
            </div>

            {tab === 'letterhead' && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <form
                        onSubmit={handleSaveLetterhead}
                        className="space-y-4 rounded-xl border bg-card p-5"
                    >
                        <div className="flex flex-wrap items-center justify-between gap-2">
                            <h2 className="font-semibold">
                                Konfigurasi Kop Surat
                            </h2>
                            {canManage && (
                                <div className="flex gap-2">
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant={
                                            lhPreset === 'negeri'
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => applyPreset('negeri')}
                                    >
                                        <Sparkles className="mr-1 h-3.5 w-3.5" />
                                        Preset Negeri
                                    </Button>
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant={
                                            lhPreset === 'swasta'
                                                ? 'default'
                                                : 'outline'
                                        }
                                        onClick={() => applyPreset('swasta')}
                                    >
                                        <Sparkles className="mr-1 h-3.5 w-3.5" />
                                        Preset Swasta
                                    </Button>
                                </div>
                            )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Mode Kop Surat</Label>
                                <Select
                                    value={lhMode}
                                    onValueChange={(v) =>
                                        setLhMode(v as 'text' | 'image')
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="text">
                                            Kop Teks Otomatis
                                        </SelectItem>
                                        <SelectItem value="image">
                                            Upload Gambar Kop (PNG/JPG)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Tata Letak Logo</Label>
                                <Select
                                    value={lhLogoLayout}
                                    onValueChange={(v) =>
                                        setLhLogoLayout(
                                            v as 'left' | 'both' | 'none',
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="left">
                                            1 Logo (Kiri)
                                        </SelectItem>
                                        <SelectItem value="both">
                                            2 Logo (Kiri & Kanan)
                                        </SelectItem>
                                        <SelectItem value="none">
                                            Tanpa Logo
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        {lhMode === 'text' ? (
                            <>
                                <div className="space-y-1.5">
                                    <Label>
                                        Baris 1 (
                                        {lhPreset === 'negeri'
                                            ? 'Kementerian'
                                            : 'Nama Yayasan / Lembaga Penyelenggara'}
                                        )
                                    </Label>
                                    <Input
                                        value={lhLine1}
                                        onChange={(e) =>
                                            setLhLine1(e.target.value)
                                        }
                                    />
                                </div>

                                {lhPreset === 'negeri' ? (
                                    <>
                                        <div className="space-y-1.5">
                                            <Label>
                                                Baris 2 (Kantor Kemenag
                                                Kab/Kota)
                                            </Label>
                                            <Input
                                                value={lhLine2}
                                                onChange={(e) =>
                                                    setLhLine2(e.target.value)
                                                }
                                            />
                                        </div>
                                        <div className="space-y-1.5">
                                            <Label>
                                                Baris 3 Utama (Nama Madrasah —
                                                Tebal)
                                            </Label>
                                            <Input
                                                value={lhInstName}
                                                onChange={(e) =>
                                                    setLhInstName(
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                    </>
                                ) : (
                                    <>
                                        <div className="space-y-1.5">
                                            <Label>
                                                Baris 2 Utama (Nama Madrasah —
                                                Tebal)
                                            </Label>
                                            <Input
                                                value={lhInstName}
                                                onChange={(e) =>
                                                    setLhInstName(
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </div>
                                        <div className="space-y-1.5">
                                            <Label>
                                                Baris 3 Opsional (Sub-lembaga /
                                                SK Kemenkumham / Akta Notaris)
                                            </Label>
                                            <Input
                                                value={lhLine3}
                                                onChange={(e) =>
                                                    setLhLine3(e.target.value)
                                                }
                                                placeholder="Contoh: SK Kemenkumham RI No. AHU-0012345.AH.01.04"
                                            />
                                        </div>
                                    </>
                                )}

                                <div className="space-y-1.5">
                                    <label className="flex items-center gap-2 text-sm font-medium">
                                        <input
                                            type="checkbox"
                                            checked={lhShowIdentity}
                                            onChange={(e) =>
                                                setLhShowIdentity(
                                                    e.target.checked,
                                                )
                                            }
                                        />
                                        Tampilkan Baris Identitas (NSM / NPSN /
                                        Akreditasi)
                                    </label>
                                    {lhShowIdentity && (
                                        <Input
                                            value={lhIdentity}
                                            onChange={(e) =>
                                                setLhIdentity(e.target.value)
                                            }
                                        />
                                    )}
                                </div>

                                <div className="space-y-1.5">
                                    <Label>Baris Alamat & Kontak</Label>
                                    <Input
                                        value={lhAddress}
                                        onChange={(e) =>
                                            setLhAddress(e.target.value)
                                        }
                                    />
                                </div>

                                {lhLogoLayout !== 'none' && (
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="space-y-1.5">
                                            <Label>
                                                Logo Kiri (Opsional, default:
                                                Logo Madrasah)
                                            </Label>
                                            <Input
                                                type="file"
                                                accept="image/*"
                                                onChange={(e) =>
                                                    setLeftLogoFile(
                                                        e.target.files?.[0] ??
                                                            null,
                                                    )
                                                }
                                            />
                                        </div>
                                        {lhLogoLayout === 'both' && (
                                            <div className="space-y-1.5">
                                                <Label>
                                                    Logo Kanan (Opsional)
                                                </Label>
                                                <Input
                                                    type="file"
                                                    accept="image/*"
                                                    onChange={(e) =>
                                                        setRightLogoFile(
                                                            e.target
                                                                .files?.[0] ??
                                                                null,
                                                        )
                                                    }
                                                />
                                            </div>
                                        )}
                                    </div>
                                )}
                            </>
                        ) : (
                            <div className="space-y-1.5">
                                <Label>
                                    Unggah Gambar Kop Jadi (PNG/JPG, maks 4 MB)
                                </Label>
                                <Input
                                    type="file"
                                    accept="image/*"
                                    onChange={(e) =>
                                        setBannerFile(
                                            e.target.files?.[0] ?? null,
                                        )
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Gunakan rasio lebar A4 (mis. 2100 × 380 px)
                                    agar hasil cetak tajam.
                                </p>
                            </div>
                        )}

                        {canManage && (
                            <Button type="submit" disabled={savingLh}>
                                {savingLh
                                    ? 'Menyimpan...'
                                    : 'Simpan Pengaturan Kop Surat'}
                            </Button>
                        )}
                    </form>

                    <div className="space-y-3 rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="font-semibold">
                                Live Preview Kop Surat (A4)
                            </h2>
                            <Badge variant="outline">
                                {lhMode === 'image'
                                    ? 'Mode Gambar'
                                    : lhPreset === 'negeri'
                                      ? 'Preset Negeri'
                                      : 'Preset Swasta'}
                            </Badge>
                        </div>
                        <div className="rounded-lg border bg-white p-6 text-black shadow-sm">
                            {lhMode === 'image' &&
                            letterhead.banner_image_data_uri ? (
                                <img
                                    src={letterhead.banner_image_data_uri}
                                    alt="Banner Kop Surat"
                                    className="max-h-36 w-full object-contain"
                                />
                            ) : (
                                <div
                                    style={{
                                        fontFamily: '"Times New Roman", serif',
                                    }}
                                >
                                    <div className="flex items-center gap-3">
                                        {lhLogoLayout !== 'none' &&
                                            letterhead.left_logo_data_uri && (
                                                <img
                                                    src={
                                                        letterhead.left_logo_data_uri
                                                    }
                                                    alt="Logo Kiri"
                                                    className="h-16 w-16 shrink-0 object-contain"
                                                />
                                            )}
                                        <div className="flex-1 text-center leading-tight">
                                            {lhLine1 && (
                                                <div className="text-sm font-bold">
                                                    {lhLine1}
                                                </div>
                                            )}
                                            {lhPreset === 'negeri' ? (
                                                <>
                                                    {lhLine2 && (
                                                        <div className="text-xs font-bold">
                                                            {lhLine2}
                                                        </div>
                                                    )}
                                                    {lhInstName && (
                                                        <div className="mt-0.5 text-base font-bold">
                                                            {lhInstName}
                                                        </div>
                                                    )}
                                                </>
                                            ) : (
                                                <>
                                                    {lhInstName && (
                                                        <div className="mt-0.5 text-base font-bold">
                                                            {lhInstName}
                                                        </div>
                                                    )}
                                                    {lhLine3 && (
                                                        <div className="text-xs font-semibold">
                                                            {lhLine3}
                                                        </div>
                                                    )}
                                                </>
                                            )}
                                            {lhShowIdentity && lhIdentity && (
                                                <div className="mt-0.5 text-[11px] font-semibold">
                                                    {lhIdentity}
                                                </div>
                                            )}
                                            {lhAddress && (
                                                <div className="mt-0.5 text-[10px]">
                                                    {lhAddress}
                                                </div>
                                            )}
                                        </div>
                                        {lhLogoLayout === 'both' &&
                                            letterhead.right_logo_data_uri && (
                                                <img
                                                    src={
                                                        letterhead.right_logo_data_uri
                                                    }
                                                    alt="Logo Kanan"
                                                    className="h-16 w-16 shrink-0 object-contain"
                                                />
                                            )}
                                    </div>
                                    <div className="mt-2 h-[2px] border-t-2 border-b border-black" />
                                </div>
                            )}
                            <div className="mt-6 space-y-2 text-xs text-neutral-400">
                                <div className="h-2.5 w-1/3 rounded bg-neutral-200" />
                                <div className="h-2.5 w-full rounded bg-neutral-100" />
                                <div className="h-2.5 w-5/6 rounded bg-neutral-100" />
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {tab === 'templates' && (
                <div className="space-y-4">
                    <div className="flex items-center justify-between">
                        <p className="text-sm text-muted-foreground">
                            Template surat mendukung variabel otomatis dari
                            profil madrasah, siswa, dan GTK.
                        </p>
                        {canManage && (
                            <Button onClick={openNewTemplate}>
                                <Plus className="mr-2 h-4 w-4" />
                                Tambah Template
                            </Button>
                        )}
                    </div>

                    <div className="grid gap-4 md:grid-cols-2">
                        {templates.map((t) => (
                            <div
                                key={t.id}
                                className="flex flex-col justify-between rounded-xl border bg-card p-4"
                            >
                                <div className="space-y-2">
                                    <div className="flex items-start justify-between gap-2">
                                        <div>
                                            <div className="font-semibold">
                                                {t.name}
                                            </div>
                                            <div className="font-mono text-xs text-muted-foreground">
                                                {t.code}
                                                {t.classification_code
                                                    ? ` • ${t.classification_code}`
                                                    : ''}
                                            </div>
                                        </div>
                                        <div className="flex gap-1">
                                            {t.is_service_available && (
                                                <Badge variant="default">
                                                    Layanan
                                                </Badge>
                                            )}
                                            <Badge variant="outline">
                                                {t.target_role}
                                            </Badge>
                                        </div>
                                    </div>
                                    <div className="text-xs text-muted-foreground">
                                        Perihal: {t.subject_template}
                                    </div>
                                </div>

                                {canManage && (
                                    <div className="mt-4 flex justify-end gap-1 border-t pt-3">
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => openEditTemplate(t)}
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
                                                        `Hapus template ${t.name}?`,
                                                    )
                                                ) {
                                                    router.delete(
                                                        `/administration/templates/${t.id}`,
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
                </div>
            )}

            {tab === 'numbering' && (
                <div className="grid gap-6 lg:grid-cols-2">
                    <form
                        onSubmit={handleSaveNumbering}
                        className="space-y-4 rounded-xl border bg-card p-5"
                    >
                        <div>
                            <h2 className="font-semibold">
                                Format Penomoran Surat Keluar
                            </h2>
                            <p className="text-xs text-muted-foreground">
                                Pilih preset standar madrasah/Kemenag atau
                                sesuaikan pola format nomor secara bebas.
                            </p>
                        </div>

                        <div className="space-y-2">
                            <Label>Pilihan Preset Format Madrasah</Label>
                            <div className="grid gap-2">
                                {numberingPresets.map((preset) => {
                                    const active = numFormat === preset.format;
                                    return (
                                        <button
                                            key={preset.key}
                                            type="button"
                                            onClick={() =>
                                                setNumFormat(preset.format)
                                            }
                                            className={`flex flex-col items-start gap-0.5 rounded-lg border p-2.5 text-left text-xs transition ${
                                                active
                                                    ? 'border-primary bg-primary/5 ring-1 ring-primary'
                                                    : 'bg-background hover:bg-muted/50'
                                            }`}
                                        >
                                            <div className="flex w-full items-center justify-between gap-2">
                                                <span className="font-semibold text-foreground">
                                                    {preset.label}
                                                </span>
                                                <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-[11px]">
                                                    {preset.example}
                                                </code>
                                            </div>
                                            <span className="text-muted-foreground">
                                                {preset.description}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Pola Format Nomor</Label>
                            <Input
                                value={numFormat}
                                onChange={(e) => setNumFormat(e.target.value)}
                                className="font-mono text-sm"
                                required
                            />
                            <InputError message={errors.format} />
                            <div className="flex flex-wrap gap-1 pt-1">
                                {NUMBERING_TOKENS.map((item) => (
                                    <button
                                        key={item.token}
                                        type="button"
                                        onClick={() =>
                                            setNumFormat((prev) =>
                                                prev.trim() === ''
                                                    ? item.token
                                                    : `${prev}/${item.token}`,
                                            )
                                        }
                                        className="rounded border bg-muted/40 px-1.5 py-0.5 font-mono text-[11px] hover:bg-primary hover:text-primary-foreground"
                                        title={`Sisipkan ${item.label}`}
                                    >
                                        {item.token}
                                    </button>
                                ))}
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Kode Instansi / Madrasah</Label>
                                <Input
                                    value={numInstCode}
                                    onChange={(e) =>
                                        setNumInstCode(e.target.value)
                                    }
                                    placeholder="MTsN.01 / MA-ALHIDAYAH"
                                    required
                                />
                                <InputError message={errors.institution_code} />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Digit Nomor Urut</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    max={6}
                                    value={numPadding}
                                    onChange={(e) =>
                                        setNumPadding(e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.sequence_padding} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Nomor Urut Awal</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    max={99999}
                                    value={numSeqStart}
                                    onChange={(e) =>
                                        setNumSeqStart(e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.sequence_start} />
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Reset Nomor Urut</Label>
                                <Select
                                    value={numResetMode}
                                    onValueChange={(v) =>
                                        setNumResetMode(v as 'yearly' | 'never')
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="yearly">
                                            Tahunan (1 Januari)
                                        </SelectItem>
                                        <SelectItem value="never">
                                            Lanjut Terus (Tidak Direset)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Sifat Surat Default</Label>
                                <Select
                                    value={numDefaultNature}
                                    onValueChange={setNumDefaultNature}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {natureOptions.map((opt) => (
                                            <SelectItem
                                                key={opt.code}
                                                value={opt.code}
                                            >
                                                {opt.label} ({opt.code})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Standar Tata Naskah Dinas</Label>
                                <Select
                                    value={numStandard}
                                    onValueChange={(v) =>
                                        setNumStandard(
                                            v as 'pma_2026' | 'klasik',
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="pma_2026">
                                            PMA Nomor 12 Tahun 2026 (Arial 11pt,
                                            Lampiran, Yth.)
                                        </SelectItem>
                                        <SelectItem value="klasik">
                                            Klasik (Times New Roman 11.5pt,
                                            Kepada Yth.)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Ukuran Kertas PDF Surat</Label>
                                <Select
                                    value={numPaperSize}
                                    onValueChange={(v) =>
                                        setNumPaperSize(v as 'A4' | 'F4')
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="A4">
                                            A4 (210 × 297 mm)
                                        </SelectItem>
                                        <SelectItem value="F4">
                                            F4 / Folio (215 × 330 mm)
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Kode Jabatan (PMA 12/2026)</Label>
                                <Input
                                    value={numPosCode}
                                    onChange={(e) =>
                                        setNumPosCode(e.target.value)
                                    }
                                    placeholder="Contoh: Ma.13.01 / MTsN.01"
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Kode Naskah Khusus Default</Label>
                                <Input
                                    value={numDocTypeCode}
                                    onChange={(e) =>
                                        setNumDocTypeCode(e.target.value)
                                    }
                                    placeholder="Contoh: SD / BA / ST"
                                />
                            </div>
                        </div>

                        <div className="rounded-lg border bg-muted/40 p-3 text-sm">
                            <span className="text-muted-foreground">
                                Pratinjau Nomor:{' '}
                            </span>
                            <span className="font-mono font-semibold">
                                {liveNumberPreview}
                            </span>
                        </div>
                        {canManage && (
                            <Button type="submit" disabled={savingNum}>
                                {savingNum
                                    ? 'Menyimpan...'
                                    : 'Simpan Format Penomoran'}
                            </Button>
                        )}
                    </form>

                    <div className="space-y-3 rounded-xl border bg-card p-5">
                        <div className="flex items-center justify-between">
                            <h2 className="font-semibold">
                                Kode Klasifikasi Surat
                            </h2>
                            {canManage && (
                                <Button
                                    size="sm"
                                    onClick={() => setClassOpen(true)}
                                >
                                    <Plus className="mr-1 h-3.5 w-3.5" />
                                    Tambah
                                </Button>
                            )}
                        </div>
                        <div className="divide-y rounded-lg border">
                            {classifications.map((c) => (
                                <div
                                    key={c.id}
                                    className="flex items-center justify-between gap-2 p-3 text-sm"
                                >
                                    <div>
                                        <span className="font-mono font-semibold">
                                            {c.code}
                                        </span>{' '}
                                        — {c.name}
                                        {c.description && (
                                            <div className="text-xs text-muted-foreground">
                                                {c.description}
                                            </div>
                                        )}
                                    </div>
                                    {canManage && (
                                        <Button
                                            size="icon"
                                            variant="ghost"
                                            onClick={() => {
                                                if (
                                                    confirm(
                                                        `Hapus klasifikasi ${c.code}?`,
                                                    )
                                                ) {
                                                    router.delete(
                                                        `/administration/templates/classifications/${c.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    );
                                                }
                                            }}
                                        >
                                            <Trash2 className="h-4 w-4 text-destructive" />
                                        </Button>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            <Dialog open={classOpen} onOpenChange={setClassOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tambah Kode Klasifikasi</DialogTitle>
                        <DialogDescription>
                            Contoh: PP.00 (Pendidikan), KP.00 (Kepegawaian).
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        onSubmit={handleCreateClassification}
                        className="space-y-4"
                    >
                        <div className="space-y-1.5">
                            <Label>Kode Klasifikasi *</Label>
                            <Input
                                value={classCode}
                                onChange={(e) => setClassCode(e.target.value)}
                                placeholder="PP.01"
                                required
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label>Nama Klasifikasi *</Label>
                            <Input
                                value={className}
                                onChange={(e) => setClassName(e.target.value)}
                                placeholder="Kurikulum & Pembelajaran"
                                required
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label>Keterangan</Label>
                            <Input
                                value={classDesc}
                                onChange={(e) => setClassDesc(e.target.value)}
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setClassOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit">Simpan</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={tplOpen} onOpenChange={setTplOpen}>
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editingTpl
                                ? `Edit Template — ${editingTpl.name}`
                                : 'Tambah Template Surat'}
                        </DialogTitle>
                        <DialogDescription>
                            Klik chip variabel di bawah untuk menyisipkan
                            placeholder otomatis ke isi surat.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={handleSaveTemplate} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="space-y-1.5">
                                <Label>Kode Template *</Label>
                                <Input
                                    value={tplCode}
                                    onChange={(e) => setTplCode(e.target.value)}
                                    placeholder="SK-AKTIF"
                                    required
                                />
                                <InputError message={errors.code} />
                            </div>
                            <div className="space-y-1.5 sm:col-span-2">
                                <Label>Nama Template *</Label>
                                <Input
                                    value={tplName}
                                    onChange={(e) => setTplName(e.target.value)}
                                    required
                                />
                                <InputError message={errors.name} />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-3">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Kategori</Label>
                                <Select
                                    value={tplCategory}
                                    onValueChange={setTplCategory}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="keterangan_siswa">
                                            Keterangan Siswa
                                        </SelectItem>
                                        <SelectItem value="surat_tugas">
                                            Surat Tugas
                                        </SelectItem>
                                        <SelectItem value="undangan">
                                            Undangan
                                        </SelectItem>
                                        <SelectItem value="edaran">
                                            Edaran
                                        </SelectItem>
                                        <SelectItem value="umum">
                                            Umum
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Klasifikasi Default</Label>
                                <Select
                                    value={tplClassId}
                                    onValueChange={setTplClassId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            — Pilih —
                                        </SelectItem>
                                        {classifications.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                {c.code} — {c.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Target Layanan</Label>
                                <Select
                                    value={tplTargetRole}
                                    onValueChange={(v) =>
                                        setTplTargetRole(
                                            v as 'all' | 'siswa' | 'staff',
                                        )
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="all">
                                            Semua
                                        </SelectItem>
                                        <SelectItem value="siswa">
                                            Siswa
                                        </SelectItem>
                                        <SelectItem value="staff">
                                            Guru / Staf
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <label className="flex items-center gap-2 text-sm">
                            <input
                                type="checkbox"
                                checked={tplService}
                                onChange={(e) =>
                                    setTplService(e.target.checked)
                                }
                            />
                            Tampilkan di menu Layanan Surat (dapat diajukan /
                            diterbitkan cepat)
                        </label>

                        <div className="space-y-1.5">
                            <Label>Template Perihal *</Label>
                            <Input
                                value={tplSubject}
                                onChange={(e) => setTplSubject(e.target.value)}
                                required
                            />
                        </div>

                        <div className="space-y-2">
                            <Label>Variabel Cepat (Klik untuk sisipkan)</Label>
                            <div className="max-h-32 space-y-2 overflow-y-auto rounded-lg border bg-muted/30 p-2.5">
                                {placeholders.map((grp) => (
                                    <div key={grp.group}>
                                        <div className="mb-1 text-[11px] font-semibold text-muted-foreground">
                                            {grp.group}
                                        </div>
                                        <div className="flex flex-wrap gap-1">
                                            {grp.items.map((item) => (
                                                <button
                                                    key={item.token}
                                                    type="button"
                                                    onClick={() =>
                                                        setTplBody(
                                                            (prev) =>
                                                                `${prev}${item.token}`,
                                                        )
                                                    }
                                                    className="rounded border bg-background px-1.5 py-0.5 font-mono text-[11px] hover:bg-primary hover:text-primary-foreground"
                                                    title={item.label}
                                                >
                                                    {item.token}
                                                </button>
                                            ))}
                                        </div>
                                    </div>
                                ))}
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Isi Template Surat (HTML) *</Label>
                            <textarea
                                rows={8}
                                value={tplBody}
                                onChange={(e) => setTplBody(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 font-mono text-xs"
                                required
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setTplOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={savingTpl}>
                                {savingTpl ? 'Menyimpan...' : 'Simpan Template'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

LetterTemplatesPage.layout = {
    breadcrumbs,
};
