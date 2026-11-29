<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import {
    Activity,
    BarChart3,
    BrainCircuit,
    CheckCircle2,
    Play,
    Sparkles,
    TrendingUp,
} from '@lucide/vue';
import { computed, ref } from 'vue';
import { toast } from 'vue-sonner';
import BarChart from '@/components/smartflow/BarChart.vue';
import DonutChart from '@/components/smartflow/DonutChart.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import TrendChart from '@/components/smartflow/TrendChart.vue';
import { compact, money, number, percent } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Overview', href: '/analytics' },
            { title: 'Analytics & AI', href: '/analytics' },
        ],
    },
});

type Metric = {
    key: string;
    label: string;
    value: string;
    target: string;
    score: number;
};

type Insight = {
    id: number;
    type: string;
    title: string;
    description: string;
    module: string;
    impact: string;
    confidence: number;
    severity: string;
    status: string;
    created: string;
};

const props = defineProps<{
    metrics: Metric[];
    monthlyRevenue: { label: string; revenue: number }[];
    monthlyOrders: { label: string; orders: number }[];
    categoryMix: { category: string; value: number }[];
    insights: Insight[];
    summary: {
        revenue: number;
        orders: number;
        shipments: number;
        work_orders: number;
        inventory_value: number;
        open_insights: number;
    };
}>();

const demandChange = ref(12);
const leadTimeChange = ref(8);
const capacityChange = ref(5);
const simulating = ref(false);
const showResults = ref(false);

const projected = ref({
    revenue: 0,
    revenue_change: 0,
    on_time: 0,
    stockout_risk: 0,
    working_capital: 0,
    capital_change: 0,
    service_level: 0,
});
const recommendations = ref<string[]>([]);

const categoryPalette: Record<string, string> = {
    Components: '#10b981',
    Electronics: '#6366f1',
    Motors: '#f59e0b',
    Mechanical: '#06b6d4',
    'Finished Goods': '#8b5cf6',
};
const categorySegments = computed(() =>
    props.categoryMix.map((row) => ({
        label: row.category,
        value: row.value,
        color: categoryPalette[row.category] ?? '#94a3b8',
    })),
);

const revenueSeries = computed(() => [
    {
        name: 'Booked revenue',
        values: props.monthlyRevenue.map((row) => row.revenue),
        color: '#10b981',
    },
]);

async function simulate(): Promise<void> {
    simulating.value = true;
    try {
        const token =
            document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';
        const response = await fetch('/analytics/simulate', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': token,
            },
            body: JSON.stringify({
                demand_change: demandChange.value,
                lead_time_change: leadTimeChange.value,
                capacity_change: capacityChange.value,
            }),
        });

        if (!response.ok) throw new Error('Simulation failed');

        const payload = await response.json();
        projected.value = payload.projected;
        recommendations.value = payload.recommendations;
        showResults.value = true;
        toast.success('Scenario simulated using current operational data.');
    } catch {
        toast.error('The simulation could not be completed. Please try again.');
    } finally {
        simulating.value = false;
    }
}

function updateInsight(insight: Insight, status: string): void {
    router.post(`/insights/${insight.id}/status`, { status }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Analytics & AI" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Analytics & AI"
            description="Measure operational performance, explore what-if scenarios and act on intelligent recommendations."
            eyebrow="Overview / intelligence"
        >
            <template #actions>
                <span
                    class="inline-flex items-center gap-2 rounded-lg bg-gradient-to-r from-emerald-600 to-teal-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm"
                >
                    <Sparkles class="size-3.5" />
                    {{ summary.open_insights }} open insights
                </span>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <div
                v-for="metric in metrics"
                :key="metric.key"
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="flex items-center justify-between gap-3">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ metric.label }}</p>
                    <Activity class="size-4 text-slate-300 dark:text-slate-600" />
                </div>
                <p class="mt-2 text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white">
                    {{ metric.value }}
                </p>
                <div class="mt-3">
                    <Progress
                        :value="metric.score"
                        :tone="metric.score >= 90 ? 'emerald' : metric.score >= 80 ? 'blue' : 'amber'"
                        show-label
                    />
                </div>
                <p class="mt-2 text-[10px] text-slate-400">{{ metric.target }}</p>
            </div>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Revenue performance</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Booked value over the last six months</p>
                    </div>
                    <span class="text-sm font-semibold tabular-nums text-slate-800 dark:text-white">
                        {{ money(summary.revenue) }}
                    </span>
                </div>
                <TrendChart
                    :labels="monthlyRevenue.map((row) => row.label)"
                    :series="revenueSeries"
                    :height="230"
                />
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Order volume by month</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Customer orders placed</p>
                <div class="mt-4">
                    <BarChart
                        :labels="monthlyOrders.map((row) => row.label)"
                        :values="monthlyOrders.map((row) => row.orders)"
                        color="#6366f1"
                        :height="190"
                    />
                </div>
                <div class="mt-4 border-t border-slate-100 pt-4 dark:border-slate-800">
                    <DonutChart
                        :segments="categorySegments"
                        :center-value="String(summary.orders)"
                        center-label="Products"
                        :size="120"
                    />
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-1 flex items-center gap-2">
                    <BrainCircuit class="size-4 text-emerald-600 dark:text-emerald-400" />
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Scenario simulator</h2>
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    Model the impact of operational changes before committing
                </p>

                <div class="mt-5 space-y-5">
                    <div>
                        <div class="mb-2 flex justify-between text-xs">
                            <label class="font-semibold text-slate-700 dark:text-slate-200">Demand change</label>
                            <span class="font-semibold tabular-nums text-emerald-600 dark:text-emerald-400">
                                {{ demandChange > 0 ? '+' : '' }}{{ demandChange }}%
                            </span>
                        </div>
                        <input v-model.number="demandChange" type="range" min="-40" max="40" step="1" class="w-full accent-emerald-600" />
                    </div>
                    <div>
                        <div class="mb-2 flex justify-between text-xs">
                            <label class="font-semibold text-slate-700 dark:text-slate-200">Supplier lead time</label>
                            <span class="font-semibold tabular-nums text-amber-600 dark:text-amber-400">
                                {{ leadTimeChange > 0 ? '+' : '' }}{{ leadTimeChange }}%
                            </span>
                        </div>
                        <input v-model.number="leadTimeChange" type="range" min="-30" max="40" step="1" class="w-full accent-amber-600" />
                    </div>
                    <div>
                        <div class="mb-2 flex justify-between text-xs">
                            <label class="font-semibold text-slate-700 dark:text-slate-200">Production capacity</label>
                            <span class="font-semibold tabular-nums text-blue-600 dark:text-blue-400">
                                {{ capacityChange > 0 ? '+' : '' }}{{ capacityChange }}%
                            </span>
                        </div>
                        <input v-model.number="capacityChange" type="range" min="-25" max="25" step="1" class="w-full accent-blue-600" />
                    </div>
                </div>

                <button
                    type="button"
                    class="mt-6 inline-flex w-full items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition-colors hover:bg-slate-800 disabled:opacity-60 dark:bg-white dark:text-slate-900 dark:hover:bg-slate-200"
                    :disabled="simulating"
                    @click="simulate"
                >
                    <Play class="size-3.5" />
                    {{ simulating ? 'Simulating…' : 'Run simulation' }}
                </button>

                <div v-if="showResults" class="mt-5 space-y-3 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <div class="grid grid-cols-2 gap-3">
                        <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                            <p class="text-[10px] text-slate-400">Projected revenue</p>
                            <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                {{ money(projected.revenue) }}
                            </p>
                            <p class="text-[10px] text-emerald-600 dark:text-emerald-400">
                                {{ projected.revenue_change > 0 ? '+' : '' }}{{ projected.revenue_change }}%
                            </p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                            <p class="text-[10px] text-slate-400">On-time delivery</p>
                            <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                {{ percent(projected.on_time) }}
                            </p>
                            <p class="text-[10px] text-slate-400">scenario outcome</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                            <p class="text-[10px] text-slate-400">Stockout risk</p>
                            <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                {{ percent(projected.stockout_risk) }}
                            </p>
                            <p class="text-[10px] text-slate-400">probability index</p>
                        </div>
                        <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                            <p class="text-[10px] text-slate-400">Working capital</p>
                            <p class="text-sm font-semibold tabular-nums text-slate-900 dark:text-white">
                                {{ compact(projected.working_capital) }}
                            </p>
                            <p class="text-[10px] text-slate-400">
                                {{ projected.capital_change > 0 ? '+' : '' }}{{ projected.capital_change }}%
                            </p>
                        </div>
                    </div>
                    <div class="rounded-lg border border-emerald-100 bg-emerald-50/70 p-3 dark:border-emerald-500/20 dark:bg-emerald-500/10">
                        <p class="mb-2 text-[11px] font-semibold text-emerald-800 dark:text-emerald-200">
                            AI recommendations
                        </p>
                        <ul class="space-y-1.5">
                            <li
                                v-for="(recommendation, index) in recommendations"
                                :key="index"
                                class="flex gap-2 text-[11px] leading-relaxed text-emerald-700 dark:text-emerald-300"
                            >
                                <CheckCircle2 class="mt-0.5 size-3 shrink-0" />
                                {{ recommendation }}
                            </li>
                        </ul>
                    </div>
                </div>
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">AI decision center</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Prioritized recommendations across the supply chain
                        </p>
                    </div>
                    <BarChart3 class="size-4 text-slate-300 dark:text-slate-600" />
                </div>
                <div class="space-y-3">
                    <div
                        v-for="insight in insights"
                        :key="insight.id"
                        class="rounded-lg border p-3.5 transition-colors"
                        :class="insight.status === 'resolved'
                            ? 'border-slate-100 bg-slate-50/60 opacity-60 dark:border-slate-800 dark:bg-slate-800/30'
                            : 'border-slate-100 dark:border-slate-800'"
                    >
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="flex min-w-0 items-start gap-2.5">
                                <span
                                    class="mt-1 size-2 shrink-0 rounded-full"
                                    :class="insight.severity === 'high'
                                        ? 'bg-rose-500'
                                        : insight.severity === 'medium'
                                            ? 'bg-amber-500'
                                            : 'bg-emerald-500'"
                                />
                                <div class="min-w-0">
                                    <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">
                                        {{ insight.title }}
                                    </p>
                                    <p class="mt-1 text-[11px] leading-relaxed text-slate-500 dark:text-slate-400">
                                        {{ insight.description }}
                                    </p>
                                </div>
                            </div>
                            <StatusBadge :value="insight.status" :dot="false" />
                        </div>
                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-2 pl-4">
                            <span class="text-[10px] text-slate-400">{{ insight.module }} · {{ insight.impact }}</span>
                            <span class="text-[10px] text-slate-400">
                                Confidence {{ percent(insight.confidence, 0) }} · {{ insight.created }}
                            </span>
                            <div class="ml-auto flex gap-2">
                                <button
                                    v-if="insight.status === 'open'"
                                    type="button"
                                    class="rounded-md border border-slate-200 px-2 py-1 text-[10px] font-semibold text-slate-600 hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:text-slate-300"
                                    @click="updateInsight(insight, 'acknowledged')"
                                >
                                    Acknowledge
                                </button>
                                <button
                                    v-if="insight.status !== 'resolved'"
                                    type="button"
                                    class="rounded-md bg-emerald-600 px-2 py-1 text-[10px] font-semibold text-white hover:bg-emerald-700"
                                    @click="updateInsight(insight, 'resolved')"
                                >
                                    Resolve
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Revenue tracked" :value="money(summary.revenue)" :change="12.8" hint="all customer orders" :icon="TrendingUp" tone="emerald" />
            <StatCard label="Shipments" :value="number(summary.shipments)" :change="6.4" hint="planned and delivered" :icon="Activity" tone="blue" />
            <StatCard label="Work orders" :value="number(summary.work_orders)" :change="3.2" hint="production schedule" :icon="BarChart3" tone="violet" />
            <StatCard label="Inventory value" :value="money(summary.inventory_value)" :change="-1.4" hint="at standard cost" :icon="Sparkles" tone="amber" />
        </div>
    </div>
</template>
