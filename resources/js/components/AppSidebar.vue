<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    BarChart3,
    BookOpen,
    Boxes,
    BrainCircuit,
    ClipboardList,
    Factory,
    LayoutGrid,
    LogIn,
    Settings2,
    ShoppingCart,
    Sparkles,
    Truck,
    Warehouse,
} from '@lucide/vue';
import { computed } from 'vue';
import NavFooter from '@/components/NavFooter.vue';
import NavMain from '@/components/NavMain.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import type { NavItem } from '@/types';
import type { User } from '@/types';

const page = usePage();
const user = computed(() => (page.props.auth as { user: User | null }).user);

const navigationGroups: { label: string; items: NavItem[] }[] = [
    {
        label: 'Overview',
        items: [
            { title: 'Dashboard', href: '/dashboard', icon: LayoutGrid },
            { title: 'Analytics & AI', href: '/analytics', icon: BarChart3 },
        ],
    },
    {
        label: 'Planning',
        items: [
            { title: 'Demand Forecasting', href: '/forecasts', icon: BrainCircuit },
            { title: 'Material Requirements', href: '/mrp', icon: ClipboardList },
            { title: 'Production Planning', href: '/production', icon: Factory },
        ],
    },
    {
        label: 'Operations',
        items: [
            { title: 'Customer Orders', href: '/orders', icon: ShoppingCart },
            { title: 'Inventory', href: '/inventory', icon: Boxes },
            { title: 'Procurement', href: '/procurement', icon: Warehouse },
            { title: 'Distribution', href: '/distribution', icon: Truck },
        ],
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#vue',
        icon: BookOpen,
    },
];
</script>

<template>
    <Sidebar collapsible="icon" variant="inset" class="sidebar-smartflow">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link href="/dashboard">
                            <span
                                class="flex size-8 shrink-0 items-center justify-center rounded-lg bg-gradient-to-br from-emerald-400 via-teal-500 to-cyan-600 text-white shadow-sm shadow-emerald-500/30"
                            >
                                <Sparkles class="size-4" />
                            </span>
                            <span class="ml-1 grid flex-1 text-left text-sm">
                                <span
                                    class="mb-0.5 truncate leading-tight font-semibold"
                                >
                                    {{ page.props.name }}
                                </span>
                                <span class="truncate text-[10px] text-muted-foreground">
                                    Supply chain intelligence
                                </span>
                            </span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain
                v-for="group in navigationGroups"
                :key="group.label"
                :label="group.label"
                :items="group.items"
            />
        </SidebarContent>

        <SidebarFooter>
            <NavFooter :items="footerNavItems" />
            <SidebarMenu v-if="!user">
                <SidebarMenuItem>
                    <SidebarMenuButton as-child>
                        <Link href="/login">
                            <LogIn />
                            <span>Sign in</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
            <SidebarMenu v-else>
                <SidebarMenuItem>
                    <SidebarMenuButton as-child>
                        <Link href="/settings/profile">
                            <Settings2 />
                            <span class="truncate">{{ user.name }}</span>
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
