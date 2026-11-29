<script setup lang="ts">
import { X } from '@lucide/vue';

defineProps<{
    open: boolean;
    title: string;
    description?: string;
    wide?: boolean;
}>();

const emit = defineEmits<{ close: [] }>();
</script>

<template>
    <Teleport to="body">
        <div
            v-if="open"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm"
            @click.self="emit('close')"
        >
            <div
                class="max-h-[90vh] w-full overflow-y-auto rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
                :class="wide ? 'max-w-3xl' : 'max-w-lg'"
            >
                <div
                    class="flex items-start justify-between border-b border-slate-100 px-6 py-5 dark:border-slate-800"
                >
                    <div>
                        <h2 class="text-lg font-semibold text-slate-900 dark:text-white">
                            {{ title }}
                        </h2>
                        <p
                            v-if="description"
                            class="mt-1 text-sm text-slate-500 dark:text-slate-400"
                        >
                            {{ description }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-white"
                        @click="emit('close')"
                    >
                        <X class="size-4" />
                    </button>
                </div>
                <div class="px-6 py-5">
                    <slot />
                </div>
                <div
                    v-if="$slots.footer"
                    class="flex justify-end gap-2 border-t border-slate-100 px-6 py-4 dark:border-slate-800"
                >
                    <slot name="footer" />
                </div>
            </div>
        </div>
    </Teleport>
</template>
