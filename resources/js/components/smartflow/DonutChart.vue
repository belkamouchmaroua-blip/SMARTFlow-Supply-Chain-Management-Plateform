<script setup lang="ts">
import { computed } from 'vue';

type Segment = { label: string; value: number; color: string };

const props = withDefaults(
    defineProps<{
        segments: Segment[];
        centerLabel?: string;
        centerValue?: string;
        size?: number;
    }>(),
    { centerLabel: '', centerValue: '', size: 180 },
);

const radius = 54;
const circumference = 2 * Math.PI * radius;
const total = computed(() => props.segments.reduce((sum, segment) => sum + segment.value, 0));

const arcs = computed(() => {
    let offset = 0;
    return props.segments.map((segment) => {
        const length = total.value > 0 ? (segment.value / total.value) * circumference : 0;
        const arc = {
            ...segment,
            dash: `${Math.max(0, length - 2)} ${circumference - Math.max(0, length - 2)}`,
            offset: -offset,
            share: total.value > 0 ? Math.round((segment.value / total.value) * 100) : 0,
        };
        offset += length;
        return arc;
    });
});
</script>

<template>
    <div class="flex flex-col items-center gap-5 sm:flex-row">
        <div class="relative shrink-0" :style="{ width: `${size}px`, height: `${size}px` }">
            <svg :viewBox="`0 0 140 140`" class="size-full -rotate-90">
                <circle
                    cx="70"
                    cy="70"
                    :r="radius"
                    fill="none"
                    stroke="currentColor"
                    class="text-slate-100 dark:text-slate-800"
                    stroke-width="16"
                />
                <circle
                    v-for="(arc, index) in arcs"
                    :key="`${arc.label}-${index}`"
                    cx="70"
                    cy="70"
                    :r="radius"
                    fill="none"
                    :stroke="arc.color"
                    stroke-width="16"
                    stroke-linecap="butt"
                    :stroke-dasharray="arc.dash"
                    :stroke-dashoffset="arc.offset"
                >
                    <title>{{ arc.label }}: {{ arc.share }}%</title>
                </circle>
            </svg>
            <div class="absolute inset-0 flex flex-col items-center justify-center">
                <span class="text-xl font-semibold text-slate-900 tabular-nums dark:text-white">
                    {{ centerValue }}
                </span>
                <span class="mt-0.5 text-[11px] text-slate-400 dark:text-slate-500">
                    {{ centerLabel }}
                </span>
            </div>
        </div>
        <div class="grid w-full gap-2.5">
            <div
                v-for="(arc, index) in arcs"
                :key="`legend-${arc.label}-${index}`"
                class="flex items-center justify-between gap-4 text-xs"
            >
                <span class="flex min-w-0 items-center gap-2 text-slate-600 dark:text-slate-300">
                    <span class="size-2.5 shrink-0 rounded-sm" :style="{ backgroundColor: arc.color }" />
                    <span class="truncate">{{ arc.label }}</span>
                </span>
                <span class="font-semibold tabular-nums text-slate-900 dark:text-white">
                    {{ arc.share }}%
                </span>
            </div>
        </div>
    </div>
</template>
