import { Head, router } from '@inertiajs/react';
import type { ColumnDef } from '@tanstack/react-table';
import { DataTable } from '@/components/school/data-table';
import { Badge } from '@/components/ui/badge';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { index as auditLogsIndex } from '@/routes/system/audit-logs';
import type { BreadcrumbItem } from '@/types';

type AuditLogItem = {
    id: number;
    action: string;
    module: string;
    entity_type: string | null;
    entity_id: string | null;
    user_name: string;
    username: string | null;
    ip_address: string | null;
    created_at: string;
};

type Props = {
    logs: AuditLogItem[];
    modules: string[];
    moduleFilter: string;
};

export default function AuditLogsPage({ logs, modules, moduleFilter }: Props) {
    const columns: ColumnDef<AuditLogItem>[] = [
        {
            accessorKey: 'created_at',
            header: 'Waktu',
            cell: ({ row }) => (
                <span className="font-mono text-xs text-muted-foreground">
                    {row.original.created_at}
                </span>
            ),
        },
        {
            accessorKey: 'user_name',
            header: 'Pengguna',
            cell: ({ row }) => (
                <div>
                    <p className="font-medium">{row.original.user_name}</p>
                    {row.original.username && (
                        <p className="font-mono text-xs text-muted-foreground">
                            @{row.original.username}
                        </p>
                    )}
                </div>
            ),
        },
        {
            accessorKey: 'module',
            header: 'Modul',
            cell: ({ row }) => (
                <Badge variant="outline">{row.original.module}</Badge>
            ),
        },
        {
            accessorKey: 'action',
            header: 'Aksi',
            cell: ({ row }) => (
                <Badge variant="secondary">{row.original.action}</Badge>
            ),
        },
        {
            id: 'entity',
            header: 'Entitas',
            enableSorting: false,
            cell: ({ row }) =>
                row.original.entity_type ? (
                    <span className="font-mono text-xs">
                        {row.original.entity_type} #{row.original.entity_id}
                    </span>
                ) : (
                    '—'
                ),
        },
        {
            accessorKey: 'ip_address',
            header: 'IP',
            cell: ({ row }) => (
                <span className="font-mono text-xs text-muted-foreground">
                    {row.original.ip_address ?? '—'}
                </span>
            ),
        },
    ];

    return (
        <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
            <Head title="Audit Log Aktivitas" />

            <div className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        Audit Log Aktivitas
                    </h1>
                    <p className="text-sm text-muted-foreground">
                        Riwayat 150 aktivitas penting terbaru di sistem MADRA
                        (data sensitif disaring otomatis).
                    </p>
                </div>
                <Select
                    value={moduleFilter}
                    onValueChange={(value) =>
                        router.get(
                            auditLogsIndex.url(),
                            { module: value },
                            { preserveState: true },
                        )
                    }
                >
                    <SelectTrigger className="w-[180px]">
                        <SelectValue placeholder="Filter modul" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="semua">Semua Modul</SelectItem>
                        {modules.map((m) => (
                            <SelectItem key={m} value={m}>
                                {m}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            </div>

            <DataTable
                columns={columns}
                data={logs}
                searchPlaceholder="Cari pengguna, aksi, atau modul..."
                emptyMessage="Belum ada catatan audit log."
                pageSize={15}
            />
        </div>
    );
}

AuditLogsPage.layout = {
    breadcrumbs: [
        {
            title: 'Audit Log',
            href: auditLogsIndex(),
        },
    ] satisfies BreadcrumbItem[],
};
