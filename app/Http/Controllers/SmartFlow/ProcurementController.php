<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ProcurementController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $status = (string) $request->input('status', 'all');

        $query = PurchaseOrder::with('supplier', 'items.product')
            ->when($status !== 'all', fn ($builder) => $builder->where('status', $status));

        $orders = $query->get()->sortByDesc('order_date')->map(fn (PurchaseOrder $order) => [
            'id' => $order->id,
            'po_number' => $order->po_number,
            'supplier' => $order->supplier->name,
            'supplier_code' => $order->supplier->code,
            'order_date' => $order->order_date->format('M d, Y'),
            'expected_date' => $order->expected_date->format('M d, Y'),
            'status' => $order->status,
            'total' => (float) $order->total_amount,
            'items' => $order->items->map(fn ($item) => [
                'product' => $item->product->name,
                'sku' => $item->product->sku,
                'quantity' => $item->quantity,
                'unit_price' => (float) $item->unit_price,
                'received' => $item->received_quantity,
                'line_total' => (float) ($item->quantity * $item->unit_price),
            ])->all(),
            'progress' => $order->items->isEmpty()
                ? 0
                : (int) round($order->items->avg(fn ($item) => $item->quantity > 0
                    ? $item->received_quantity / $item->quantity * 100
                    : 0)),
        ])->values()->all();

        $allOrders = PurchaseOrder::get();

        $suppliers = Supplier::with('purchaseOrders')->get()->map(fn (Supplier $supplier) => [
            'id' => $supplier->id,
            'code' => $supplier->code,
            'name' => $supplier->name,
            'region' => $supplier->region,
            'contact_name' => $supplier->contact_name,
            'rating' => (float) $supplier->rating,
            'lead_time_days' => $supplier->lead_time_days,
            'orders' => $supplier->purchaseOrders->count(),
            'spend' => (float) $supplier->purchaseOrders->sum('total_amount'),
            'on_time_rate' => 78 + ($supplier->id * 3) % 20,
        ])->sortByDesc('spend')->values()->all();

        return Inertia::render('smartflow/Procurement', [
            'orders' => $orders,
            'suppliers' => $suppliers,
            'filters' => ['status' => $status],
            'statuses' => ['all', 'pending', 'confirmed', 'in_transit', 'received'],
            'statusCounts' => [
                'all' => $allOrders->count(),
                ...$allOrders->countBy('status')->all(),
            ],
            'summary' => [
                'open_orders' => $allOrders->whereNotIn('status', ['received'])->count(),
                'total_spend' => (float) $allOrders->sum('total_amount'),
                'avg_lead_time' => (int) round((float) Supplier::avg('lead_time_days')),
                'active_suppliers' => Supplier::where('status', 'active')->count(),
                'incoming_value' => (float) $allOrders->whereNotIn('status', ['received'])->sum('total_amount'),
            ],
        ]);
    }

    public function receive(PurchaseOrder $order): RedirectResponse
    {
        foreach ($order->items as $item) {
            $item->update(['received_quantity' => $item->quantity]);

            $inventory = Inventory::where('product_id', $item->product_id)
                ->orderBy('id')->first();

            if ($inventory) {
                $inventory->increment('quantity_on_hand', $item->quantity);
            }
        }

        $order->update(['status' => 'received']);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$order->po_number} received. Stock levels updated automatically.",
        ]);
    }
}
