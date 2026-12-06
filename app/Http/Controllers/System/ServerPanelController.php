<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\LanServerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ServerPanelController extends Controller
{
    public function __construct(
        private readonly LanServerService $lanServer,
    ) {}

    public function index(Request $request): Response
    {
        return Inertia::render('system/server', [
            'server' => $this->lanServer->status(),
            'status' => $request->session()->get('status'),
            'error' => $request->session()->get('error'),
        ]);
    }

    public function start(): RedirectResponse
    {
        $result = $this->lanServer->start();

        return redirect()
            ->route('system.server.index')
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function stop(): RedirectResponse
    {
        $result = $this->lanServer->stop();

        return redirect()
            ->route('system.server.index')
            ->with($result['ok'] ? 'status' : 'error', $result['message']);
    }

    public function updatePort(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'port' => ['required', 'integer', 'min:1024', 'max:65535'],
        ], [
            'port.required' => 'Nomor port wajib diisi.',
            'port.integer' => 'Nomor port harus berupa angka.',
            'port.min' => 'Nomor port minimal 1024.',
            'port.max' => 'Nomor port maksimal 65535.',
        ]);

        $this->lanServer->setPort((int) $validated['port']);

        return redirect()
            ->route('system.server.index')
            ->with('status', "Port LAN diperbarui ke {$validated['port']}. Mulai ulang Server LAN jika sedang berjalan.");
    }
}
