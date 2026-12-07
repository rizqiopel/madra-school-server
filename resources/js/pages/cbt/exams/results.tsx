import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    ArrowLeft,
    CheckSquare,
    FileSpreadsheet,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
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
import type { BreadcrumbItem } from '@/types';

type EssayAnswerItem = {
    id: number;
    question_text: string;
    max_points: number;
    rubric: string | null;
    answer_text: string | null;
    score_awarded: number | null;
};

type AttemptRow = {
    id: number;
    student_name: string;
    student_identifier: string;
    status: string;
    auto_score: number;
    manual_score: number;
    total_score: number;
    tab_switch_count: number;
    violation_logs: { at: string; reason: string }[];
    submitted_at: string | null;
    essay_answers: EssayAnswerItem[];
};

type Props = {
    exam: {
        id: number;
        title: string;
        subject_name: string;
        class_name: string;
        max_tab_switches: number;
    };
    attempts: AttemptRow[];
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Ujian CBT', href: '/cbt/exams' },
    { title: 'Hasil & Koreksi', href: '/cbt/exams' },
];

export default function CbtExamResultsPage({
    exam,
    attempts,
    canManage,
    status,
}: Props) {
    const [gradingAttempt, setGradingAttempt] = useState<AttemptRow | null>(
        null,
    );
    const [scores, setScores] = useState<Record<number, string>>({});

    const openGradeModal = (att: AttemptRow) => {
        setGradingAttempt(att);
        const init: Record<number, string> = {};
        for (const ans of att.essay_answers) {
            init[ans.id] =
                ans.score_awarded !== null ? String(ans.score_awarded) : '0';
        }
        setScores(init);
    };

    const submitEssayScore = (e: FormEvent, answerId: number) => {
        e.preventDefault();
        router.post(
            `/cbt/answers/${answerId}/grade`,
            { score_awarded: Number(scores[answerId] ?? 0) },
            { preserveScroll: true },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title={`Hasil Ujian — ${exam.title}`} />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <Link
                        href="/cbt/exams"
                        className="mb-1 inline-flex items-center text-xs text-muted-foreground hover:text-foreground"
                    >
                        <ArrowLeft className="mr-1 h-3.5 w-3.5" />
                        Kembali ke Daftar Ujian
                    </Link>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Hasil &amp; Monitoring — {exam.title}
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {exam.subject_name} • {exam.class_name} •{' '}
                        {attempts.length} peserta
                    </p>
                </div>

                <Button asChild>
                    <a href={`/cbt/exams/${exam.id}/results/export`}>
                        <FileSpreadsheet className="mr-2 h-4 w-4" />
                        Ekspor Excel (.xlsx)
                    </a>
                </Button>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="overflow-x-auto rounded-xl border bg-card">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="p-3">Siswa</th>
                            <th className="p-3">Status</th>
                            <th className="p-3 text-center">Pindah Tab</th>
                            <th className="p-3 text-center">PG / BS</th>
                            <th className="p-3 text-center">Esai</th>
                            <th className="p-3 text-center">Total</th>
                            <th className="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {attempts.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={7}
                                    className="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada peserta yang mengerjakan ujian
                                    ini.
                                </td>
                            </tr>
                        ) : (
                            attempts.map((a) => (
                                <tr key={a.id}>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {a.student_name}
                                        </div>
                                        <div className="font-mono text-xs text-muted-foreground">
                                            {a.student_identifier}
                                        </div>
                                    </td>
                                    <td className="p-3">
                                        <Badge variant="outline">
                                            {a.status}
                                        </Badge>
                                    </td>
                                    <td className="p-3 text-center">
                                        {a.tab_switch_count > 0 ? (
                                            <Badge
                                                variant={
                                                    a.tab_switch_count >=
                                                    exam.max_tab_switches
                                                        ? 'destructive'
                                                        : 'secondary'
                                                }
                                                className="gap-1"
                                            >
                                                <AlertTriangle className="h-3 w-3" />
                                                {a.tab_switch_count}x
                                            </Badge>
                                        ) : (
                                            <span className="text-xs text-muted-foreground">
                                                0
                                            </span>
                                        )}
                                    </td>
                                    <td className="p-3 text-center">
                                        {a.auto_score}
                                    </td>
                                    <td className="p-3 text-center">
                                        {a.manual_score}
                                    </td>
                                    <td className="p-3 text-center font-bold text-primary">
                                        {a.total_score}
                                    </td>
                                    <td className="p-3 text-right">
                                        {canManage &&
                                            a.essay_answers.length > 0 && (
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        openGradeModal(a)
                                                    }
                                                >
                                                    <CheckSquare className="mr-1.5 h-3.5 w-3.5" />
                                                    Koreksi Esai
                                                </Button>
                                            )}
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <Dialog
                open={gradingAttempt !== null}
                onOpenChange={(o) => {
                    if (!o) setGradingAttempt(null);
                }}
            >
                <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            Koreksi Esai — {gradingAttempt?.student_name}
                        </DialogTitle>
                        <DialogDescription>
                            Berikan skor sesuai rubrik untuk setiap jawaban
                            esai.
                        </DialogDescription>
                    </DialogHeader>
                    <div className="space-y-4">
                        {gradingAttempt?.essay_answers.map((ans, idx) => (
                            <form
                                key={ans.id}
                                onSubmit={(e) => submitEssayScore(e, ans.id)}
                                className="space-y-2 rounded-lg border p-3"
                            >
                                <div className="text-xs font-semibold text-muted-foreground">
                                    Esai #{idx + 1} (Maks {ans.max_points} poin)
                                </div>
                                <div className="text-sm font-medium">
                                    {ans.question_text}
                                </div>
                                {ans.rubric && (
                                    <div className="rounded bg-muted/40 p-2 text-xs text-muted-foreground">
                                        Rubrik: {ans.rubric}
                                    </div>
                                )}
                                <div className="rounded border bg-background p-2.5 text-sm">
                                    {ans.answer_text || '(Tidak dijawab)'}
                                </div>
                                <div className="flex items-end gap-2 pt-1">
                                    <div className="w-32 space-y-1">
                                        <Label className="text-xs">Nilai</Label>
                                        <Input
                                            type="number"
                                            step="0.5"
                                            min={0}
                                            max={ans.max_points}
                                            value={scores[ans.id] ?? '0'}
                                            onChange={(e) =>
                                                setScores((prev) => ({
                                                    ...prev,
                                                    [ans.id]: e.target.value,
                                                }))
                                            }
                                            required
                                        />
                                    </div>
                                    <Button type="submit" size="sm">
                                        Simpan Nilai
                                    </Button>
                                </div>
                            </form>
                        ))}
                    </div>
                    <DialogFooter>
                        <Button
                            variant="outline"
                            onClick={() => setGradingAttempt(null)}
                        >
                            Tutup
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </div>
    );
}

CbtExamResultsPage.layout = {
    breadcrumbs,
};
