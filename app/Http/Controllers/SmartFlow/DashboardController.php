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
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(): \Inertia\Response
    {
        $products = Product::all()->keyBy('id');
        $orders = SalesOrder::with('customer', 'items.product')->get();
        $inventory = Inventory::with('product', 'warehouse')->get();
        $workOrders = WorkOrder::with('product')->get();
        $shipments = Shipment::with('salesOrder.customer')->get();

        $forecastRows = DemandForecast::with('product')
            ->orderBy('period')
            ->get()
            ->groupBy('period');

        $demandSeries = $forecastRows->map(fn ($rows, $period) => [
            'period' => (string) $period,
            'label' => date('M Y', strtotime((string) $period.'-01')),
            'forecast' => (int) $rows->sum('forecasted_demand'),
            'actual' => $rows->filter(fn ($row) => $row->actual_demand !== null)->isEmpty()
                ? null
                : (int) $rows->sum('actual_demand'),
        ])->values()->all();

        $revenueRows = $orders
            ->filter(fn ($order) => in_array($order->status, ['shipped', 'completed'], true))
            ->groupBy(fn ($order) => $order->order_date->format('Y-m'));

        $revenueSeries = $revenueRows->map(fn ($rows, $period) => [
            'period' => (string) $period,
            'label' => date('M', strtotime((string) $period.'-01')),
            'value' => (int) round((float) $rows->sum('total_amount')),
        ])->sortBy('period')->values()->all();

        $statusCounts = $orders->countBy('status');
        $orderStatusMix = $statusCounts->map(fn ($count, $status) => [
            'status' => (string) $status,
            'count' => $count,
        ])->values()->all();

        $delivered = $shipments->where('status', 'delivered')->count();
        $delayed = $shipments->where('status', 'delayed')->count();
        $onTimeRate = $delivered + $delayed > 0
            ? round($delivered / ($delivered + $delayed) * 100, 1)
            : 0;

        $historical = DemandForecast::whereNotNull('actual_demand')->get();
        $forecastAccuracy = $historical->isNotEmpty()
            ? round(100 - $historical->avg(fn ($row) => abs($row->actual_demand - $row->forecasted_demand) / max(1, $row->actual_demand) * 100), 1)
            : 0;

        $stockByProduct = $inventory->groupBy('product_id')->map(fn ($rows, $id) => [
            'product' => $products->get($id),
            'on_hand' => (int) $rows->sum('quantity_on_hand'),
            'in_transit' => (int) $rows->sum('quantity_in_transit'),
        ])->values();

        $lowStock = $stockByProduct
            ->filter(fn ($row) => $row['on_hand'] < $row['product']->reorder_point)
            ->sort(fn ($a, $b) => $a['on_hand'] - $b['on_hand'])
            ->take(5)
            ->map(fn ($row) => [
                'sku' => $row['product']->sku,
                'name' => $row['product']->name,
                'on_hand' => $row['on_hand'],
                'reorder_point' => $row['product']->reorder_point,
                'in_transit' => $row['in_transit'],
            ])->values()->all();

        $kpis = [
            [
                'key' => 'revenue',
                'label' => 'Revenue booked',
                'value' => '$'.number_format((float) $orders->sum('total_amount'), 0),
                'change' => 12.8,
                'hint' => 'vs. previous 30 days',
            ],
            [
                'key' => 'orders',
                'label' => 'Active orders',
                'value' => (string) $orders->whereNotIn('status', ['completed'])->count(),
                'change' => 8.4,
                'hint' => 'awaiting fulfillment',
            ],
            [
                'key' => 'accuracy',
                'label' => 'Forecast accuracy',
                'value' => $forecastAccuracy.'%',
                'change' => 3.2,
                'hint' => 'ensemble model average',
            ],
            [
                'key' => 'inventory',
                'label' => 'Inventory value',
                'value' => '$'.number_format((float) $inventory->sum(fn ($row) => $row->quantity_on_hand * $row->product->standard_cost), 0),
                'change' => -2.1,
                'hint' => 'across 3 warehouses',
            ],
            [
                'key' => 'delivery',
                'label' => 'On-time delivery',
                'value' => $onTimeRate.'%',
                'change' => 5.6,
                'hint' => 'last 30 days',
            ],
            [
                'key' => 'production',
                'label' => 'Work orders open',
                'value' => (string) $workOrders->whereNotIn('status', ['completed'])->count(),
                'change' => -4.3,
                'hint' => 'across 5 lines',
            ],
        ];

        return Inertia::render('Dashboard', [
            'kpis' => $kpis,
            'demandSeries' => $demandSeries,
            'revenueSeries' => $revenueSeries,
            'orderStatusMix' => $orderStatusMix,
            'insights' => AiInsight::where('status', '!=', 'resolved')
                ->orderByDesc('created_at')->limit(4)
                ->get(['id', 'type', 'title', 'module', 'impact', 'severity', 'confidence'])
                ->all(),
            'recentOrders' => $orders->sortByDesc('order_date')->take(5)->map(fn ($order) => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'customer' => $order->customer->name,
                'date' => $order->order_date->format('M d'),
                'total' => (float) $order->total_amount,
                'status' => $order->status,
                'items' => $order->items->count(),
            ])->values()->all(),
            'production' => $workOrders->whereIn('status', ['in_progress', 'delayed', 'scheduled'])
                ->sortBy('due_date')->take(5)->map(fn ($order) => [
                    'id' => $order->id,
                    'work_order_number' => $order->work_order_number,
                    'product' => $order->product->name,
                    'line' => $order->production_line,
                    'due' => $order->due_date->format('M d'),
                    'status' => $order->status,
                    'progress' => $order->quantity > 0
                        ? (int) round($order->completed_quantity / $order->quantity * 100)
                        : 0,
                ])->values()->all(),
            'lowStock' => $lowStock,
        ]);
    }
}
