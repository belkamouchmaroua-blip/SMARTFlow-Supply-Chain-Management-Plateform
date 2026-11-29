<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { Check, ChevronRight, ClipboardList, Package, Plus, Search, ShoppingCart, Truck } from '@lucide/vue';
import { computed, ref } from 'vue';
import FilterTabs from '@/components/smartflow/FilterTabs.vue';
import Modal from '@/components/smartflow/Modal.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import { money, number } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Operations', href: '/orders' },
            { title: 'Customer Orders', href: '/orders' },
        ],
    },
});

type OrderItem = {
    id: number;
    product: string;
    sku: string;
    quantity: number;
    unit_price: number;
    delivered: number;
    line_total: number;
};

type Order = {
    id: number;
    order_number: string;
    customer: string;
    customer_region: string;
    order_date: string;
    required_date: string;
    status: string;
    priority: string;
    total: number;
    items: OrderItem[];
    fulfillment: number;
    notes: string | null;
};

const props = defineProps<{
    orders: Order[];
    filters: { search: string; status: string };
    statuses: string[];
    statusCounts: Record<string, number>;
    summary: {
        total_orders: number;
        open_orders: number;
        booked_value: number;
        avg_order_value: number;
    };
    customers: { id: number; name: string; region: string }[];
    products: { id: number; name: string; sku: string; selling_price: number }[];
}>();

const activeStatus = ref(props.filters.status);
const search = ref(props.filters.search);
const selectedOrder = ref<Order | null>(null);
const showCreate = ref(false);

const todayPlus = (days: number) => {
    const date = new Date();
    date.setDate(date.getDate() + days);
    return date.toISOString().slice(0, 10);
};

const form = useForm({
    customer_id: '',
    required_date: todayPlus(14),
    priority: 'normal',
    notes: '',
    items: [{ product_id: '', quantity: 10 }],
});

const tabs = computed(() =>
    props.statuses.map((status) => ({
        value: status,
        label: status === 'all' ? 'All orders' : status.replace(/_/g, ' '),
        count: props.statusCounts[status] ?? 0,
    })),
);

const nextStatus: Record<string, string | null> = {
    pending: 'confirmed',
    confirmed: 'processing',
    processing: 'shipped',
    shipped: 'completed',
    completed: null,
};

function applyFilters(): void {
    const params: Record<string, string> = {};
    if (activeStatus.value !== 'all') params.status = activeStatus.value;
    if (search.value.trim()) params.search = search.value.trim();
    router.get('/orders', params, { preserveScroll: true, preserveState: true });
}

function changeStatus(order: Order): void {
    const status = nextStatus[order.status];
    if (!status) return;
    router.post(`/orders/${order.id}/status`, { status }, { preserveScroll: true });
}

function addLine(): void {
    form.items.push({ product_id: '', quantity: 10 });
}

function removeLine(index: number): void {
    if (form.items.length > 1) form.items.splice(index, 1);
}

function submitOrder(): void {
    form.post('/orders', {
        preserveScroll: true,
        onSuccess: () => {
            showCreate.value = false;
            form.reset();
            form.items = [{ product_id: '', quantity: 10 }];
        },
    });
}
</script>

<template>
    <Head title="Customer Orders" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Customer orders"
            description="Capture demand, track fulfillment and move orders through the delivery pipeline."
            eyebrow="Operations / demand"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                    @click="showCreate = true"
                >
                    <Plus class="size-3.5" />
                    New order
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Total orders" :value="number(summary.total_orders)" :change="8.4" hint="all time" :icon="ClipboardList" tone="emerald" />
            <StatCard label="Open orders" :value="number(summary.open_orders)" :change="4.2" hint="awaiting delivery" :icon="Package" tone="blue" />
            <StatCard label="Booked value" :value="money(summary.booked_value)" :change="11.6" hint="order pipeline value" :icon="ShoppingCart" tone="violet" />
            <StatCard label="Avg. order value" :value="money(summary.avg_order_value)" :change="2.1" hint="per customer order" :icon="Truck" tone="amber" />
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
                        placeholder="Search order or customer"
                        class="w-full rounded-lg border border-slate-200 bg-white py-2 pr-3 pl-8 text-xs text-slate-700 outline-none focus:border-emerald-400 focus:ring-2 focus:ring-emerald-100 dark:border-slate-700 dark:bg-slate-800 dark:text-white dark:focus:ring-emerald-500/20"
                        @keyup.enter="applyFilters"
                    />
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[900px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                            <th class="pb-3 font-semibold">Order</th>
                            <th class="pb-3 font-semibold">Customer</th>
                            <th class="pb-3 font-semibold">Dates</th>
                            <th class="pb-3 font-semibold">Items</th>
                            <th class="pb-3 font-semibold">Fulfillment</th>
                            <th class="pb-3 text-right font-semibold">Value</th>
                            <th class="pb-3 text-right font-semibold">Status</th>
                            <th class="pb-3" />
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                        <tr
                            v-for="order in orders"
                            :key="order.id"
                            class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/30"
                        >
                            <td class="py-3">
                                <p class="font-semibold text-slate-800 dark:text-slate-100">
                                    {{ order.order_number }}
                                </p>
                                <p v-if="order.priority === 'high'" class="mt-0.5 text-[10px] font-semibold text-rose-500">
                                    High priority
                                </p>
                            </td>
                            <td class="py-3">
                                <p class="font-medium text-slate-700 dark:text-slate-200">{{ order.customer }}</p>
                                <p class="text-[10px] text-slate-400">{{ order.customer_region }}</p>
                            </td>
                            <td class="py-3 text-slate-500 dark:text-slate-300">
                                <p>{{ order.order_date }}</p>
                                <p class="text-[10px] text-slate-400">Due {{ order.required_date }}</p>
                            </td>
                            <td class="py-3 text-slate-600 tabular-nums dark:text-slate-300">
                                {{ order.items.length }} lines · {{ number(order.items.reduce((sum, item) => sum + item.quantity, 0)) }} units
                            </td>
                            <td class="w-36 py-3">
                                <Progress
                                    :value="order.fulfillment"
                                    :tone="order.fulfillment === 100 ? 'emerald' : 'blue'"
                                    show-label
                                />
                            </td>
                            <td class="py-3 text-right font-semibold tabular-nums text-slate-800 dark:text-slate-100">
                                {{ money(order.total) }}
                            </td>
                            <td class="py-3 text-right">
                                <StatusBadge :value="order.status" />
                            </td>
                            <td class="py-3 text-right">
                                <button
                                    type="button"
                                    class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-emerald-600 dark:hover:bg-slate-800"
                                    title="View order"
                                    @click="selectedOrder = order"
                                >
                                    <ChevronRight class="size-4" />
                                </button>
                            </td>
                        </tr>
                        <tr v-if="orders.length === 0">
                            <td colspan="8" class="py-12 text-center text-sm text-slate-400">
                                No orders match the current filters.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <Modal
            :open="selectedOrder !== null"
            :title="selectedOrder?.order_number ?? ''"
            description="Order details and fulfillment status"
            wide
            @close="selectedOrder = null"
        >
            <template v-if="selectedOrder">
                <div class="mb-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                        <p class="text-[10px] text-slate-400">Customer</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ selectedOrder.customer }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                        <p class="text-[10px] text-slate-400">Required by</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ selectedOrder.required_date }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-800/60">
                        <p class="text-[10px] text-slate-400">Order value</p>
                        <p class="mt-0.5 text-sm font-semibold text-slate-800 dark:text-white">{{ money(selectedOrder.total) }}</p>
                    </div>
                </div>
                <div class="overflow-x-auto rounded-lg border border-slate-100 dark:border-slate-800">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[10px] tracking-wide text-slate-400 uppercase dark:bg-slate-800/60">
                            <tr>
                                <th class="px-3 py-2 font-semibold">Product</th>
                                <th class="px-3 py-2 text-right font-semibold">Qty</th>
                                <th class="px-3 py-2 text-right font-semibold">Delivered</th>
                                <th class="px-3 py-2 text-right font-semibold">Line total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50 dark:divide-slate-800">
                            <tr v-for="item in selectedOrder.items" :key="item.id">
                                <td class="px-3 py-2.5">
                                    <p class="font-medium text-slate-800 dark:text-slate-100">{{ item.product }}</p>
                                    <p class="text-[10px] text-slate-400">{{ item.sku }}</p>
                                </td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ item.quantity }}</td>
                                <td class="px-3 py-2.5 text-right tabular-nums text-slate-600 dark:text-slate-300">{{ item.delivered }}</td>
                                <td class="px-3 py-2.5 text-right font-semibold tabular-nums text-slate-800 dark:text-white">{{ money(item.line_total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <p
                    v-if="selectedOrder.notes"
                    class="mt-4 rounded-lg border border-amber-100 bg-amber-50/70 p-3 text-[11px] text-amber-800 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-200"
                >
                    {{ selectedOrder.notes }}
                </p>
            </template>
            <template #footer>
                <StatusBadge :value="selectedOrder?.status ?? ''" />
                <button
                    v-if="selectedOrder && nextStatus[selectedOrder.status]"
                    type="button"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                    @click="changeStatus(selectedOrder!)"
                >
                    <Check class="size-3.5" />
                    Move to {{ nextStatus[selectedOrder.status]?.replace(/_/g, ' ') }}
                </button>
            </template>
        </Modal>

        <Modal
            :open="showCreate"
            title="Create customer order"
            description="Add line items and SmartFlow will calculate value and notify planning."
            @close="showCreate = false"
        >
            <form class="space-y-4" @submit.prevent="submitOrder">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Customer</label>
                        <select
                            v-model="form.customer_id"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            required
                        >
                            <option value="" disabled>Select a customer</option>
                            <option v-for="customer in customers" :key="customer.id" :value="customer.id">
                                {{ customer.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.customer_id" class="mt-1 text-[11px] text-rose-500">{{ form.errors.customer_id }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Required date</label>
                        <input
                            v-model="form.required_date"
                            type="date"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            required
                        />
                        <p v-if="form.errors.required_date" class="mt-1 text-[11px] text-rose-500">{{ form.errors.required_date }}</p>
                    </div>
                </div>

                <div>
                    <div class="mb-2 flex items-center justify-between">
                        <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Line items</label>
                        <button
                            type="button"
                            class="text-[11px] font-semibold text-emerald-600 hover:text-emerald-700 dark:text-emerald-400"
                            @click="addLine"
                        >
                            + Add item
                        </button>
                    </div>
                    <div class="space-y-2">
                        <div v-for="(item, index) in form.items" :key="index" class="flex gap-2">
                            <select
                                v-model="item.product_id"
                                class="min-w-0 flex-1 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                required
                            >
                                <option value="" disabled>Select product</option>
                                <option v-for="product in products" :key="product.id" :value="product.id">
                                    {{ product.name }} · {{ money(product.selling_price) }}
                                </option>
                            </select>
                            <input
                                v-model.number="item.quantity"
                                type="number"
                                min="1"
                                class="w-24 rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                                required
                            />
                            <button
                                v-if="form.items.length > 1"
                                type="button"
                                class="rounded-lg px-2 text-xs text-slate-400 hover:text-rose-500"
                                @click="removeLine(index)"
                            >
                                ✕
                            </button>
                        </div>
                    </div>
                    <p v-if="form.errors['items']" class="mt-1 text-[11px] text-rose-500">{{ form.errors['items'] }}</p>
                </div>

                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Priority</label>
                    <div class="flex gap-2">
                        <button
                            v-for="option in ['normal', 'high']"
                            :key="option"
                            type="button"
                            class="rounded-lg border px-3 py-1.5 text-xs font-semibold capitalize"
                            :class="form.priority === option
                                ? 'border-emerald-300 bg-emerald-50 text-emerald-700 dark:border-emerald-500/40 dark:bg-emerald-500/10 dark:text-emerald-300'
                                : 'border-slate-200 text-slate-500 dark:border-slate-700 dark:text-slate-300'"
                            @click="form.priority = option"
                        >
                            {{ option }}
                        </button>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="rounded-lg border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                        @click="showCreate = false"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Creating…' : 'Create order' }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
