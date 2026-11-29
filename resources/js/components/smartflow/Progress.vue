<script setup lang="ts">
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        value: number;
        tone?: 'emerald' | 'blue' | 'amber' | 'rose';
        showLabel?: boolean;
    }>(),
    { tone: 'emerald', showLabel: false },
);

const tones: Record<string, string> = {
    emerald: 'bg-emerald-500',
    blue: 'bg-blue-500',
    amber: 'bg-amber-500',
    rose: 'bg-rose-500',
};

const clamped = computed(() => Math.max(0, Math.min(100, props.value)));
</script>

<template>
    <div class="flex items-center gap-2">
        <div class="h-1.5 flex-1 overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
            <div
                class="h-full rounded-full transition-all duration-500"
                :class="tones[tone]"
                :style="{ width: `${clamped}%` }"
            />
        </div>
        <span
            v-if="showLabel"
            class="w-9 shrink-0 text-right text-xs font-semibold tabular-nums text-slate-600 dark:text-slate-300"
        >
            {{ Math.round(clamped) }}%
        </span>
    </div>
</template>
