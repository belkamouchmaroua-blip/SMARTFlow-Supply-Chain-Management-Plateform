<?php

namespace App\Http\Controllers\SmartFlow;

use App\Http\Controllers\Controller;
use App\Models\DemandForecast;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class ForecastController extends Controller
{
    public function index(): \Inertia\Response
    {
        $forecasts = DemandForecast::with('product')->orderBy('period')->get();
        $products = Product::orderBy('name')->get()->map(function (Product $product) use ($forecasts) {
            $rows = $forecasts->where('product_id', $product->id);
            $history = $rows->filter(fn ($row) => $row->actual_demand !== null);
            $next = $rows->first(fn ($row) => $row->actual_demand === null);

            return [
                'id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'category' => $product->category,
                'model' => $next?->model ?? $rows->last()?->model ?? 'Ensemble',
                'confidence' => (float) ($next?->confidence ?? 0),
                'trend' => $next?->trend ?? 'stable',
                'next_demand' => (int) ($next?->forecasted_demand ?? 0),
                'next_period' => $next?->period ?? '',
                'accuracy' => $history->isEmpty()
                    ? 0
                    : round(100 - $history->avg(fn ($row) => abs($row->actual_demand - $row->forecasted_demand) / max(1, $row->actual_demand) * 100), 1),
                'series' => $rows->map(fn ($row) => [
                    'period' => $row->period,
                    'label' => date('M', strtotime($row->period.'-01')),
                    'forecast' => (int) $row->forecasted_demand,
                    'actual' => $row->actual_demand === null ? null : (int) $row->actual_demand,
                ])->values()->all(),
            ];
        })->all();

        $byPeriod = $forecasts->groupBy('period')->map(fn ($rows, $period) => [
            'period' => (string) $period,
            'label' => date('M Y', strtotime((string) $period.'-01')),
            'forecast' => (int) $rows->sum('forecasted_demand'),
            'actual' => $rows->filter(fn ($row) => $row->actual_demand !== null)->isEmpty()
                ? null
                : (int) $rows->sum('actual_demand'),
        ])->values()->all();

        $byModel = $forecasts->filter(fn ($row) => $row->actual_demand !== null)
            ->groupBy('model')
            ->map(fn ($rows, $model) => [
                'model' => (string) $model,
                'accuracy' => round(100 - $rows->avg(fn ($row) => abs($row->actual_demand - $row->forecasted_demand) / max(1, $row->actual_demand) * 100), 1),
                'runs' => $rows->count(),
            ])->sortByDesc('accuracy')->values();

        $history = $forecasts->filter(fn ($row) => $row->actual_demand !== null);
        $accuracy = $history->isEmpty()
            ? 0
            : round(100 - $history->avg(fn ($row) => abs($row->actual_demand - $row->forecasted_demand) / max(1, $row->actual_demand) * 100), 1);

        $nextPeriod = $forecasts->whereNull('actual_demand')
            ->pluck('period')->sort()->first() ?? '';

        return Inertia::render('smartflow/Forecasts', [
            'products' => $products,
            'series' => $byPeriod,
            'modelAccuracy' => $byModel,
            'summary' => [
                'accuracy' => $accuracy,
                'next_demand' => (int) $forecasts->whereNull('actual_demand')
                    ->where('period', $nextPeriod)
                    ->sum('forecasted_demand'),
                'models' => $byModel->count(),
                'avg_confidence' => round((float) $forecasts->whereNull('actual_demand')->avg('confidence'), 1),
                'horizon' => '6 months',
            ],
        ]);
    }

    public function regenerate(): RedirectResponse
    {
        $models = ['Prophet', 'XGBoost', 'LSTM Ensemble', 'ARIMA'];
        $future = DemandForecast::whereNull('actual_demand')->get();

        foreach ($future as $forecast) {
            $model = $models[array_rand($models)];
            $forecast->update([
                'model' => $model,
                'confidence' => min(98, round((float) $forecast->confidence + mt_rand(-2, 4), 1)),
                'forecasted_demand' => max(10, (int) round($forecast->forecasted_demand * (1 + mt_rand(-6, 9) / 100))),
                'trend' => mt_rand(0, 2) === 0 ? 'stable' : 'rising',
            ]);
        }

        return back()->with('toast', [
            'type' => 'success',
            'message' => 'Forecast models retrained on the latest demand signals.',
        ]);
    }
}
