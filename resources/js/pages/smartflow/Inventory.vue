<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Boxes, Package, RefreshCw, Search, ShieldAlert, Warehouse } from '@lucide/vue';
import { computed, ref } from 'vue';
import DonutChart from '@/components/smartflow/DonutChart.vue';
import FilterTabs from '@/components/smartflow/FilterTabs.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import { compact, money, number } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Operations', href: '/inventory' },
            { title: 'Inventory', href: '/inventory' },
        ],
    },
});

type InventoryItem = {
    id: number;
    sku: string;
    name: string;
    category: string;
    unit: string;
    on_hand: number;
    reserved: number;
    available: number;
    in_transit: number;
    reorder_point: number;
    safety_stock: number;
    lead_time_days: number;
    coverage_days: number;
    value: number;
    status: string;
    locations: { warehouse: string; name: string; on_hand: number }[];
};

const props = defineProps<{
    items: InventoryItem[];
    warehouses: {
        id: number;
        code: string;
        name: string;
        location: string;
        manager: string;
        capacity: number;
        units: number;
        skus: number;
        value: number;
    }[];
    filters: { search: string; status: string };
    summary: {
        total_value: number;
        total_units: number;
        low_stock: number;
        out_of_stock: number;
        in_transit: number;
    };
    categories: { category: string; value: number; units: number }[];
}>();

const activeStatus = ref(props.filters.status);
const search = ref(props.filters.search);

const palette: Record<string, string> = {
    Components: '#10b981',
    Electronics: '#6366f1',
    Motors: '#f59e0b',
    Mechanical: '#06b6d4',
    'Finished Goods': '#8b5cf6',
};

const categorySegments = computed(() =>
    props.categories.map((category) => ({
        label: category.category,
        value: category.value,
        color: palette[category.category] ?? '#94a3b8',
    })),
);

const tabs = computed(() => [
    { value: 'all', label: 'All items', count: props.items.length },
    { value: 'healthy', label: 'Healthy', count: props.items.filter((item) => item.status === 'healthy').length },
    { value: 'low', label: 'Low stock', count: props.items.filter((item) => item.status === 'low').length },
    { value: 'critical', label: 'Critical', count: props.items.filter((item) => item.status === 'critical').length },
]);

function applyFilters(): void {
    const params: Record<string, string> = {};
    if (activeStatus.value !== 'all') params.status = activeStatus.value;
    if (search.value.trim()) params.search = search.value.trim();
    router.get('/inventory', params, { preserveScroll: true, preserveState: true });
}

function replenish(item: InventoryItem): void {
    router.post(`/inventory/${item.id}/replenish`, {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Inventory" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Inventory control"
            description="Monitor stock across warehouses, protect service levels and trigger replenishment before shortages occur."
            eyebrow="Operations / stock"
        >
            <template #actions>
                <Link
                    href="/procurement"
                    class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                >
                    Procurement
                </Link>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Inventory value" :value="money(summary.total_value)" :change="2.4" hint="at standard cost" :icon="Boxes" tone="emerald" />
            <StatCard label="Units on hand" :value="number(summary.total_units)" :change="5.8" hint="across all locations" :icon="Package" tone="blue" />
            <StatCard label="Low stock SKUs" :value="number(summary.low_stock)" :change="-3.1" hint="below reorder point" :icon="ShieldAlert" tone="amber" />
            <StatCard label="In transit" :value="number(summary.in_transit)" :change="7.2" hint="units from suppliers" :icon="RefreshCw" tone="violet" />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Value by category</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Where working capital is held</p>
                <div class="mt-4">
                    <DonutChart
                        :segments="categorySegments"
                        :center-value="compact(summary.total_value)"
                        center-label="Total value"
                        :size="150"
                    />
                </div>
            </section>

            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Warehouse network</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Capacity used and stock held per location</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div
                        v-for="warehouse in warehouses"
                        :key="warehouse.id"
                        class="rounded-lg border border-slate-100 p-3.5 dark:border-slate-800"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                                    {{ warehouse.name }}
                                </p>
                                <p class="text-[10px] text-slate-400">{{ warehouse.code }} · {{ warehouse.location }}</p>
                            </div>
                            <Warehouse class="size-4 shrink-0 text-slate-300 dark:text-slate-600" />
                        </div>
                        <div class="mt-3">
                            <Progress
                                :value="(warehouse.units / Math.max(1, warehouse.capacity)) * 100"
                                tone="blue"
                                show-label
                            />
                            <div class="mt-2 flex justify-between text-[10px] text-slate-400">
                                <span>{{ number(warehouse.units) }} units · {{ warehouse.skus }} SKUs</span>
                                <span>{{ money(warehouse.value) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <section
            class="mt-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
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
                <div class="relative w-full lg:w-64">
                    <Search class="absolute top-2.5 left-2.5 size-3.5 text-slate-400" />
                    <input
                        v-model="search"
                        type="search"
                        placeholder="Search product or SKU"
                        class="w-full rounded-lg border border-slate-200 bg-white py-2 pr-3 pl-8 text-xs text-slate-700 outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:ring-emerald-500/20"
                        @keyup.enter="applyFilters"
                    />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[1000px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                            <th class="pb-3 font-semibold">Product</th>
                            <th class="pb-3 text-right font-semibold">On hand</th>
                            <th class="pb-3 text-right font-semibold">Available</th>
                            <th class="pb-3 text-right font-semibold">In transit</th>
                            <th class="pb-3 font-semibold">Coverage</th>
                            <th class="pb-3 text-right font-semibold">Value</th>
                            <th class="pb-3 text-right font-semibold">Status</th>
                            <th class="pb-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                        <tr
                            v-for="item in items"
                            :key="item.id"
                            class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/30"
                        >
                            <td class="py-3">
                                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ item.name }}</p>
                                <p class="text-[10px] text-slate-400">{{ item.sku }} · {{ item.category }}</p>
                            </td>
                            <td class="py-3 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-100">
                                {{ number(item.on_hand) }}
                            </td>
                            <td class="py-3 text-right tabular-nums text-slate-600 dark:text-slate-300">
                                {{ number(item.available) }}
                            </td>
                            <td class="py-3 text-right tabular-nums text-slate-500 dark:text-slate-400">
                                {{ number(item.in_transit) }}
                            </td>
                            <td class="w-32 py-3">
                                <div class="flex items-center gap-2">
                                    <Progress
                                        :value="Math.min(100, (item.on_hand / Math.max(1, item.reorder_point * 2)) * 100)"
                                        :tone="item.status === 'critical' ? 'rose' : item.status === 'low' ? 'amber' : 'emerald'"
                                    />
                                    <span class="w-10 text-right text-[10px] text-slate-400 tabular-nums">
                                        {{ item.coverage_days }}d
                                    </span>
                                </div>
                            </td>
                            <td class="py-3 text-right font-semibold tabular-nums text-slate-700 dark:text-slate-200">
                                {{ money(item.value) }}
                            </td>
                            <td class="py-3 text-right">
                                <StatusBadge :value="item.status" />
                            </td>
                            <td class="py-3 text-right">
                                <button
                                    type="button"
                                    class="rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 transition-colors hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:text-slate-300"
                                    @click="replenish(item)"
                                >
                                    Replenish
                                </button>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
