<?php

namespace App\Http\Controllers;

use App\Services\DashboardDataService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(
        Request $request,
        DashboardDataService $dashboardData,
    ): Response {
        $payload = $dashboardData->build($request->user());
        $payload['status'] = $request->session()->get('status');

        return Inertia::render('dashboard', $payload);
    }
}
