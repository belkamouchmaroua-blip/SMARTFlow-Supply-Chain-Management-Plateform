<script setup lang="ts">
import type { Component } from 'vue';
import { computed } from 'vue';
import { ArrowDownRight, ArrowUpRight, Minus } from '@lucide/vue';

type Tone = 'emerald' | 'blue' | 'violet' | 'amber' | 'rose' | 'slate';

const props = withDefaults(
    defineProps<{
        label: string;
        value: string;
        change?: number;
        hint?: string;
        icon?: Component;
        tone?: Tone;
        spark?: number[];
    }>(),
    { tone: 'emerald', change: 0, hint: '', spark: () => [] },
);

const tones: Record<Tone, { icon: string; chip: string }> = {
    emerald: {
        icon: 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-400',
        chip: 'text-emerald-600 dark:text-emerald-400',
    },
    blue: {
        icon: 'bg-blue-50 text-blue-600 dark:bg-blue-500/10 dark:text-blue-400',
        chip: 'text-blue-600 dark:text-blue-400',
    },
    violet: {
        icon: 'bg-violet-50 text-violet-600 dark:bg-violet-500/10 dark:text-violet-400',
        chip: 'text-violet-600 dark:text-violet-400',
    },
    amber: {
        icon: 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-400',
        chip: 'text-amber-600 dark:text-amber-400',
    },
    rose: {
        icon: 'bg-rose-50 text-rose-600 dark:bg-rose-500/10 dark:text-rose-400',
        chip: 'text-rose-600 dark:text-rose-400',
    },
    slate: {
        icon: 'bg-slate-100 text-slate-600 dark:bg-slate-500/10 dark:text-slate-300',
        chip: 'text-slate-600 dark:text-slate-300',
    },
};

const positive = computed(() => props.change > 0);
const negative = computed(() => props.change < 0);
const changeIcon = computed(() =>
    positive.value ? ArrowUpRight : negative.value ? ArrowDownRight : Minus,
);

const sparkPath = computed(() => {
    if (props.spark.length < 2) return '';
    const max = Math.max(...props.spark);
    const min = Math.min(...props.spark);
    const range = max - min || 1;
    return props.spark
        .map((value, index) => {
            const x = (index / (props.spark.length - 1)) * 100;
            const y = 30 - ((value - min) / range) * 24;
            return `${index === 0 ? 'M' : 'L'}${x.toFixed(1)},${y.toFixed(1)}`;
        })
        .join(' ');
});
</script>

<template>
    <div
        class="group relative overflow-hidden rounded-xl border border-slate-200/80 bg-white p-5 shadow-sm transition-shadow hover:shadow-md dark:border-slate-800 dark:bg-slate-900"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="min-w-0">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">
                    {{ label }}
                </p>
                <p
                    class="mt-2 truncate text-2xl font-semibold tracking-tight text-slate-900 tabular-nums dark:text-white"
                >
                    {{ value }}
                </p>
            </div>
            <div
                v-if="icon"
                class="flex size-10 shrink-0 items-center justify-center rounded-xl"
                :class="tones[tone].icon"
            >
                <component :is="icon" class="size-5" />
            </div>
        </div>

        <div class="mt-4 flex items-center gap-2">
            <span
                v-if="change !== 0"
                class="inline-flex items-center gap-0.5 text-xs font-semibold tabular-nums"
                :class="tones[tone].chip"
            >
                <component :is="changeIcon" class="size-3.5" />
                {{ Math.abs(change).toFixed(1) }}%
            </span>
            <span
                v-if="hint"
                class="truncate text-[11px] text-slate-400 dark:text-slate-500"
            >
                {{ hint }}
            </span>
        </div>

        <svg
            v-if="sparkPath"
            class="pointer-events-none absolute right-3 bottom-3 h-8 w-24 opacity-25"
            viewBox="0 0 100 32"
            preserveAspectRatio="none"
        >
            <path :d="sparkPath" fill="none" stroke="currentColor" stroke-width="2" />
        </svg>
    </div>
</template>
