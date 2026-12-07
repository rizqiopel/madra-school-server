import { Head, router } from '@inertiajs/react';
import { Download, FileSpreadsheet, Plus, Trash2, Wallet } from 'lucide-react';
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

type FundSummary = {
    id: number;
    code: string;
    name: string;
    type: string;
    opening_balance: number;
    income: number;
    expense: number;
    balance: number;
};

type TxRow = {
    id: number;
    fund_id: number;
    fund_name: string;
    type: 'income' | 'expense';
    category: string;
    transaction_date: string;
    amount: number;
    reference_number: string | null;
    description: string;
    has_receipt: boolean;
    receipt_name: string | null;
    creator_name: string;
};

type Props = {
    funds: FundSummary[];
    transactions: TxRow[];
    filters: { fund_id: number | null; type: string; month: string };
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Keuangan & Sarpras', href: '/finance/cashbook' },
    { title: 'Kas & Anggaran', href: '/finance/cashbook' },
];

const formatRp = (val: number) =>
    new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(val);

export default function CashbookPage({
    funds,
    transactions,
    filters,
    canManage,
    status,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);

    const [txOpen, setTxOpen] = useState(false);
    const [fundOpen, setFundOpen] = useState(false);
    const [submitting, setSubmitting] = useState(false);
    const [errors, setErrors] = useState<Record<string, string>>({});

    const [txFundId, setTxFundId] = useState(
        funds[0] ? String(funds[0].id) : '',
    );
    const [txType, setTxType] = useState<'income' | 'expense'>('income');
    const [txCategory, setTxCategory] = useState('');
    const [txDate, setTxDate] = useState(today);
    const [txAmount, setTxAmount] = useState('');
    const [txRef, setTxRef] = useState('');
    const [txDesc, setTxDesc] = useState('');
    const [txReceipt, setTxReceipt] = useState<File | null>(null);

    const [fundCode, setFundCode] = useState('');
    const [fundName, setFundName] = useState('');
    const [fundType, setFundType] = useState('operasional');
    const [fundOpening, setFundOpening] = useState('0');

    const applyFilter = (fId: string, t: string, m: string) => {
        router.get(
            '/finance/cashbook',
            {
                ...(fId && fId !== 'all' ? { fund_id: fId } : {}),
                ...(t && t !== 'all' ? { type: t } : {}),
                ...(m ? { month: m } : {}),
            },
            { preserveState: true, replace: true },
        );
    };

    const handleAddTx = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        setErrors({});
        router.post(
            '/finance/cashbook/transactions',
            {
                fund_id: Number(txFundId),
                type: txType,
                category: txCategory,
                transaction_date: txDate,
                amount: Number(txAmount),
                reference_number: txRef || null,
                description: txDesc,
                ...(txReceipt ? { receipt: txReceipt } : {}),
            },
            {
                forceFormData: true,
                preserveScroll: true,
                onSuccess: () => {
                    setTxOpen(false);
                    setTxCategory('');
                    setTxAmount('');
                    setTxRef('');
                    setTxDesc('');
                    setTxReceipt(null);
                },
                onError: (errs: Record<string, string>) => setErrors(errs),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const handleAddFund = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        router.post(
            '/finance/cashbook/funds',
            {
                code: fundCode,
                name: fundName,
                type: fundType,
                opening_balance: Number(fundOpening),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setFundOpen(false);
                    setFundCode('');
                    setFundName('');
                    setFundOpening('0');
                },
                onFinish: () => setSubmitting(false),
            },
        );
    };

    const exportUrl = `/finance/cashbook/export?${filters.fund_id ? `fund_id=${filters.fund_id}&` : ''}${filters.month ? `month=${filters.month}` : ''}`;

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Kas & Anggaran Madrasah — Keuangan" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Wallet className="h-6 w-6 text-primary" />
                        Buku Kas Umum &amp; Sumber Dana (BOS/Komite)
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Catat pemasukan &amp; pengeluaran madrasah lengkap
                        dengan bukti kuitansi privat dan ekspor Excel.
                    </p>
                </div>
                <div className="flex flex-wrap gap-2">
                    <Button variant="outline" size="sm" asChild>
                        <a href={exportUrl}>
                            <FileSpreadsheet className="mr-1.5 h-4 w-4" />
                            Ekspor Excel
                        </a>
                    </Button>
                    {canManage && (
                        <>
                            <Button
                                variant="outline"
                                size="sm"
                                onClick={() => setFundOpen(true)}
                            >
                                <Plus className="mr-1.5 h-4 w-4" />
                                Sumber Dana
                            </Button>
                            <Button size="sm" onClick={() => setTxOpen(true)}>
                                <Plus className="mr-1.5 h-4 w-4" />
                                Catat Transaksi
                            </Button>
                        </>
                    )}
                </div>
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="grid gap-4 md:grid-cols-3">
                {funds.map((f) => (
                    <div
                        key={f.id}
                        className="rounded-xl border bg-card p-4 shadow-xs"
                    >
                        <div className="flex items-center justify-between">
                            <span className="text-sm font-semibold">
                                {f.name}
                            </span>
                            <Badge variant="outline">{f.code}</Badge>
                        </div>
                        <div className="mt-2 text-2xl font-bold text-primary">
                            {formatRp(f.balance)}
                        </div>
                        <div className="mt-2 flex justify-between text-xs text-muted-foreground">
                            <span>Masuk: {formatRp(f.income)}</span>
                            <span>Keluar: {formatRp(f.expense)}</span>
                        </div>
                    </div>
                ))}
            </div>

            <div className="flex flex-wrap items-center gap-3">
                <Select
                    value={filters.fund_id ? String(filters.fund_id) : 'all'}
                    onValueChange={(v) =>
                        applyFilter(v, filters.type || 'all', filters.month)
                    }
                >
                    <SelectTrigger className="w-[200px]">
                        <SelectValue placeholder="Semua Sumber Dana" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua Sumber Dana</SelectItem>
                        {funds.map((f) => (
                            <SelectItem key={f.id} value={String(f.id)}>
                                {f.name}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>

                <Select
                    value={filters.type || 'all'}
                    onValueChange={(v) =>
                        applyFilter(
                            filters.fund_id ? String(filters.fund_id) : 'all',
                            v,
                            filters.month,
                        )
                    }
                >
                    <SelectTrigger className="w-[160px]">
                        <SelectValue placeholder="Semua Jenis" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">Semua Jenis</SelectItem>
                        <SelectItem value="income">Pemasukan</SelectItem>
                        <SelectItem value="expense">Pengeluaran</SelectItem>
                    </SelectContent>
                </Select>

                <Input
                    type="month"
                    value={filters.month}
                    onChange={(e) =>
                        applyFilter(
                            filters.fund_id ? String(filters.fund_id) : 'all',
                            filters.type || 'all',
                            e.target.value,
                        )
                    }
                    className="w-[170px]"
                />
            </div>

            <div className="overflow-x-auto rounded-xl border bg-card">
                <table className="w-full text-sm">
                    <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                        <tr>
                            <th className="p-3">Tanggal</th>
                            <th className="p-3">Sumber Dana &amp; Kategori</th>
                            <th className="p-3">Keterangan</th>
                            <th className="p-3 text-right">Nominal</th>
                            <th className="p-3 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {transactions.length === 0 ? (
                            <tr>
                                <td
                                    colSpan={5}
                                    className="p-6 text-center text-muted-foreground"
                                >
                                    Belum ada transaksi kas tercatat.
                                </td>
                            </tr>
                        ) : (
                            transactions.map((tx) => (
                                <tr key={tx.id}>
                                    <td className="p-3 font-mono text-xs">
                                        {tx.transaction_date}
                                    </td>
                                    <td className="p-3">
                                        <div className="font-medium">
                                            {tx.fund_name}
                                        </div>
                                        <div className="text-xs text-muted-foreground">
                                            {tx.category}
                                        </div>
                                    </td>
                                    <td className="max-w-md p-3 text-xs">
                                        <div>{tx.description}</div>
                                        {tx.reference_number && (
                                            <div className="font-mono text-muted-foreground">
                                                Ref: {tx.reference_number}
                                            </div>
                                        )}
                                    </td>
                                    <td
                                        className={`p-3 text-right font-semibold ${
                                            tx.type === 'income'
                                                ? 'text-emerald-600'
                                                : 'text-destructive'
                                        }`}
                                    >
                                        {tx.type === 'income' ? '+' : '-'}{' '}
                                        {formatRp(tx.amount)}
                                    </td>
                                    <td className="p-3 text-right">
                                        <div className="flex justify-end gap-1">
                                            {tx.has_receipt && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    asChild
                                                    title="Unduh Bukti"
                                                >
                                                    <a
                                                        href={`/finance/cashbook/transactions/${tx.id}/receipt`}
                                                    >
                                                        <Download className="h-4 w-4" />
                                                    </a>
                                                </Button>
                                            )}
                                            {canManage && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                'Hapus transaksi ini?',
                                                            )
                                                        ) {
                                                            router.delete(
                                                                `/finance/cashbook/transactions/${tx.id}`,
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

            <Dialog open={txOpen} onOpenChange={setTxOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Catat Transaksi Kas</DialogTitle>
                        <DialogDescription>
                            Pemasukan atau pengeluaran pada sumber dana
                            madrasah.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleAddTx} className="space-y-4">
                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Sumber Dana *</Label>
                                <Select
                                    value={txFundId}
                                    onValueChange={setTxFundId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {funds.map((f) => (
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
                            <div className="min-w-0 space-y-1.5">
                                <Label>Jenis Transaksi *</Label>
                                <Select
                                    value={txType}
                                    onValueChange={(v) =>
                                        setTxType(v as 'income' | 'expense')
                                    }
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="income">
                                            Pemasukan
                                        </SelectItem>
                                        <SelectItem value="expense">
                                            Pengeluaran
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Kategori *</Label>
                                <Input
                                    value={txCategory}
                                    onChange={(e) =>
                                        setTxCategory(e.target.value)
                                    }
                                    placeholder="ATK / Honor / Pencairan BOS"
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Tanggal *</Label>
                                <Input
                                    type="date"
                                    value={txDate}
                                    onChange={(e) => setTxDate(e.target.value)}
                                    required
                                />
                            </div>
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Nominal (Rp) *</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={txAmount}
                                    onChange={(e) =>
                                        setTxAmount(e.target.value)
                                    }
                                    required
                                />
                                <InputError message={errors.amount} />
                            </div>
                            <div className="space-y-1.5">
                                <Label>No. Bukti / Referensi</Label>
                                <Input
                                    value={txRef}
                                    onChange={(e) => setTxRef(e.target.value)}
                                />
                            </div>
                        </div>

                        <div className="space-y-1.5">
                            <Label>Uraian / Keterangan *</Label>
                            <textarea
                                rows={2}
                                value={txDesc}
                                onChange={(e) => setTxDesc(e.target.value)}
                                className="w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                required
                            />
                        </div>

                        <div className="space-y-1.5">
                            <Label>Bukti Nota / Kuitansi (PDF/Gambar)</Label>
                            <Input
                                type="file"
                                accept=".pdf,.png,.jpg,.jpeg,.webp"
                                onChange={(e) =>
                                    setTxReceipt(e.target.files?.[0] ?? null)
                                }
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setTxOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                {submitting ? 'Menyimpan...' : 'Simpan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={fundOpen} onOpenChange={setFundOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tambah Sumber Dana</DialogTitle>
                        <DialogDescription>
                            Tambahkan pos kas baru (mis. BOSDA, Infaq
                            Pembangunan).
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={handleAddFund} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Kode *</Label>
                                <Input
                                    value={fundCode}
                                    onChange={(e) =>
                                        setFundCode(e.target.value)
                                    }
                                    placeholder="BOSDA"
                                    required
                                />
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <Label>Tipe</Label>
                                <Select
                                    value={fundType}
                                    onValueChange={setFundType}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="bos">BOS</SelectItem>
                                        <SelectItem value="komite">
                                            Komite
                                        </SelectItem>
                                        <SelectItem value="spp">SPP</SelectItem>
                                        <SelectItem value="operasional">
                                            Operasional
                                        </SelectItem>
                                        <SelectItem value="infaq">
                                            Infaq
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Nama Sumber Dana *</Label>
                            <Input
                                value={fundName}
                                onChange={(e) => setFundName(e.target.value)}
                                required
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label>Saldo Awal (Rp)</Label>
                            <Input
                                type="number"
                                min={0}
                                value={fundOpening}
                                onChange={(e) => setFundOpening(e.target.value)}
                                required
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setFundOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={submitting}>
                                Simpan
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

CashbookPage.layout = {
    breadcrumbs,
};
