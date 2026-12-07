import { Head, router } from '@inertiajs/react';
import { CheckCircle2, Package, Plus, Trash2, Wrench } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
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

type ItemRow = {
    id: number;
    code: string;
    name: string;
    category: string;
    location_name: string;
    quantity: number;
    unit: string;
    condition: 'baik' | 'rusak_ringan' | 'rusak_berat';
    acquisition_year: number | null;
    funding_source: string | null;
    unit_value: number;
};

type LocationOption = {
    id: number;
    code: string;
    name: string;
    building: string | null;
};

type LoanRow = {
    id: number;
    item_name: string;
    item_code: string;
    borrower_name: string;
    quantity: number;
    borrowed_at: string;
    due_at: string | null;
    returned_at: string | null;
    status: 'borrowed' | 'returned';
};

type MaintenanceRow = {
    id: number;
    item_name: string;
    maintenance_date: string;
    description: string;
    cost: number;
    vendor: string | null;
    condition_after: string;
};

type Props = {
    items: ItemRow[];
    locations: LocationOption[];
    loans: LoanRow[];
    maintenances: MaintenanceRow[];
    selectedLocationId: number | null;
    canManage: boolean;
    status?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Keuangan & Sarpras', href: '/inventory/items' },
    { title: 'Inventaris Sarpras', href: '/inventory/items' },
];

export default function InventoryItemsPage({
    items,
    locations,
    loans,
    maintenances,
    selectedLocationId,
    canManage,
    status,
}: Props) {
    const today = new Date().toISOString().slice(0, 10);
    const [tab, setTab] = useState<'items' | 'loans' | 'maintenances'>('items');

    const [itemOpen, setItemOpen] = useState(false);
    const [loanOpen, setLoanOpen] = useState(false);
    const [maintOpen, setMaintOpen] = useState(false);

    const [code, setCode] = useState('');
    const [name, setName] = useState('');
    const [category, setCategory] = useState('Elektronik');
    const [locationId, setLocationId] = useState(
        locations[0] ? String(locations[0].id) : 'none',
    );
    const [quantity, setQuantity] = useState('1');
    const [unit, setUnit] = useState('unit');
    const [condition, setCondition] = useState('baik');
    const [unitValue, setUnitValue] = useState('0');

    const [loanItemId, setLoanItemId] = useState(
        items[0] ? String(items[0].id) : '',
    );
    const [borrower, setBorrower] = useState('');
    const [loanQty, setLoanQty] = useState('1');
    const [borrowedAt, setBorrowedAt] = useState(today);
    const [dueAt, setDueAt] = useState('');

    const [maintItemId, setMaintItemId] = useState(
        items[0] ? String(items[0].id) : '',
    );
    const [maintDate, setMaintDate] = useState(today);
    const [maintDesc, setMaintDesc] = useState('');
    const [maintCost, setMaintCost] = useState('0');
    const [maintCond, setMaintCond] = useState('baik');

    const handleAddItem = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.post(
            '/inventory/items',
            {
                code,
                name,
                category,
                location_id: locationId !== 'none' ? Number(locationId) : null,
                quantity: Number(quantity),
                unit,
                condition,
                unit_value: Number(unitValue || 0),
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setItemOpen(false);
                    setCode('');
                    setName('');
                },
            },
        );
    };

    const handleAddLoan = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.post(
            '/inventory/loans',
            {
                item_id: Number(loanItemId),
                borrower_name: borrower,
                quantity: Number(loanQty),
                borrowed_at: borrowedAt,
                due_at: dueAt || null,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setLoanOpen(false);
                    setBorrower('');
                },
            },
        );
    };

    const handleAddMaint = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        router.post(
            '/inventory/maintenances',
            {
                item_id: Number(maintItemId),
                maintenance_date: maintDate,
                description: maintDesc,
                cost: Number(maintCost || 0),
                condition_after: maintCond,
            },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setMaintOpen(false);
                    setMaintDesc('');
                },
            },
        );
    };

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Inventaris Sarpras — MADRA" />

            <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                <div>
                    <h1 className="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        <Package className="h-6 w-6 text-primary" />
                        Inventaris Sarana &amp; Prasarana
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Kelola daftar barang inventaris per ruangan, peminjaman,
                        dan riwayat pemeliharaan.
                    </p>
                </div>
                {canManage && (
                    <div className="flex flex-wrap gap-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setLoanOpen(true)}
                            disabled={items.length === 0}
                        >
                            Catat Pinjam
                        </Button>
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() => setMaintOpen(true)}
                            disabled={items.length === 0}
                        >
                            <Wrench className="mr-1.5 h-4 w-4" />
                            Pemeliharaan
                        </Button>
                        <Button size="sm" onClick={() => setItemOpen(true)}>
                            <Plus className="mr-1.5 h-4 w-4" />
                            Tambah Barang
                        </Button>
                    </div>
                )}
            </div>

            {status && (
                <div className="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 dark:border-emerald-900/50 dark:bg-emerald-950/40 dark:text-emerald-200">
                    {status}
                </div>
            )}

            <div className="flex flex-wrap items-center justify-between gap-3 border-b pb-2">
                <div className="flex gap-2">
                    <Button
                        size="sm"
                        variant={tab === 'items' ? 'default' : 'ghost'}
                        onClick={() => setTab('items')}
                    >
                        Daftar Barang ({items.length})
                    </Button>
                    <Button
                        size="sm"
                        variant={tab === 'loans' ? 'default' : 'ghost'}
                        onClick={() => setTab('loans')}
                    >
                        Peminjaman ({loans.length})
                    </Button>
                    <Button
                        size="sm"
                        variant={tab === 'maintenances' ? 'default' : 'ghost'}
                        onClick={() => setTab('maintenances')}
                    >
                        Pemeliharaan ({maintenances.length})
                    </Button>
                </div>

                {tab === 'items' && (
                    <Select
                        value={
                            selectedLocationId
                                ? String(selectedLocationId)
                                : 'all'
                        }
                        onValueChange={(v) =>
                            router.get(
                                '/inventory/items',
                                v !== 'all' ? { location_id: v } : {},
                                { preserveState: true, replace: true },
                            )
                        }
                    >
                        <SelectTrigger className="w-[200px]">
                            <SelectValue placeholder="Semua Lokasi" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Lokasi</SelectItem>
                            {locations.map((l) => (
                                <SelectItem key={l.id} value={String(l.id)}>
                                    {l.name}
                                </SelectItem>
                            ))}
                        </SelectContent>
                    </Select>
                )}
            </div>

            {tab === 'items' && (
                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="p-3">Kode &amp; Nama Barang</th>
                                <th className="p-3">Lokasi</th>
                                <th className="p-3 text-center">Jumlah</th>
                                <th className="p-3 text-center">Kondisi</th>
                                <th className="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {items.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        Belum ada barang inventaris tercatat.
                                    </td>
                                </tr>
                            ) : (
                                items.map((i) => (
                                    <tr key={i.id}>
                                        <td className="p-3">
                                            <div className="font-medium">
                                                {i.name}
                                            </div>
                                            <div className="font-mono text-xs text-muted-foreground">
                                                {i.code} • {i.category}
                                            </div>
                                        </td>
                                        <td className="p-3">
                                            {i.location_name}
                                        </td>
                                        <td className="p-3 text-center">
                                            {i.quantity} {i.unit}
                                        </td>
                                        <td className="p-3 text-center">
                                            <Badge
                                                variant={
                                                    i.condition === 'baik'
                                                        ? 'default'
                                                        : i.condition ===
                                                            'rusak_ringan'
                                                          ? 'secondary'
                                                          : 'destructive'
                                                }
                                            >
                                                {i.condition}
                                            </Badge>
                                        </td>
                                        <td className="p-3 text-right">
                                            {canManage && (
                                                <Button
                                                    size="icon"
                                                    variant="ghost"
                                                    onClick={() => {
                                                        if (
                                                            confirm(
                                                                `Hapus barang "${i.name}"?`,
                                                            )
                                                        ) {
                                                            router.delete(
                                                                `/inventory/items/${i.id}`,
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
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            )}

            {tab === 'loans' && (
                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="p-3">Barang</th>
                                <th className="p-3">Peminjam</th>
                                <th className="p-3">Tanggal</th>
                                <th className="p-3 text-center">Status</th>
                                <th className="p-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {loans.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        Belum ada riwayat peminjaman.
                                    </td>
                                </tr>
                            ) : (
                                loans.map((l) => (
                                    <tr key={l.id}>
                                        <td className="p-3 font-medium">
                                            {l.item_name} ({l.quantity})
                                        </td>
                                        <td className="p-3">
                                            {l.borrower_name}
                                        </td>
                                        <td className="p-3 font-mono text-xs">
                                            {l.borrowed_at}
                                            {l.returned_at
                                                ? ` → ${l.returned_at}`
                                                : ''}
                                        </td>
                                        <td className="p-3 text-center">
                                            <Badge
                                                variant={
                                                    l.status === 'returned'
                                                        ? 'default'
                                                        : 'secondary'
                                                }
                                            >
                                                {l.status === 'returned'
                                                    ? 'Kembali'
                                                    : 'Dipinjam'}
                                            </Badge>
                                        </td>
                                        <td className="p-3 text-right">
                                            {canManage &&
                                                l.status === 'borrowed' && (
                                                    <Button
                                                        size="sm"
                                                        variant="outline"
                                                        onClick={() =>
                                                            router.post(
                                                                `/inventory/loans/${l.id}/return`,
                                                                {},
                                                                {
                                                                    preserveScroll: true,
                                                                },
                                                            )
                                                        }
                                                    >
                                                        <CheckCircle2 className="mr-1 h-3.5 w-3.5" />
                                                        Kembalikan
                                                    </Button>
                                                )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            )}

            {tab === 'maintenances' && (
                <div className="overflow-x-auto rounded-xl border bg-card">
                    <table className="w-full text-sm">
                        <thead className="border-b bg-muted/40 text-left text-xs text-muted-foreground uppercase">
                            <tr>
                                <th className="p-3">Tanggal</th>
                                <th className="p-3">Barang</th>
                                <th className="p-3">Tindakan Perbaikan</th>
                                <th className="p-3 text-center">
                                    Kondisi Akhir
                                </th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {maintenances.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="p-6 text-center text-muted-foreground"
                                    >
                                        Belum ada log pemeliharaan.
                                    </td>
                                </tr>
                            ) : (
                                maintenances.map((m) => (
                                    <tr key={m.id}>
                                        <td className="p-3 font-mono text-xs">
                                            {m.maintenance_date}
                                        </td>
                                        <td className="p-3 font-medium">
                                            {m.item_name}
                                        </td>
                                        <td className="p-3 text-xs">
                                            {m.description}
                                        </td>
                                        <td className="p-3 text-center">
                                            <Badge variant="outline">
                                                {m.condition_after}
                                            </Badge>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            )}

            <Dialog open={itemOpen} onOpenChange={setItemOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Tambah Barang Inventaris</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleAddItem} className="space-y-4">
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Kode Barang *</Label>
                                <Input
                                    value={code}
                                    onChange={(e) => setCode(e.target.value)}
                                    placeholder="INV-KOM-001"
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Kategori *</Label>
                                <Input
                                    value={category}
                                    onChange={(e) =>
                                        setCategory(e.target.value)
                                    }
                                    required
                                />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Nama Barang *</Label>
                            <Input
                                value={name}
                                onChange={(e) => setName(e.target.value)}
                                required
                            />
                        </div>
                        <div className="grid gap-3 sm:grid-cols-3">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Lokasi</Label>
                                <Select
                                    value={locationId}
                                    onValueChange={setLocationId}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">—</SelectItem>
                                        {locations.map((l) => (
                                            <SelectItem
                                                key={l.id}
                                                value={String(l.id)}
                                            >
                                                {l.name}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Jumlah *</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={quantity}
                                    onChange={(e) =>
                                        setQuantity(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Satuan</Label>
                                <Input
                                    value={unit}
                                    onChange={(e) => setUnit(e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <Label>Kondisi</Label>
                                <Select
                                    value={condition}
                                    onValueChange={setCondition}
                                >
                                    <SelectTrigger className="w-full">
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="baik">
                                            Baik
                                        </SelectItem>
                                        <SelectItem value="rusak_ringan">
                                            Rusak Ringan
                                        </SelectItem>
                                        <SelectItem value="rusak_berat">
                                            Rusak Berat
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="space-y-1.5">
                                <Label>Nilai Perolehan (Rp)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={unitValue}
                                    onChange={(e) =>
                                        setUnitValue(e.target.value)
                                    }
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setItemOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit">Simpan</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={loanOpen} onOpenChange={setLoanOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Catat Peminjaman Barang</DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleAddLoan} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Barang *</Label>
                            <Select
                                value={loanItemId}
                                onValueChange={setLoanItemId}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {items.map((i) => (
                                        <SelectItem
                                            key={i.id}
                                            value={String(i.id)}
                                        >
                                            {i.name} ({i.code})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Nama Peminjam *</Label>
                                <Input
                                    value={borrower}
                                    onChange={(e) =>
                                        setBorrower(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Jumlah</Label>
                                <Input
                                    type="number"
                                    min={1}
                                    value={loanQty}
                                    onChange={(e) => setLoanQty(e.target.value)}
                                    required
                                />
                            </div>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Tgl Pinjam</Label>
                                <Input
                                    type="date"
                                    value={borrowedAt}
                                    onChange={(e) =>
                                        setBorrowedAt(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Batas Kembali</Label>
                                <Input
                                    type="date"
                                    value={dueAt}
                                    onChange={(e) => setDueAt(e.target.value)}
                                />
                            </div>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setLoanOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit">Simpan</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog open={maintOpen} onOpenChange={setMaintOpen}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>
                            Catat Pemeliharaan / Perbaikan
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={handleAddMaint} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Barang *</Label>
                            <Select
                                value={maintItemId}
                                onValueChange={setMaintItemId}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {items.map((i) => (
                                        <SelectItem
                                            key={i.id}
                                            value={String(i.id)}
                                        >
                                            {i.name} ({i.code})
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="grid gap-3 sm:grid-cols-2">
                            <div className="space-y-1.5">
                                <Label>Tanggal</Label>
                                <Input
                                    type="date"
                                    value={maintDate}
                                    onChange={(e) =>
                                        setMaintDate(e.target.value)
                                    }
                                    required
                                />
                            </div>
                            <div className="space-y-1.5">
                                <Label>Biaya (Rp)</Label>
                                <Input
                                    type="number"
                                    min={0}
                                    value={maintCost}
                                    onChange={(e) =>
                                        setMaintCost(e.target.value)
                                    }
                                />
                            </div>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Tindakan Perbaikan *</Label>
                            <Input
                                value={maintDesc}
                                onChange={(e) => setMaintDesc(e.target.value)}
                                required
                            />
                        </div>
                        <div className="space-y-1.5">
                            <Label>Kondisi Setelah Perbaikan</Label>
                            <Select
                                value={maintCond}
                                onValueChange={setMaintCond}
                            >
                                <SelectTrigger className="w-full">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="baik">Baik</SelectItem>
                                    <SelectItem value="rusak_ringan">
                                        Rusak Ringan
                                    </SelectItem>
                                    <SelectItem value="rusak_berat">
                                        Rusak Berat
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setMaintOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit">Simpan</Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}

InventoryItemsPage.layout = {
    breadcrumbs,
};
