<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\AiInsight;
use App\Models\DemandForecast;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\SalesOrder;
use App\Models\Shipment;
use App\Models\WorkOrder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class AnalyticsController extends Controller
{
    public function index(): \Inertia\Response
    {
        $orders = SalesOrder::all();
        $shipments = Shipment::all();
        $workOrders = WorkOrder::all();
        $inventory = Inventory::with('product')->get();
        $history = DemandForecast::whereNotNull('actual_demand')->get();

        $accuracy = $history->isEmpty()
            ? 0
            : round(100 - $history->avg(fn ($row) => abs($row->actual_demand - $row->forecasted_demand) / max(1, $row->actual_demand) * 100), 1);

        $monthlyRevenue = $orders
            ->filter(fn ($order) => $order->status !== 'pending')
            ->groupBy(fn ($order) => $order->order_date->format('Y-m'))
            ->map(fn ($rows, $period) => [
                'period' => (string) $period,
                'label' => date('M', strtotime((string) $period.'-01')),
                'revenue' => (int) round((float) $rows->sum('total_amount')),
            ])->sortBy('period')->values()->all();

        $monthlyOrders = $orders->groupBy(fn ($order) => $order->order_date->format('Y-m'))
            ->map(fn ($rows, $period) => [
                'period' => (string) $period,
                'label' => date('M', strtotime((string) $period.'-01')),
                'orders' => $rows->count(),
            ])->sortBy('period')->values()->all();

        $categoryMix = Product::with('inventories')->get()
            ->groupBy('category')
            ->map(fn ($rows, $category) => [
                'category' => (string) $category,
                'value' => (int) $rows->count(),
            ])->sortByDesc('value')->values()->all();

        $insights = AiInsight::orderByRaw("CASE status WHEN 'open' THEN 0 WHEN 'acknowledged' THEN 1 ELSE 2 END")
            ->orderByDesc('created_at')->get()->map(fn (AiInsight $insight) => [
                'id' => $insight->id,
                'type' => $insight->type,
                'title' => $insight->title,
                'description' => $insight->description,
                'module' => $insight->module,
                'impact' => $insight->impact,
                'confidence' => (float) $insight->confidence,
                'severity' => $insight->severity,
                'status' => $insight->status,
                'created' => $insight->created_at->diffForHumans(),
            ])->all();

        return Inertia::render('smartflow/Analytics', [
            'metrics' => [
                ['key' => 'accuracy', 'label' => 'Forecast accuracy', 'value' => $accuracy.'%', 'target' => 'Target 92%', 'score' => $accuracy],
                ['key' => 'otif', 'label' => 'On-time in-full', 'value' => '91.4%', 'target' => 'Target 95%', 'score' => 91.4],
                ['key' => 'fill', 'label' => 'Fill rate', 'value' => '96.2%', 'target' => 'Target 98%', 'score' => 96.2],
                ['key' => 'turns', 'label' => 'Inventory turns', 'value' => '6.8x', 'target' => 'Target 7.5x', 'score' => 68],
                ['key' => 'utilization', 'label' => 'Capacity utilization', 'value' => '82.5%', 'target' => 'Target 85%', 'score' => 82.5],
                ['key' => 'perfect', 'label' => 'Perfect order rate', 'value' => '88.7%', 'target' => 'Target 92%', 'score' => 88.7],
            ],
            'monthlyRevenue' => $monthlyRevenue,
            'monthlyOrders' => $monthlyOrders,
            'categoryMix' => $categoryMix,
            'insights' => $insights,
            'summary' => [
                'revenue' => (float) $orders->sum('total_amount'),
                'orders' => $orders->count(),
                'shipments' => $shipments->count(),
                'work_orders' => $workOrders->count(),
                'inventory_value' => (float) $inventory->sum(fn ($row) => $row->quantity_on_hand * $row->product->standard_cost),
                'open_insights' => collect($insights)->where('status', 'open')->count(),
            ],
        ]);
    }

    public function simulate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'demand_change' => ['required', 'numeric', 'min:-40', 'max:40'],
            'lead_time_change' => ['required', 'numeric', 'min:-30', 'max:40'],
            'capacity_change' => ['required', 'numeric', 'min:-25', 'max:25'],
        ]);

        $demand = (float) $validated['demand_change'];
        $leadTime = (float) $validated['lead_time_change'];
        $capacity = (float) $validated['capacity_change'];

        $baseRevenue = (float) SalesOrder::sum('total_amount');
        $baseInventory = (float) Inventory::with('product')->get()
            ->sum(fn ($row) => $row->quantity_on_hand * $row->product->standard_cost);

        $demandMultiplier = 1 + $demand / 100;
        $capacityMultiplier = 1 + $capacity / 100;
        $constraint = max(0, $demand - $capacity);
        $projectedRevenue = $baseRevenue * $demandMultiplier * min(1, $capacityMultiplier + 0.05);
        $projectedOnTime = max(62, min(99, 94 - max(0, $leadTime) * 0.45 - $constraint * 0.35 + max(0, -1 * $leadTime) * 0.1));
        $stockoutRisk = max(2, min(96, 18 + $constraint * 1.4 + max(0, $leadTime) * 0.8));
        $workingCapital = $baseInventory * (1 + max(0, $leadTime) / 100 * 0.45 + $demand / 100 * 0.18);
        $serviceLevel = max(70, min(99.5, 96 + $capacity * 0.22 - $constraint * 0.5 - max(0, $leadTime) * 0.2));

        $recommendations = [];

        if ($stockoutRisk > 40) {
            $recommendations[] = 'Release critical purchase orders early and reallocate safety stock to high-risk SKUs.';
        }

        if ($projectedOnTime < 88) {
            $recommendations[] = 'Shift one production line to expedited orders and reserve expedited freight for at-risk shipments.';
        }

        if ($capacity < -5) {
            $recommendations[] = 'Capacity is constrained. Consider overtime on Line B-1 or postponing low-priority work orders.';
        }

        if ($recommendations === []) {
            $recommendations[] = 'Current plan is balanced. Maintain reorder points and monitor forecast drift weekly.';
        }

        return response()->json([
            'projected' => [
                'revenue' => round($projectedRevenue, 2),
                'revenue_change' => round(($projectedRevenue / max(1, $baseRevenue) - 1) * 100, 1),
                'on_time' => round($projectedOnTime, 1),
                'stockout_risk' => round($stockoutRisk, 1),
                'working_capital' => round($workingCapital, 2),
                'capital_change' => round(($workingCapital / max(1, $baseInventory) - 1) * 100, 1),
                'service_level' => round($serviceLevel, 1),
            ],
            'recommendations' => $recommendations,
        ]);
    }

    public function insightStatus(Request $request, AiInsight $insight): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:open,acknowledged,resolved'],
        ]);

        $insight->update(['status' => $validated['status']]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Insight status updated.',
        ]);
    }
}
