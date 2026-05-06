<?php

namespace App\Http\Controllers;

use App\Services\WebsiteGeneration\WebsiteGenerationMetricsService;
use App\Services\WebsiteGeneration\WebsiteGenerationOperationsGuardService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class AdminWebsiteGenerationMetricsController extends Controller
{
    public function __invoke(
        Request $request,
        WebsiteGenerationMetricsService $metricsService,
        WebsiteGenerationOperationsGuardService $guardService
    ): View
    {
        $window = (string) $request->query('window', '30d');
        $dashboard = $metricsService->buildDashboardMetrics($window);
        $guardrailCapacity = $guardService->evaluateDispatchCapacity();

        return view('admin.website-generation-metrics', [
            'dashboard' => $dashboard,
            'guardrailCapacity' => $guardrailCapacity,
        ]);
    }
}
