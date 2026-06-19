<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import { PlusCircle, Search, Eye, Filter } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { index as shipmentsIndex, show as showShipment, create as createShipment } from '@/routes/shipments';

interface PaginatedData<T> {
    data: T[];
    current_page: number;
    last_page: number;
    prev_page_url: string | null;
    next_page_url: string | null;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

interface Shipment {
    id: number;
    tracking_number: string;
    sender_name: string;
    sender_phone: string;
    recipient_name: string;
    recipient_phone: string;
    recipient_city: string;
    weight: string;
    type: string;
    delivery_mode: string;
    payment_method: string;
    cod_amount: string;
    shipping_charge: string;
    status: string;
    created_at: string;
}

const props = defineProps<{
    shipments: PaginatedData<Shipment>;
    filters: {
        search?: string;
        status?: string;
        role_type?: string;
    };
}>();

defineOptions({
    layout: AppLayout,
});

const page = usePage();
const authUser = computed(() => page.props.auth.user as any);
const isCustomer = computed(() => authUser.value?.role === 'customer');
const isRider = computed(() => authUser.value?.role === 'rider');

const search = ref(props.filters.search || '');
const activeStatus = ref(props.filters.status || 'all');
const roleType = ref(props.filters.role_type || 'receiver');

const statuses = [
    { value: 'all', label: 'All Shipments' },
    { value: 'pending', label: 'Pending' },
    { value: 'picked_up', label: 'Picked Up' },
    { value: 'in_transit', label: 'In Transit' },
    { value: 'out_for_delivery', label: 'Out for Delivery' },
    { value: 'delivered', label: 'Delivered' },
    { value: 'cancelled', label: 'Cancelled' },
];

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'pending':
            return { label: 'Pending Pickup', variant: 'outline' as const, class: 'bg-yellow-50 text-yellow-700 border-yellow-200/60 dark:bg-yellow-950/20 dark:text-yellow-400 dark:border-yellow-900/50' };
        case 'picked_up':
            return { label: 'Picked Up', variant: 'secondary' as const, class: 'bg-blue-50 text-blue-700 border-blue-200/60 dark:bg-blue-950/20 dark:text-blue-400 dark:border-blue-900/50' };
        case 'in_transit':
            return { label: 'In Transit', variant: 'secondary' as const, class: 'bg-indigo-50 text-indigo-700 border-indigo-200/60 dark:bg-indigo-950/20 dark:text-indigo-400 dark:border-indigo-900/50' };
        case 'out_for_delivery':
            return { label: 'Out for Delivery', variant: 'default' as const, class: 'bg-orange-50 text-orange-700 border-orange-200/60 dark:bg-orange-950/20 dark:text-orange-400 dark:border-orange-900/50' };
        case 'delivered':
            return { label: 'Delivered', variant: 'default' as const, class: 'bg-green-50 text-green-700 border-green-200/60 dark:bg-green-950/20 dark:text-green-400 dark:border-green-900/50' };
        case 'cancelled':
            return { label: 'Cancelled', variant: 'destructive' as const, class: '' };
        default:
            return { label: status, variant: 'outline' as const, class: '' };
    }
};

const handleSearch = () => {
    router.get(
        shipmentsIndex.url(),
        {
            search: search.value,
            status: activeStatus.value,
            role_type: roleType.value,
        },
        {
            preserveState: true,
            replace: true,
        }
    );
};

const filterByStatus = (status: string) => {
    activeStatus.value = status;
    router.get(
        shipmentsIndex.url(),
        {
            search: search.value,
            status: status,
            role_type: roleType.value,
        },
        {
            preserveState: true,
        }
    );
};

const filterByRoleType = (type: string) => {
    roleType.value = type;
    router.get(
        shipmentsIndex.url(),
        {
            search: search.value,
            status: activeStatus.value,
            role_type: type,
        },
        {
            preserveState: true,
        }
    );
};

const formatCurrency = (val: string) => {
    return parseFloat(val).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' BDT';
};

const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head title="Shipments" />

    <div class="flex flex-1 flex-col gap-6 p-6">
        <!-- Title and actions header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-border pb-5">
            <div>
                <h1 class="text-3xl font-black tracking-tight bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent dark:from-indigo-400 dark:to-purple-400">Shipments</h1>
                <p class="text-muted-foreground mt-1">Manage and track your delivery bookings.</p>
            </div>
            <Link :href="createShipment()" v-if="!isRider">
                <Button class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white flex items-center gap-2 shadow-sm transition-all hover:scale-[1.01] cursor-pointer">
                    <PlusCircle class="h-4 w-4" />
                    Book New Shipment
                </Button>
            </Link>
        </div>

        <!-- Customer Role Switcher (Sent vs Received) -->
        <div v-if="isCustomer" class="flex border-b border-border">
            <button 
                @click="filterByRoleType('receiver')"
                class="px-5 py-2.5 text-xs font-bold border-b-2 transition-all cursor-pointer"
                :class="[roleType === 'receiver' ? 'border-indigo-650 text-indigo-650 dark:border-indigo-500 dark:text-indigo-400 font-extrabold' : 'border-transparent text-muted-foreground hover:text-foreground']"
            >
                Received Shipments (As Recipient)
            </button>
            <button 
                @click="filterByRoleType('sender')"
                class="px-5 py-2.5 text-xs font-bold border-b-2 transition-all cursor-pointer"
                :class="[roleType === 'sender' ? 'border-indigo-650 text-indigo-650 dark:border-indigo-500 dark:text-indigo-400 font-extrabold' : 'border-transparent text-muted-foreground hover:text-foreground']"
            >
                Sent Shipments (As Shipper)
            </button>
        </div>

        <!-- Filter tabs & Search -->
        <div class="flex flex-col gap-5 bg-card/35 p-4 rounded-xl border border-border/80 backdrop-blur-sm shadow-2xs">
            <div class="flex flex-wrap gap-1 pb-1 overflow-x-auto">
                <button
                    v-for="status in statuses"
                    :key="status.value"
                    @click="filterByStatus(status.value)"
                    class="px-4 py-2 text-xs font-semibold rounded-lg transition-all cursor-pointer"
                    :class="[
                        activeStatus === status.value
                            ? 'bg-indigo-600 text-white dark:bg-indigo-500 shadow-sm'
                            : 'text-muted-foreground hover:bg-muted/40 hover:text-foreground'
                    ]"
                >
                    {{ status.label }}
                </button>
            </div>

            <div class="flex flex-col sm:flex-row gap-2">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-2.5 h-4 w-4 text-muted-foreground" />
                    <Input
                        v-model="search"
                        placeholder="Search by Tracking Code, Sender/Recipient Name or Phone..."
                        class="pl-9 h-9.5 text-sm dark:bg-input/20 border-border"
                        @keyup.enter="handleSearch"
                    />
                </div>
                <Button @click="handleSearch" class="bg-secondary text-secondary-foreground hover:bg-secondary/80 h-9.5 px-5 font-bold shadow-2xs cursor-pointer">
                    Search
                </Button>
            </div>
        </div>

        <!-- Shipments Table -->
        <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
            <CardHeader class="pb-2 flex flex-row items-center justify-between">
                <div>
                    <CardTitle class="text-lg">Shipment Bookings</CardTitle>
                    <CardDescription class="text-xs">
                        Showing {{ shipments.total }} bookings in total.
                    </CardDescription>
                </div>
                <Badge variant="outline" class="flex items-center gap-1 border-border/60">
                    <Filter class="h-3 w-3" /> Filters active
                </Badge>
            </CardHeader>
            <CardContent class="pt-2">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead>
                            <tr class="border-b border-border text-muted-foreground/80">
                                <th class="py-3 px-4 font-semibold text-xs uppercase tracking-wider">Tracking No.</th>
                                <th class="py-3 px-4 font-semibold text-xs uppercase tracking-wider">Recipient</th>
                                <th class="py-3 px-4 font-semibold text-xs uppercase tracking-wider">Origin/Destination</th>
                                <th class="py-3 px-4 font-semibold text-xs uppercase tracking-wider">Weight</th>
                                <th class="py-3 px-4 font-semibold text-xs uppercase tracking-wider">Status</th>
                                <th class="py-3 px-4 font-semibold text-xs uppercase tracking-wider text-right">Charge</th>
                                <th class="py-3 px-4 font-semibold text-xs uppercase tracking-wider">Booked Date</th>
                                <th class="py-3.5 px-4 text-center font-semibold text-xs uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="shipment in shipments.data"
                                :key="shipment.id"
                                class="border-b border-border/60 hover:bg-muted/15 transition-colors"
                            >
                                <td class="py-4 px-4 font-mono font-bold text-indigo-600 dark:text-indigo-400">
                                    {{ shipment.tracking_number }}
                                </td>
                                <td class="py-4 px-4">
                                    <div class="font-bold text-foreground">{{ shipment.recipient_name }}</div>
                                    <div class="text-[11px] text-muted-foreground/90 font-mono mt-0.5">{{ shipment.recipient_phone }}</div>
                                </td>
                                <td class="py-4 px-4">
                                    <div class="text-xs text-muted-foreground">From: {{ shipment.sender_name }}</div>
                                    <div class="text-xs text-foreground font-bold mt-0.5">To: {{ shipment.recipient_city }}</div>
                                </td>
                                <td class="py-4 px-4 font-medium text-foreground">
                                    {{ shipment.weight }} kg
                                    <span class="text-[10px] text-muted-foreground block capitalize mt-0.5 font-semibold">{{ shipment.type }}</span>
                                </td>
                                <td class="py-4 px-4">
                                    <Badge :variant="getStatusBadge(shipment.status).variant" :class="getStatusBadge(shipment.status).class" class="text-[10px] font-bold px-2 py-0.5 border">
                                        {{ getStatusBadge(shipment.status).label }}
                                    </Badge>
                                </td>
                                <td class="py-4 px-4 text-right font-medium text-foreground">
                                    <div class="font-bold font-mono text-xs">{{ formatCurrency(shipment.shipping_charge) }}</div>
                                    <span class="text-[10px] text-muted-foreground block uppercase font-mono mt-0.5 font-bold">{{ shipment.payment_method }}</span>
                                </td>
                                <td class="py-4 px-4 text-muted-foreground text-xs font-medium">
                                    {{ formatDate(shipment.created_at) }}
                                </td>
                                <td class="py-4 px-4 text-center">
                                    <Link :href="showShipment(shipment.id)">
                                        <Button variant="outline" size="sm" class="flex items-center gap-1.5 border-border/70 hover:bg-muted/50 transition-colors h-8 text-xs cursor-pointer">
                                            <Eye class="h-3.5 w-3.5 text-muted-foreground" />
                                            Details
                                        </Button>
                                    </Link>
                                </td>
                            </tr>
                            <tr v-if="shipments.data.length === 0">
                                <td colspan="8" class="text-center py-12 text-muted-foreground font-medium italic">
                                    No shipments found matching the selected criteria.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Links -->
                <div v-if="shipments.last_page > 1" class="flex items-center justify-between border-t border-border/60 pt-5 mt-4">
                    <div class="text-xs text-muted-foreground font-medium">
                        Page {{ shipments.current_page }} of {{ shipments.last_page }}
                    </div>
                    <div class="flex gap-1">
                        <Link
                            v-for="link in shipments.links"
                            :key="link.label"
                            :href="link.url || '#'"
                            :disabled="!link.url"
                            class="px-3 py-1.5 text-xs font-semibold rounded-lg border transition-colors cursor-pointer"
                            :class="[
                                link.active
                                    ? 'bg-indigo-600 text-white border-indigo-600 dark:bg-indigo-500 dark:border-indigo-500'
                                    : link.url
                                        ? 'bg-background text-foreground hover:bg-muted border-border/60'
                                        : 'bg-background text-muted-foreground cursor-not-allowed border-border/40 opacity-55'
                            ]"
                            v-html="link.label"
                        />
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
