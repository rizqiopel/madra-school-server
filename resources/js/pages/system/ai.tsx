import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Bot,
    CheckCircle2,
    Plug,
    ShieldCheck,
    Sparkles,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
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
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Spinner } from '@/components/ui/spinner';
import type { BreadcrumbItem } from '@/types';

type AiConfig = {
    enabled: boolean;
    provider: string;
    base_url: string;
    model: string;
    has_api_key: boolean;
    redact_pii: boolean;
    max_tokens: number;
    timeout: number;
    is_local: boolean;
};

type PresetInfo = {
    label: string;
    base_url: string;
    default_model: string;
    is_local: boolean;
};

type Props = {
    config: AiConfig;
    presets: Record<string, PresetInfo>;
    status?: string;
    error?: string;
};

export default function AiSettingsPage({
    config,
    presets,
    status,
    error,
}: Props) {
    const [testing, setTesting] = useState(false);

    const form = useForm({
        enabled: config.enabled,
        provider: config.provider,
        base_url: config.base_url,
        model: config.model,
        api_key: '',
        clear_api_key: false,
        redact_pii: config.redact_pii,
        max_tokens: config.max_tokens,
        timeout: config.timeout,
    });

    const selectedPreset = presets[form.data.provider];

    const handleProviderChange = (providerKey: string) => {
        const preset = presets[providerKey];
        form.setData((prev) => ({
            ...prev,
            provider: providerKey,
            base_url: preset ? preset.base_url : prev.base_url,
            model: preset ? preset.default_model : prev.model,
        }));
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        form.post('/system/ai', {
            preserveScroll: true,
            onSuccess: () => {
                form.setData((prev) => ({
                    ...prev,
                    api_key: '',
                    clear_api_key: false,
                }));
            },
        });
    };

    const handleTestConnection = () => {
        setTesting(true);
        router.post(
            '/system/ai/test',
            {},
            {
                preserveScroll: true,
                onFinish: () => setTesting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Pengaturan Asisten AI" />

            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Bot className="h-6 w-6 text-primary" />
                        Pengaturan Asisten AI (Add-on Opsional)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Hubungkan Local LLM (Ollama / LM Studio di LAN) atau
                        provider Cloud BYOK OpenAI-compatible. Fitur inti MADRA
                        tetap 100% offline-first saat AI nonaktif.
                    </p>
                </div>
                <div className="flex items-center gap-2">
                    <Badge variant={config.enabled ? 'default' : 'secondary'}>
                        {config.enabled ? 'AI Aktif' : 'AI Nonaktif (Default)'}
                    </Badge>
                    <Button variant="outline" size="sm" asChild>
                        <Link href="/ai/assistant">
                            <Sparkles className="mr-1.5 h-4 w-4" />
                            Buka Asisten AI
                        </Link>
                    </Button>
                </div>
            </div>

            {status && (
                <div className="flex items-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-3 text-sm text-emerald-900 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-200">
                    <CheckCircle2 className="h-4 w-4 shrink-0" />
                    <span>{status}</span>
                </div>
            )}

            {error && (
                <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    {error}
                </div>
            )}

            <Card>
                <CardHeader>
                    <CardTitle>Konfigurasi Provider Pluggable</CardTitle>
                    <CardDescription>
                        API key disimpan terenkripsi di database lokal. Gunakan
                        Ollama di PC/LAN untuk privasi penuh tanpa internet.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <form onSubmit={handleSubmit} className="space-y-5">
                        <div className="flex items-center space-x-2 rounded-lg border p-3">
                            <Checkbox
                                id="ai_enabled"
                                checked={form.data.enabled}
                                onCheckedChange={(checked) =>
                                    form.setData('enabled', checked === true)
                                }
                            />
                            <div className="grid gap-0.5 leading-none">
                                <Label
                                    htmlFor="ai_enabled"
                                    className="cursor-pointer font-medium"
                                >
                                    Aktifkan Modul Asisten AI untuk Staf &amp;
                                    Guru
                                </Label>
                                <p className="text-xs text-muted-foreground">
                                    Jika dinonaktifkan, seluruh sistem MADRA
                                    berjalan tanpa pemanggilan endpoint AI sama
                                    sekali.
                                </p>
                            </div>
                        </div>

                        <div className="grid gap-4 md:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Preset Provider</Label>
                                <Select
                                    value={form.data.provider}
                                    onValueChange={handleProviderChange}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {Object.entries(presets).map(
                                            ([key, item]) => (
                                                <SelectItem
                                                    key={key}
                                                    value={key}
                                                >
                                                    {item.label}
                                                </SelectItem>
                                            ),
                                        )}
                                    </SelectContent>
                                </Select>
                                <InputError message={form.errors.provider} />
                            </div>

                            <div className="min-w-0 space-y-1.5">
                                <Label htmlFor="ai_model">Nama Model</Label>
                                <Input
                                    id="ai_model"
                                    value={form.data.model}
                                    onChange={(e) =>
                                        form.setData('model', e.target.value)
                                    }
                                    placeholder="llama3.2 / gpt-4o-mini / gemini-2.5-flash"
                                />
                                <InputError message={form.errors.model} />
                            </div>

                            <div className="min-w-0 space-y-1.5 md:col-span-2">
                                <Label htmlFor="ai_base_url">
                                    Base URL (OpenAI-Compatible)
                                </Label>
                                <Input
                                    id="ai_base_url"
                                    value={form.data.base_url}
                                    onChange={(e) =>
                                        form.setData('base_url', e.target.value)
                                    }
                                    placeholder="http://127.0.0.1:11434/v1"
                                />
                                <InputError message={form.errors.base_url} />
                            </div>

                            <div className="min-w-0 space-y-1.5 md:col-span-2">
                                <Label htmlFor="ai_api_key">
                                    API Key{' '}
                                    {config.has_api_key && (
                                        <span className="text-xs text-emerald-600">
                                            (tersimpan terenkripsi)
                                        </span>
                                    )}
                                    {selectedPreset?.is_local && (
                                        <span className="text-xs text-muted-foreground">
                                            {' '}
                                            — opsional untuk Ollama/LM Studio
                                            lokal
                                        </span>
                                    )}
                                </Label>
                                <div className="flex flex-wrap gap-2">
                                    <Input
                                        id="ai_api_key"
                                        type="password"
                                        className="flex-1"
                                        value={form.data.api_key}
                                        onChange={(e) =>
                                            form.setData(
                                                'api_key',
                                                e.target.value,
                                            )
                                        }
                                        placeholder={
                                            config.has_api_key
                                                ? 'Kosongkan jika tidak ingin mengubah API key'
                                                : 'sk-... atau API key provider Anda'
                                        }
                                    />
                                    {config.has_api_key && (
                                        <Button
                                            type="button"
                                            variant={
                                                form.data.clear_api_key
                                                    ? 'destructive'
                                                    : 'outline'
                                            }
                                            size="sm"
                                            onClick={() =>
                                                form.setData(
                                                    'clear_api_key',
                                                    !form.data.clear_api_key,
                                                )
                                            }
                                        >
                                            <Trash2 className="mr-1.5 h-3.5 w-3.5" />
                                            {form.data.clear_api_key
                                                ? 'Akan Dihapus Saat Simpan'
                                                : 'Hapus Key'}
                                        </Button>
                                    )}
                                </div>
                                <InputError message={form.errors.api_key} />
                            </div>

                            <div className="min-w-0 space-y-1.5">
                                <Label htmlFor="ai_max_tokens">
                                    Maksimum Token Respons (256–4096)
                                </Label>
                                <Input
                                    id="ai_max_tokens"
                                    type="number"
                                    min={256}
                                    max={4096}
                                    value={form.data.max_tokens}
                                    onChange={(e) =>
                                        form.setData(
                                            'max_tokens',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                                <InputError message={form.errors.max_tokens} />
                            </div>

                            <div className="min-w-0 space-y-1.5">
                                <Label htmlFor="ai_timeout">
                                    Timeout Request (detik, 10–120)
                                </Label>
                                <Input
                                    id="ai_timeout"
                                    type="number"
                                    min={10}
                                    max={120}
                                    value={form.data.timeout}
                                    onChange={(e) =>
                                        form.setData(
                                            'timeout',
                                            Number(e.target.value),
                                        )
                                    }
                                />
                                <InputError message={form.errors.timeout} />
                            </div>
                        </div>

                        <div className="flex items-start space-x-2 rounded-lg border border-sky-200 bg-sky-50/70 p-3 dark:border-sky-900 dark:bg-sky-950/30">
                            <Checkbox
                                id="ai_redact_pii"
                                checked={form.data.redact_pii}
                                onCheckedChange={(checked) =>
                                    form.setData('redact_pii', checked === true)
                                }
                            />
                            <div className="grid gap-0.5 leading-none">
                                <Label
                                    htmlFor="ai_redact_pii"
                                    className="flex cursor-pointer items-center gap-1.5 font-medium"
                                >
                                    <ShieldCheck className="h-4 w-4 text-sky-600" />
                                    Aktifkan Redaksi PII Otomatis untuk Provider
                                    Cloud
                                </Label>
                                <p className="text-xs text-muted-foreground">
                                    NIK 16 digit, nomor HP (+62/08), dan alamat
                                    email disamarkan otomatis sebelum dikirim ke
                                    API eksternal.
                                </p>
                            </div>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <Button type="submit" disabled={form.processing}>
                                {form.processing && (
                                    <Spinner className="mr-2 h-4 w-4" />
                                )}
                                Simpan Pengaturan AI
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={handleTestConnection}
                                disabled={testing}
                            >
                                {testing ? (
                                    <Spinner className="mr-2 h-4 w-4" />
                                ) : (
                                    <Plug className="mr-2 h-4 w-4" />
                                )}
                                Tes Koneksi Provider
                            </Button>
                        </div>
                    </form>
                </CardContent>
            </Card>
        </div>
    );
}

AiSettingsPage.layout = {
    breadcrumbs: [
        {
            title: 'Pengaturan AI',
            href: '/system/ai',
        },
    ] satisfies BreadcrumbItem[],
};
