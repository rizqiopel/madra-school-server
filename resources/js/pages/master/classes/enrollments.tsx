import { Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Trash2, UserPlus } from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { index as classesIndex } from '@/routes/master/classes';
import {
    destroy as destroyEnrollment,
    store as storeEnrollments,
} from '@/routes/master/classes/enrollments';
import type { BreadcrumbItem } from '@/types';

type ClassInfo = {
    id: number;
    nama: string;
    tingkat: string;
    jurusan: string | null;
    period_label: string;
    wali_kelas_nama: string | null;
};

type EnrolledItem = {
    id: number;
    student_id: number;
    nisn: string;
    nism: string | null;
    nama: string;
    jenis_kelamin: 'L' | 'P';
};

type AvailableStudent = {
    id: number;
    nisn: string;
    nama: string;
    jenis_kelamin: 'L' | 'P';
};

type Props = {
    schoolClass: ClassInfo;
    enrolled: EnrolledItem[];
    availableStudents: AvailableStudent[];
    status?: string;
};

export default function ClassEnrollmentsPage({
    schoolClass,
    enrolled,
    availableStudents,
    status,
}: Props) {
    const [selectedIds, setSelectedIds] = useState<number[]>([]);
    const [search, setSearch] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const filteredAvailable = availableStudents.filter(
        (s) =>
            s.nama.toLowerCase().includes(search.toLowerCase()) ||
            s.nisn.includes(search),
    );

    const toggleStudent = (id: number) => {
        setSelectedIds((prev) =>
            prev.includes(id) ? prev.filter((x) => x !== id) : [...prev, id],
        );
    };

    const handleEnroll = () => {
        if (selectedIds.length === 0) return;
        setSubmitting(true);
        router.post(
            storeEnrollments.url(schoolClass.id),
            { student_ids: selectedIds },
            {
                preserveScroll: true,
                onSuccess: () => setSelectedIds([]),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`Penempatan Siswa — ${schoolClass.nama}`} />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div className="mb-1 flex items-center gap-2">
                        <Button variant="ghost" size="sm" asChild>
                            <Link href={classesIndex()}>
                                <ArrowLeft className="mr-1 h-4 w-4" />
                                Kembali ke Kelas
                            </Link>
                        </Button>
                    </div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Penempatan Siswa — {schoolClass.nama}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Periode {schoolClass.period_label} • Wali Kelas:{' '}
                        {schoolClass.wali_kelas_nama ?? 'Belum diatur'}
                    </p>
                </div>
                <Badge variant="secondary" className="w-fit text-sm">
                    {enrolled.length} siswa terdaftar
                </Badge>
            </div>

            {status && (
                <div className="rounded-lg border border-green-500/30 bg-green-500/10 px-4 py-3 text-sm text-green-700 dark:text-green-400">
                    {status}
                </div>
            )}

            <div className="grid gap-6 lg:grid-cols-2">
                <Card>
                    <CardHeader>
                        <CardTitle>Siswa di Kelas {schoolClass.nama}</CardTitle>
                        <CardDescription>
                            Daftar siswa yang aktif menempati rombel ini.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        {enrolled.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Belum ada siswa di kelas ini.
                            </p>
                        ) : (
                            <div className="divide-y rounded-lg border">
                                {enrolled.map((item, idx) => (
                                    <div
                                        key={item.id}
                                        className="flex items-center justify-between gap-3 px-3 py-2.5 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {idx + 1}. {item.nama}
                                            </p>
                                            <p className="font-mono text-xs text-muted-foreground">
                                                NISN: {item.nisn} •{' '}
                                                {item.jenis_kelamin}
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="icon"
                                            onClick={() =>
                                                router.delete(
                                                    destroyEnrollment.url({
                                                        school_class:
                                                            schoolClass.id,
                                                        enrollment: item.id,
                                                    }),
                                                    { preserveScroll: true },
                                                )
                                            }
                                            title="Keluarkan dari kelas"
                                        >
                                            <Trash2 className="h-4 w-4 text-destructive" />
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        )}
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader>
                        <CardTitle>Tambah Siswa ke Kelas</CardTitle>
                        <CardDescription>
                            Menampilkan siswa aktif yang belum ditempatkan pada
                            periode ini.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari nama atau NISN siswa..."
                        />

                        {filteredAvailable.length === 0 ? (
                            <p className="py-6 text-center text-sm text-muted-foreground">
                                Tidak ada siswa tersedia untuk ditempatkan.
                            </p>
                        ) : (
                            <div className="max-h-80 divide-y overflow-y-auto rounded-lg border">
                                {filteredAvailable.map((student) => (
                                    <label
                                        key={student.id}
                                        className="flex cursor-pointer items-center gap-3 px-3 py-2.5 text-sm hover:bg-muted/40"
                                    >
                                        <Checkbox
                                            checked={selectedIds.includes(
                                                student.id,
                                            )}
                                            onCheckedChange={() =>
                                                toggleStudent(student.id)
                                            }
                                        />
                                        <div>
                                            <p className="font-medium">
                                                {student.nama}
                                            </p>
                                            <p className="font-mono text-xs text-muted-foreground">
                                                NISN: {student.nisn} •{' '}
                                                {student.jenis_kelamin}
                                            </p>
                                        </div>
                                    </label>
                                ))}
                            </div>
                        )}

                        <Button
                            type="button"
                            className="w-full"
                            disabled={selectedIds.length === 0 || submitting}
                            onClick={handleEnroll}
                        >
                            <UserPlus className="mr-2 h-4 w-4" />
                            Masukkan {selectedIds.length} Siswa Terpilih
                        </Button>
                    </CardContent>
                </Card>
            </div>
        </div>
    );
}

ClassEnrollmentsPage.layout = {
    breadcrumbs: [
        {
            title: 'Kelas & Rombel',
            href: classesIndex(),
        },
        {
            title: 'Penempatan Siswa',
            href: '#',
        },
    ] satisfies BreadcrumbItem[],
};
