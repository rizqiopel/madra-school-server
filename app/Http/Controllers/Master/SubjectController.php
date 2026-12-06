<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SubjectRequest;
use App\Models\SchoolProfile;
use App\Models\Subject;
use App\Support\MadrasahCurriculum;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    public function index(Request $request): Response
    {
        $jenjang = SchoolProfile::current()?->jenjang ?? 'MTs';
        $subjects = Subject::query()
            ->orderBy('kelompok')
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama', 'kelompok', 'kkm']);

        return Inertia::render('master/subjects/index', [
            'subjects' => $subjects,
            'jenjang' => $jenjang,
            'kelompokOptions' => MadrasahCurriculum::subjectGroups($jenjang),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function seedDefaults(): RedirectResponse
    {
        $jenjang = SchoolProfile::current()?->jenjang ?? 'MTs';
        $defaults = MadrasahCurriculum::defaultSubjectsForJenjang($jenjang);
        $added = 0;

        DB::transaction(function () use ($defaults, &$added): void {
            $existing = Subject::query()->pluck('kode')->map(fn (string $k): string => strtoupper($k))->flip()->all();

            foreach ($defaults as $item) {
                $kode = strtoupper($item['kode']);
                if (isset($existing[$kode])) {
                    continue;
                }

                Subject::query()->create([
                    'kode' => $kode,
                    'nama' => $item['nama'],
                    'kelompok' => $item['kelompok'],
                    'kkm' => $item['kkm'],
                ]);
                $existing[$kode] = true;
                $added++;
            }
        });

        return redirect()
            ->route('master.subjects.index')
            ->with('status', $added > 0
                ? "{$added} mata pelajaran standar Kemenag ({$jenjang}, KMA 450/2024 & 1503/2025) berhasil dimuat."
                : "Seluruh mata pelajaran standar Kemenag untuk jenjang {$jenjang} sudah tersedia.");
    }

    public function store(SubjectRequest $request): RedirectResponse
    {
        Subject::query()->create($request->validated());

        return redirect()
            ->route('master.subjects.index')
            ->with('status', 'Mata pelajaran berhasil ditambahkan.');
    }

    public function update(SubjectRequest $request, Subject $subject): RedirectResponse
    {
        $subject->update($request->validated());

        return redirect()
            ->route('master.subjects.index')
            ->with('status', 'Mata pelajaran berhasil diperbarui.');
    }

    public function destroy(Subject $subject): RedirectResponse
    {
        $subject->delete();

        return redirect()
            ->route('master.subjects.index')
            ->with('status', 'Mata pelajaran berhasil dihapus.');
    }
}
