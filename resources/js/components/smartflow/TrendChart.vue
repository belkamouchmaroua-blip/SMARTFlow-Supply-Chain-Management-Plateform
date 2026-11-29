<script setup lang="ts">
import { computed, ref } from 'vue';
import { compact } from '@/lib/format';

type Series = {
    name: string;
    values: (number | null)[];
    color: string;
    dashed?: boolean;
};

const props = withDefaults(
    defineProps<{
        labels: string[];
        series: Series[];
        height?: number;
        suffix?: string;
        area?: boolean;
    }>(),
    { height: 250, suffix: '', area: true },
);

const width = 820;
const pad = { left: 46, right: 16, top: 16, bottom: 30 };
const hoverIndex = ref<number | null>(null);

const values = computed(() => props.series.flatMap((line) => line.values.filter((v): v is number => v !== null)));
const maxValue = computed(() => Math.max(1, ...values.value) * 1.12);
const innerWidth = width - pad.left - pad.right;
const innerHeight = computed(() => props.height - pad.top - pad.bottom);

function x(index: number): number {
    const count = Math.max(1, props.labels.length - 1);
    return pad.left + (index / count) * innerWidth;
}

function y(value: number): number {
    return pad.top + (1 - value / maxValue.value) * innerHeight.value;
}

function linePath(line: Series): string {
    let path = '';
    let started = false;

    line.values.forEach((value, index) => {
        if (value === null) {
            started = false;
            return;
        }
        path += `${started ? ' L' : ' M'}${x(index).toFixed(1)},${y(value).toFixed(1)}`;
        started = true;
    });

    return path;
}

const areaPath = computed(() => {
    const line = props.series[0];
    if (!line) return '';
    const path = linePath(line);
    if (!path) return '';
    const first = line.values.findIndex((value) => value !== null);
    let last = -1;
    line.values.forEach((value, index) => {
        if (value !== null) last = index;
    });
    if (first < 0 || last < 0) return '';
    const bottom = pad.top + innerHeight.value;
    return `${path} L${x(last).toFixed(1)},${bottom} L${x(first).toFixed(1)},${bottom} Z`;
});

const ticks = computed(() => {
    const result: { value: number; y: number }[] = [];
    for (let i = 0; i <= 4; i++) {
        const value = (maxValue.value / 4) * i;
        result.push({ value, y: y(value) });
    }
    return result;
});

const tooltipX = computed(() => {
    if (hoverIndex.value === null) return 0;
    return Math.min(width - 158, Math.max(8, x(hoverIndex.value) - 70));
});

function onMove(event: MouseEvent): void {
    const rect = (event.currentTarget as SVGRectElement).getBoundingClientRect();
    const ratio = (event.clientX - rect.left) / rect.width;
    hoverIndex.value = Math.max(0, Math.min(props.labels.length - 1, Math.round(ratio * (props.labels.length - 1))));
}
</script>

<template>
    <div>
        <svg
            :viewBox="`0 0 ${width} ${height}`"
            class="w-full"
            :style="{ height: `${height}px` }"
            role="img"
            aria-label="Trend chart"
        >
            <defs>
                <linearGradient id="smartflow-area" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" :stop-color="series[0]?.color ?? '#10b981'" stop-opacity="0.28" />
                    <stop offset="100%" :stop-color="series[0]?.color ?? '#10b981'" stop-opacity="0" />
                </linearGradient>
            </defs>

            <g>
                <template v-for="tick in ticks" :key="tick.value">
                    <line
                        :x1="pad.left"
                        :x2="width - pad.right"
                        :y1="tick.y"
                        :y2="tick.y"
                        stroke="currentColor"
                        class="text-slate-200/80 dark:text-slate-700/70"
                        stroke-dasharray="3 5"
                    />
                    <text
                        :x="pad.left - 10"
                        :y="tick.y + 4"
                        text-anchor="end"
                        class="fill-slate-400 text-[11px] dark:fill-slate-500"
                    >
                        {{ compact(tick.value) }}{{ suffix }}
                    </text>
                </template>
            </g>

            <path
                v-if="area && areaPath"
                :d="areaPath"
                fill="url(#smartflow-area)"
            />

            <g v-for="(line, index) in series" :key="`${line.name}-${index}`">
                <path
                    :d="linePath(line)"
                    fill="none"
                    :stroke="line.color"
                    stroke-width="2.5"
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    :stroke-dasharray="line.dashed ? '6 5' : undefined"
                />
                <template v-if="hoverIndex !== null && line.values[hoverIndex] !== null">
                    <circle
                        :cx="x(hoverIndex)"
                        :cy="y(Number(line.values[hoverIndex]))"
                        r="4.5"
                        :fill="line.color"
                        stroke="white"
                        stroke-width="2"
                    />
                </template>
            </g>

            <g v-if="hoverIndex !== null">
                <line
                    :x1="x(hoverIndex)"
                    :x2="x(hoverIndex)"
                    :y1="pad.top"
                    :y2="pad.top + innerHeight"
                    stroke="currentColor"
                    class="text-slate-300 dark:text-slate-600"
                    stroke-dasharray="3 3"
                />
                <g :transform="`translate(${tooltipX}, ${pad.top + 4})`">
                    <rect
                        width="150"
                        :height="26 + series.length * 18"
                        rx="8"
                        fill="white"
                        class="fill-white dark:fill-slate-800"
                        stroke="currentColor"
                        stroke-opacity="0.12"
                    />
                    <text x="12" y="18" class="fill-slate-900 text-[11px] font-semibold dark:fill-white">
                        {{ labels[hoverIndex] }}
                    </text>
                    <g v-for="(line, index) in series" :key="line.name">
                        <circle :cx="16" :cy="32 + index * 18" r="3" :fill="line.color" />
                        <text
                            x="26"
                            :y="35 + index * 18"
                            class="fill-slate-500 text-[11px] dark:fill-slate-300"
                        >
                            {{ line.name }}
                        </text>
                        <text
                            x="138"
                            :y="35 + index * 18"
                            text-anchor="end"
                            class="fill-slate-900 text-[11px] font-semibold dark:fill-white"
                        >
                            {{ line.values[hoverIndex] === null ? '—' : `${line.values[hoverIndex]}${suffix}` }}
                        </text>
                    </g>
                </g>
            </g>

            <text
                v-for="(label, index) in labels"
                :key="`${label}-${index}`"
                :x="x(index)"
                :y="height - 8"
                text-anchor="middle"
                class="fill-slate-400 text-[11px] dark:fill-slate-500"
            >
                {{ label }}
            </text>

            <rect
                :x="pad.left"
                :y="pad.top"
                :width="innerWidth"
                :height="innerHeight"
                fill="transparent"
                @mousemove="onMove"
                @mouseleave="hoverIndex = null"
            />
        </svg>

        <div class="mt-3 flex flex-wrap items-center gap-x-5 gap-y-2">
            <div
                v-for="(line, index) in series"
                :key="`legend-${line.name}-${index}`"
                class="flex items-center gap-2 text-xs text-slate-500 dark:text-slate-400"
            >
                <span
                    class="h-0.5 w-5 rounded-full"
                    :style="{ backgroundColor: line.color }"
                />
                {{ line.name }}
            </div>
        </div>
    </div>
</template>
