<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProductionController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $status = (string) $request->input('status', 'all');

        $orders = WorkOrder::with('product')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->get()
            ->sortBy('due_date')
            ->map(fn (WorkOrder $order) => [
                'id' => $order->id,
                'work_order_number' => $order->work_order_number,
                'product' => $order->product->name,
                'sku' => $order->product->sku,
                'category' => $order->product->category,
                'quantity' => $order->quantity,
                'completed' => $order->completed_quantity,
                'progress' => $order->quantity > 0
                    ? (int) round($order->completed_quantity / $order->quantity * 100)
                    : 0,
                'start_date' => $order->start_date->format('M d, Y'),
                'due_date' => $order->due_date->format('M d, Y'),
                'status' => $order->status,
                'priority' => $order->priority,
                'line' => $order->production_line,
                'supervisor' => $order->supervisor,
                'notes' => $order->notes,
            ])->values()->all();

        $allOrders = WorkOrder::get();
        $lines = $allOrders->groupBy('production_line')->map(fn ($rows, $line) => [
            'line' => (string) $line,
            'orders' => $rows->count(),
            'units' => (int) $rows->sum('quantity'),
            'utilization' => min(100, 48 + $rows->count() * 9),
            'active' => $rows->whereIn('status', ['in_progress', 'delayed'])->count(),
        ])->sortByDesc('utilization')->values();

        return Inertia::render('smartflow/Production', [
            'orders' => $orders,
            'lines' => $lines,
            'filters' => ['status' => $status],
            'statuses' => ['all', 'scheduled', 'in_progress', 'completed', 'delayed', 'paused'],
            'statusCounts' => [
                'all' => $allOrders->count(),
                ...$allOrders->countBy('status')->all(),
            ],
            'summary' => [
                'open_orders' => $allOrders->whereNotIn('status', ['completed'])->count(),
                'units_queued' => (int) $allOrders->whereNotIn('status', ['completed'])->sum('quantity'),
                'completed_units' => (int) $allOrders->where('status', 'completed')->sum('quantity'),
                'utilization' => round((float) $lines->avg('utilization'), 1),
                'on_time_rate' => round(100 - $allOrders->where('status', 'delayed')->count() * 4, 1),
            ],
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'quantity' => ['required', 'integer', 'min:10', 'max:100000'],
            'due_date' => ['required', 'date', 'after_or_equal:today'],
            'production_line' => ['required', 'in:Line A-1,Line A-2,Line B-1,Line B-2,Line C-1'],
            'priority' => ['required', 'in:normal,urgent'],
        ]);

        $order = WorkOrder::create([
            'work_order_number' => 'WO-'.now()->format('Y').'-'.(900 + (int) WorkOrder::max('id') + 1),
            'product_id' => $validated['product_id'],
            'quantity' => $validated['quantity'],
            'completed_quantity' => 0,
            'start_date' => now()->startOfDay(),
            'due_date' => $validated['due_date'],
            'status' => 'scheduled',
            'priority' => $validated['priority'],
            'production_line' => $validated['production_line'],
            'supervisor' => 'A. Hoffmann',
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Work order {$order->work_order_number} scheduled on {$order->production_line}.",
        ]);
    }

    public function progress(WorkOrder $workOrder): RedirectResponse
    {
        $step = (int) max(25, round($workOrder->quantity * 0.15));
        $completed = min($workOrder->quantity, $workOrder->completed_quantity + $step);

        $workOrder->update([
            'completed_quantity' => $completed,
            'status' => $completed >= $workOrder->quantity
                ? 'completed'
                : 'in_progress',
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$workOrder->work_order_number} progress updated to {$completed} units.",
        ]);
    }
}
