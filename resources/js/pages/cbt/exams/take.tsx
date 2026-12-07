import { Head, router } from '@inertiajs/react';
import { AlertTriangle, CheckCircle2, Clock, Send } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';

type ExamQuestion = {
    id: number;
    type: 'multiple_choice' | 'true_false' | 'essay';
    question_text: string;
    options: { key: string; text: string }[];
    points: number;
};

type Props = {
    exam: {
        id: number;
        title: string;
        duration_minutes: number;
        max_tab_switches: number;
    };
    attempt: {
        id: number;
        remaining_seconds: number;
        tab_switch_count: number;
    };
    questions: ExamQuestion[];
    savedAnswers: Record<string, string>;
};

export default function CbtTakeExamPage({
    exam,
    attempt,
    questions,
    savedAnswers,
}: Props) {
    const [currentIdx, setCurrentIdx] = useState(0);
    const [answers, setAnswers] = useState<Record<number, string>>(() => {
        const init: Record<number, string> = {};
        for (const [k, v] of Object.entries(savedAnswers)) {
            init[Number(k)] = v;
        }
        return init;
    });
    const [remaining, setRemaining] = useState(attempt.remaining_seconds);
    const [tabSwitches, setTabSwitches] = useState(attempt.tab_switch_count);
    const [saveState, setSaveState] = useState<'idle' | 'saving' | 'saved'>(
        'idle',
    );
    const [submitting, setSubmitting] = useState(false);
    const submittedRef = useRef(false);

    const getCsrfToken = () =>
        document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
            ?.content ?? '';

    const submitExam = useCallback(() => {
        if (submittedRef.current) return;
        submittedRef.current = true;
        setSubmitting(true);
        router.post(`/cbt/attempts/${attempt.id}/submit`);
    }, [attempt.id]);

    // Countdown timer
    useEffect(() => {
        const interval = window.setInterval(() => {
            setRemaining((prev) => {
                if (prev <= 1) {
                    window.clearInterval(interval);
                    submitExam();
                    return 0;
                }
                return prev - 1;
            });
        }, 1000);
        return () => window.clearInterval(interval);
    }, [submitExam]);

    // Anti-cheat tab switch detection
    useEffect(() => {
        const reportViolation = (reason: string) => {
            if (submittedRef.current) return;
            void fetch(`/cbt/attempts/${attempt.id}/violation`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': getCsrfToken(),
                },
                body: JSON.stringify({ reason }),
            })
                .then((res) => res.json())
                .then((data: { tab_switch_count?: number }) => {
                    if (typeof data.tab_switch_count === 'number') {
                        setTabSwitches(data.tab_switch_count);
                    }
                })
                .catch(() => {});
        };

        const handleVisibility = () => {
            if (document.hidden) {
                reportViolation('Pindah tab / minimize browser');
            }
        };

        document.addEventListener('visibilitychange', handleVisibility);
        return () =>
            document.removeEventListener('visibilitychange', handleVisibility);
    }, [attempt.id]);

    const autoSave = (questionId: number, value: string) => {
        setAnswers((prev) => ({ ...prev, [questionId]: value }));
        setSaveState('saving');
        void fetch(`/cbt/attempts/${attempt.id}/answer`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                question_id: questionId,
                answer_text: value,
            }),
        })
            .then(() => setSaveState('saved'))
            .catch(() => setSaveState('idle'));
    };

    const formatTime = (sec: number) => {
        const h = Math.floor(sec / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        const pad = (n: number) => String(n).padStart(2, '0');
        return h > 0 ? `${pad(h)}:${pad(m)}:${pad(s)}` : `${pad(m)}:${pad(s)}`;
    };

    const activeQuestion = questions[currentIdx];
    const answeredCount = questions.filter(
        (q) => (answers[q.id] ?? '').trim() !== '',
    ).length;

    return (
        <div className="min-h-screen bg-background text-foreground">
            <Head title={`Ujian: ${exam.title}`} />

            <header className="sticky top-0 z-20 border-b bg-card px-4 py-3 shadow-xs">
                <div className="mx-auto flex max-w-4xl flex-wrap items-center justify-between gap-2">
                    <div className="min-w-0">
                        <div className="truncate font-semibold">
                            {exam.title}
                        </div>
                        <div className="text-xs text-muted-foreground">
                            Terjawab {answeredCount} / {questions.length} soal
                            {saveState === 'saving'
                                ? ' • Menyimpan...'
                                : saveState === 'saved'
                                  ? ' • Tersimpan otomatis'
                                  : ''}
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        {tabSwitches > 0 && (
                            <Badge variant="destructive" className="gap-1">
                                <AlertTriangle className="h-3 w-3" />
                                Pindah Tab: {tabSwitches}/
                                {exam.max_tab_switches}
                            </Badge>
                        )}
                        <Badge
                            variant={
                                remaining < 300 ? 'destructive' : 'default'
                            }
                            className="gap-1 px-3 py-1 font-mono text-sm"
                        >
                            <Clock className="h-3.5 w-3.5" />
                            {formatTime(remaining)}
                        </Badge>
                    </div>
                </div>
            </header>

            <main className="mx-auto grid max-w-4xl gap-5 p-4 lg:grid-cols-4">
                <div className="space-y-4 lg:col-span-3">
                    {activeQuestion ? (
                        <div className="rounded-xl border bg-card p-5">
                            <div className="mb-3 flex items-center justify-between">
                                <Badge variant="outline">
                                    Soal {currentIdx + 1} dari{' '}
                                    {questions.length}
                                </Badge>
                                <span className="text-xs text-muted-foreground">
                                    {activeQuestion.points} poin
                                </span>
                            </div>

                            <p className="mb-5 text-base leading-relaxed whitespace-pre-wrap">
                                {activeQuestion.question_text}
                            </p>

                            {activeQuestion.type === 'essay' ? (
                                <textarea
                                    rows={6}
                                    value={answers[activeQuestion.id] ?? ''}
                                    onChange={(e) =>
                                        autoSave(
                                            activeQuestion.id,
                                            e.target.value,
                                        )
                                    }
                                    className="w-full rounded-lg border border-input bg-background p-3 text-sm"
                                    placeholder="Ketik jawaban uraian Anda di sini..."
                                />
                            ) : (
                                <div className="space-y-2.5">
                                    {activeQuestion.options.map((opt) => {
                                        const selected =
                                            (answers[activeQuestion.id] ??
                                                '') === opt.key;
                                        return (
                                            <button
                                                key={opt.key}
                                                type="button"
                                                onClick={() =>
                                                    autoSave(
                                                        activeQuestion.id,
                                                        opt.key,
                                                    )
                                                }
                                                className={`flex w-full items-start gap-3 rounded-lg border p-3 text-left text-sm transition-colors ${
                                                    selected
                                                        ? 'border-primary bg-primary/10 font-medium'
                                                        : 'hover:bg-muted/50'
                                                }`}
                                            >
                                                <span className="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full border font-mono text-xs font-bold">
                                                    {opt.key.toUpperCase()}
                                                </span>
                                                <span className="flex-1">
                                                    {opt.text}
                                                </span>
                                                {selected && (
                                                    <CheckCircle2 className="h-4 w-4 shrink-0 text-primary" />
                                                )}
                                            </button>
                                        );
                                    })}
                                </div>
                            )}

                            <div className="mt-6 flex items-center justify-between border-t pt-4">
                                <Button
                                    variant="outline"
                                    disabled={currentIdx === 0}
                                    onClick={() =>
                                        setCurrentIdx((i) => Math.max(0, i - 1))
                                    }
                                >
                                    Sebelumnya
                                </Button>

                                {currentIdx < questions.length - 1 ? (
                                    <Button
                                        onClick={() =>
                                            setCurrentIdx((i) =>
                                                Math.min(
                                                    questions.length - 1,
                                                    i + 1,
                                                ),
                                            )
                                        }
                                    >
                                        Berikutnya
                                    </Button>
                                ) : (
                                    <Button
                                        disabled={submitting}
                                        onClick={() => {
                                            if (
                                                confirm(
                                                    'Kumpulkan semua jawaban ujian sekarang?',
                                                )
                                            ) {
                                                submitExam();
                                            }
                                        }}
                                    >
                                        <Send className="mr-1.5 h-4 w-4" />
                                        Kumpulkan Ujian
                                    </Button>
                                )}
                            </div>
                        </div>
                    ) : (
                        <div className="rounded-xl border p-8 text-center text-sm text-muted-foreground">
                            Tidak ada soal pada ujian ini.
                        </div>
                    )}
                </div>

                <aside className="space-y-4">
                    <div className="rounded-xl border bg-card p-4">
                        <div className="mb-3 text-xs font-semibold text-muted-foreground uppercase">
                            Navigasi Soal
                        </div>
                        <div className="grid grid-cols-5 gap-1.5">
                            {questions.map((q, idx) => {
                                const filled =
                                    (answers[q.id] ?? '').trim() !== '';
                                return (
                                    <button
                                        key={q.id}
                                        type="button"
                                        onClick={() => setCurrentIdx(idx)}
                                        className={`h-8 rounded border font-mono text-xs font-semibold ${
                                            idx === currentIdx
                                                ? 'border-primary bg-primary text-primary-foreground'
                                                : filled
                                                  ? 'border-emerald-400 bg-emerald-50 text-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-200'
                                                  : 'bg-background hover:bg-muted'
                                        }`}
                                    >
                                        {idx + 1}
                                    </button>
                                );
                            })}
                        </div>
                        <Button
                            variant="destructive"
                            size="sm"
                            className="mt-4 w-full"
                            disabled={submitting}
                            onClick={() => {
                                if (
                                    confirm(
                                        'Akhiri dan kumpulkan jawaban ujian sekarang?',
                                    )
                                ) {
                                    submitExam();
                                }
                            }}
                        >
                            Selesai &amp; Kumpulkan
                        </Button>
                    </div>
                </aside>
            </main>
        </div>
    );
}
