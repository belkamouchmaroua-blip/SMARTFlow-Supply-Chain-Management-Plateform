<script setup lang="ts">
defineProps<{
    tabs: { value: string; label: string; count?: number }[];
    modelValue: string;
}>();

const emit = defineEmits<{
    'update:modelValue': [value: string];
}>();
</script>

<template>
    <div class="flex flex-wrap gap-1.5">
        <button
            v-for="tab in tabs"
            :key="tab.value"
            type="button"
            class="rounded-lg px-3 py-1.5 text-xs font-semibold transition-colors"
            :class="
                modelValue === tab.value
                    ? 'bg-slate-900 text-white shadow-sm dark:bg-white dark:text-slate-900'
                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700'
            "
            @click="emit('update:modelValue', tab.value)"
        >
            {{ tab.label }}
            <span
                v-if="tab.count !== undefined"
                class="ml-1.5 opacity-60 tabular-nums"
            >
                {{ tab.count }}
            </span>
        </button>
    </div>
</template>
