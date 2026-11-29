<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import SupplyChainScene from '@/components/smartflow/SupplyChainScene.vue';
import { dashboard } from '@/routes';

defineOptions({
    layout: {
        breadcrumbs: [{ title: 'Dashboard', href: dashboard() }],
    },
});
</script>

<template>
    <Head title="Dashboard" />

    <!-- `dark` wrapper forces the holographic dark styling regardless of app theme -->
    <div class="dark">
        <div class="relative min-h-full overflow-hidden bg-[#05070f] p-4 sm:p-6">
            <!-- ambient glow field -->
            <div class="pointer-events-none absolute -top-48 -left-32 h-96 w-96 rounded-full bg-cyan-500/20 blur-[130px]" />
            <div class="pointer-events-none absolute top-1/3 -right-44 h-96 w-96 rounded-full bg-indigo-500/20 blur-[140px]" />
            <div class="pointer-events-none absolute bottom-0 left-1/3 h-80 w-80 rounded-full bg-blue-500/10 blur-[120px]" />
            <!-- tech grid texture -->
            <div
                class="pointer-events-none absolute inset-0 opacity-[0.05]"
                style="background-image: linear-gradient(to right, #9ca3af 1px, transparent 1px), linear-gradient(to bottom, #9ca3af 1px, transparent 1px); background-size: 44px 44px;"
            />

            <div class="relative z-10 mx-auto max-w-[1280px]">
                <div class="overflow-x-auto">
                    <SupplyChainScene />
                </div>
            </div>
        </div>
    </div>
</template>
