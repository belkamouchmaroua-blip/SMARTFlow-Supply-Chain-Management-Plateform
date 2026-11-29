<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Activity, BrainCircuit, RefreshCw, Search, Sparkles, Target, TrendingUp } from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import BarChart from '@/components/smartflow/BarChart.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import TrendChart from '@/components/smartflow/TrendChart.vue';
import { number, percent } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Planning', href: '/forecasts' },
            { title: 'Demand Forecasting', href: '/forecasts' },
        ],
    },
});

type ForecastPoint = {
    period: string;
    label: string;
    forecast: number;
    actual: number | null;
};

type ForecastProduct = {
    id: number;
    sku: string;
    name: string;
    category: string;
    model: string;
    confidence: number;
    trend: string;
    next_demand: number;
    next_period: string;
    accuracy: number;
    series: ForecastPoint[];
};

const props = defineProps<{
    products: ForecastProduct[];
    series: ForecastPoint[];
    modelAccuracy: { model: string; accuracy: number; runs: number }[];
    summary: {
        accuracy: number;
        next_demand: number;
        models: number;
        avg_confidence: number;
        horizon: string;
    };
}>();

const scenario = ref<'conservative' | 'base' | 'aggressive'>('base');
const search = ref('');
const selectedId = ref<number | null>(props.products[0]?.id ?? null);

const multiplier = computed(() =>
    scenario.value === 'conservative' ? 0.88 : scenario.value === 'aggressive' ? 1.16 : 1,
);

const scenarios = [
    { value: 'conservative', label: 'Conservative', hint: '-12%' },
    { value: 'base', label: 'Base case', hint: 'AI' },
    { value: 'aggressive', label: 'Growth', hint: '+16%' },
] as const;

const filteredProducts = computed(() =>
    props.products.filter(
        (product) =>
            product.name.toLowerCase().includes(search.value.toLowerCase()) ||
            product.sku.toLowerCase().includes(search.value.toLowerCase()),
    ),
);

const selected = computed(
    () => props.products.find((product) => product.id === selectedId.value) ?? props.products[0],
);

const overallSeries = computed(() => [
    {
        name: 'Actual',
        values: props.series.map((point) => point.actual),
        color: '#10b981',
    },
    {
        name: 'AI forecast',
        values: props.series.map((point) => Math.round(point.forecast * multiplier.value)),
        color: '#6366f1',
        dashed: true,
    },
]);

const selectedSeries = computed(() => [
    {
        name: 'Actual',
        values: selected.value?.series.map((point) => point.actual) ?? [],
        color: '#10b981',
    },
    {
        name: 'Forecast',
        values:
            selected.value?.series.map((point) => Math.round(point.forecast * multiplier.value)) ?? [],
        color: '#f59e0b',
        dashed: true,
    },
]);

function retrain(): void {
    router.post('/forecasts/regenerate', {}, { preserveScroll: true });
}

function copyInsight(): void {
    toast.info(
        `Scenario set to ${scenario.value}. Forecast values update across every product view.`,
    );
}
</script>

<template>
    <Head title="Demand Forecasting" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Demand forecasting"
            description="AI models learn from historical demand, seasonality and order signals to project requirements across a rolling six-month horizon."
            eyebrow="Planning / intelligence"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                    @click="retrain"
                >
                    <RefreshCw class="size-3.5" />
                    Retrain models
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard
                label="Forecast accuracy"
                :value="percent(summary.accuracy)"
                :change="3.2"
                hint="weighted MAPE score"
                :icon="Target"
                tone="emerald"
            />
            <StatCard
                label="Next month demand"
                :value="number(summary.next_demand)"
                :change="0"
                hint="units across all active SKUs"
                :icon="TrendingUp"
                tone="blue"
            />
            <StatCard
                label="Average confidence"
                :value="percent(summary.avg_confidence)"
                :change="1.6"
                hint="model certainty"
                :icon="Activity"
                tone="violet"
            />
            <StatCard
                label="Active models"
                :value="String(summary.models)"
                :change="0"
                :hint="summary.horizon + ' rolling horizon'"
                :icon="BrainCircuit"
                tone="amber"
            />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                            Aggregate demand outlook
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Compare realized demand with the selected planning scenario
                        </p>
                    </div>
                    <div
                        class="flex items-center gap-1 rounded-lg bg-slate-100 p-1 dark:bg-slate-800"
                    >
                        <button
                            v-for="option in scenarios"
                            :key="option.value"
                            type="button"
                            class="rounded-md px-2.5 py-1.5 text-[11px] font-semibold transition-colors"
                            :class="
                                scenario === option.value
                                    ? 'bg-white text-slate-900 shadow-sm dark:bg-slate-700 dark:text-white'
                                    : 'text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white'
                            "
                            @click="scenario = option.value; copyInsight()"
                        >
                            {{ option.label }}
                            <span class="ml-1 opacity-50">{{ option.hint }}</span>
                        </button>
                    </div>
                </div>
                <TrendChart
                    :labels="series.map((point) => point.label)"
                    :series="overallSeries"
                    :height="270"
                />
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                    Model scorecard
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Accuracy measured against realized demand
                </p>
                <div class="mt-5">
                    <BarChart
                        :labels="modelAccuracy.map((row) => row.model.replace(' ', '\n'))"
                        :values="modelAccuracy.map((row) => row.accuracy)"
                        color="#6366f1"
                        suffix="%"
                        :height="185"
                    />
                </div>
                <div
                    class="mt-4 flex items-start gap-2.5 rounded-lg border border-emerald-100 bg-emerald-50/70 p-3 dark:border-emerald-500/20 dark:bg-emerald-500/10"
                >
                    <Sparkles class="mt-0.5 size-4 shrink-0 text-emerald-600 dark:text-emerald-400" />
                    <p class="text-[11px] leading-relaxed text-emerald-800 dark:text-emerald-200">
                        The ensemble is weighted toward the best-performing model for each product family. Retrain to pick up the latest order signals.
                    </p>
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                            SKU forecasts
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Select a product to inspect its demand curve
                        </p>
                    </div>
                    <div class="relative">
                        <Search class="absolute top-2.5 left-2.5 size-3.5 text-slate-400" />
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Search SKU or product"
                            class="w-56 rounded-lg border border-slate-200 bg-white py-2 pr-3 pl-8 text-xs text-slate-700 outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:ring-emerald-500/20"
                        />
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                                <th class="pb-2 font-semibold">Product</th>
                                <th class="pb-2 font-semibold">Model</th>
                                <th class="pb-2 text-right font-semibold">Next demand</th>
                                <th class="pb-2 text-right font-semibold">Accuracy</th>
                                <th class="pb-2 text-right font-semibold">Confidence</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                            <tr
                                v-for="product in filteredProducts"
                                :key="product.id"
                                class="cursor-pointer transition-colors hover:bg-emerald-50/50 dark:hover:bg-emerald-500/5"
                                :class="selectedId === product.id ? 'bg-emerald-50/70 dark:bg-emerald-500/10' : ''"
                                @click="selectedId = product.id"
                            >
                                <td class="py-2.5">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">
                                        {{ product.name }}
                                    </p>
                                    <p class="text-[10px] text-slate-400">{{ product.sku }} · {{ product.category }}</p>
                                </td>
                                <td class="py-2.5 text-slate-500 dark:text-slate-300">{{ product.model }}</td>
                                <td class="py-2.5 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-100">
                                    {{ number(product.next_demand) }}
                                </td>
                                <td class="py-2.5 text-right tabular-nums text-slate-600 dark:text-slate-300">
                                    {{ percent(product.accuracy) }}
                                </td>
                                <td class="py-2.5 text-right">
                                    <StatusBadge
                                        :value="product.trend"
                                        :dot="false"
                                    />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section
                v-if="selected"
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-3 flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="truncate text-sm font-semibold text-slate-900 dark:text-white">
                            {{ selected.name }}
                        </h2>
                        <p class="text-[11px] text-slate-400">{{ selected.sku }} · {{ selected.model }}</p>
                    </div>
                    <StatusBadge :value="selected.trend" />
                </div>
                <TrendChart
                    :labels="selected.series.map((point) => point.label)"
                    :series="selectedSeries"
                    :height="180"
                    :area="false"
                />
                <div class="mt-4 grid grid-cols-3 gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <div>
                        <p class="text-[10px] text-slate-400">Accuracy</p>
                        <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                            {{ percent(selected.accuracy) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-400">Confidence</p>
                        <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                            {{ percent(selected.confidence, 0) }}
                        </p>
                    </div>
                    <div>
                        <p class="text-[10px] text-slate-400">Next period</p>
                        <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                            {{ number(selected.next_demand) }}
                        </p>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
