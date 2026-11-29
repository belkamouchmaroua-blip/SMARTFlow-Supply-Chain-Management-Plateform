<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\DemandForecast;
use App\Models\Inventory;
use App\Models\MaterialRequirement;
use App\Models\Product;
use App\Models\WorkOrder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class MrpController extends Controller
{
    public function index(): \Inertia\Response
    {
        $requirements = MaterialRequirement::with('product')
            ->orderBy('needed_by')
            ->get()
            ->map(fn (MaterialRequirement $row) => [
                'id' => $row->id,
                'sku' => $row->product->sku,
                'product' => $row->product->name,
                'category' => $row->product->category,
                'source' => $row->source,
                'gross' => $row->gross_requirement,
                'on_hand' => $row->on_hand,
                'scheduled' => $row->scheduled_receipts,
                'net' => $row->net_requirement,
                'planned_order' => $row->planned_order_qty,
                'needed_by' => $row->needed_by->format('M d, Y'),
                'status' => $row->status,
                'lead_time_days' => $row->product->lead_time_days,
            ])->all();

        $nextPeriod = DemandForecast::whereNull('actual_demand')
            ->pluck('period')->sort()->first() ?? now()->format('Y-m');

        $plannedByPeriod = DemandForecast::where('period', '>=', $nextPeriod)
            ->orderBy('period')
            ->get()
            ->groupBy('period')
            ->map(fn ($rows, $period) => [
                'period' => (string) $period,
                'label' => date('M', strtotime((string) $period.'-01')),
                'orders' => (int) $rows->count(),
                'units' => (int) $rows->sum('forecasted_demand'),
            ])->values()->all();

        $totalGross = (int) collect($requirements)->sum('gross');
        $totalNet = (int) collect($requirements)->sum('net');

        return Inertia::render('smartflow/Mrp', [
            'requirements' => $requirements,
            'plannedByPeriod' => $plannedByPeriod,
            'summary' => [
                'gross_requirement' => $totalGross,
                'net_requirement' => $totalNet,
                'planned_orders' => collect($requirements)->where('status', '!=', 'covered')->count(),
                'shortages' => collect($requirements)->where('status', 'shortage')->count(),
                'coverage' => $totalGross > 0
                    ? round(($totalGross - $totalNet) / $totalGross * 100, 1)
                    : 100,
            ],
        ]);
    }

    public function run(): RedirectResponse
    {
        $products = Product::where('status', 'active')->get();
        $nextPeriod = DemandForecast::whereNull('actual_demand')
            ->pluck('period')->sort()->first() ?? now()->format('Y-m');

        foreach ($products as $product) {
            $forecast = DemandForecast::where('product_id', $product->id)
                ->whereIn('period', [$nextPeriod, date('Y-m', strtotime($nextPeriod.'-01 +1 month'))])
                ->sum('forecasted_demand');

            $onHand = (int) Inventory::where('product_id', $product->id)->sum('quantity_on_hand');
            $scheduled = (int) Inventory::where('product_id', $product->id)->sum('quantity_in_transit');
            $gross = max(0, (int) round((float) $forecast * 0.35));
            $net = max(0, $gross - $onHand - $scheduled);
            $neededBy = now()->addDays($product->lead_time_days)->startOfDay();

            MaterialRequirement::updateOrCreate(
                ['product_id' => $product->id, 'source' => 'MRP netting run'],
                [
                    'gross_requirement' => $gross,
                    'on_hand' => $onHand,
                    'scheduled_receipts' => $scheduled,
                    'net_requirement' => $net,
                    'planned_order_qty' => (int) (ceil($net / 50) * 50),
                    'needed_by' => $neededBy,
                    'status' => $net === 0 ? 'covered' : ($net > $gross * 0.4 ? 'shortage' : 'planned'),
                ],
            );
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'MRP netting complete. All material requirements were recalculated.',
        ]);
    }

    public function release(MaterialRequirement $requirement): RedirectResponse
    {
        if ($requirement->planned_order_qty <= 0) {
            return back()->with('toast', [
                'type' => 'error',
                'message' => 'There is no planned quantity to release for this item.',
            ]);
        }

        WorkOrder::create([
            'work_order_number' => 'WO-'.now()->format('Y').'-'.(900 + (int) WorkOrder::max('id') + 1),
            'product_id' => $requirement->product_id,
            'quantity' => $requirement->planned_order_qty,
            'completed_quantity' => 0,
            'start_date' => now()->startOfDay(),
            'due_date' => $requirement->needed_by,
            'status' => 'scheduled',
            'priority' => $requirement->status === 'shortage' ? 'urgent' : 'normal',
            'production_line' => 'Line A-1',
            'supervisor' => 'A. Hoffmann',
            'notes' => "Released from MRP requirement #{$requirement->id}.",
        ]);

        $requirement->update(['status' => 'released']);

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Planned order released to the production schedule.',
        ]);
    }
}
