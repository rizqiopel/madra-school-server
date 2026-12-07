import { Head, router } from '@inertiajs/react';
import { CreditCard, FileDown, Plus, Receipt, Trash2 } from 'lucide-react';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { BreadcrumbItem } from '@/types';

type PaymentItem = {
    id: number;
    receipt_number: string;
    payment_date: string;
    amount: number;
    method: string;
};

type BillRow = {
    id: number;
    bill_number: string;
    student_name: string;
    student_identifier: string;
    class_name: string;
    fee_type_name: string;
    billing_month: string | null;
    title: string;
    amount: number;
    discount_amount: number;
    net_amount: number;
    paid_amount: number;
    remaining_amount: number;
    due_date: string | null;
    status: 'unpaid' | 'partial' | 'paid';
    payments: PaymentItem[];
};

type FeeTypeOption = {
    id: number;
    code: string;
    name: string;
    default_amount: number;
    frequency: string;
};
type ClassOption = { id: number; nama: string };

type Props = {
    bills: BillRow[];
    feeTypes: FeeTypeOption[];
    classes: ClassOption[];
    filters: { status: string; class_id: number | null };
    canManage: boolean;
    isStudent: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Keuangan & Sarpras', href: '/finance/bills' },
    { title: 'Tagihan & SPP', href: '/finance/bills' },
];

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val);

export default function StudentBillsPage({
    bills,
    feeTypes,
    classes,
    filters,
    canManage,
    isStudent,
    status,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);
    const currentYm = today.slice(0, 7);

    const [genOpen, setGenOpen] = useState(false);
    const [genClassId, setGenClassId] = useState(
        classes[0] ? String(classes[0].id) : '',
    );
    const [genFeeId, setGenFeeId] = useState(
        feeTypes[0] ? String(feeTypes[0].id) : '',
    );
    const [genMonth, setGenMonth] = useState(currentYm);
    const [genTitle, setGenTitle] = useState(
        feeTypes[0] ? `${feeTypes[0].name} ${currentYm}` : 'SPP Bulanan',
    );
    const [genAmount, setGenAmount] = useState(
        feeTypes[0] ? String(feeTypes[0].default_amount) : '150000',
    );
    const [genDiscount, setGenDiscount] = useState('0');
    const [genDue, setGenDue] = useState('');

    const [payBill, setPayBill] = useState<BillRow | null>(null);
    const [payAmount, setPayAmount] = useState('');
    const [payDate, setPayDate] = useState(today);
    const [payMethod, setPayMethod] = useState('tunai');
    const [payNote, setPayNote] = useState('');
    const [submitting, setSubmitting] = useState(false);

    const handleFeeChange = (id: string) => {
        setGenFeeId(id);
        const found = feeTypes.find((f) => String(f.id) === id);
        if (found) {
            setGenAmount(String(found.default_amount));
            setGenTitle(`${found.name} ${genMonth}`);
        }
    };

    const handleGenerate = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        router.post(
            '/finance/bills/generate',
            {
                class_id: Number(genClassId),
                fee_type_id: Number(genFeeId),
                billing_month: genMonth,
                title: genTitle,
                amount: Number(genAmount),
                discount_amount: Number(genDiscount || 0),
                due_date: genDue || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => setGenOpen(false),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handlePay = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        if (!payBill) return;
        setSubmitting(true);
        router.post(
            `/finance/bills/${payBill.id}/pay`,
            {
                amount: Number(payAmount),
                payment_date: payDate,
                method: payMethod,
                note: payNote || null,
                sync_to_cashbook: true,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setPayBill(null);
                    setPayNote('');
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Tagihan & Pembayaran SPP — Keuangan" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Receipt className="h-6 w-6 text-primary" />
                        Tagihan &amp; Pembayaran SPP Siswa
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        {isStudent
                            ? 'Pantau status tagihan dan unduh kuitansi pembayaran Anda.'
                            : 'Generate tagihan massal per kelas, catat pembayaran/cicilan, dan cetak kuitansi PDF.'}
                    </p>
                </div>
                {canManage && (
                    <Button onClick={() => setGenOpen(true)}>
                        <Plus className="mr-2 h-4 w-4" />
                        Generate Tagihan Kelas
                    </Button>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            {!isStudent && (
                <div className="flex flex-wrap items-center gap-3">
                    <Select
                        value={filters.status || 'all'}
                        onValueChange={(v) =>
                            router.get(
                                '/finance/bills',
                                {
                                    ...(v !== 'all' ? { status: v } : {}),
                                    ...(filters.class_id
                                        ? { class_id: filters.class_id }
                                        : {}),
                                },
                                { preserveState: true, replace: true },
                            )
                        }
                    >
                        <SelectTrigger className="w-[170px]">
                            <SelectValue placeholder="Semua Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Status</SelectItem>
                            <SelectItem value="unpaid">Belum Bayar</SelectItem>
                            <SelectItem value="partial">Cicilan</SelectItem>
                            <SelectItem value="paid">Lunas</SelectItem>
                        </SelectContent>
                    </Select>

                    <Select
                        value={
                            filters.class_id ? String(filters.class_id) : 'all'
                        }
                        onValueChange={(v) =>
                            router.get(
                                '/finance/bills',
                                {
                                    ...(filters.status
                                        ? { status: filters.status }
                                        : {}),
                                    ...(v !== 'all' ? { class_id: v } : {}),
                                },
                                { preserveState: true, replace: true },
                            )
                        }
                    >
                        <SelectTrigger className="w-[180px]">
                            <SelectValue placeholder="Semua Kelas" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Kelas</SelectItem>
                            {classes.map((c) => (
                                <SelectItem key={c.id} value={String(c.id)}>
                                    Kelas {c.nama}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                </div>
            )}

            <div className="overflow-x-auto rounded-xl border bg-card">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="p-3">Tagihan &amp; Siswa</th>
                            <th className="p-3 text-right">Tagihan</th>
                            <th className="p-3 text-right">Terbayar</th>
                            <th className="p-3 text-center">Status</th>
                            <th className="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {bills.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada data tagihan.
                                </td>
                            </tr>
                        ) : (
                            bills.map((b) => (
                                <tr key={b.id}>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {b.title}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {b.student_name} ({b.class_name}) •{' '}
                                            <span className="font-mono">
                                                {b.bill_number}
                                            </span>
                                        </div>
                                        {b.payments.length > 0 && (
                                            <div className="mt-1 flex flex-wrap gap-1">
                                                {b.payments.map((p) => (
                                                    <a
                                                        key={p.id}
                                                        href={`/finance/payments/${p.id}/receipt`}
                                                        target="_blank"
                                                        rel="noreferrer"
                                                        className="inline-flex items-center gap-1 rounded border px-1.5 py-0.5 font-mono text-[11px] hover:bg-muted"
                                                    >
                                                        <FileDown className="h-3 w-3" />
                                                        {p.receipt_number}
                                                    </a>
                                                ))}
                                            </div>
                                        )}
                                    </td>
                                    <td className="p-3 text-right">
                                        {formatRp(b.net_amount)}
                                    </td>
                                    <td className="p-3 text-right font-semibold text-emerald-600">
                                        {formatRp(b.paid_amount)}
                                    </td>
                                    <td className="p-3 text-center">
                                        <Badge
                                            variant={
                                                b.status === 'paid'
                                                    ? 'default'
                                                    : b.status === 'partial'
                                                      ? 'secondary'
                                                      : 'destructive'
                                            }
                                        >
                                            {b.status === 'paid'
                                                ? 'Lunas'
                                                : b.status === 'partial'
                                                  ? 'Cicilan'
                                                  : 'Belum Bayar'}
                                        </Badge>
                                    </td>
                                    <td className="p-3 text-right">
                                        <div className="flex justify-end gap-1">
                                            {canManage &&
                                                b.status !== 'paid' && (
                                                    <Button
                                                        size="sm"
                                                        onClick={() => {
                                                            setPayBill(b);
                                                            setPayAmount(
                                                                String(
                                                                    b.remaining_amount,
                                                                ),
                                                            );
                                                            setPayDate(today);
                                                        }}
                                                    >
                                                        <CreditCard className="mr-1 h-3.5 w-3.5" />
                                                        Bayar
                                                    </Button>
                                                )}
                                            {canManage && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                `Hapus tagihan ${b.bill_number}?`,
                                                            )
                                                        ) {
                                                            router.delete(
                                                                `/finance/bills/${b.id}`,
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
                                    </td>
                                </tr>
                            ))
                        )}
                    </tbody>
                </table>
            </div>

            <Dialog open={genOpen} onOpenChange={setGenOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Generate Tagihan Massal Kelas</DialogTitle>
                        <DialogDescription>
                            Membuat tagihan otomatis untuk seluruh siswa aktif
                            di kelas terpilih (anti-duplikat per bulan).
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleGenerate} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Kelas *</Label>
                                <Select
                                    value={genClassId}
                                    onValueChange={setGenClassId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {classes.map((c) => (
                                            <SelectItem
                                                key={c.id}
                                                value={String(c.id)}
                                            >
                                                Kelas {c.nama}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Jenis Tagihan *</Label>
                                <Select
                                    value={genFeeId}
                                    onValueChange={handleFeeChange}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {feeTypes.map((f) => (
                                            <SelectItem
                                                key={f.id}
                                                value={String(f.id)}
                                            >
                                                {f.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Periode / Bulan *</Label>
                                <Input
                                    type="month"
                                    value={genMonth}
                                    onChange={(e) =>
                                        setGenMonth(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Jatuh Tempo (Opsional)</Label>
                                <Input
                                    type="date"
                                    value={genDue}
                                    onChange={(e) => setGenDue(e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Judul Tagihan *</Label>
                            <Input
                                value={genTitle}
                                onChange={(e) => setGenTitle(e.target.value)}
                                required
                            />
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Nominal (Rp) *</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={genAmount}
                                    onChange={(e) =>
                                        setGenAmount(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Potongan / Keringanan (Rp)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={genDiscount}
                                    onChange={(e) =>
                                        setGenDiscount(e.target.value)
                                    }
                                />
                            </div>
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setGenOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting
                                    ? 'Memproses...'
                                    : 'Generate Tagihan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={payBill !== null}
                onOpenChange={(o) => {
                    if (!o) setPayBill(null);
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Catat Pembayaran</DialogTitle>
                        <DialogDescription>
                            {payBill?.student_name} — {payBill?.title} (Sisa:{' '}
                            {payBill ? formatRp(payBill.remaining_amount) : ''})
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handlePay} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Jumlah Bayar (Rp) *</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={payAmount}
                                    onChange={(e) =>
                                        setPayAmount(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Tanggal Bayar *</Label>
                                <Input
                                    type="date"
                                    value={payDate}
                                    onChange={(e) => setPayDate(e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Metode Pembayaran</Label>
                            <Select
                                value={payMethod}
                                onValueChange={setPayMethod}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="tunai">Tunai</SelectItem>
                                    <SelectItem value="transfer">
                                        Transfer Bank
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Catatan (Opsional)</Label>
                            <Input
                                value={payNote}
                                onChange={(e) => setPayNote(e.target.value)}
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setPayBill(null)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting
                                    ? 'Menyimpan...'
                                    : 'Simpan & Terbitkan Kuitansi'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

StudentBillsPage.layout = {
    breadcrumbs,
};
