<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle2, Clock3, MapPinned, Send, Truck } from '@lucide/vue';
import { computed, ref } from 'vue';
import FilterTabs from '@/components/smartflow/FilterTabs.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import { money, number, percent } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Operations', href: '/distribution' },
            { title: 'Distribution', href: '/distribution' },
        ],
    },
});

type Shipment = {
    id: number;
    shipment_number: string;
    order_number: string;
    customer: string;
    carrier: string;
    origin: string;
    destination: string;
    status: string;
    eta: string;
    dispatched: string;
    tracking: string;
    freight: number;
};

const props = defineProps<{
    shipments: Shipment[];
    lanes: { lane: string; shipments: number; freight: number; on_time: number }[];
    filters: { status: string };
    statuses: string[];
    statusCounts: Record<string, number>;
    summary: {
        in_transit: number;
        delivered: number;
        delayed: number;
        on_time_rate: number;
        freight_cost: number;
    };
}>();

const activeStatus = ref(props.filters.status);

const tabs = computed(() =>
    props.statuses.map((status) => ({
        value: status,
        label: status.replace(/_/g, ' '),
        count: props.statusCounts[status] ?? 0,
    })),
);

function applyFilters(): void {
    const params = activeStatus.value === 'all' ? {} : { status: activeStatus.value };
    router.get('/distribution', params, { preserveScroll: true, preserveState: true });
}

function dispatch(shipment: Shipment): void {
    router.post(`/distribution/${shipment.id}/dispatch`, {}, { preserveScroll: true });
}

function deliver(shipment: Shipment): void {
    router.post(`/distribution/${shipment.id}/deliver`, {}, { preserveScroll: true });
}

function stage(status: string): number {
    if (status === 'packaging') return 20;
    if (status === 'in_transit') return 60;
    if (status === 'delivered') return 100;
    return 45;
}
</script>

<template>
    <Head title="Distribution" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Distribution"
            description="Track shipments from dispatch to delivery, monitor carrier performance and protect delivery promises."
            eyebrow="Operations / logistics"
        >
            <template #actions>
                <span
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                >
                    {{ money(summary.freight_cost) }} freight spend
                </span>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="In transit" :value="number(summary.in_transit)" :change="7.6" hint="shipments on the move" :icon="Truck" tone="emerald" />
            <StatCard label="Delivered" :value="number(summary.delivered)" :change="12.3" hint="completed deliveries" :icon="CheckCircle2" tone="blue" />
            <StatCard label="On-time delivery" :value="percent(summary.on_time_rate)" :change="3.8" hint="vs. promised ETA" :icon="Clock3" tone="violet" />
            <StatCard label="Delayed" :value="number(summary.delayed)" :change="-2.4" hint="need intervention" :icon="MapPinned" tone="rose" />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Shipments</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Live delivery pipeline with carrier tracking</p>
                    </div>
                    <FilterTabs
                        :tabs="tabs"
                        :model-value="activeStatus"
                        @update:model-value="
                            (value) => {
                                activeStatus = value;
                                applyFilters();
                            }
                        "
                    />
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[960px] text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                                <th class="pb-3 font-semibold">Shipment</th>
                                <th class="pb-3 font-semibold">Route</th>
                                <th class="pb-3 font-semibold">Journey</th>
                                <th class="pb-3 font-semibold">ETA</th>
                                <th class="pb-3 text-right font-semibold">Freight</th>
                                <th class="pb-3 text-right font-semibold">Status</th>
                                <th class="pb-3 text-right font-semibold">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                            <tr
                                v-for="shipment in shipments"
                                :key="shipment.id"
                                class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/30"
                            >
                                <td class="py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ shipment.shipment_number }}</p>
                                    <p class="text-[10px] text-slate-400">{{ shipment.order_number }} · {{ shipment.carrier }}</p>
                                </td>
                                <td class="py-3">
                                    <p class="text-slate-600 dark:text-slate-300">{{ shipment.origin }}</p>
                                    <p class="text-[10px] text-slate-400">→ {{ shipment.destination }}</p>
                                </td>
                                <td class="w-40 py-3">
                                    <Progress
                                        :value="stage(shipment.status)"
                                        :tone="shipment.status === 'delayed' ? 'rose' : shipment.status === 'delivered' ? 'emerald' : 'blue'"
                                    />
                                    <p class="mt-1 text-[10px] text-slate-400">{{ shipment.tracking }}</p>
                                </td>
                                <td class="py-3">
                                    <p class="text-slate-600 dark:text-slate-300">{{ shipment.eta }}</p>
                                    <p class="text-[10px] text-slate-400">Dispatched {{ shipment.dispatched }}</p>
                                </td>
                                <td class="py-3 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-100">
                                    {{ money(shipment.freight) }}
                                </td>
                                <td class="py-3 text-right"><StatusBadge :value="shipment.status" /></td>
                                <td class="py-3 text-right">
                                    <button
                                        v-if="shipment.status === 'packaging'"
                                        type="button"
                                        class="rounded-lg bg-emerald-600 px-2.5 py-1.5 text-[11px] font-semibold text-white hover:bg-emerald-700"
                                        @click="dispatch(shipment)"
                                    >
                                        Dispatch
                                    </button>
                                    <button
                                        v-else-if="shipment.status !== 'delivered'"
                                        type="button"
                                        class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:text-slate-300"
                                        @click="deliver(shipment)"
                                    >
                                        Mark delivered
                                    </button>
                                    <span v-else class="text-[11px] text-emerald-600 dark:text-emerald-400">Complete</span>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Lane performance</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Delivery reliability by destination</p>
                <div class="mt-4 space-y-3">
                    <div
                        v-for="lane in lanes"
                        :key="lane.lane"
                        class="rounded-lg border border-slate-100 p-3 dark:border-slate-800"
                    >
                        <div class="flex items-center justify-between gap-2">
                            <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">{{ lane.lane }}</p>
                            <span class="text-[11px] font-semibold tabular-nums text-slate-600 dark:text-slate-300">
                                {{ percent(lane.on_time, 0) }}
                            </span>
                        </div>
                        <div class="mt-2">
                            <Progress
                                :value="lane.on_time"
                                :tone="lane.on_time < 80 ? 'amber' : 'emerald'"
                            />
                        </div>
                        <p class="mt-2 text-[10px] text-slate-400">
                            {{ lane.shipments }} shipments · {{ money(lane.freight) }} freight
                        </p>
                    </div>
                </div>
                <div
                    class="mt-5 flex items-start gap-2 rounded-lg border border-cyan-100 bg-cyan-50/60 p-3 dark:border-cyan-500/20 dark:bg-cyan-500/10"
                >
                    <Send class="mt-0.5 size-4 shrink-0 text-cyan-600 dark:text-cyan-400" />
                    <p class="text-[11px] leading-relaxed text-cyan-800 dark:text-cyan-200">
                        SmartFlow suggests consolidating shipments on shared corridors to reduce freight spend without delaying delivery.
                    </p>
                </div>
            </section>
        </div>
    </div>
</template>
