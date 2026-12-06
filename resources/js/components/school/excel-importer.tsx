import { router } from '@inertiajs/react';
import { Download, FileSpreadsheet, Upload } from 'lucide-react';
import { useState } from 'react';
import type { ChangeEvent } from 'react';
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
import {
    commit as excelCommit,
    exportMethod as excelExport,
    preview as excelPreview,
    template as excelTemplate,
} from '@/routes/master/excel';

type PreviewResponse = {
    total: number;
    valid_count: number;
    error_count: number;
    sheets_read: number;
    detected_format: 'emis' | 'madra';
    classes_detected: string[];
    valid_rows: Record<string, string | null>[];
    error_rows: {
        row: number;
        sheet?: string;
        errors: string[];
        raw: Record<string, string>;
    }[];
};

type Props = {
    type: 'teachers' | 'students' | 'subjects';
    label: string;
};

export function ExcelImporter({ type, label }: Props) {
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(false);
    const [committing, setCommitting] = useState(false);
    const [uploadError, setUploadError] = useState<string | null>(null);
    const [previewData, setPreviewData] = useState<PreviewResponse | null>(
        null,
    );

    const handleFileChange = async (e: ChangeEvent<HTMLInputElement>) => {
        const file = e.target.files?.[0];
        if (!file) return;

        setLoading(true);
        setUploadError(null);
        setPreviewData(null);

        try {
            const formData = new FormData();
            formData.append('file', file);

            const csrfToken =
                document
                    .querySelector<HTMLMetaElement>('meta[name="csrf-token"]')
                    ?.getAttribute('content') ?? '';

            const response = await fetch(excelPreview.url(type), {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: formData,
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => null);
                setUploadError(
                    payload?.message ??
                        'Gagal membaca file Excel. Pastikan format .xlsx valid.',
                );
                return;
            }

            const json = (await response.json()) as PreviewResponse;
            setPreviewData(json);
        } catch {
            setUploadError('Terjadi kesalahan jaringan saat memproses file.');
        } finally {
            setLoading(false);
            e.target.value = '';
        }
    };

    const handleCommit = () => {
        if (!previewData || previewData.valid_rows.length === 0) return;

        setCommitting(true);
        router.post(
            excelCommit.url(type),
            { rows: previewData.valid_rows },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setOpen(false);
                    setPreviewData(null);
                },
                onFinish: () => setCommitting(false),
            },
        );
    };

    return (
        <>
            <Button variant="outline" asChild>
                <a href={excelExport.url(type)}>
                    <Download className="mr-2 h-4 w-4" />
                    Ekspor Excel
                </a>
            </Button>

            <Button
                type="button"
                variant="outline"
                onClick={() => {
                    setPreviewData(null);
                    setUploadError(null);
                    setOpen(true);
                }}
            >
                <Upload className="mr-2 h-4 w-4" />
                Impor Excel
            </Button>

            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent className="max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>Impor Data {label} (.xlsx)</DialogTitle>
                        <DialogDescription>
                            Mendukung unggah langsung file export{' '}
                            <strong>EMIS 4.0</strong> (multi-sheet) maupun
                            template resmi MADRA.
                        </DialogDescription>
                    </DialogHeader>

                    <div className="space-y-4">
                        <div className="flex flex-wrap items-center justify-between gap-2 rounded-lg border bg-muted/40 p-3">
                            <div className="flex items-center gap-2 text-sm">
                                <FileSpreadsheet className="h-4 w-4 text-primary" />
                                <span>
                                    {type === 'students'
                                        ? 'File EMIS Siswa akan otomatis membuat rombel & menautkan orang tua/wali'
                                        : type === 'teachers'
                                          ? 'File EMIS GTK (sheet Guru & Tendik) otomatis dibaca sekaligus'
                                          : 'Gunakan template resmi (kode, nama, kelompok, kkm) untuk impor massal'}
                                </span>
                            </div>
                            <Button variant="outline" size="sm" asChild>
                                <a href={excelTemplate.url(type)}>
                                    <Download className="mr-1.5 h-3.5 w-3.5" />
                                    Unduh Template .xlsx
                                </a>
                            </Button>
                        </div>

                        <div>
                            <input
                                type="file"
                                accept=".xlsx"
                                onChange={handleFileChange}
                                disabled={loading}
                                className="block w-full text-sm file:mr-3 file:rounded-md file:border file:border-input file:bg-background file:px-3 file:py-1.5 file:text-sm file:font-medium hover:file:bg-accent"
                            />
                        </div>

                        {loading && (
                            <p className="text-sm text-muted-foreground">
                                Memeriksa baris Excel...
                            </p>
                        )}

                        {uploadError && (
                            <div className="rounded-lg border border-destructive/40 bg-destructive/10 px-3 py-2 text-sm text-destructive">
                                {uploadError}
                            </div>
                        )}

                        {previewData && (
                            <div className="space-y-3">
                                <div className="flex flex-wrap items-center gap-2 text-sm">
                                    <Badge variant="outline">
                                        Format:{' '}
                                        {previewData.detected_format === 'emis'
                                            ? 'EMIS 4.0'
                                            : 'Template MADRA'}
                                    </Badge>
                                    <Badge variant="secondary">
                                        {previewData.sheets_read} Sheet •{' '}
                                        {previewData.total} baris
                                    </Badge>
                                    <Badge>
                                        Valid: {previewData.valid_count}
                                    </Badge>
                                    {previewData.error_count > 0 && (
                                        <Badge variant="destructive">
                                            Error: {previewData.error_count}
                                        </Badge>
                                    )}
                                </div>

                                {previewData.classes_detected.length > 0 && (
                                    <div className="rounded-lg border bg-muted/30 p-3 text-xs">
                                        <p className="mb-1.5 font-medium">
                                            Rombel terdeteksi (otomatis dibuat
                                            &amp; diisi pada periode aktif):
                                        </p>
                                        <div className="flex flex-wrap gap-1.5">
                                            {previewData.classes_detected.map(
                                                (cls) => (
                                                    <Badge
                                                        key={cls}
                                                        variant="secondary"
                                                    >
                                                        {cls}
                                                    </Badge>
                                                ),
                                            )}
                                        </div>
                                    </div>
                                )}

                                {previewData.error_rows.length > 0 && (
                                    <div className="max-h-48 overflow-y-auto rounded-lg border border-destructive/30 p-3 text-xs">
                                        <p className="mb-2 font-semibold text-destructive">
                                            Baris dengan error (akan dilewati):
                                        </p>
                                        <ul className="space-y-1">
                                            {previewData.error_rows.map(
                                                (err, idx) => (
                                                    <li
                                                        key={`${err.sheet ?? 'sheet'}-${err.row}-${idx}`}
                                                    >
                                                        <strong>
                                                            {err.sheet
                                                                ? `[${err.sheet}] `
                                                                : ''}
                                                            Baris {err.row}:
                                                        </strong>{' '}
                                                        {err.errors.join(' ')}
                                                    </li>
                                                ),
                                            )}
                                        </ul>
                                    </div>
                                )}
                            </div>
                        )}
                    </div>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setOpen(false)}
                        >
                            Tutup
                        </Button>
                        <Button
                            type="button"
                            disabled={
                                !previewData ||
                                previewData.valid_count === 0 ||
                                committing
                            }
                            onClick={handleCommit}
                        >
                            Impor {previewData?.valid_count ?? 0} Baris Valid
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}
