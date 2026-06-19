<script setup lang="ts">
import { Link, usePage } from '@inertiajs/vue3';
import {
    LayoutGrid, Package, PlusCircle, Search,
    Users, GitBranch, Building2, MapPin, Truck, Settings,
} from '@lucide/vue';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar, SidebarContent, SidebarFooter,
    SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import { index as shipmentsIndex, create as shipmentsCreate } from '@/routes/shipments';
import { search as dashboardTrackSearch } from '@/routes/dashboard/track';
import {
    index as adminUsersIndex,
} from '@/routes/admin/users';
import {
    index as adminBranchesIndex,
} from '@/routes/admin/branches';
import {
    index as adminHubsIndex,
} from '@/routes/admin/hubs';
import {
    index as adminShippingZonesIndex,
} from '@/routes/admin/shipping-zones';
import { deliveries as riderDeliveriesIndex } from '@/routes/rider';
import type { NavItem } from '@/types';
import { computed } from 'vue';

const page = usePage<{ auth: { user: { role: string; name: string } } }>();
const role = computed(() => page.props.auth.user?.role ?? 'customer');

const isAdminRole = computed(() => ['super_admin', 'admin'].includes(role.value));
const isBranchOrAbove = computed(() => ['super_admin', 'admin', 'branch_manager'].includes(role.value));
const isRider = computed(() => role.value === 'rider');

const mainNavItems = computed((): NavItem[] => {
    const items: NavItem[] = [
        { title: 'Dashboard', href: dashboard(), icon: LayoutGrid },
    ];

    if (!isRider.value) {
        items.push(
            { title: 'Shipments', href: shipmentsIndex(), icon: Package },
            { title: 'Book Shipment', href: shipmentsCreate(), icon: PlusCircle },
            { title: 'Track Parcel', href: dashboardTrackSearch(), icon: Search },
        );
    }

    if (isRider.value) {
        items.push({ title: 'My Deliveries', href: riderDeliveriesIndex(), icon: Truck });
    }

    if (isAdminRole.value) {
        items.push(
            { title: 'Manage Users', href: adminUsersIndex(), icon: Users },
            { title: 'Branches', href: adminBranchesIndex(), icon: GitBranch },
            { title: 'Hubs', href: adminHubsIndex(), icon: Building2 },
            { title: 'Shipping Zones', href: adminShippingZonesIndex(), icon: MapPin },
        );
    }

    return items;
});
</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="dashboard()">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
