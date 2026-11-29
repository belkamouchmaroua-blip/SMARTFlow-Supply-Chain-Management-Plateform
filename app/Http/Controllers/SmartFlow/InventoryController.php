<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\Inventory;
use App\Models\Product;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\Warehouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class InventoryController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $products = Product::with('inventories.warehouse')
            ->when($search !== '', fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('sku', 'like', "%{$search}%"))
            ->orderBy('name')
            ->get();

        $rows = $products->map(function (Product $product) {
            $onHand = (int) $product->inventories->sum('quantity_on_hand');
            $reserved = (int) $product->inventories->sum('quantity_reserved');
            $inTransit = (int) $product->inventories->sum('quantity_in_transit');
            $reorderPoint = (int) $product->reorder_point;

            $status = $onHand === 0
                ? 'out_of_stock'
                : ($onHand <= (int) $product->safety_stock
                    ? 'critical'
                    : ($onHand < $reorderPoint ? 'low' : 'healthy'));

            return [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'unit' => $product->unit,
                'on_hand' => $onHand,
                'reserved' => $reserved,
                'available' => max(0, $onHand - $reserved),
                'in_transit' => $inTransit,
                'reorder_point' => $reorderPoint,
                'safety_stock' => (int) $product->safety_stock,
                'lead_time_days' => $product->lead_time_days,
                'coverage_days' => $reorderPoint > 0
                    ? (int) round($onHand / max(1, $reorderPoint / 30))
                    : 0,
                'value' => (float) ($onHand * $product->standard_cost),
                'status' => $status,
                'locations' => $product->inventories->map(fn (Inventory $row) => [
                    'warehouse' => $row->warehouse->code,
                    'name' => $row->warehouse->name,
                    'on_hand' => $row->quantity_on_hand,
                ])->all(),
            ];
        });

        if ($status !== 'all') {
            $rows = $rows->filter(fn ($row) => $row['status'] === $status)->values();
        }

        $allRows = Product::with('inventories')->get()->map(fn (Product $product) => [
            'status' => (int) $product->inventories->sum('quantity_on_hand') <= (int) $product->safety_stock
                ? 'critical'
                : ((int) $product->inventories->sum('quantity_on_hand') < $product->reorder_point ? 'low' : 'healthy'),
        ]);

        $warehouses = Warehouse::with('inventories.product')->get()->map(fn (Warehouse $warehouse) => [
            'id' => $warehouse->id,
            'code' => $warehouse->code,
            'name' => $warehouse->name,
            'location' => $warehouse->location,
            'manager' => $warehouse->manager,
            'capacity' => $warehouse->capacity,
            'units' => (int) $warehouse->inventories->sum('quantity_on_hand'),
            'skus' => $warehouse->inventories->count(),
            'value' => (float) $warehouse->inventories->sum(fn ($row) => $row->quantity_on_hand * $row->product->standard_cost),
        ])->all();

        return Inertia::render('smartflow/Inventory', [
            'items' => $rows->all(),
            'warehouses' => $warehouses,
            'filters' => ['search' => $search, 'status' => $status],
            'summary' => [
                'total_value' => (float) $rows->sum('value'),
                'total_units' => (int) $rows->sum('on_hand'),
                'low_stock' => $allRows->whereIn('status', ['low', 'critical'])->count(),
                'out_of_stock' => $allRows->where('status', 'critical')->count(),
                'in_transit' => (int) $rows->sum('in_transit'),
            ],
            'categories' => $rows->groupBy('category')->map(fn ($group, $category) => [
                'category' => (string) $category,
                'value' => (float) $group->sum('value'),
                'units' => (int) $group->sum('on_hand'),
            ])->sortByDesc('value')->values()->all(),
        ]);
    }

    public function replenish(Product $product): RedirectResponse
    {
        $available = (int) $product->inventories()->sum('quantity_on_hand')
            - (int) $product->inventories()->sum('quantity_reserved');

        $quantity = max(100, ((int) $product->reorder_point * 2) - $available);
        $supplier = Supplier::where('status', 'active')->orderBy('rating', 'desc')->first();

        if (! $supplier) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'No active supplier is available for replenishment.',
            ]);
        }

        $order = PurchaseOrder::create([
            'po_number' => 'PO-'.now()->format('Y').'-'.(500 + (int) PurchaseOrder::max('id') + 1),
            'supplier_id' => $supplier->id,
            'order_date' => now()->startOfDay(),
            'expected_date' => now()->addDays($supplier->lead_time_days)->startOfDay(),
            'status' => 'pending',
            'total_amount' => round($quantity * (float) $product->standard_cost, 2),
            'notes' => 'Auto-generated replenishment suggestion from SmartFlow AI.',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'quantity' => $quantity,
            'unit_price' => $product->standard_cost,
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "Draft purchase order {$order->po_number} created for {$product->name}.",
        ]);
    }
}
