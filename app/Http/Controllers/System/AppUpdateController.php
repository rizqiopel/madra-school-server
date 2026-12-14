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
}
