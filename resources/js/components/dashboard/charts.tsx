import {
    Bar,
    BarChart,
    CartesianGrid,
    Legend,
    ResponsiveContainer,
    Tooltip,
    XAxis,
    YAxis,
} from 'recharts';

export type AttendanceTrendPoint = {
    date: string;
    label: string;
    hadir: number;
    terlambat: number;
};

export type CashflowPoint = {
    month: string;
    label: string;
    income: number;
    expense: number;
};

const idrFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function formatCompactIdr(value: number): string {
    if (value >= 1_000_000_000) {
        return `${(value / 1_000_000_000).toFixed(1)}M`;
    }
    if (value >= 1_000_000) {
        return `${(value / 1_000_000).toFixed(1)}Jt`;
    }
    if (value >= 1_000) {
        return `${Math.round(value / 1_000)}Rb`;
    }
    return String(value);
}

export function AttendanceTrendChart({
    data,
}: {
    data: AttendanceTrendPoint[];
}) {
    const hasData = data.some((d) => d.hadir > 0 || d.terlambat > 0);

    if (!hasData) {
        return (
            <div className="flex h-48 items-center justify-center rounded-lg border border-dashed text-sm text-muted-foreground">
                Belum ada catatan presensi dalam 7 hari terakhir.
            </div>
        );
    }

    return (
        <div className="h-52 w-full">
            <ResponsiveContainer width="100%" height="100%">
                <BarChart
                    data={data}
                    margin={{ top: 8, right: 8, left: -16, bottom: 0 }}
                >
                    <CartesianGrid
                        strokeDasharray="3 3"
                        className="stroke-border"
                        vertical={false}
                    />
                    <XAxis
                        dataKey="label"
                        tick={{ fontSize: 12 }}
                        tickLine={false}
                        axisLine={false}
                        className="fill-muted-foreground"
                    />
                    <YAxis
                        allowDecimals={false}
                        tick={{ fontSize: 12 }}
                        tickLine={false}
                        axisLine={false}
                        className="fill-muted-foreground"
                    />
                    <Tooltip
                        contentStyle={{
                            borderRadius: '0.5rem',
                            border: '1px solid var(--border)',
                            backgroundColor: 'var(--popover)',
                            color: 'var(--popover-foreground)',
                            fontSize: '12px',
                        }}
                    />
                    <Legend wrapperStyle={{ fontSize: '12px' }} />
                    <Bar
                        dataKey="hadir"
                        name="Hadir"
                        fill="#10b981"
                        radius={[4, 4, 0, 0]}
                        maxBarSize={28}
                    />
                    <Bar
                        dataKey="terlambat"
                        name="Terlambat"
                        fill="#f59e0b"
                        radius={[4, 4, 0, 0]}
                        maxBarSize={28}
                    />
                </BarChart>
            </ResponsiveContainer>
        </div>
    );
}

export function CashflowChart({ data }: { data: CashflowPoint[] }) {
    const hasData = data.some((d) => d.income > 0 || d.expense > 0);

    if (!hasData) {
        return (
            <div className="flex h-48 items-center justify-center rounded-lg border border-dashed text-sm text-muted-foreground">
                Belum ada transaksi kas dalam 6 bulan terakhir.
            </div>
        );
    }

    return (
        <div className="h-56 w-full">
            <ResponsiveContainer width="100%" height="100%">
                <BarChart
                    data={data}
                    margin={{ top: 8, right: 8, left: 0, bottom: 0 }}
                >
                    <CartesianGrid
                        strokeDasharray="3 3"
                        className="stroke-border"
                        vertical={false}
                    />
                    <XAxis
                        dataKey="label"
                        tick={{ fontSize: 12 }}
                        tickLine={false}
                        axisLine={false}
                        className="fill-muted-foreground"
                    />
                    <YAxis
                        tickFormatter={formatCompactIdr}
                        tick={{ fontSize: 12 }}
                        tickLine={false}
                        axisLine={false}
                        className="fill-muted-foreground"
                        width={54}
                    />
                    <Tooltip
                        formatter={(value) =>
                            idrFormatter.format(Number(value ?? 0))
                        }
                        contentStyle={{
                            borderRadius: '0.5rem',
                            border: '1px solid var(--border)',
                            backgroundColor: 'var(--popover)',
                            color: 'var(--popover-foreground)',
                            fontSize: '12px',
                        }}
                    />
                    <Legend wrapperStyle={{ fontSize: '12px' }} />
                    <Bar
                        dataKey="income"
                        name="Pemasukan"
                        fill="#10b981"
                        radius={[4, 4, 0, 0]}
                        maxBarSize={26}
                    />
                    <Bar
                        dataKey="expense"
                        name="Pengeluaran"
                        fill="#f43f5e"
                        radius={[4, 4, 0, 0]}
                        maxBarSize={26}
                    />
                </BarChart>
            </ResponsiveContainer>
        </div>
    );
}
