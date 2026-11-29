<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesOrder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class OrderController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $query = SalesOrder::with('customer', 'items.product')
            ->when($search !== '', function ($builder) use ($search) {
                $builder->where('order_number', 'like', "%{$search}%")
                    ->orWhereHas('customer', fn ($customerQuery) => $customerQuery
                        ->where('name', 'like', "%{$search}%"));
            })
            ->when($status !== 'all', fn ($builder) => $builder->where('status', $status));

        $orders = $query->get()->sortByDesc('order_date')->map(fn (SalesOrder $order) => [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'customer' => $order->customer->name,
            'customer_region' => $order->customer->region,
            'order_date' => $order->order_date->format('M d, Y'),
            'required_date' => $order->required_date->format('M d, Y'),
            'status' => $order->status,
            'priority' => $order->priority,
            'total' => (float) $order->total_amount,
            'items' => $order->items->map(fn ($item) => [
                'id' => $item->id,
                'product' => $item->product->name,
                'sku' => $item->product->sku,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'delivered' => $item->delivered_quantity,
                'line_total' => (float) ($item->unit_price * $item->quantity),
            ])->all(),
            'fulfillment' => $order->items->isEmpty()
                ? 0
                : (int) round($order->items->avg(fn ($item) => $item->quantity > 0
                    ? $item->delivered_quantity / $item->quantity * 100
                    : 0)),
            'notes' => $order->notes,
        ])->values()->all();

        $allOrders = SalesOrder::get();
        $statusCounts = $allOrders->countBy('status');

        return Inertia::render('smartflow/Orders', [
            'orders' => $orders,
            'filters' => ['search' => $search, 'status' => $status],
            'statuses' => ['all', 'pending', 'confirmed', 'processing', 'shipped', 'completed'],
            'statusCounts' => [
                'all' => $allOrders->count(),
                ...$statusCounts->all(),
            ],
            'summary' => [
                'total_orders' => $allOrders->count(),
                'open_orders' => $allOrders->whereNotIn('status', ['completed'])->count(),
                'booked_value' => (float) $allOrders->sum('total_amount'),
                'avg_order_value' => $allOrders->isEmpty()
                    ? 0
                    : (float) $allOrders->avg('total_amount'),
            ],
            'customers' => Customer::orderBy('name')->get(['id', 'name', 'region'])->all(),
            'products' => Product::orderBy('name')->get(['id', 'name', 'sku', 'selling_price'])->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'required_date' => ['required', 'date', 'after_or_equal:today'],
            'priority' => ['required', 'in:normal,high'],
            'notes' => ['nullable', 'string', 'max:500'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        $products = Product::whereIn('id', array_column($validated['items'], 'product_id'))
            ->get()->keyBy('id');

        $total = collect($validated['items'])->reduce(
            fn ($sum, $item) => $sum + $item['quantity'] * (float) $products->get($item['product_id'])->selling_price,
            0,
        );

        $order = SalesOrder::create([
            'order_number' => 'SO-'.now()->format('Y').'-'.(1000 + (int) SalesOrder::max('id') + 1),
            'customer_id' => $validated['customer_id'],
            'order_date' => now()->startOfDay(),
            'required_date' => $validated['required_date'],
            'status' => 'pending',
            'priority' => $validated['priority'],
            'total_amount' => round($total, 2),
            'notes' => $validated['notes'] ?? null,
        ]);

        foreach ($validated['items'] as $item) {
            $order->items()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price' => $products->get($item['product_id'])->selling_price,
            ]);
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Order {$order->order_number} created and sent to planning.",
        ]);
    }

    public function updateStatus(Request $request, SalesOrder $order): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:pending,confirmed,processing,shipped,completed'],
        ]);

        $order->update(['status' => $validated['status']]);

        if (in_array($validated['status'], ['shipped', 'completed'], true)) {
            foreach ($order->items as $item) {
                $item->update(['delivered_quantity' => $item->quantity]);
            }
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$order->order_number} moved to ".ucfirst($validated['status']).'.',
        ]);
    }
}
