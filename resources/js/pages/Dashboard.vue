<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import {
    ArrowRight,
    Boxes,
    BrainCircuit,
    ClipboardList,
    Factory,
    Plus,
    ShoppingCart,
    Sparkles,
    Truck,
} from '@lucide/vue';
import { computed } from 'vue';
import BarChart from '@/components/smartflow/BarChart.vue';
import DonutChart from '@/components/smartflow/DonutChart.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import TrendChart from '@/components/smartflow/TrendChart.vue';
import { dashboard } from '@/routes';
import { money } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});

type Kpi = {
    label: string;
    value: string;
    change: number;
    hint: string;
    key: string;
};

type DemandPoint = { label: string; forecast: number; actual: number | null };
type RevenuePoint = { label: string; value: number };
type StatusPoint = { status: string; count: number };

const props = defineProps<{
    kpis: Kpi[];
    demandSeries: DemandPoint[];
    revenueSeries: RevenuePoint[];
    orderStatusMix: StatusPoint[];
    insights: {
        id: number;
        type: string;
        title: string;
        module: string;
        impact: string;
        severity: string;
    }[];
    recentOrders: {
        id: number;
        order_number: string;
        customer: string;
        date: string;
        total: number;
        status: string;
        items: number;
    }[];
    production: {
        id: number;
        work_order_number: string;
        product: string;
        line: string;
        due: string;
        status: string;
        progress: number;
    }[];
    lowStock: {
        sku: string;
        name: string;
        on_hand: number;
        reorder_point: number;
        in_transit: number;
    }[];
}>();

const kpiIcons = [ShoppingCart, ClipboardList, BrainCircuit, Boxes, Truck, Factory];
const kpiTones = ['emerald', 'blue', 'violet', 'amber', 'blue', 'rose'] as const;

const demandLabels = computed(() => props.demandSeries.map((point) => point.label));
const demandChartSeries = computed(() => [
    {
        name: 'Actual demand',
        values: props.demandSeries.map((point) => point.actual),
        color: '#10b981',
    },
    {
        name: 'AI forecast',
        values: props.demandSeries.map((point) => point.forecast),
        color: '#6366f1',
        dashed: true,
    },
]);

const statusColors: Record<string, string> = {
    completed: '#10b981',
    shipped: '#06b6d4',
    processing: '#6366f1',
    confirmed: '#3b82f6',
    pending: '#f59e0b',
};

const statusSegments = computed(() =>
    props.orderStatusMix.map((item) => ({
        label: item.status.replace(/_/g, ' '),
        value: item.count,
        color: statusColors[item.status] ?? '#94a3b8',
    })),
);

const totalOrders = computed(() =>
    props.orderStatusMix.reduce((sum, item) => sum + item.count, 0),
);

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour < 12) return 'Good morning';
    if (hour < 18) return 'Good afternoon';
    return 'Good evening';
});
</script>

<template>
    <Head title="Dashboard" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            :title="`${greeting}, operator`"
            description="Your supply chain is running. Here is today's operational picture, from forecast to delivery."
            eyebrow="Operations overview"
        >
            <template #actions>
                <span
                    class="hidden items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-xs font-medium text-emerald-700 sm:inline-flex dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300"
                >
                    <span class="size-1.5 animate-pulse rounded-full bg-emerald-500" />
                    AI engine live
                </span>
                <Link
                    href="/mrp"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                >
                    Run MRP
                </Link>
                <Link
                    href="/orders"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                >
                    <Plus class="size-3.5" />
                    New order
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6">
            <StatCard
                v-for="(kpi, index) in kpis"
                :key="kpi.label"
                :label="kpi.label"
                :value="kpi.value"
                :change="kpi.change"
                :hint="kpi.hint"
                :icon="kpiIcons[index] ?? Sparkles"
                :tone="kpiTones[index] ?? 'slate'"
            />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                            Demand plan vs. actual
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Aggregated units across all SKUs, six months history and six months forecast
                        </p>
                    </div>
                    <Link
                        href="/forecasts"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                    >
                        Open forecasting
                        <ArrowRight class="size-3.5" />
                    </Link>
                </div>
                <TrendChart
                    :labels="demandLabels"
                    :series="demandChartSeries"
                    :height="260"
                />
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                    Order pipeline
                </h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                    Distribution of customer orders by stage
                </p>
                <div class="mt-3">
                    <DonutChart
                        :segments="statusSegments"
                        :center-value="String(totalOrders)"
                        center-label="Orders"
                        :size="160"
                    />
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                            Booked revenue
                        </h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Shipped and completed orders by month
                        </p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">
                        {{ money(kpis[0]?.value.replace(/[^0-9.]/g, '')) }}
                    </span>
                </div>
                <BarChart
                    :labels="revenueSeries.map((point) => point.label)"
                    :values="revenueSeries.map((point) => point.value)"
                    color="#0d9488"
                    suffix=""
                    :height="200"
                />
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                        AI decision feed
                    </h2>
                    <Link
                        href="/analytics"
                        class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                    >
                        View all
                    </Link>
                </div>
                <div class="space-y-3">
                    <Link
                        v-for="insight in insights"
                        :key="insight.id"
                        href="/analytics"
                        class="block rounded-lg border border-slate-100 bg-slate-50/60 p-3 transition-colors hover:border-emerald-200 hover:bg-emerald-50/40 dark:border-slate-800 dark:bg-slate-800/40 dark:hover:border-emerald-500/30"
                    >
                        <div class="flex items-start gap-2.5">
                            <span
                                class="mt-1 size-2 shrink-0 rounded-full"
                                :class="insight.severity === 'high' ? 'bg-rose-500' : insight.severity === 'medium' ? 'bg-amber-500' : 'bg-emerald-500'"
                            />
                            <div class="min-w-0">
                                <p class="text-xs font-semibold leading-snug text-slate-800 dark:text-slate-100">
                                    {{ insight.title }}
                                </p>
                                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ insight.module }} · {{ insight.impact }}
                                </p>
                            </div>
                        </div>
                    </Link>
                </div>
            </section>
        </div>

        <div class="mt-4 grid gap-4 lg:grid-cols-2 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                        Recent customer orders
                    </h2>
                    <Link
                        href="/orders"
                        class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                    >
                        All orders
                    </Link>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                                <th class="pb-2 font-semibold">Order</th>
                                <th class="pb-2 font-semibold">Customer</th>
                                <th class="pb-2 text-right font-semibold">Value</th>
                                <th class="pb-2 text-right font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                            <tr v-for="order in recentOrders" :key="order.id">
                                <td class="py-2.5 font-medium text-slate-800 dark:text-slate-100">
                                    {{ order.order_number }}
                                    <span class="block text-[10px] font-normal text-slate-400">{{ order.date }}</span>
                                </td>
                                <td class="py-2.5 text-slate-600 dark:text-slate-300">
                                    {{ order.customer }}
                                </td>
                                <td class="py-2.5 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-100">
                                    {{ money(order.total) }}
                                </td>
                                <td class="py-2.5 text-right">
                                    <StatusBadge :value="order.status" />
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                        Production schedule
                    </h2>
                    <Link
                        href="/production"
                        class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                    >
                        View board
                    </Link>
                </div>
                <div class="space-y-3.5">
                    <div v-for="order in production" :key="order.id">
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                                    {{ order.product }}
                                </p>
                                <p class="text-[10px] text-slate-400">
                                    {{ order.work_order_number }} · {{ order.line }} · Due {{ order.due }}
                                </p>
                            </div>
                            <StatusBadge :value="order.status" :dot="false" />
                        </div>
                        <Progress
                            :value="order.progress"
                            :tone="order.status === 'delayed' ? 'rose' : 'emerald'"
                            show-label
                        />
                    </div>
                </div>
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm lg:col-span-2 xl:col-span-1 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">
                        Low stock watchlist
                    </h2>
                    <Link
                        href="/inventory"
                        class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                    >
                        Inventory
                    </Link>
                </div>
                <div class="space-y-3">
                    <div
                        v-for="item in lowStock"
                        :key="item.sku"
                        class="flex items-center gap-3 rounded-lg border border-slate-100 p-2.5 dark:border-slate-800"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                                {{ item.name }}
                            </p>
                            <p class="text-[10px] text-slate-400">
                                {{ item.sku }} · {{ item.in_transit }} in transit
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-xs font-bold text-rose-600 dark:text-rose-400">
                                {{ item.on_hand }}
                            </p>
                            <p class="text-[10px] text-slate-400">min {{ item.reorder_point }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</template>
