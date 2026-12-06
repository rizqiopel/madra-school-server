<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\SubjectRequest;
use App\Models\Subject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SubjectController extends Controller
{
    public function index(Request $request): Response
    {
        $subjects = Subject::query()
            ->orderBy('kode')
            ->get(['id', 'kode', 'nama', 'kelompok', 'kkm']);

        return Inertia::render('master/subjects/index', [
            'subjects' => $subjects,
            'status' => $request->session()->get('status'),
        ]);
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
