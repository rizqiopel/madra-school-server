import { Head, router } from '@inertiajs/react';
import { Award, Save, Sparkles } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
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
import type { BreadcrumbItem } from '@/types';

type GradeRow = {
    student_id: number;
    student_name: string;
    identifier: string;
    formative_score: number | null;
    midterm_score: number | null;
    final_score: number | null;
    final_grade: number | null;
    predicate: string | null;
    competency_note: string;
    lms_avg: number | null;
    cbt_avg: number | null;
};

type PeriodOption = {
    id: number;
    tahun_ajaran: string;
    semester: string;
    is_active: boolean;
};
type ClassOption = { id: number; nama: string; tingkat: string };
type SubjectOption = { id: number; kode: string; nama: string; kkm: number };

type Props = {
    periods: PeriodOption[];
    classes: ClassOption[];
    subjects: SubjectOption[];
    selectedPeriodId: number | null;
    selectedClassId: number | null;
    selectedSubjectId: number | null;
    weights: { formative: number; midterm: number; final: number };
    rows: GradeRow[];
    canEdit: boolean;
    canEditWeights: boolean;
    scopeNotice?: string | null;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Akademik & Presensi', href: '/academic/grades' },
    { title: 'Penilaian Akademik', href: '/academic/grades' },
];

export default function GradesPage({
    periods,
    classes,
    subjects,
    selectedPeriodId,
    selectedClassId,
    selectedSubjectId,
    weights,
    rows: initialRows,
    canEdit,
    canEditWeights,
    scopeNotice,
    status,
}: Props) {
    const [rows, setRows] = useState<GradeRow[]>(initialRows);
    const [saving, setSaving] = useState(false);

    const [wFormative, setWFormative] = useState(String(weights.formative));
    const [wMidterm, setWMidterm] = useState(String(weights.midterm));
    const [wFinal, setWFinal] = useState(String(weights.final));

    useEffect(() => {
        setRows(initialRows);
    }, [initialRows]);

    const navigate = (p: string, c: string, s: string) => {
        router.get(
            '/academic/grades',
            {
                ...(p ? { period_id: p } : {}),
                ...(c ? { class_id: c } : {}),
                ...(s ? { subject_id: s } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const pullFromCbtLms = () => {
        setRows((prev) =>
            prev.map((r) => ({
                ...r,
                formative_score:
                    r.lms_avg !== null ? r.lms_avg : r.formative_score,
                final_score: r.cbt_avg !== null ? r.cbt_avg : r.final_score,
            })),
        );
    };

    const handleSave = () => {
        if (!selectedPeriodId || !selectedClassId || !selectedSubjectId) return;
        setSaving(true);
        router.post(
            '/academic/grades/bulk',
            {
                academic_period_id: selectedPeriodId,
                class_id: selectedClassId,
                subject_id: selectedSubjectId,
                entries: rows.map((r) => ({
                    student_id: r.student_id,
                    formative_score: r.formative_score,
                    midterm_score: r.midterm_score,
                    final_score: r.final_score,
                    competency_note: r.competency_note || null,
                })),
            },
            {
                preserveScroll: true,
                onFinish: () => setSaving(false),
            },
        );
    };

    const handleSaveWeights = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.post(
            '/academic/grades/weights',
            {
                formative: Number(wFormative),
                midterm: Number(wMidterm),
                final: Number(wFinal),
            },
            { preserveScroll: true },
        );
    };

    const activeSubject = subjects.find((s) => s.id === selectedSubjectId);

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Penilaian Akademik — MADRA" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Award className="h-6 w-6 text-primary" />
                        Penilaian Akademik (Kurikulum Merdeka / KMA)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Input nilai Formatif, STS/PTS, dan SAS/PAS per kelas
                        &amp; mapel dengan perhitungan predikat otomatis
                        berbasis KKM.
                    </p>
                </div>
                {canEdit && rows.length > 0 && (
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={pullFromCbtLms}
                        >
                            <Sparkles className="mr-1.5 h-4 w-4" />
                            Tarik Nilai CBT &amp; LMS
                        </Button>
                        <Button
                            size="sm"
                            onClick={handleSave}
                            disabled={saving}
                        >
                            <Save className="mr-1.5 h-4 w-4" />
                            {saving ? 'Menyimpan...' : 'Simpan Nilai'}
                        </Button>
                    </div>
                )}
            </div>

            {scopeNotice && (
                <div className="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900/50 dark:bg-amber-950/40 dark:text-amber-200">
                    {scopeNotice}
                </div>
            )}

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="flex flex-wrap items-center gap-3">
                <Select
                    value={selectedPeriodId ? String(selectedPeriodId) : ''}
                    onValueChange={(v) =>
                        navigate(
                            v,
                            selectedClassId ? String(selectedClassId) : '',
                            selectedSubjectId ? String(selectedSubjectId) : '',
                        )
                    }
                >
                    <SelectTrigger className="w-[220px]">
                        <SelectValue placeholder="Periode" />
                    </SelectTrigger>
                    <SelectContent>
                        {periods.map((p) => (
                            <SelectItem key={p.id} value={String(p.id)}>
                                {p.tahun_ajaran} ({p.semester})
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={selectedClassId ? String(selectedClassId) : ''}
                    onValueChange={(v) =>
                        navigate(
                            selectedPeriodId ? String(selectedPeriodId) : '',
                            v,
                            selectedSubjectId ? String(selectedSubjectId) : '',
                        )
                    }
                >
                    <SelectTrigger className="w-[180px]">
                        <SelectValue placeholder="Pilih Kelas" />
                    </SelectTrigger>
                    <SelectContent>
                        {classes.map((c) => (
                            <SelectItem key={c.id} value={String(c.id)}>
                                Kelas {c.nama}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={selectedSubjectId ? String(selectedSubjectId) : ''}
                    onValueChange={(v) =>
                        navigate(
                            selectedPeriodId ? String(selectedPeriodId) : '',
                            selectedClassId ? String(selectedClassId) : '',
                            v,
                        )
                    }
                >
                    <SelectTrigger className="w-[240px]">
                        <SelectValue placeholder="Pilih Mapel" />
                    </SelectTrigger>
                    <SelectContent>
                        {subjects.map((s) => (
                            <SelectItem key={s.id} value={String(s.id)}>
                                {s.nama} (KKM {s.kkm})
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                {activeSubject && (
                    <Badge variant="secondary">
                        KKM: {activeSubject.kkm} • Bobot: {weights.formative}/
                        {weights.midterm}/{weights.final}%
                    </Badge>
                )}
            </div>

            {canEditWeights && (
                <form
                    onSubmit={handleSaveWeights}
                    className="flex flex-wrap items-end gap-3 rounded-xl border bg-card p-4"
                >
                    <div className="space-y-1">
                        <Label className="text-xs">Bobot Formatif (%)</Label>
                        <Input
                            type="number"
                            className="w-24"
                            value={wFormative}
                            onChange={(e) => setWFormative(e.target.value)}
                        />
                    </div>
                    <div className="space-y-1">
                        <Label className="text-xs">Bobot STS/PTS (%)</Label>
                        <Input
                            type="number"
                            className="w-24"
                            value={wMidterm}
                            onChange={(e) => setWMidterm(e.target.value)}
                        />
                    </div>
                    <div className="space-y-1">
                        <Label className="text-xs">Bobot SAS/PAS (%)</Label>
                        <Input
                            type="number"
                            className="w-24"
                            value={wFinal}
                            onChange={(e) => setWFinal(e.target.value)}
                        />
                    </div>
                    <Button type="submit" size="sm" variant="outline">
                        Simpan Bobot
                    </Button>
                </form>
            )}

            <div className="overflow-x-auto rounded-xl border bg-card">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="p-3">Siswa</th>
                            <th className="w-28 p-3">Formatif</th>
                            <th className="w-28 p-3">STS / PTS</th>
                            <th className="w-28 p-3">SAS / PAS</th>
                            <th className="w-28 p-3 text-center">Akhir</th>
                            <th className="p-3">Deskripsi Capaian</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {rows.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={6}
                                    className="p-6 text-center text-muted-foreground"
                                >
                                    {selectedClassId && selectedSubjectId
                                        ? 'Tidak ada siswa terdaftar pada kelas ini.'
                                        : 'Pilih kelas dan mata pelajaran terlebih dahulu untuk mulai menilai.'}
                                </td>
                            </tr>
                        ) : (
                            rows.map((r, idx) => (
                                <tr key={r.student_id}>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {r.student_name}
                                        </div>
                                        <div className="font-mono text-[11px] text-muted-foreground">
                                            {r.identifier}
                                            {r.lms_avg !== null
                                                ? ` • LMS: ${r.lms_avg}`
                                                : ''}
                                            {r.cbt_avg !== null
                                                ? ` • CBT: ${r.cbt_avg}`
                                                : ''}
                                        </div>
                                    </td>
                                    <td className="p-2">
                                        <Input
                                            type="number"
                                            min={0}
                                            max={100}
                                            step="0.5"
                                            disabled={!canEdit}
                                            value={r.formative_score ?? ''}
                                            onChange={(e) =>
                                                setRows((prev) =>
                                                    prev.map((item, i) =>
                                                        i === idx
                                                            ? {
                                                                  ...item,
                                                                  formative_score:
                                                                      e.target
                                                                          .value ===
                                                                      ''
                                                                          ? null
                                                                          : Number(
                                                                                e
                                                                                    .target
                                                                                    .value,
                                                                            ),
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                        />
                                    </td>
                                    <td className="p-2">
                                        <Input
                                            type="number"
                                            min={0}
                                            max={100}
                                            step="0.5"
                                            disabled={!canEdit}
                                            value={r.midterm_score ?? ''}
                                            onChange={(e) =>
                                                setRows((prev) =>
                                                    prev.map((item, i) =>
                                                        i === idx
                                                            ? {
                                                                  ...item,
                                                                  midterm_score:
                                                                      e.target
                                                                          .value ===
                                                                      ''
                                                                          ? null
                                                                          : Number(
                                                                                e
                                                                                    .target
                                                                                    .value,
                                                                            ),
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                        />
                                    </td>
                                    <td className="p-2">
                                        <Input
                                            type="number"
                                            min={0}
                                            max={100}
                                            step="0.5"
                                            disabled={!canEdit}
                                            value={r.final_score ?? ''}
                                            onChange={(e) =>
                                                setRows((prev) =>
                                                    prev.map((item, i) =>
                                                        i === idx
                                                            ? {
                                                                  ...item,
                                                                  final_score:
                                                                      e.target
                                                                          .value ===
                                                                      ''
                                                                          ? null
                                                                          : Number(
                                                                                e
                                                                                    .target
                                                                                    .value,
                                                                            ),
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                        />
                                    </td>
                                    <td className="p-3 text-center">
                                        {r.final_grade !== null ? (
                                            <div className="flex items-center justify-center gap-1.5">
                                                <span className="font-bold">
                                                    {r.final_grade}
                                                </span>
                                                <Badge variant="outline">
                                                    {r.predicate}
                                                </Badge>
                                            </div>
                                        ) : (
                                            '—'
                                        )}
                                    </td>
                                    <td className="p-2">
                                        <Input
                                            disabled={!canEdit}
                                            value={r.competency_note}
                                            onChange={(e) =>
                                                setRows((prev) =>
                                                    prev.map((item, i) =>
                                                        i === idx
                                                            ? {
                                                                  ...item,
                                                                  competency_note:
                                                                      e.target
                                                                          .value,
                                                              }
                                                            : item,
                                                    ),
                                                )
                                            }
                                            placeholder="Deskripsi capaian (opsional)..."
                                        />
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>
        </div>
    );
}

GradesPage.layout = {
    breadcrumbs,
};
