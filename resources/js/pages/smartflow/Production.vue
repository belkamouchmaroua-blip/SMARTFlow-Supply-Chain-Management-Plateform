<script setup lang="ts">
import { Head, router, useForm } from '@inertiajs/vue3';
import { CheckCircle2, ClipboardList as ClipboardListIcon, Factory, Gauge, Plus, Zap } from '@lucide/vue';
import { computed, ref } from 'vue';
import FilterTabs from '@/components/smartflow/FilterTabs.vue';
import Modal from '@/components/smartflow/Modal.vue';
import PageHeader from '@/components/smartflow/PageHeader.vue';
import Progress from '@/components/smartflow/Progress.vue';
import StatCard from '@/components/smartflow/StatCard.vue';
import StatusBadge from '@/components/smartflow/StatusBadge.vue';
import { number, percent } from '@/lib/format';

defineOptions({
    layout: {
        breadcrumbs: [
            { title: 'Planning', href: '/production' },
            { title: 'Production Planning', href: '/production' },
        ],
    },
});

type WorkOrder = {
    id: number;
    work_order_number: string;
    product: string;
    sku: string;
    category: string;
    quantity: number;
    completed: number;
    progress: number;
    start_date: string;
    due_date: string;
    status: string;
    priority: string;
    line: string;
    supervisor: string;
    notes: string | null;
};

const props = defineProps<{
    orders: WorkOrder[];
    lines: { line: string; orders: number; units: number; utilization: number; active: number }[];
    filters: { status: string };
    statuses: string[];
    statusCounts: Record<string, number>;
    summary: {
        open_orders: number;
        units_queued: number;
        completed_units: number;
        utilization: number;
        on_time_rate: number;
    };
    products: { id: number; name: string; sku: string }[];
}>();

const activeStatus = ref(props.filters.status);
const showSchedule = ref(false);

const todayPlus = (days: number) => {
    const date = new Date();
    date.setDate(date.getDate() + days);
    return date.toISOString().slice(0, 10);
};

const form = useForm({
    product_id: '',
    quantity: 100,
    due_date: todayPlus(14),
    production_line: 'Line A-1',
    priority: 'normal',
});

const tabs = computed(() =>
    props.statuses.map((status) => ({
        value: status,
        label: status.replace(/_/g, ' '),
        count: props.statusCounts[status] ?? 0,
    })),
);

function applyFilters(): void {
    const params = activeStatus.value === 'all' ? {} : { status: activeStatus.value };
    router.get('/production', params, { preserveScroll: true, preserveState: true });
}

function advance(order: WorkOrder): void {
    router.post(`/production/${order.id}/progress`, {}, { preserveScroll: true });
}

function schedule(): void {
    form.post('/production', {
        preserveScroll: true,
        onSuccess: () => {
            showSchedule.value = false;
            form.reset();
        },
    });
}
</script>

<template>
    <Head title="Production Planning" />

    <div class="min-h-full bg-slate-50/70 p-4 sm:p-6 dark:bg-slate-950/40">
        <PageHeader
            title="Production planning"
            description="Schedule work orders, balance line capacity and track completion against plan in real time."
            eyebrow="Planning / shop floor"
        >
            <template #actions>
                <button
                    type="button"
                    class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700"
                    @click="showSchedule = true"
                >
                    <Plus class="size-3.5" />
                    Schedule work order
                </button>
            </template>
        </PageHeader>

        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <StatCard label="Open work orders" :value="number(summary.open_orders)" :change="5.4" hint="across all lines" :icon="ClipboardListIcon" tone="emerald" />
            <StatCard label="Units queued" :value="number(summary.units_queued)" :change="3.1" hint="waiting to be produced" :icon="Factory" tone="blue" />
            <StatCard label="Capacity utilization" :value="percent(summary.utilization)" :change="4.6" hint="line capacity used" :icon="Gauge" tone="violet" />
            <StatCard label="On-time rate" :value="percent(summary.on_time_rate)" :change="2.2" hint="against plan" :icon="CheckCircle2" tone="amber" />
        </div>

        <section class="mt-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Line capacity</h2>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Current load by production line</p>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
                <div
                    v-for="line in lines"
                    :key="line.line"
                    class="rounded-lg border border-slate-100 p-3 dark:border-slate-800"
                >
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-100">{{ line.line }}</p>
                        <span
                            class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold"
                            :class="line.active > 0
                                ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400'
                                : 'bg-slate-100 text-slate-400 dark:bg-slate-800'"
                        >
                            {{ line.active }} active
                        </span>
                    </div>
                    <div class="mt-3">
                        <Progress
                            :value="line.utilization"
                            :tone="line.utilization > 85 ? 'rose' : 'emerald'"
                            show-label
                        />
                    </div>
                    <p class="mt-2 text-[10px] text-slate-400">{{ number(line.units) }} units · {{ line.orders }} orders</p>
                </div>
            </div>
        </section>

        <section
            class="mt-4 rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
        >
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Work order board</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Advance orders as production progresses</p>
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
                <table class="w-full min-w-[1000px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-slate-100 text-[10px] tracking-wide text-slate-400 uppercase dark:border-slate-800">
                            <th class="pb-3 font-semibold">Work order</th>
                            <th class="pb-3 font-semibold">Product</th>
                            <th class="pb-3 font-semibold">Progress</th>
                            <th class="pb-3 font-semibold">Line / supervisor</th>
                            <th class="pb-3 font-semibold">Due</th>
                            <th class="pb-3 text-right font-semibold">Status</th>
                            <th class="pb-3 text-right font-semibold">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50 dark:divide-slate-800/70">
                        <tr
                            v-for="order in orders"
                            :key="order.id"
                            class="transition-colors hover:bg-slate-50/80 dark:hover:bg-slate-800/30"
                        >
                            <td class="py-3">
                                <p class="font-semibold text-slate-800 dark:text-slate-100">{{ order.work_order_number }}</p>
                                <p v-if="order.priority === 'urgent'" class="mt-0.5 text-[10px] font-semibold text-rose-500">Urgent</p>
                            </td>
                            <td class="py-3">
                                <p class="font-medium text-slate-700 dark:text-slate-200">{{ order.product }}</p>
                                <p class="text-[10px] text-slate-400">{{ order.sku }} · {{ number(order.quantity) }} units</p>
                            </td>
                            <td class="w-48 py-3">
                                <div class="mb-1 flex justify-between text-[10px] text-slate-400">
                                    <span>{{ number(order.completed) }} / {{ number(order.quantity) }}</span>
                                    <span>{{ order.progress }}%</span>
                                </div>
                                <Progress
                                    :value="order.progress"
                                    :tone="order.status === 'delayed' ? 'rose' : order.status === 'completed' ? 'emerald' : 'blue'"
                                />
                            </td>
                            <td class="py-3">
                                <p class="text-slate-600 dark:text-slate-300">{{ order.line }}</p>
                                <p class="text-[10px] text-slate-400">{{ order.supervisor }}</p>
                            </td>
                            <td class="py-3 text-slate-500 dark:text-slate-300">{{ order.due_date }}</td>
                            <td class="py-3 text-right"><StatusBadge :value="order.status" /></td>
                            <td class="py-3 text-right">
                                <button
                                    v-if="order.status !== 'completed'"
                                    type="button"
                                    class="inline-flex items-center gap-1 rounded-lg border border-slate-200 px-2.5 py-1.5 text-[11px] font-semibold text-slate-600 transition-colors hover:border-emerald-300 hover:text-emerald-600 dark:border-slate-700 dark:text-slate-300"
                                    @click="advance(order)"
                                >
                                    <Zap class="size-3" />
                                    Advance
                                </button>
                                <span v-else class="text-[11px] text-emerald-600 dark:text-emerald-400">Done</span>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <Modal
            :open="showSchedule"
            title="Schedule work order"
            description="Create a production order and assign it to a line."
            @close="showSchedule = false"
        >
            <form class="space-y-4" @submit.prevent="schedule">
                <div>
                    <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Product</label>
                    <select
                        v-model="form.product_id"
                        class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        required
                    >
                        <option value="" disabled>Select a product</option>
                        <option v-for="product in products" :key="product.id" :value="product.id">
                            {{ product.name }} · {{ product.sku }}
                        </option>
                    </select>
                    <p v-if="form.errors.product_id" class="mt-1 text-[11px] text-rose-500">{{ form.errors.product_id }}</p>
                </div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Quantity</label>
                        <input
                            v-model.number="form.quantity"
                            type="number"
                            min="10"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            required
                        />
                        <p v-if="form.errors.quantity" class="mt-1 text-[11px] text-rose-500">{{ form.errors.quantity }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Due date</label>
                        <input
                            v-model="form.due_date"
                            type="date"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                            required
                        />
                        <p v-if="form.errors.due_date" class="mt-1 text-[11px] text-rose-500">{{ form.errors.due_date }}</p>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Production line</label>
                        <select
                            v-model="form.production_line"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option v-for="line in ['Line A-1', 'Line A-2', 'Line B-1', 'Line B-2', 'Line C-1']" :key="line" :value="line">
                                {{ line }}
                            </option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Priority</label>
                        <select
                            v-model="form.priority"
                            class="w-full rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs text-slate-700 outline-none focus:border-emerald-400 dark:border-slate-700 dark:bg-slate-800 dark:text-white"
                        >
                            <option value="normal">Normal</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button
                        type="button"
                        class="rounded-lg border border-slate-200 px-3.5 py-2 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:text-slate-300"
                        @click="showSchedule = false"
                    >
                        Cancel
                    </button>
                    <button
                        type="submit"
                        class="rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-700"
                        :disabled="form.processing"
                    >
                        {{ form.processing ? 'Scheduling…' : 'Schedule order' }}
                    </button>
                </div>
            </form>
        </Modal>
    </div>
</template>
