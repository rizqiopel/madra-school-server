<?php

namespace App\Http\Middleware;

use App\Models\SchoolProfile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsureSchoolConfigured
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up', '.well-known/*')) {
            return $next($request);
        }

        if (! Schema::hasTable('school_profiles')) {
            return $next($request);
        }

        $school = SchoolProfile::current();
        $isSetupRoute = $request->routeIs('setup.*');
        $isPublicPreSetupRoute = $isSetupRoute || $request->routeIs('home', 'institution.logo');

        if ($school === null) {
            if ($isPublicPreSetupRoute) {
                return $next($request);
            }

            return redirect()->route('setup.index');
        }

        if ($school->timezone !== '') {
            config(['app.timezone' => $school->timezone]);
            date_default_timezone_set($school->timezone);
        }

        if ($isSetupRoute) {
            return redirect()->route($request->user() ? 'dashboard' : 'login');
        }

        return $next($request);
    }
}
