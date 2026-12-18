import { router } from '@inertiajs/react';
import { Clock, Plus, Sparkles, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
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

export type ScheduleSlotDef = {
    period_number: number | null;
    label: string;
    type: 'lesson' | 'break' | 'ceremony';
    start_time: string;
    end_time: string;
};

export type ScheduleTimeSlotsConfig = {
    active_days: number[];
    regular_slots: ScheduleSlotDef[];
    friday_slots: ScheduleSlotDef[];
};

type DayOption = { value: number; label: string };

const SHORT_DAY: Record<number, string> = {
    1: 'Sen',
    2: 'Sel',
    3: 'Rab',
    4: 'Kam',
    5: 'Jum',
    6: 'Sab',
};

function addMinutes(timeStr: string, minutes: number): string {
    const [hStr, mStr] = timeStr.split(':');
    const total = (Number(hStr) || 7) * 60 + (Number(mStr) || 0) + minutes;
    const h = Math.min(23, Math.floor(total / 60));
    const m = total % 60;
    return `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}`;
}

export function TimeSlotSettingsDialog({
    open,
    onOpenChange,
    config,
    days,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    config: ScheduleTimeSlotsConfig;
    days: DayOption[];
}) {
    const [activeDays, setActiveDays] = useState<number[]>(config.active_days);
    const [regularSlots, setRegularSlots] = useState<ScheduleSlotDef[]>(
        config.regular_slots,
    );
    const [fridaySlots, setFridaySlots] = useState<ScheduleSlotDef[]>(
        config.friday_slots,
    );
    const [slotTab, setSlotTab] = useState<'regular' | 'friday'>('regular');
    const [submitting, setSubmitting] = useState(false);

    useEffect(() => {
        if (open) {
            setActiveDays(config.active_days);
            setRegularSlots(config.regular_slots);
            setFridaySlots(config.friday_slots);
        }
    }, [open, config]);

    const toggleDay = (dayVal: number) => {
        setActiveDays((prev) => {
            if (prev.includes(dayVal)) {
                if (prev.length <= 1) return prev;
                return prev.filter((d) => d !== dayVal);
            }
            return [...prev, dayVal].sort((a, b) => a - b);
        });
    };

    const currentSlots = slotTab === 'regular' ? regularSlots : fridaySlots;
    const setCurrentSlots =
        slotTab === 'regular' ? setRegularSlots : setFridaySlots;

    const addSlot = () => {
        const last = currentSlots[currentSlots.length - 1];
        const duration = slotTab === 'friday' ? 35 : 40;
        const start = last ? last.end_time : '07:30';
        const end = addMinutes(start, duration);
        const lessonCount =
            currentSlots.filter((s) => s.type === 'lesson').length + 1;

        setCurrentSlots([
            ...currentSlots,
            {
                period_number: lessonCount,
                label: `Jam ke-${lessonCount}`,
                type: 'lesson',
                start_time: start,
                end_time: end,
            },
        ]);
    };

    const updateSlot = (index: number, patch: Partial<ScheduleSlotDef>) => {
        setCurrentSlots(
            currentSlots.map((slot, idx) =>
                idx === index ? { ...slot, ...patch } : slot,
            ),
        );
    };

    const removeSlot = (index: number) => {
        if (currentSlots.length <= 1) return;
        setCurrentSlots(currentSlots.filter((_, idx) => idx !== index));
    };

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        router.post(
            '/academic/schedules/time-slots',
            {
                active_days: activeDays,
                regular_slots: regularSlots,
                friday_slots: fridaySlots,
            },
            {
                preserveScroll: true,
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="flex max-h-[90vh] flex-col gap-0 overflow-hidden p-0 sm:max-w-3xl">
                <DialogHeader className="border-b px-6 py-4">
                    <DialogTitle className="flex items-center gap-2">
                        <Clock className="h-5 w-5 text-primary" />
                        Pengaturan Slot Jam Pelajaran
                    </DialogTitle>
                    <DialogDescription>
                        Atur hari aktif KBM, jam pelajaran reguler, jam
                        istirahat, serta profil jam khusus hari Jumat yang lebih
                        pendek.
                    </DialogDescription>
                </DialogHeader>

                <form
                    onSubmit={handleSubmit}
                    className="flex min-h-0 flex-1 flex-col"
                >
                    <div className="flex-1 space-y-5 overflow-y-auto px-6 py-4">
                        <div className="space-y-2">
                            <Label className="text-xs font-semibold tracking-wide text-muted-foreground uppercase">
                                Hari Aktif KBM ({activeDays.length} Hari)
                            </Label>
                            <div className="grid grid-cols-3 gap-2 sm:grid-cols-6">
                                {days.map((d) => {
                                    const active = activeDays.includes(d.value);
                                    return (
                                        <button
                                            key={d.value}
                                            type="button"
                                            onClick={() => toggleDay(d.value)}
                                            className={`flex items-center justify-center rounded-md border px-2.5 py-2 text-xs font-medium transition-colors ${
                                                active
                                                    ? 'border-primary bg-primary text-primary-foreground shadow-xs'
                                                    : 'border-border bg-background text-muted-foreground hover:bg-muted'
                                            }`}
                                        >
                                            <span className="sm:hidden">
                                                {SHORT_DAY[d.value] ?? d.label}
                                            </span>
                                            <span className="hidden sm:inline">
                                                {d.label}
                                            </span>
                                        </button>
                                    );
                                })}
                            </div>
                        </div>

                        <div className="space-y-3">
                            <div className="flex flex-col gap-2.5 sm:flex-row sm:items-center sm:justify-between">
                                <div className="inline-flex w-full rounded-lg border bg-muted/40 p-1 sm:w-auto">
                                    <button
                                        type="button"
                                        onClick={() => setSlotTab('regular')}
                                        className={`flex-1 rounded-md px-3 py-1.5 text-xs font-medium transition-colors sm:flex-initial ${
                                            slotTab === 'regular'
                                                ? 'bg-background text-foreground shadow-xs'
                                                : 'text-muted-foreground hover:text-foreground'
                                        }`}
                                    >
                                        Reguler (Sen–Kam, Sab) •{' '}
                                        {
                                            regularSlots.filter(
                                                (s) => s.type === 'lesson',
                                            ).length
                                        }{' '}
                                        JP
                                    </button>
                                    <button
                                        type="button"
                                        onClick={() => setSlotTab('friday')}
                                        className={`flex-1 rounded-md px-3 py-1.5 text-xs font-medium transition-colors sm:flex-initial ${
                                            slotTab === 'friday'
                                                ? 'bg-background text-foreground shadow-xs'
                                                : 'text-muted-foreground hover:text-foreground'
                                        }`}
                                    >
                                        Khusus Jumat •{' '}
                                        {
                                            fridaySlots.filter(
                                                (s) => s.type === 'lesson',
                                            ).length
                                        }{' '}
                                        JP
                                    </button>
                                </div>

                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={addSlot}
                                    className="self-end sm:self-auto"
                                >
                                    <Plus className="mr-1.5 h-3.5 w-3.5" />
                                    Tambah Slot
                                </Button>
                            </div>

                            <div className="overflow-x-auto rounded-lg border">
                                <table className="w-full min-w-[540px] text-xs">
                                    <thead className="border-b bg-muted/60 text-left text-[11px] font-semibold tracking-wide text-muted-foreground uppercase">
                                        <tr>
                                            <th className="w-10 px-3 py-2.5 text-center">
                                                #
                                            </th>
                                            <th className="px-3 py-2.5">
                                                Label Slot
                                            </th>
                                            <th className="w-36 px-3 py-2.5">
                                                Tipe
                                            </th>
                                            <th className="w-28 px-3 py-2.5">
                                                Mulai
                                            </th>
                                            <th className="w-28 px-3 py-2.5">
                                                Selesai
                                            </th>
                                            <th className="w-11 px-2 py-2.5 text-center">
                                                Hapus
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {currentSlots.map((slot, idx) => {
                                            const isNonLesson =
                                                slot.type !== 'lesson';
                                            return (
                                                <tr
                                                    key={idx}
                                                    className={
                                                        isNonLesson
                                                            ? 'bg-muted/35'
                                                            : 'bg-background'
                                                    }
                                                >
                                                    <td className="px-3 py-2 text-center font-mono text-[11px] text-muted-foreground">
                                                        {idx + 1}
                                                    </td>
                                                    <td className="px-2 py-1.5">
                                                        <Input
                                                            className="h-8 text-xs"
                                                            value={slot.label}
                                                            onChange={(e) =>
                                                                updateSlot(
                                                                    idx,
                                                                    {
                                                                        label: e
                                                                            .target
                                                                            .value,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                    </td>
                                                    <td className="px-2 py-1.5">
                                                        <Select
                                                            value={slot.type}
                                                            onValueChange={(
                                                                val,
                                                            ) =>
                                                                updateSlot(
                                                                    idx,
                                                                    {
                                                                        type: val as ScheduleSlotDef['type'],
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <SelectTrigger className="h-8 text-xs">
                                                                <SelectValue />
                                                            </SelectTrigger>
                                                            <SelectContent>
                                                                <SelectItem value="lesson">
                                                                    Pelajaran
                                                                </SelectItem>
                                                                <SelectItem value="break">
                                                                    Istirahat
                                                                </SelectItem>
                                                                <SelectItem value="ceremony">
                                                                    Pembiasaan
                                                                </SelectItem>
                                                            </SelectContent>
                                                        </Select>
                                                    </td>
                                                    <td className="px-2 py-1.5">
                                                        <Input
                                                            type="time"
                                                            className="h-8 text-xs tabular-nums"
                                                            value={
                                                                slot.start_time
                                                            }
                                                            onChange={(e) =>
                                                                updateSlot(
                                                                    idx,
                                                                    {
                                                                        start_time:
                                                                            e
                                                                                .target
                                                                                .value,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                    </td>
                                                    <td className="px-2 py-1.5">
                                                        <Input
                                                            type="time"
                                                            className="h-8 text-xs tabular-nums"
                                                            value={
                                                                slot.end_time
                                                            }
                                                            onChange={(e) =>
                                                                updateSlot(
                                                                    idx,
                                                                    {
                                                                        end_time:
                                                                            e
                                                                                .target
                                                                                .value,
                                                                    },
                                                                )
                                                            }
                                                        />
                                                    </td>
                                                    <td className="px-2 py-1.5 text-center">
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            className="h-8 w-8"
                                                            disabled={
                                                                currentSlots.length <=
                                                                1
                                                            }
                                                            onClick={() =>
                                                                removeSlot(idx)
                                                            }
                                                        >
                                                            <Trash2 className="h-3.5 w-3.5 text-destructive" />
                                                        </Button>
                                                    </td>
                                                </tr>
                                            );
                                        })}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>

                    <DialogFooter className="border-t bg-muted/20 px-6 py-3.5">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Batal
                        </Button>
                        <Button type="submit" disabled={submitting}>
                            {submitting
                                ? 'Menyimpan...'
                                : 'Simpan Pengaturan Jam'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}

export function AutoGenerateScheduleDialog({
    open,
    onOpenChange,
    periodId,
    assignmentsCount,
    existingSchedulesCount,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    periodId: number;
    assignmentsCount: number;
    existingSchedulesCount: number;
}) {
    const [clearExisting, setClearExisting] = useState(
        existingSchedulesCount === 0,
    );
    const [submitting, setSubmitting] = useState(false);

    const handleSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        setSubmitting(true);
        router.post(
            '/academic/schedules/generate',
            {
                academic_period_id: periodId,
                clear_existing: clearExisting,
            },
            {
                preserveScroll: true,
                onSuccess: () => onOpenChange(false),
                onFinish: () => setSubmitting(false),
            },
        );
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-w-md">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <Sparkles className="h-5 w-5 text-primary" />
                        Generate Jadwal Otomatis Anti-Bentrok
                    </DialogTitle>
                    <DialogDescription>
                        Menyusun jadwal dari {assignmentsCount} Tugas Mengajar
                        secara otomatis dengan menghormati hari ketersediaan
                        guru, slot istirahat, dan jadwal hari Jumat.
                    </DialogDescription>
                </DialogHeader>

                <form onSubmit={handleSubmit} className="space-y-4">
                    <div className="rounded-lg border bg-muted/40 p-3 text-xs leading-relaxed text-muted-foreground">
                        <ul className="list-disc space-y-1 pl-4">
                            <li>
                                Nol bentrok guru maupun kelas di waktu yang
                                sama.
                            </li>
                            <li>
                                Otomatis mengelompokkan 2 JP berurutan tanpa
                                memotong jam istirahat.
                            </li>
                            <li>
                                Jika ada JTM yang belum muat, sistem akan
                                menampilkan daftar sisanya untuk diatur manual.
                            </li>
                        </ul>
                    </div>

                    <label className="flex cursor-pointer items-start gap-2.5 rounded-lg border p-3 text-xs">
                        <Checkbox
                            checked={clearExisting}
                            onCheckedChange={(v) =>
                                setClearExisting(v === true)
                            }
                            className="mt-0.5"
                        />
                        <div>
                            <p className="font-medium text-foreground">
                                Hapus jadwal lama periode ini dan susun ulang
                                dari awal
                            </p>
                            <p className="mt-0.5 text-muted-foreground">
                                Biarkan tidak dicentang jika hanya ingin mengisi
                                sisa JTM yang belum terjadwal.
                            </p>
                        </div>
                    </label>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onOpenChange(false)}
                        >
                            Batal
                        </Button>
                        <Button
                            type="submit"
                            disabled={submitting || assignmentsCount === 0}
                        >
                            <Sparkles className="mr-1.5 h-4 w-4" />
                            {submitting
                                ? 'Menyusun Jadwal...'
                                : 'Jalankan Generator'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
