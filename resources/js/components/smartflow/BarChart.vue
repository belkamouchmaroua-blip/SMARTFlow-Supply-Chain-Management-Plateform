<script setup lang="ts">
import { computed } from 'vue';
import { compact } from '@/lib/format';

const props = withDefaults(
    defineProps<{
        labels: string[];
        values: number[];
        color?: string;
        height?: number;
        suffix?: string;
    }>(),
    {
        color: '#6366f1',
        height: 190,
        suffix: '',
    },
);

const width = 620;
const pad = { left: 40, right: 10, top: 14, bottom: 28 };
const max = computed(() => Math.max(1, ...props.values) * 1.15);
const innerHeight = computed(() => props.height - pad.top - pad.bottom);
const innerWidth = width - pad.left - pad.right;
const slot = computed(() => innerWidth / Math.max(1, props.values.length));
const barWidth = computed(() => Math.max(10, Math.min(44, slot.value * 0.55)));

function barHeight(value: number): number {
    return Math.max(2, (value / max.value) * innerHeight.value);
}
</script>

<template>
    <svg
        :viewBox="`0 0 ${width} ${height}`"
        class="w-full"
        :style="{ height: `${height}px` }"
        role="img"
        aria-label="Bar chart"
    >
        <line
            v-for="i in 5"
            :key="i"
            :x1="pad.left"
            :x2="width - pad.right"
            :y1="pad.top + (innerHeight / 4) * (i - 1)"
            :y2="pad.top + (innerHeight / 4) * (i - 1)"
            stroke="currentColor"
            class="text-slate-200/70 dark:text-slate-700/60"
            stroke-dasharray="3 5"
        />
        <text
            v-for="i in 5"
            :key="`label-${i}`"
            :x="pad.left - 8"
            :y="pad.top + (innerHeight / 4) * (i - 1) + 4"
            text-anchor="end"
            class="fill-slate-400 text-[10px] dark:fill-slate-500"
        >
            {{ compact((max / 4) * (5 - i)) }}{{ suffix }}
        </text>

        <g v-for="(value, index) in values" :key="`${labels[index]}-${index}`">
            <rect
                :x="pad.left + slot * index + (slot - barWidth) / 2"
                :y="pad.top + innerHeight - barHeight(value)"
                :width="barWidth"
                :height="barHeight(value)"
                :fill="color"
                rx="5"
                opacity="0.9"
            >
                <title>{{ labels[index] }}: {{ value }}{{ suffix }}</title>
            </rect>
            <text
                :x="pad.left + slot * index + slot / 2"
                :y="height - 8"
                text-anchor="middle"
                class="fill-slate-400 text-[10px] dark:fill-slate-500"
            >
                {{ labels[index] }}
            </text>
        </g>
    </svg>
</template>
