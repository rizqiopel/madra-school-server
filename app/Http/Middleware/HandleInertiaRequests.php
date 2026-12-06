<?php

namespace App\Http\Middleware;

use App\Models\SchoolProfile;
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

        return [
            ...parent::share($request),
            'name' => $school?->nama_sekolah ?? config('app.name'),
            'school' => $school ? [
                'nama_sekolah' => $school->nama_sekolah,
                'npsn' => $school->npsn,
                'jenjang' => $school->jenjang,
                'timezone' => $school->timezone,
            ] : null,
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
        ];
    }
}
