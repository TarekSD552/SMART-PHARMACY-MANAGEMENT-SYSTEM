<?php

namespace App\Http\Controllers;

use App\Services\AnalyticsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AnalyticsController extends Controller
{
    /**
     * Smart Analytics Dashboard.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->can('analytics.view')) {
            abort(403, 'Unauthorized access to Analytics Dashboard.');
        }

        $canProfit = $user->can('profit.view') && $user->can('analytics.profit');
        $period = $request->get('period', '30_days');

        $salesTrend = AnalyticsService::getSalesTrend($period);
        $procurementTrend = AnalyticsService::getProcurementTrend($period);
        $demandAnalysis = AnalyticsService::getDemandAnalysis(30);
        $expiryRisk = AnalyticsService::getExpiryRiskAnalysis();
        $reorderRecs = AnalyticsService::getReorderRecommendations(5, 7);
        $salesForecast = AnalyticsService::getSalesForecast(7, 30);

        $profitability = null;
        if ($canProfit) {
            $profitability = AnalyticsService::getProfitabilityAnalysis(30);
        }

        return view('analytics.index', compact(
            'salesTrend',
            'procurementTrend',
            'demandAnalysis',
            'expiryRisk',
            'reorderRecs',
            'salesForecast',
            'profitability',
            'canProfit',
            'period'
        ));
    }

    /**
     * Sales & Procurement Trend Data Endpoint (JSON).
     */
    public function trendsData(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->can('analytics.view')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $period = $request->get('period', '30_days');
        $sales = AnalyticsService::getSalesTrend($period);
        $procurement = AnalyticsService::getProcurementTrend($period);

        return response()->json([
            'sales' => $sales,
            'procurement' => $procurement,
        ]);
    }

    /**
     * Profitability Data Endpoint (JSON). Gated by profit.view.
     */
    public function profitabilityData(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->can('profit.view') || !$user->can('analytics.profit')) {
            return response()->json(['error' => 'Unauthorized. profit.view is required.'], 403);
        }

        $days = (int) $request->get('days', 30);
        $data = AnalyticsService::getProfitabilityAnalysis($days);

        return response()->json($data);
    }

    /**
     * Sales Forecast Data Endpoint (JSON).
     */
    public function forecastData(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->can('analytics.view') && !$user->can('analytics.forecast')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $horizon = (int) $request->get('horizon', 7);
        $history = (int) $request->get('history', 30);
        $forecast = AnalyticsService::getSalesForecast($horizon, $history);

        return response()->json($forecast);
    }

    /**
     * Supplier Price Comparison Endpoint (JSON).
     */
    public function supplierComparisonData(Request $request): JsonResponse
    {
        $user = $request->user();
        if (!$user->can('analytics.view')) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $medicineId = $request->get('medicine_id') ? (int) $request->get('medicine_id') : null;
        $comparison = AnalyticsService::getSupplierPriceComparison($medicineId);

        return response()->json($comparison);
    }
}
