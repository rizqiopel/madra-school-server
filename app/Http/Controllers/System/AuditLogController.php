<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $moduleFilter = $request->string('module')->toString();

        $logs = AuditLog::query()
            ->when($moduleFilter !== '' && $moduleFilter !== 'semua', fn ($q) => $q->where('module', $moduleFilter))
            ->with('user:id,name,username')
            ->orderByDesc('created_at')
            ->limit(150)
            ->get()
            ->map(fn (AuditLog $log): array => [
                'id' => $log->id,
                'action' => $log->action,
                'module' => $log->module,
                'entity_type' => $log->entity_type,
                'entity_id' => $log->entity_id,
                'user_name' => $log->user?->name ?? 'Sistem',
                'username' => $log->user?->username,
                'ip_address' => $log->ip_address,
                'created_at' => $log->created_at->format('Y-m-d H:i:s'),
            ]);

        $modules = AuditLog::query()
            ->select('module')
            ->distinct()
            ->orderBy('module')
            ->pluck('module')
            ->values();

        return Inertia::render('system/audit-logs', [
            'logs' => $logs,
            'modules' => $modules,
            'moduleFilter' => $moduleFilter !== '' ? $moduleFilter : 'semua',
        ]);
    }
}
