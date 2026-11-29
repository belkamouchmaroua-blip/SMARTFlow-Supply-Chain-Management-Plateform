<script setup lang="ts">
defineProps<{
    title: string;
    description?: string;
    eyebrow?: string;
}>();
</script>

<template>
    <div
        class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"
    >
        <div class="min-w-0">
            <div
                v-if="eyebrow"
                class="mb-2 text-[11px] font-bold tracking-[0.18em] text-emerald-600 uppercase dark:text-emerald-400"
            >
                {{ eyebrow }}
            </div>
            <h1
                class="text-2xl font-semibold tracking-tight text-slate-900 sm:text-3xl dark:text-white"
            >
                {{ title }}
            </h1>
            <p
                v-if="description"
                class="mt-1.5 max-w-3xl text-sm leading-relaxed text-slate-500 dark:text-slate-400"
            >
                {{ description }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <slot name="actions" />
            <slot />
        </div>
    </div>
</template>
