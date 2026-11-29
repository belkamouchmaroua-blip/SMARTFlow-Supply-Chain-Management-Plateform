<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { Activity, ClipboardList, Play, ShieldAlert, Target } from '@lucide/vue';
import BarChart from '@/components/smartflow/BarChart.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import { number } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Planning', href: '/mrp' },
            { title: 'Material Requirements', href: '/mrp' },
        ],
    },
});

type Requirement = {
    id: number;
    sku: string;
    product: string;
    category: string;
    source: string;
    gross: number;
    on_hand: number;
    scheduled: number;
    net: number;
    planned_order: number;
    needed_by: string;
    status: string;
    lead_time_days: number;
};

const props = defineProps<{
    requirements: Requirement[];
    plannedByPeriod: { period: string; label: string; orders: number; units: number }[];
    summary: {
        gross_requirement: number;
        net_requirement: number;
        planned_orders: number;
        shortages: number;
        coverage: number;
    };
}>();

function runMrp(): void {
    router.post('/mrp/run', {}, { preserveScroll: true });
}

function release(requirement: Requirement): void {
    router.post(`/mrp/${requirement.id}/release`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Material Requirements" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Material requirements planning"
            description="Net forecast demand against available stock and scheduled receipts to generate timed replenishment and production orders."
            eyebrow="Planning / MRP"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                    @click="runMrp"
                >
                    <Play class="size-3.5" />
                    Run MRP netting
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Coverage" :value="`${summary.coverage}%`" :change="2.8" hint="gross demand covered" :icon="Target" tone="emerald" />
            <StatCard label="Gross requirement" :value="number(summary.gross_requirement)" :change="4.1" hint="units from demand" :icon="ClipboardList" tone="blue" />
            <StatCard label="Net requirement" :value="number(summary.net_requirement)" :change="-3.4" hint="after stock netting" :icon="Activity" tone="violet" />
            <StatCard label="Shortages" :value="number(summary.shortages)" :change="-1.6" hint="need immediate action" :icon="ShieldAlert" tone="rose" />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Planned orders by period</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Units required by month to protect the forecast</p>
                <div class="mt-4">
                    <BarChart
                        :labels="plannedByPeriod.map((row) => row.label)"
                        :values="plannedByPeriod.map((row) => row.units)"
                        color="#0d9488"
                        :height="200"
                    />
                </div>
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Netting logic</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">How SmartFlow calculates each planned order</p>
                <div class="mt-4 space-y-3">
                    <div class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-md bg-emerald-50 text-[11px] font-bold text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400">1</span>
                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            <strong class="text-slate-800 dark:text-white">Gross requirement</strong> comes from open orders and AI demand forecasts.
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-md bg-blue-50 text-[11px] font-bold text-blue-600 dark:bg-blue-500/10 dark:text-blue-400">2</span>
                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            Subtract <strong class="text-slate-800 dark:text-white">on-hand stock</strong> and <strong class="text-slate-800 dark:text-white">scheduled receipts</strong> from all warehouses.
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-md bg-violet-50 text-[11px] font-bold text-violet-600 dark:bg-violet-500/10 dark:text-violet-400">3</span>
                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            The remainder is the <strong class="text-slate-800 dark:text-white">net requirement</strong>, rounded to an economic order quantity.
                        </p>
                    </div>
                    <div class="flex gap-3">
                        <span class="flex size-6 shrink-0 items-center justify-center rounded-md bg-amber-50 text-[11px] font-bold text-amber-600 dark:bg-amber-500/10 dark:text-amber-400">4</span>
                        <p class="text-xs leading-relaxed text-slate-600 dark:text-slate-300">
                            Release planned orders to production using the supplier lead time as the offset.
                        </p>
                    </div>
                </div>
            </section>
        </div>

        <section
            class="mt-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
        >
            <h2 class="mb-4 text-sm font-semibold text-slate-900 dark:text-white">Material requirement details</h2>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1050px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                            <th class="pb-3 font-semibold">Material</th>
                            <th class="pb-3 font-semibold">Source</th>
                            <th class="pb-3 text-right font-semibold">Gross</th>
                            <th class="pb-3 text-right font-semibold">On hand</th>
                            <th class="pb-3 text-right font-semibold">Scheduled</th>
                            <th class="pb-3 text-right font-semibold">Net</th>
                            <th class="pb-3 font-semibold">Planned order</th>
                            <th class="pb-3 font-semibold">Needed by</th>
                            <th class="pb-3 text-right font-semibold">Status</th>
                            <th class="pb-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                        <tr
                            v-for="row in requirements"
                            :key="row.id"
                            class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/30"
                        >
                            <td class="py-3">
                                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ row.product }}</p>
                                <p class="text-[10px] text-slate-400">{{ row.sku }} · {{ row.category }} · {{ row.lead_time_days }}d lead</p>
                            </td>
                            <td class="py-3 text-slate-500 dark:text-slate-300">{{ row.source }}</td>
                            <td class="py-3 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ number(row.gross) }}</td>
                            <td class="py-3 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ number(row.on_hand) }}</td>
                            <td class="py-3 text-right tabular-nums text-emerald-600 dark:text-emerald-400">{{ number(row.scheduled) }}</td>
                            <td class="py-3 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ number(row.net) }}</td>
                            <td class="w-32 py-3">
                                <p class="mb-1 font-semibold tabular-nums text-slate-800 dark:text-slate-100">{{ number(row.planned_order) }}</p>
                                <Progress
                                    :value="(row.on_hand + row.scheduled) / Math.max(1, row.gross) * 100"
                                    :tone="row.status === 'shortage' ? 'rose' : 'emerald'"
                                />
                            </td>
                            <td class="py-3 text-slate-500 dark:text-slate-300">{{ row.needed_by }}</td>
                            <td class="py-3 text-right"><StatusBadge :value="row.status" /></td>
                            <td class="py-3 text-right">
                                <button
                                    v-if="row.status !== 'released' && row.status !== 'covered'"
                                    type="button"
                                    class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                    @click="release(row)"
                                >
                                    Release
                                </button>
                                <span v-else class="text-[11px] text-slate-400">—</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
