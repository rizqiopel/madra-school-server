import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Bot,
    Check,
    Copy,
    MessageSquarePlus,
    Send,
    Settings2,
    ShieldCheck,
    Sparkles,
    Trash2,
    Wrench,
} from 'lucide-react';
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
import { Spinner } from '@/components/ui/spinner';
import type { BreadcrumbItem } from '@/types';

type ConversationSummary = {
    id: number;
    title: string;
    model: string | null;
    last_message_at: string | null;
};

type MessageItem = {
    id: number;
    role: string;
    content: string;
    tools_used: string[];
    pii_redacted: boolean;
    created_at: string;
};

type Props = {
    aiConfig: {
        enabled: boolean;
        provider: string;
        model: string;
        is_local: boolean;
        redact_pii: boolean;
    };
    conversations: ConversationSummary[];
    activeConversation: {
        id: number;
        title: string;
    } | null;
    messages: MessageItem[];
    availableTools: string[];
    canConfigureAi: boolean;
    status?: string;
    error?: string;
};

const QUICK_PROMPTS = [
    {
        label: 'Ringkas Kondisi Madrasah',
        prompt: 'Berikan ringkasan singkat profil madrasah, jumlah siswa/GTK, kehadiran hari ini, dan agenda terdekat.',
    },
    {
        label: 'Draf Surat Undangan Rapat',
        prompt: 'Buatkan draf surat dinas undangan rapat dewan guru membahas persiapan ujian semester ganjil (format formal Kemenag, siap disalin ke Surat Keluar).',
    },
    {
        label: 'Ringkas Disposisi & Surat',
        prompt: 'Ringkas surat masuk/keluar bulan ini, layanan surat yang menunggu, dan disposisi saya yang belum selesai.',
    },
    {
        label: 'Buat 5 Draf Soal CBT',
        prompt: 'Buatkan 5 draf soal pilihan ganda (A-D + kunci jawaban) mata pelajaran Fiqih kelas VII MTs tentang Thaharah dalam format rapi siap diimpor ke Bank Soal.',
    },
];

export default function AiAssistantPage({
    aiConfig,
    conversations,
    activeConversation,
    messages,
    availableTools,
    canConfigureAi,
    status,
    error,
}: Props) {
    const [copiedId, setCopiedId] = useState<number | null>(null);

    const form = useForm({
        conversation_id: activeConversation?.id ?? null,
        prompt: '',
    });

    const handleSend = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!form.data.prompt.trim()) {
            return;
        }
        form.post('/ai/send', {
            preserveScroll: true,
            onSuccess: () => form.setData('prompt', ''),
        });
    };

    const handleNewConversation = () => {
        router.post('/ai/conversations', {}, { preserveScroll: true });
    };

    const handleDeleteConversation = (id: number) => {
        router.delete(`/ai/conversations/${id}`, { preserveScroll: true });
    };

    const copyContent = async (id: number, text: string) => {
        try {
            await navigator.clipboard.writeText(text);
            setCopiedId(id);
            setTimeout(() => setCopiedId(null), 2000);
        } catch {
            // Clipboard may be unavailable on non-HTTPS LAN browsers.
        }
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Asisten AI MADRA" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Sparkles className="h-6 w-6 text-primary" />
                        Asisten AI MADRA
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Asisten produktivitas RBAC-aware (read-only tools &amp;
                        Human-in-the-Loop). Tidak pernah mengubah data madrasah
                        secara otomatis.
                    </p>
                </div>
                <div className="flex flex-wrap items-center gap-2">
                    <Badge variant={aiConfig.enabled ? 'default' : 'secondary'}>
                        {aiConfig.enabled
                            ? `${aiConfig.provider} • ${aiConfig.model}`
                            : 'Belum Aktif'}
                    </Badge>
                    {canConfigureAi && (
                        <Button variant="outline" size="sm" asChild>
                            <Link href="/system/ai">
                                <Settings2 className="mr-1.5 h-4 w-4" />
                                Pengaturan AI
                            </Link>
                        </Button>
                    )}
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {error && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    {error}
                </div>
            )}

            {!aiConfig.enabled ? (
                <Card>
                    <CardHeader>
                        <CardTitle className="flex items-center gap-2">
                            <Bot className="h-5 w-5 text-muted-foreground" />
                            Modul Asisten AI Sedang Nonaktif
                        </CardTitle>
                        <CardDescription>
                            Sesuai arsitektur offline-first MADRA, modul AI
                            bersifat opsional dan nonaktif secara default.
                        </CardDescription>
                    </CardHeader>
                    <CardContent className="space-y-3 text-sm text-muted-foreground">
                        <p>
                            Admin Madrasah dapat mengaktifkan Asisten AI dengan
                            menghubungkan Local LLM (Ollama di PC/LAN) maupun
                            API Key Cloud BYOK (OpenAI / Gemini / OpenRouter /
                            Groq).
                        </p>
                        {canConfigureAi && (
                            <Button asChild>
                                <Link href="/system/ai">
                                    <Settings2 className="mr-2 h-4 w-4" />
                                    Konfigurasi &amp; Aktifkan AI
                                </Link>
                            </Button>
                        )}
                    </CardContent>
                </Card>
            ) : (
                <div className="grid gap-6 lg:grid-cols-4">
                    <Card className="lg:col-span-1">
                        <CardHeader className="pb-3">
                            <div className="flex items-center justify-between gap-2">
                                <CardTitle className="text-base">
                                    Percakapan
                                </CardTitle>
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={handleNewConversation}
                                >
                                    <MessageSquarePlus className="mr-1 h-3.5 w-3.5" />
                                    Baru
                                </Button>
                            </div>
                        </CardHeader>
                        <CardContent className="space-y-2">
                            {conversations.length === 0 ? (
                                <p className="text-xs text-muted-foreground">
                                    Belum ada riwayat. Mulai dengan mengirim
                                    pertanyaan atau pilih template cepat.
                                </p>
                            ) : (
                                conversations.map((conv) => (
                                    <div
                                        key={conv.id}
                                        className={`flex items-center justify-between gap-1 rounded-md border px-2.5 py-2 text-xs ${
                                            activeConversation?.id === conv.id
                                                ? 'border-primary bg-primary/5 font-medium'
                                                : 'hover:bg-muted/60'
                                        }`}
                                    >
                                        <Link
                                            href={`/ai/assistant?conversation_id=${conv.id}`}
                                            className="min-w-0 flex-1 truncate"
                                        >
                                            <div className="truncate">
                                                {conv.title}
                                            </div>
                                            {conv.last_message_at && (
                                                <div className="text-[11px] text-muted-foreground">
                                                    {conv.last_message_at}
                                                </div>
                                            )}
                                        </Link>
                                        <Button
                                            type="button"
                                            size="icon"
                                            variant="ghost"
                                            className="h-7 w-7 shrink-0 text-muted-foreground hover:text-destructive"
                                            onClick={() =>
                                                handleDeleteConversation(
                                                    conv.id,
                                                )
                                            }
                                        >
                                            <Trash2 className="h-3.5 w-3.5" />
                                        </Button>
                                    </div>
                                ))
                            )}

                            <div className="border-t pt-3">
                                <div className="mb-1.5 flex items-center gap-1 text-xs font-medium text-muted-foreground">
                                    <Wrench className="h-3.5 w-3.5" />
                                    Tool RBAC Aktif ({availableTools.length})
                                </div>
                                <div className="flex flex-wrap gap-1">
                                    {availableTools.map((tool) => (
                                        <Badge
                                            key={tool}
                                            variant="outline"
                                            className="font-mono text-[10px]"
                                        >
                                            {tool}
                                        </Badge>
                                    ))}
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    <Card className="flex flex-col lg:col-span-3">
                        <CardHeader className="border-b pb-3">
                            <div className="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <CardTitle className="text-base">
                                        {activeConversation?.title ??
                                            'Percakapan Baru'}
                                    </CardTitle>
                                    <CardDescription className="text-xs">
                                        {aiConfig.is_local
                                            ? 'Mode Local LLM (100% di jaringan lokal)'
                                            : aiConfig.redact_pii
                                              ? 'Mode Cloud BYOK dengan Redaksi PII Otomatis aktif'
                                              : 'Mode Cloud BYOK'}
                                    </CardDescription>
                                </div>
                                {!aiConfig.is_local && aiConfig.redact_pii && (
                                    <Badge
                                        variant="secondary"
                                        className="gap-1 text-xs"
                                    >
                                        <ShieldCheck className="h-3.5 w-3.5 text-sky-600" />
                                        Redaksi PII Aktif
                                    </Badge>
                                )}
                            </div>
                        </CardHeader>

                        <CardContent className="flex flex-1 flex-col gap-4 pt-4">
                            <div className="flex flex-wrap gap-2">
                                {QUICK_PROMPTS.map((item) => (
                                    <Button
                                        key={item.label}
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        className="text-xs"
                                        onClick={() =>
                                            form.setData('prompt', item.prompt)
                                        }
                                    >
                                        <Sparkles className="mr-1.5 h-3 w-3 text-primary" />
                                        {item.label}
                                    </Button>
                                ))}
                            </div>

                            <div className="flex max-h-[460px] min-h-[260px] flex-col gap-3 overflow-y-auto rounded-lg border bg-muted/20 p-3">
                                {messages.length === 0 ? (
                                    <div className="m-auto max-w-md text-center text-sm text-muted-foreground">
                                        Ajukan pertanyaan tentang data madrasah
                                        (kehadiran, persuratan, agenda,
                                        keuangan/sarpras sesuai role) atau klik
                                        salah satu tombol cepat di atas.
                                    </div>
                                ) : (
                                    messages.map((msg) => (
                                        <div
                                            key={msg.id}
                                            className={`flex flex-col gap-1 rounded-lg p-3 text-sm ${
                                                msg.role === 'user'
                                                    ? 'ml-8 bg-primary text-primary-foreground'
                                                    : 'mr-8 border bg-background'
                                            }`}
                                        >
                                            <div className="flex items-center justify-between gap-2 text-[11px] opacity-80">
                                                <span className="font-semibold">
                                                    {msg.role === 'user'
                                                        ? 'Anda'
                                                        : 'Asisten AI MADRA'}
                                                </span>
                                                <div className="flex items-center gap-2">
                                                    {msg.role ===
                                                        'assistant' && (
                                                        <button
                                                            type="button"
                                                            onClick={() =>
                                                                copyContent(
                                                                    msg.id,
                                                                    msg.content,
                                                                )
                                                            }
                                                            className="inline-flex items-center gap-1 hover:underline"
                                                        >
                                                            {copiedId ===
                                                            msg.id ? (
                                                                <>
                                                                    <Check className="h-3 w-3 text-emerald-600" />
                                                                    Tersalin
                                                                </>
                                                            ) : (
                                                                <>
                                                                    <Copy className="h-3 w-3" />
                                                                    Salin
                                                                </>
                                                            )}
                                                        </button>
                                                    )}
                                                    <span>
                                                        {msg.created_at}
                                                    </span>
                                                </div>
                                            </div>
                                            <div className="whitespace-pre-wrap">
                                                {msg.content}
                                            </div>
                                            {msg.tools_used.length > 0 && (
                                                <div className="mt-1 flex flex-wrap gap-1">
                                                    {msg.tools_used.map(
                                                        (tool) => (
                                                            <Badge
                                                                key={tool}
                                                                variant="secondary"
                                                                className="font-mono text-[10px]"
                                                            >
                                                                tool: {tool}
                                                            </Badge>
                                                        ),
                                                    )}
                                                </div>
                                            )}
                                        </div>
                                    ))
                                )}
                            </div>

                            <form onSubmit={handleSend} className="space-y-2">
                                <textarea
                                    rows={3}
                                    value={form.data.prompt}
                                    onChange={(e) =>
                                        form.setData('prompt', e.target.value)
                                    }
                                    placeholder="Tulis pertanyaan atau instruksi draf di sini..."
                                    disabled={form.processing}
                                    className="flex min-h-[80px] w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs placeholder:text-muted-foreground focus-visible:ring-1 focus-visible:ring-ring focus-visible:outline-none disabled:cursor-not-allowed disabled:opacity-50"
                                />
                                <div className="flex items-center justify-between">
                                    <span className="text-xs text-muted-foreground">
                                        Periksa kembali setiap draf sebelum
                                        diterbitkan.
                                    </span>
                                    <Button
                                        type="submit"
                                        disabled={
                                            form.processing ||
                                            !form.data.prompt.trim()
                                        }
                                    >
                                        {form.processing ? (
                                            <Spinner className="mr-2 h-4 w-4" />
                                        ) : (
                                            <Send className="mr-2 h-4 w-4" />
                                        )}
                                        Kirim
                                    </Button>
                                </div>
                            </form>
                        </CardContent>
                    </Card>
                </div>
            )}
        </div>
    );
}

AiAssistantPage.layout = {
    breadcrumbs: [
        {
            title: 'Asisten AI',
            href: '/ai/assistant',
        },
    ] satisfies BreadcrumbItem[],
};
