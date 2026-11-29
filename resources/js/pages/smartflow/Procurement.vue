<script setup lang="ts">
import { Head, router } from '@inertiajs/vue3';
import { CheckCircle2, ClipboardCheck, PackageCheck, Star, Truck, Wallet } from '@lucide/vue';
import { computed, ref } from 'vue';
import FilterTabs from '@/components/smartflow/FilterTabs.vue';
import Modal from '@/components/smartflow/Modal.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import { money, number, percent } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Operations', href: '/procurement' },
            { title: 'Procurement', href: '/procurement' },
        ],
    },
});

type PoItem = {
    product: string;
    sku: string;
    quantity: number;
    unit_price: number;
    received: number;
    line_total: number;
};

type PurchaseOrder = {
    id: number;
    po_number: string;
    supplier: string;
    supplier_code: string;
    order_date: string;
    expected_date: string;
    status: string;
    total: number;
    items: PoItem[];
    progress: number;
};

const props = defineProps<{
    orders: PurchaseOrder[];
    suppliers: {
        id: number;
        code: string;
        name: string;
        region: string;
        contact_name: string;
        rating: number;
        lead_time_days: number;
        orders: number;
        spend: number;
        on_time_rate: number;
    }[];
    filters: { status: string };
    statuses: string[];
    statusCounts: Record<string, number>;
    summary: {
        open_orders: number;
        total_spend: number;
        avg_lead_time: number;
        active_suppliers: number;
        incoming_value: number;
    };
}>();

const activeStatus = ref(props.filters.status);
const selectedOrder = ref<PurchaseOrder | null>(null);

const tabs = computed(() =>
    props.statuses.map((status) => ({
        value: status,
        label: status.replace(/_/g, ' '),
        count: props.statusCounts[status] ?? 0,
    })),
);

function applyFilters(): void {
    const params = activeStatus.value === 'all' ? {} : { status: activeStatus.value };
    router.get('/procurement', params, { preserveScroll: true, preserveState: true });
}

function receive(order: PurchaseOrder): void {
    router.post(`/procurement/${order.id}/receive`, {}, { preserveScroll: true });
    selectedOrder.value = null;
}
</script>

<template>
    <Head title="Procurement" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Procurement"
            description="Manage suppliers, purchase orders and incoming materials with AI-guided replenishment."
            eyebrow="Operations / sourcing"
        >
            <template #actions>
                <span
                    class="rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-medium text-slate-500 shadow-sm dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300"
                >
                    {{ money(summary.incoming_value) }} incoming
                </span>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Open orders" :value="number(summary.open_orders)" :change="6.2" hint="awaiting receipt" :icon="ClipboardCheck" tone="emerald" />
            <StatCard label="Total spend" :value="money(summary.total_spend)" :change="9.4" hint="purchase orders placed" :icon="Wallet" tone="blue" />
            <StatCard label="Avg. lead time" :value="`${summary.avg_lead_time} days`" :change="-2.3" hint="supplier average" :icon="Truck" tone="amber" />
            <StatCard label="Active suppliers" :value="number(summary.active_suppliers)" :change="0" hint="across 4 regions" :icon="PackageCheck" tone="violet" />
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-3">
            <section
                class="rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm xl:col-span-2 dark:border-slate-800 dark:bg-slate-900"
            >
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Purchase orders</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Track deliveries and receive stock into inventory</p>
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
                    <table class="w-full min-w-[760px] text-left text-xs">
                        <thead>
                            <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                                <th class="pb-3 font-semibold">Order</th>
                                <th class="pb-3 font-semibold">Supplier</th>
                                <th class="pb-3 font-semibold">Receipt progress</th>
                                <th class="pb-3 text-right font-semibold">Value</th>
                                <th class="pb-3 text-right font-semibold">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                            <tr
                                v-for="order in orders"
                                :key="order.id"
                                class="cursor-pointer transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/30"
                                @click="selectedOrder = order"
                            >
                                <td class="py-3">
                                    <p class="font-semibold text-slate-800 dark:text-slate-100">{{ order.po_number }}</p>
                                    <p class="text-[10px] text-slate-400">Expected {{ order.expected_date }}</p>
                                </td>
                                <td class="py-3">
                                    <p class="font-medium text-slate-700 dark:text-slate-200">{{ order.supplier }}</p>
                                    <p class="text-[10px] text-slate-400">{{ order.supplier_code }}</p>
                                </td>
                                <td class="w-44 py-3">
                                    <Progress
                                        :value="order.progress"
                                        :tone="order.status === 'received' ? 'emerald' : 'blue'"
                                        show-label
                                    />
                                </td>
                                <td class="py-3 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-100">
                                    {{ money(order.total) }}
                                </td>
                                <td class="py-3 text-right">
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
                <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Supplier scorecard</h2>
                <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Ranked by purchase volume</p>
                <div class="mt-4 space-y-3">
                    <div
                        v-for="supplier in suppliers"
                        :key="supplier.id"
                        class="rounded-lg border border-slate-100 p-3 dark:border-slate-800"
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-semibold text-slate-800 dark:text-slate-100">
                                    {{ supplier.name }}
                                </p>
                                <p class="text-[10px] text-slate-400">{{ supplier.region }} · {{ supplier.orders }} orders</p>
                            </div>
                            <span class="flex items-center gap-1 text-[11px] font-semibold text-amber-600 dark:text-amber-400">
                                <Star class="size-3 fill-current" />
                                {{ supplier.rating.toFixed(1) }}
                            </span>
                        </div>
                        <div class="mt-2.5 flex items-center gap-2">
                            <Progress :value="supplier.on_time_rate" tone="emerald" />
                            <span class="w-16 text-right text-[10px] text-slate-400 tabular-nums">
                                {{ percent(supplier.on_time_rate, 0) }}
                            </span>
                        </div>
                        <p class="mt-1.5 text-[10px] text-slate-400">
                            {{ money(supplier.spend) }} · {{ supplier.lead_time_days }} day lead time
                        </p>
                    </div>
                </div>
            </section>
        </div>

        <Modal
            :open="selectedOrder !== null"
            :title="selectedOrder?.po_number ?? ''"
            description="Purchase order lines and receiving status"
            wide
            @close="selectedOrder = null"
        >
            <template v-if="selectedOrder">
                <div class="mb-4 flex flex-wrap gap-4 text-xs">
                    <div>
                        <span class="text-slate-400">Supplier</span>
                        <p class="font-semibold text-slate-800 dark:text-white">{{ selectedOrder.supplier }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400">Ordered</span>
                        <p class="font-semibold text-slate-800 dark:text-white">{{ selectedOrder.order_date }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400">Expected</span>
                        <p class="font-semibold text-slate-800 dark:text-white">{{ selectedOrder.expected_date }}</p>
                    </div>
                    <div>
                        <span class="text-slate-400">Total</span>
                        <p class="font-semibold text-slate-800 dark:text-white">{{ money(selectedOrder.total) }}</p>
                    </div>
                </div>
                <div class="overflow-x-auto rounded-lg border border-slate-100 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] tracking-wide text-slate-400 uppercase dark:bg-slate-800/60">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Product</th>
                                <th class="px-3 py-2 text-right font-semibold">Ordered</th>
                                <th class="px-3 py-2 text-right font-semibold">Received</th>
                                <th class="px-3 py-2 text-right font-semibold">Line total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                            <tr v-for="(item, index) in selectedOrder.items" :key="index">
                                <td class="px-3 py-2.5">
                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ item.product }}</p>
                                    <p class="text-[10px] text-slate-400">{{ item.sku }} · {{ money(item.unit_price) }}/unit</p>
                                </td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ item.quantity }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ item.received }}</td>
                                <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-slate-800 dark:text-white">{{ money(item.line_total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </template>
            <template #footer>
                <StatusBadge :value="selectedOrder?.status ?? ''" />
                <button
                    v-if="selectedOrder && selectedOrder.status !== 'received'"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                    @click="receive(selectedOrder!)"
                >
                    <CheckCircle2 class="size-3.5" />
                    Receive full order
                </button>
            </template>
        </Modal>
    </div>
</template>
