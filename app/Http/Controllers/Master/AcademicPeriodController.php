<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\AcademicPeriodRequest;
use App\Models\AcademicPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class AcademicPeriodController extends Controller
{
    public function index(Request $request): Response
    {
        $periods = AcademicPeriod::query()
            ->withCount(['classes', 'enrollments'])
            ->orderByDesc('is_active')
            ->orderByDesc('tahun_ajaran')
            ->orderBy('semester')
            ->get()
            ->map(fn (AcademicPeriod $period): array => [
                'id' => $period->id,
                'tahun_ajaran' => $period->tahun_ajaran,
                'semester' => $period->semester,
                'tanggal_mulai' => $period->tanggal_mulai->format('Y-m-d'),
                'tanggal_selesai' => $period->tanggal_selesai->format('Y-m-d'),
                'is_active' => $period->is_active,
                'classes_count' => $period->classes_count,
                'enrollments_count' => $period->enrollments_count,
            ]);

        return Inertia::render('master/academic-periods/index', [
            'periods' => $periods,
            'status' => $request->session()->get('status'),
        ]);
    }

    public function store(AcademicPeriodRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $shouldActivate = (bool) ($validated['is_active'] ?? false) || ! AcademicPeriod::query()->exists();

        DB::transaction(function () use ($validated, $shouldActivate): void {
            if ($shouldActivate) {
                AcademicPeriod::query()->update(['is_active' => false]);
            }

            AcademicPeriod::query()->create([
                'tahun_ajaran' => $validated['tahun_ajaran'],
                'semester' => $validated['semester'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'is_active' => $shouldActivate,
            ]);
        });

        return redirect()
            ->route('master.academic-periods.index')
            ->with('status', 'Periode akademik berhasil ditambahkan.');
    }

    public function update(AcademicPeriodRequest $request, AcademicPeriod $academicPeriod): RedirectResponse
    {
        $validated = $request->validated();

        DB::transaction(function () use ($academicPeriod, $validated): void {
            $activate = (bool) ($validated['is_active'] ?? $academicPeriod->is_active);

            if ($activate) {
                AcademicPeriod::query()
                    ->where('id', '!=', $academicPeriod->id)
                    ->update(['is_active' => false]);
            }

            $academicPeriod->update([
                'tahun_ajaran' => $validated['tahun_ajaran'],
                'semester' => $validated['semester'],
                'tanggal_mulai' => $validated['tanggal_mulai'],
                'tanggal_selesai' => $validated['tanggal_selesai'],
                'is_active' => $activate,
            ]);
        });

        return redirect()
            ->route('master.academic-periods.index')
            ->with('status', 'Periode akademik berhasil diperbarui.');
    }

    public function activate(AcademicPeriod $academicPeriod): RedirectResponse
    {
        DB::transaction(function () use ($academicPeriod): void {
            AcademicPeriod::query()->update(['is_active' => false]);
            $academicPeriod->update(['is_active' => true]);
        });

        return redirect()
            ->route('master.academic-periods.index')
            ->with('status', "Periode {$academicPeriod->tahun_ajaran} ({$academicPeriod->semester}) diaktifkan.");
    }

    public function destroy(AcademicPeriod $academicPeriod): RedirectResponse
    {
        $academicPeriod->delete();

        return redirect()
            ->route('master.academic-periods.index')
            ->with('status', 'Periode akademik berhasil dihapus.');
    }
}
