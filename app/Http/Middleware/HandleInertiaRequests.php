<?php

namespace App\Http\Middleware;

use App\Models\AcademicPeriod;
use App\Models\SchoolProfile;
use App\Services\AiConfigService;
use App\Services\AppUpdateService;
use App\Services\ModuleConfigService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $school = Schema::hasTable('school_profiles') ? SchoolProfile::current() : null;
        $activePeriod = $school !== null && Schema::hasTable('academic_periods')
            ? AcademicPeriod::active()
            : null;

        return [
            ...parent::share($request),
            'name' => $school !== null ? $school->nama_sekolah : config('app.name'),
            'school' => $school ? [
                'nama_sekolah' => $school->nama_sekolah,
                'nsm' => $school->nsm,
                'npsn' => $school->npsn,
                'jenjang' => $school->jenjang,
                'akreditasi' => $school->akreditasi,
                'status_madrasah' => $school->status_madrasah,
                'nama_kepala_madrasah' => $school->nama_kepala_madrasah,
                'alamat_lengkap' => $school->fullAddress(),
                'telepon' => $school->telepon,
                'email' => $school->email,
                'timezone' => $school->timezone,
                'logo_url' => $school->logoUrl(),
            ] : null,
            'activePeriod' => $activePeriod ? [
                'tahun_ajaran' => $activePeriod->tahun_ajaran,
                'semester' => $activePeriod->semester,
            ] : null,
            'auth' => [
                'user' => $request->user(),
                'roles' => $request->user()?->roleSlugs() ?? [],
            ],
            'aiEnabled' => Schema::hasTable('system_settings')
                ? app(AiConfigService::class)->isEnabled()
                : false,
            'enabledModules' => Schema::hasTable('system_settings')
                ? app(ModuleConfigService::class)->enabledMap()
                : [],
            'appMeta' => app(AppUpdateService::class)->metadata(),
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
