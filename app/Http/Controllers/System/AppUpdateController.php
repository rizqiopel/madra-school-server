<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\AppUpdateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AppUpdateController extends Controller
{
    public function __invoke(Request $request, AppUpdateService $updateService): JsonResponse
    {
        $force = $request->boolean('force');

        return response()->json($updateService->checkForUpdate($force));
    }

    public function download(AppUpdateService $updateService): JsonResponse
    {
        @set_time_limit(0);

        return response()->json($updateService->downloadLatestInstaller());
    }

    public function downloadStatus(AppUpdateService $updateService): JsonResponse
    {
        return response()->json($updateService->getDownloadStatus());
    }

    public function openDownloaded(Request $request, AppUpdateService $updateService): JsonResponse
    {
        $run = $request->boolean('run');

        return response()->json($updateService->openDownloadedInstaller($run));
    }
}
