<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\OperationsMetrics\LaunchMetricsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class LaunchMetricsController extends Controller
{
    public function __invoke(Request $request, LaunchMetricsService $metricsService): View
    {
        $window = (string) $request->query('window', '30d');
        $dashboard = $metricsService->buildDashboardMetrics($window);

        return view('admin.launch-metrics', [
            'dashboard' => $dashboard,
        ]);
    }
}
