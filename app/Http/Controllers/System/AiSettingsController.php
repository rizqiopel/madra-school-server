<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\AiAssistantService;
use App\Services\AiConfigService;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AiSettingsController extends Controller
{
    public function __construct(
        private AiConfigService $configService,
        private AiAssistantService $assistantService,
        private AuditService $audit,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('system/ai', [
            'config' => $this->configService->publicConfig(),
            'presets' => $this->configService->presets(),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $presetKeys = array_keys($this->configService->presets());

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'provider' => ['required', 'string', 'in:'.implode(',', $presetKeys)],
            'base_url' => ['required', 'url', 'max:255'],
            'model' => ['required', 'string', 'max:120'],
            'api_key' => ['nullable', 'string', 'max:500'],
            'clear_api_key' => ['nullable', 'boolean'],
            'redact_pii' => ['required', 'boolean'],
            'max_tokens' => ['required', 'integer', 'min:256', 'max:4096'],
            'timeout' => ['required', 'integer', 'min:10', 'max:120'],
        ]);

        $this->configService->saveConfig([
            'enabled' => (bool) $validated['enabled'],
            'provider' => (string) $validated['provider'],
            'base_url' => (string) $validated['base_url'],
            'model' => (string) $validated['model'],
            'api_key' => isset($validated['api_key']) ? (string) $validated['api_key'] : null,
            'clear_api_key' => (bool) ($validated['clear_api_key'] ?? false),
            'redact_pii' => (bool) $validated['redact_pii'],
            'max_tokens' => (int) $validated['max_tokens'],
            'timeout' => (int) $validated['timeout'],
        ]);

        $this->audit->record('update', 'ai_settings', null, null, [
            'enabled' => (bool) $validated['enabled'],
            'provider' => $validated['provider'],
            'model' => $validated['model'],
            'redact_pii' => (bool) $validated['redact_pii'],
        ]);

        return back()->with('status', 'Pengaturan Asisten AI berhasil disimpan.');
    }

    public function test(): RedirectResponse
    {
        $result = $this->assistantService->testConnection();

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        return back()->with('status', $result['message']);
    }
}
