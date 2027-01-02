<?php

namespace App\Http\Middleware;

use App\Services\ModuleConfigService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(
        private readonly ModuleConfigService $modules,
    ) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        if ($this->modules->isEnabled($module)) {
            return $next($request);
        }

        $label = $this->modules->labelFor($module);
        $message = "Modul {$label} sedang dinonaktifkan oleh Super Admin.";

        if ($request->expectsJson() || $request->isMethod('post') || $request->isMethod('put') || $request->isMethod('patch') || $request->isMethod('delete')) {
            abort(403, $message);
        }

        return redirect()
            ->route('dashboard')
            ->with('error', $message);
    }
}
