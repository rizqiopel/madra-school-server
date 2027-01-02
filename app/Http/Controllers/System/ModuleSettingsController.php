<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\AuditService;
use App\Services\ModuleConfigService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModuleSettingsController extends Controller
{
    public function __construct(
        private readonly ModuleConfigService $modules,
        private readonly AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('system/modules', [
            'modules' => $this->modules->catalog(),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [
            'modules' => ['required', 'array'],
        ];

        foreach (array_keys(ModuleConfigService::MODULES) as $key) {
            $rules["modules.{$key}"] = ['required', 'boolean'];
        }

        /** @var array{modules: array<string, bool>} $validated */
        $validated = $request->validate($rules);

        $before = $this->modules->enabledMap();
        $after = $this->modules->update($validated['modules']);

        $this->audit->record(
            action: 'modules.updated',
            module: 'system',
            entity: null,
            oldValues: $before,
            newValues: $after,
            actor: $request->user(),
        );

        return redirect()
            ->route('system.modules.index')
            ->with('status', 'Pengaturan modul MADRA berhasil disimpan.');
    }
}
