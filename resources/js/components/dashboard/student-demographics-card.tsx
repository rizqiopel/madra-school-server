import { Users } from 'lucide-react';
import { useState } from 'react';
import type { StudentDemographics } from '@/components/dashboard/types';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';

type TabKey = 'grade' | 'class' | 'age';

function percent(part: number, total: number): number {
    if (total <= 0) return 0;
    return Math.round((part / total) * 100);
}

function GenderBar({ male, female }: { male: number; female: number }) {
    const total = male + female;
    const malePct = total > 0 ? (male / total) * 100 : 0;
    const femalePct = total > 0 ? (female / total) * 100 : 0;

    return (
        <div className="flex h-2 w-full overflow-hidden rounded-full bg-muted">
            {malePct > 0 && (
                <div
                    className="h-full bg-sky-500 transition-all"
                    style={{ width: `${malePct}%` }}
                />
            )}
            {femalePct > 0 && (
                <div
                    className="h-full bg-rose-500 transition-all"
                    style={{ width: `${femalePct}%` }}
                />
            )}
        </div>
    );
}

export function StudentDemographicsCard({
    demographics,
}: {
    demographics: StudentDemographics;
}) {
    const [tab, setTab] = useState<TabKey>('grade');

    const malePct = percent(demographics.male, demographics.total);
    const femalePct = percent(demographics.female, demographics.total);

    return (
        <Card>
            <CardHeader className="flex flex-col gap-3 pb-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <CardTitle className="flex items-center gap-2 text-base">
                        <Users className="h-4 w-4 text-primary" />
                        Demografi Siswa Aktif
                    </CardTitle>
                    <CardDescription>
                        Sebaran siswa laki-laki & perempuan secara keseluruhan,
                        per tingkat/kelas, per rombel, dan per umur.
                    </CardDescription>
                </div>
                <div className="flex flex-wrap items-center gap-1.5">
                    <Button
                        type="button"
                        size="sm"
                        variant={tab === 'grade' ? 'default' : 'outline'}
                        className="h-8 text-xs"
                        onClick={() => setTab('grade')}
                    >
                        Per Kelas ({demographics.by_grade.length})
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant={tab === 'class' ? 'default' : 'outline'}
                        className="h-8 text-xs"
                        onClick={() => setTab('class')}
                    >
                        Per Rombel ({demographics.by_class.length})
                    </Button>
                    <Button
                        type="button"
                        size="sm"
                        variant={tab === 'age' ? 'default' : 'outline'}
                        className="h-8 text-xs"
                        onClick={() => setTab('age')}
                    >
                        Per Umur ({demographics.by_age.length})
                    </Button>
                </div>
            </CardHeader>

            <CardContent className="space-y-4">
                <div className="grid gap-3 sm:grid-cols-4">
                    <div className="rounded-lg border bg-muted/20 p-3">
                        <p className="text-xs text-muted-foreground">
                            Total Siswa Aktif
                        </p>
                        <p className="mt-1 text-2xl font-bold tabular-nums">
                            {demographics.total}
                        </p>
                        {demographics.unassigned_count > 0 && (
                            <p className="mt-0.5 text-[11px] text-amber-600 dark:text-amber-400">
                                {demographics.unassigned_count} belum masuk
                                rombel aktif
                            </p>
                        )}
                    </div>
                    <div className="rounded-lg border border-sky-500/20 bg-sky-500/5 p-3">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Laki-laki (L)</span>
                            <span className="font-medium text-sky-700 dark:text-sky-400">
                                {malePct}%
                            </span>
                        </div>
                        <p className="mt-1 text-2xl font-bold text-sky-700 tabular-nums dark:text-sky-400">
                            {demographics.male}
                        </p>
                    </div>
                    <div className="rounded-lg border border-rose-500/20 bg-rose-500/5 p-3">
                        <div className="flex items-center justify-between text-xs text-muted-foreground">
                            <span>Perempuan (P)</span>
                            <span className="font-medium text-rose-700 dark:text-rose-400">
                                {femalePct}%
                            </span>
                        </div>
                        <p className="mt-1 text-2xl font-bold text-rose-700 tabular-nums dark:text-rose-400">
                            {demographics.female}
                        </p>
                    </div>
                    <div className="rounded-lg border bg-muted/20 p-3">
                        <p className="text-xs text-muted-foreground">
                            Rata-rata Umur
                        </p>
                        <p className="mt-1 text-2xl font-bold tabular-nums">
                            {demographics.average_age !== null
                                ? `${demographics.average_age} th`
                                : '—'}
                        </p>
                    </div>
                </div>

                <div className="space-y-1">
                    <GenderBar
                        male={demographics.male}
                        female={demographics.female}
                    />
                    <div className="flex items-center justify-between text-[11px] text-muted-foreground">
                        <span className="flex items-center gap-1.5">
                            <span className="inline-block h-2 w-2 rounded-full bg-sky-500" />
                            Laki-laki ({demographics.male})
                        </span>
                        <span className="flex items-center gap-1.5">
                            <span className="inline-block h-2 w-2 rounded-full bg-rose-500" />
                            Perempuan ({demographics.female})
                        </span>
                    </div>
                </div>

                {tab === 'grade' && (
                    <div className="overflow-x-auto rounded-lg border">
                        {demographics.by_grade.length === 0 ? (
                            <p className="p-4 text-center text-sm text-muted-foreground">
                                Belum ada data kelas pada periode aktif.
                            </p>
                        ) : (
                            <table className="w-full text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-left font-medium">
                                            Tingkat / Kelas
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium text-sky-700 dark:text-sky-400">
                                            Laki-laki (L)
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium text-rose-700 dark:text-rose-400">
                                            Perempuan (P)
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Total
                                        </th>
                                        <th className="hidden w-36 px-3 py-2 text-left font-medium sm:table-cell">
                                            Proporsi L/P
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {demographics.by_grade.map((row) => (
                                        <tr key={row.tingkat}>
                                            <td className="px-3 py-2 font-medium">
                                                Kelas {row.tingkat}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.male}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.female}
                                            </td>
                                            <td className="px-3 py-2 text-right font-semibold tabular-nums">
                                                {row.total}
                                            </td>
                                            <td className="hidden px-3 py-2 sm:table-cell">
                                                <GenderBar
                                                    male={row.male}
                                                    female={row.female}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </div>
                )}

                {tab === 'class' && (
                    <div className="overflow-x-auto rounded-lg border">
                        {demographics.by_class.length === 0 ? (
                            <p className="p-4 text-center text-sm text-muted-foreground">
                                Belum ada data rombel pada periode aktif.
                            </p>
                        ) : (
                            <table className="w-full text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-left font-medium">
                                            Rombel
                                        </th>
                                        <th className="px-3 py-2 text-left font-medium">
                                            Kelas
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium text-sky-700 dark:text-sky-400">
                                            Laki-laki (L)
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium text-rose-700 dark:text-rose-400">
                                            Perempuan (P)
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Total
                                        </th>
                                        <th className="hidden w-32 px-3 py-2 text-left font-medium sm:table-cell">
                                            Proporsi L/P
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {demographics.by_class.map((row) => (
                                        <tr key={row.class_id}>
                                            <td className="px-3 py-2 font-medium">
                                                {row.class_name}
                                            </td>
                                            <td className="px-3 py-2">
                                                <Badge variant="outline">
                                                    Kelas {row.tingkat}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.male}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.female}
                                            </td>
                                            <td className="px-3 py-2 text-right font-semibold tabular-nums">
                                                {row.total}
                                            </td>
                                            <td className="hidden px-3 py-2 sm:table-cell">
                                                <GenderBar
                                                    male={row.male}
                                                    female={row.female}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </div>
                )}

                {tab === 'age' && (
                    <div className="overflow-x-auto rounded-lg border">
                        {demographics.by_age.length === 0 ? (
                            <p className="p-4 text-center text-sm text-muted-foreground">
                                Belum ada data siswa aktif.
                            </p>
                        ) : (
                            <table className="w-full text-sm">
                                <thead className="border-b bg-muted/40 text-xs text-muted-foreground">
                                    <tr>
                                        <th className="px-3 py-2 text-left font-medium">
                                            Kelompok Umur
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium text-sky-700 dark:text-sky-400">
                                            Laki-laki (L)
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium text-rose-700 dark:text-rose-400">
                                            Perempuan (P)
                                        </th>
                                        <th className="px-3 py-2 text-right font-medium">
                                            Total
                                        </th>
                                        <th className="hidden w-36 px-3 py-2 text-left font-medium sm:table-cell">
                                            Proporsi L/P
                                        </th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {demographics.by_age.map((row) => (
                                        <tr key={row.label}>
                                            <td className="px-3 py-2 font-medium">
                                                {row.label}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.male}
                                            </td>
                                            <td className="px-3 py-2 text-right tabular-nums">
                                                {row.female}
                                            </td>
                                            <td className="px-3 py-2 text-right font-semibold tabular-nums">
                                                {row.total}
                                            </td>
                                            <td className="hidden px-3 py-2 sm:table-cell">
                                                <GenderBar
                                                    male={row.male}
                                                    female={row.female}
                                                />
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        )}
                    </div>
                )}
            </CardContent>
        </Card>
    );
}
