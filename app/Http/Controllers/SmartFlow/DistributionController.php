<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\Shipment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DistributionController extends Controller
{
    public function index(Request $request): \Inertia\Response
    {
        $status = (string) $request->input('status', 'all');

        $shipments = Shipment::with('salesOrder.customer')
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->get()
            ->sortByDesc('dispatched_at')
            ->map(fn (Shipment $shipment) => [
                'id' => $shipment->id,
                'shipment_number' => $shipment->shipment_number,
                'order_number' => $shipment->salesOrder->order_number,
                'customer' => $shipment->salesOrder->customer->name,
                'carrier' => $shipment->carrier,
                'origin' => $shipment->origin,
                'destination' => $shipment->destination,
                'status' => $shipment->status,
                'eta' => $shipment->eta->format('M d, Y'),
                'dispatched' => $shipment->dispatched_at?->format('M d, Y') ?? 'Not dispatched',
                'tracking' => $shipment->tracking_number,
                'freight' => (float) $shipment->freight_cost,
            ])->values()->all();

        $allShipments = Shipment::get();
        $delivered = $allShipments->where('status', 'delivered')->count();
        $delayed = $allShipments->where('status', 'delayed')->count();

        $lanes = Shipment::all()->groupBy('destination')->map(fn ($rows, $destination) => [
            'lane' => (string) $destination,
            'shipments' => $rows->count(),
            'freight' => (float) $rows->sum('freight_cost'),
            'on_time' => round(100 - $rows->where('status', 'delayed')->count() * 15, 1),
        ])->sortByDesc('shipments')->values()->all();

        return Inertia::render('smartflow/Distribution', [
            'shipments' => $shipments,
            'lanes' => $lanes,
            'filters' => ['status' => $status],
            'statuses' => ['all', 'packaging', 'in_transit', 'delivered', 'delayed'],
            'statusCounts' => [
                'all' => $allShipments->count(),
                ...$allShipments->countBy('status')->all(),
            ],
            'summary' => [
                'in_transit' => $allShipments->where('status', 'in_transit')->count(),
                'delivered' => $delivered,
                'delayed' => $delayed,
                'on_time_rate' => $delivered + $delayed > 0
                    ? round($delivered / ($delivered + $delayed) * 100, 1)
                    : 0,
                'freight_cost' => (float) $allShipments->sum('freight_cost'),
            ],
        ]);
    }

    public function dispatch(Shipment $shipment): RedirectResponse
    {
        $shipment->update([
            'status' => 'in_transit',
            'dispatched_at' => now(),
        ]);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$shipment->shipment_number} dispatched. Tracking is now live.",
        ]);
    }

    public function deliver(Shipment $shipment): RedirectResponse
    {
        $shipment->update(['status' => 'delivered']);

        return back()->with('toast', [
            'type' => 'success',
            'message' => "{$shipment->shipment_number} marked as delivered.",
        ]);
    }
}
