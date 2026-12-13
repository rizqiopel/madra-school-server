<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\UpdateInstitutionRequest;
use App\Models\SchoolProfile;
use App\Models\Teacher;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class InstitutionController extends Controller
{
    public function edit(Request $request): Response
    {
        $school = SchoolProfile::current();

        return Inertia::render('master/institution/edit', [
            'institution' => $school ? [
                'nama_sekolah' => $school->nama_sekolah,
                'nsm' => $school->nsm ?? '',
                'npsn' => $school->npsn,
                'jenjang' => $school->jenjang,
                'akreditasi' => $school->akreditasi ?? 'A',
                'status_madrasah' => $school->status_madrasah ?? 'Swasta',
                'nama_kepala_madrasah' => $school->nama_kepala_madrasah ?? '',
                'headmaster_teacher_id' => $school->headmaster_teacher_id,
                'alamat' => $school->alamat ?? '',
                'desa' => $school->desa ?? '',
                'kecamatan' => $school->kecamatan ?? '',
                'kabupaten' => $school->kabupaten ?? '',
                'provinsi' => $school->provinsi ?? '',
                'kode_pos' => $school->kode_pos ?? '',
                'telepon' => $school->telepon ?? '',
                'email' => $school->email ?? '',
                'timezone' => $school->timezone,
                'logo_url' => $school->logoUrl(),
            ] : null,
            'jenjangOptions' => ['RA', 'MI', 'MTs', 'MA', 'MAK'],
            'teacherOptions' => Teacher::query()
                ->where('status', 'aktif')
                ->orderBy('nama')
                ->get(['id', 'nama', 'jabatan']),
            'akreditasiOptions' => ['A', 'B', 'C', 'Belum Terakreditasi'],
            'statusOptions' => ['Negeri', 'Swasta'],
            'timezoneOptions' => [
                ['value' => 'Asia/Jakarta', 'label' => 'WIB — Asia/Jakarta (UTC+7)'],
                ['value' => 'Asia/Makassar', 'label' => 'WITA — Asia/Makassar (UTC+8)'],
                ['value' => 'Asia/Jayapura', 'label' => 'WIT — Asia/Jayapura (UTC+9)'],
            ],
            'status' => $request->session()->get('status'),
        ]);
    }

    public function update(UpdateInstitutionRequest $request): RedirectResponse
    {
        $school = SchoolProfile::current();
        if ($school === null) {
            return redirect()->route('setup.index');
        }

        $validated = $request->validated();
        unset($validated['logo']);

        if (! empty($validated['headmaster_teacher_id'])) {
            $headmaster = Teacher::query()->find((int) $validated['headmaster_teacher_id']);
            if ($headmaster !== null) {
                $validated['nama_kepala_madrasah'] = $headmaster->nama;
            }
        }

        if ($request->hasFile('logo')) {
            $dir = storage_path('app/public/uploads/logo');
            File::ensureDirectoryExists($dir);

            if ($school->logo_path && File::exists(storage_path('app/public/'.$school->logo_path))) {
                @File::delete(storage_path('app/public/'.$school->logo_path));
            }

            $file = $request->file('logo');
            $filename = 'madrasah-logo-'.time().'.'.$file->getClientOriginalExtension();
            $file->move($dir, $filename);
            $validated['logo_path'] = 'uploads/logo/'.$filename;
        }

        $school->update($validated);

        return redirect()
            ->route('master.institution.edit')
            ->with('status', 'Identitas madrasah berhasil diperbarui.');
    }

    public function logo(): BinaryFileResponse
    {
        $school = SchoolProfile::current();
        if (! $school?->logo_path) {
            abort(404);
        }

        $fullPath = storage_path('app/public/'.$school->logo_path);
        if (! File::exists($fullPath)) {
            abort(404);
        }

        return response()->file($fullPath);
    }
}
