<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { 
    LayoutGrid, 
    Package, 
    PlusCircle, 
    Search, 
    Truck, 
    Wallet, 
    PackageCheck, 
    TrendingUp, 
    ChevronRight,
    MapPin,
    ArrowUpRight
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import { index as shipmentsIndex, create as shipmentsCreate } from '@/routes/shipments';
import { search as trackSearch } from '@/routes/track';
import { show as dashboardTrackShow } from '@/routes/dashboard/track';

interface UserInfo {
    id: number;
    name: string;
    email: string;
    role: string;
}

interface Shipment {
    id: number;
    tracking_number: string;
    recipient_name: string;
    recipient_city: string;
    weight: string;
    payment_method: string;
    cod_amount: string;
    shipping_charge: string;
    status: string;
    created_at: string;
}

const props = defineProps<{
    stats?: Record<string, number>;
    recentShipments?: Shipment[];
    riders?: UserInfo[];
    activeShipments?: Shipment[];
    
    // Customer specific props:
    incomingStats?: Record<string, number>;
    incomingActive?: Shipment[];
    incomingRecent?: Shipment[];
    outgoingStats?: Record<string, number>;
    outgoingActive?: Shipment[];
    outgoingRecent?: Shipment[];
}>();

defineOptions({
    layout: AppLayout,
});

const page = usePage();
const authUser = computed(() => page.props.auth.user as UserInfo | null);
const userRole = computed(() => authUser.value?.role || 'customer');

const activeTab = ref<'incoming' | 'outgoing'>('incoming');

const customerStats = computed(() => {
    return activeTab.value === 'incoming' 
        ? (props.incomingStats || {}) 
        : (props.outgoingStats || {});
});

const customerActiveShipments = computed(() => {
    return activeTab.value === 'incoming' 
        ? (props.incomingActive || []) 
        : (props.outgoingActive || []);
});

const customerRecentShipments = computed(() => {
    return activeTab.value === 'incoming' 
        ? (props.incomingRecent || []) 
        : (props.outgoingRecent || []);
});

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'pending':
            return 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-400 dark:border-yellow-900/50';
        case 'picked_up':
            return 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900/50';
        case 'in_transit':
            return 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-400 dark:border-indigo-900/50';
        case 'out_for_delivery':
            return 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-400 dark:border-orange-900/50';
        case 'delivered':
            return 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/40 dark:text-green-400 dark:border-green-900/50';
        case 'cancelled':
            return 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-400 dark:border-red-900/50';
        default:
            return 'bg-gray-50 text-gray-700 border-gray-200 dark:bg-gray-850 dark:text-gray-400 dark:border-gray-800';
    }
};

const formatCurrency = (val: number | string) => {
    const num = typeof val === 'string' ? parseFloat(val) : val;
    return num.toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' BDT';
};

const formatDate = (dateStr: string) => {
    return new Date(dateStr).toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
    });
};
</script>

<template>
    <Head title="Dashboard" />

    <div class="flex flex-1 flex-col gap-6 p-6">
        <!-- Banner Greeting -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-border pb-5">
            <div>
                <h1 class="text-3xl font-black tracking-tight bg-gradient-to-r from-indigo-600 via-purple-600 to-pink-600 bg-clip-text text-transparent dark:from-indigo-400 dark:to-pink-400">Logistics Dashboard</h1>
                <p class="text-muted-foreground mt-1">
                    Welcome back, <span class="font-bold text-foreground capitalize">{{ authUser?.name }}</span> 
                    ({{ 
                        ['super_admin', 'admin'].includes(userRole) ? 'System Administrator' : 
                        userRole === 'rider' ? 'Delivery Rider' : 
                        'Customer' 
                    }}).
                </p>
            </div>
            
            <div class="flex flex-wrap gap-2" v-if="userRole !== 'customer'">
                <Link :href="trackSearch()">
                    <Button variant="outline" class="flex items-center gap-2 border-border shadow-xs hover:bg-muted/50 cursor-pointer">
                        <Search class="h-4 w-4 text-muted-foreground" />
                        Track Package
                    </Button>
                </Link>
                <Link :href="shipmentsCreate()" v-if="userRole !== 'rider'">
                    <Button class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white flex items-center gap-2 shadow-sm transition-all hover:shadow-indigo-500/20 hover:scale-[1.01] cursor-pointer">
                        <PlusCircle class="h-4 w-4" />
                        Book Shipment
                    </Button>
                </Link>
            </div>
        </div>

        <!-- Dashboard KPI Cards (Admin) -->
        <div v-if="userRole === 'admin'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Total Shipments</CardTitle>
                    <div class="p-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 group-hover:scale-110 transition-transform">
                        <Package class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-foreground">{{ stats.total_shipments }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Booked in system</p>
                </CardContent>
            </Card>

            <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">In Transit</CardTitle>
                    <div class="p-1.5 rounded-lg bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-400 group-hover:scale-110 transition-transform">
                        <Truck class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-blue-600 dark:text-blue-400">{{ stats.in_transit }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Moving between hubs</p>
                </CardContent>
            </Card>

            <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Out for Delivery</CardTitle>
                    <div class="p-1.5 rounded-lg bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 group-hover:scale-110 transition-transform">
                        <MapPin class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-orange-600 dark:text-orange-400">{{ stats.out_for_delivery }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Assigned & on street</p>
                </CardContent>
            </Card>

            <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Completed</CardTitle>
                    <div class="p-1.5 rounded-lg bg-green-50 dark:bg-green-950/40 text-green-600 dark:text-green-400 group-hover:scale-110 transition-transform">
                        <PackageCheck class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-green-600 dark:text-green-400">{{ stats.delivered }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Successfully delivered</p>
                </CardContent>
            </Card>

            <Card class="border-indigo-100 dark:border-indigo-900/50 bg-gradient-to-br from-indigo-500/10 via-purple-500/5 to-transparent backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 sm:col-span-2 lg:col-span-1 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">COD Collected</CardTitle>
                    <div class="p-1.5 rounded-lg bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 group-hover:scale-110 transition-transform">
                        <Wallet class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-indigo-700 dark:text-indigo-400 font-mono">{{ formatCurrency(stats.cod_collected) }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Total cash reserves</p>
                </CardContent>
            </Card>
        </div>

        <!-- Dashboard KPI Cards (Rider) -->
        <div v-else-if="userRole === 'rider'" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">My Deliveries</CardTitle>
                    <div class="p-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 group-hover:scale-110 transition-transform">
                        <Package class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-foreground">{{ stats.total_assigned }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Total assigned parcels</p>
                </CardContent>
            </Card>

            <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Pending Action</CardTitle>
                    <div class="p-1.5 rounded-lg bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 group-hover:scale-110 transition-transform">
                        <Truck class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-orange-600 dark:text-orange-400">{{ stats.pending ?? stats.in_hub }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Awaiting pickup/delivery</p>
                </CardContent>
            </Card>

            <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-muted-foreground">Delivered</CardTitle>
                    <div class="p-1.5 rounded-lg bg-green-50 dark:bg-green-950/40 text-green-600 dark:text-green-400 group-hover:scale-110 transition-transform">
                        <PackageCheck class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-green-600 dark:text-green-400">{{ stats.completed ?? stats.delivered }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Successfully closed</p>
                </CardContent>
            </Card>

            <Card class="border-indigo-100 dark:border-indigo-900/50 bg-gradient-to-br from-indigo-500/10 via-purple-500/5 to-transparent backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                <CardHeader class="flex flex-row items-center justify-between pb-2">
                    <CardTitle class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">Cash COD to Hand</CardTitle>
                    <div class="p-1.5 rounded-lg bg-indigo-100 dark:bg-indigo-900/50 text-indigo-600 dark:text-indigo-400 group-hover:scale-110 transition-transform">
                        <Wallet class="h-4 w-4" />
                    </div>
                </CardHeader>
                <CardContent>
                    <div class="text-2xl font-black text-indigo-700 dark:text-indigo-400 font-mono">{{ formatCurrency(stats.cod_collected ?? 0) }}</div>
                    <p class="text-[10px] text-muted-foreground mt-1">Collected from recipients</p>
                </CardContent>
            </Card>
        </div>

        <!-- Dashboard KPI Cards (Customer) -->
        <div v-else class="space-y-6">
            <!-- Premium Tab Switcher -->
            <div class="flex border-b border-border">
                <button 
                    @click="activeTab = 'incoming'"
                    class="px-5 py-3 text-sm font-bold border-b-2 transition-all cursor-pointer"
                    :class="[activeTab === 'incoming' ? 'border-indigo-600 text-indigo-650 dark:border-indigo-500 dark:text-indigo-400 font-extrabold' : 'border-transparent text-muted-foreground hover:text-foreground']"
                >
                    Incoming Deliveries (As Recipient)
                </button>
                <button 
                    @click="activeTab = 'outgoing'"
                    class="px-5 py-3 text-sm font-bold border-b-2 transition-all cursor-pointer"
                    :class="[activeTab === 'outgoing' ? 'border-indigo-600 text-indigo-650 dark:border-indigo-500 dark:text-indigo-400 font-extrabold' : 'border-transparent text-muted-foreground hover:text-foreground']"
                >
                    Outgoing Shipments (As Shipper)
                </button>
            </div>

            <!-- Outgoing panel Quick Actions card -->
            <div v-if="activeTab === 'outgoing'" class="bg-indigo-50/15 dark:bg-indigo-950/10 border border-indigo-150/40 dark:border-indigo-900/30 p-5 rounded-2xl flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 shadow-3xs">
                <div class="space-y-1">
                    <h3 class="font-extrabold text-indigo-950 dark:text-indigo-300 text-sm">Need to send a new package?</h3>
                    <p class="text-xs text-muted-foreground">Book a shipment directly from your portal as a shipper.</p>
                </div>
                <Link :href="shipmentsCreate()">
                    <Button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs h-9.5 px-5 rounded-xl cursor-pointer shadow-sm hover:scale-[1.01] transition-transform">
                        <PlusCircle class="h-4 w-4 mr-1.5" />
                        Book Shipment
                    </Button>
                </Link>
            </div>

            <!-- 6-Status Counts Grid -->
            <div class="grid gap-4 grid-cols-2 md:grid-cols-3 lg:grid-cols-6">
                <!-- Pending Pickup Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">Pending Pickup</CardTitle>
                        <div class="p-1.5 rounded-lg bg-yellow-50 dark:bg-yellow-950/40 text-yellow-600 dark:text-yellow-450 group-hover:scale-110 transition-transform">
                            <Package class="h-4 w-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-black text-yellow-600 dark:text-yellow-450">{{ customerStats.pending ?? 0 }}</div>
                        <p class="text-[9px] text-muted-foreground mt-1">Booked & awaiting rider</p>
                    </CardContent>
                </Card>

                <!-- Picked Up Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">Picked Up</CardTitle>
                        <div class="p-1.5 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-600 dark:text-sky-400 group-hover:scale-110 transition-transform">
                            <Truck class="h-4 w-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-black text-sky-600 dark:text-sky-400">{{ customerStats.picked_up ?? 0 }}</div>
                        <p class="text-[9px] text-muted-foreground mt-1">Collected by rider</p>
                    </CardContent>
                </Card>

                <!-- In Transit Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">In Transit</CardTitle>
                        <div class="p-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-600 dark:text-indigo-400 group-hover:scale-110 transition-transform">
                            <Truck class="h-4 w-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-black text-indigo-600 dark:text-indigo-400">{{ customerStats.in_transit ?? 0 }}</div>
                        <p class="text-[9px] text-muted-foreground mt-1">Moving between hubs</p>
                    </CardContent>
                </Card>

                <!-- Out for Delivery Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">Out for Delivery</CardTitle>
                        <div class="p-1.5 rounded-lg bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 group-hover:scale-110 transition-transform">
                            <MapPin class="h-4 w-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-black text-orange-600 dark:text-orange-400">{{ customerStats.out_for_delivery ?? 0 }}</div>
                        <p class="text-[9px] text-muted-foreground mt-1">With rider for delivery</p>
                    </CardContent>
                </Card>

                <!-- Delivered Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">Delivered</CardTitle>
                        <div class="p-1.5 rounded-lg bg-green-50 dark:bg-green-950/40 text-green-600 dark:text-green-400 group-hover:scale-110 transition-transform">
                            <PackageCheck class="h-4 w-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-black text-green-600 dark:text-green-400">{{ customerStats.delivered ?? 0 }}</div>
                        <p class="text-[9px] text-muted-foreground mt-1">Successfully received</p>
                    </CardContent>
                </Card>

                <!-- Cancelled Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md hover:shadow-md hover:-translate-y-0.5 transition-all duration-300 group">
                    <CardHeader class="flex flex-row items-center justify-between pb-2">
                        <CardTitle class="text-[10px] font-extrabold uppercase tracking-wider text-muted-foreground">Cancelled</CardTitle>
                        <div class="p-1.5 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-600 dark:text-rose-400 group-hover:scale-110 transition-transform">
                            <Package class="h-4 w-4" />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div class="text-2xl font-black text-rose-600 dark:text-rose-400">{{ customerStats.cancelled ?? 0 }}</div>
                        <p class="text-[9px] text-muted-foreground mt-1">Cancelled orders</p>
                    </CardContent>
                </Card>
            </div>

            <!-- CSS/Visual Charts Card -->
            <div class="grid gap-6 md:grid-cols-2">
                <!-- Delivery Success Rate Chart Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="pb-3 border-b border-border/60">
                        <CardTitle class="text-base font-bold">Delivery Success Performance</CardTitle>
                        <CardDescription class="text-xs">Delivered vs Cancelled ratio representation.</CardDescription>
                    </CardHeader>
                    <CardContent class="pt-6 space-y-4">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-muted-foreground">Success Rate Indicator</span>
                            <span class="text-lg font-black text-indigo-650">
                                {{ ((customerStats.delivered ?? 0) + (customerStats.cancelled ?? 0)) > 0 
                                    ? Math.round(((customerStats.delivered ?? 0) / ((customerStats.delivered ?? 0) + (customerStats.cancelled ?? 0))) * 100)
                                    : 0 }}%
                            </span>
                        </div>
                        
                        <!-- Visual Progress bar split -->
                        <div class="h-4 w-full bg-slate-100 rounded-full overflow-hidden flex shadow-inner">
                            <div 
                                class="bg-indigo-600 h-full transition-all duration-500" 
                                :style="{ width: (((customerStats.delivered ?? 0) + (customerStats.cancelled ?? 0)) > 0 ? ((customerStats.delivered ?? 0) / ((customerStats.delivered ?? 0) + (customerStats.cancelled ?? 0))) * 100 : 0) + '%' }"
                                title="Delivered"
                            />
                            <div 
                                class="bg-rose-500 h-full transition-all duration-500" 
                                :style="{ width: (((customerStats.delivered ?? 0) + (customerStats.cancelled ?? 0)) > 0 ? ((customerStats.cancelled ?? 0) / ((customerStats.delivered ?? 0) + (customerStats.cancelled ?? 0))) * 100 : 0) + '%' }"
                                title="Cancelled"
                            />
                        </div>

                        <!-- Legend and Details -->
                        <div class="grid grid-cols-2 gap-4 text-xs mt-2 pt-2 border-t border-slate-100">
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-indigo-600 block shrink-0" />
                                <div>
                                    <div class="font-bold text-slate-800">Delivered: {{ customerStats.delivered ?? 0 }}</div>
                                    <div class="text-[10px] text-muted-foreground">Parcels received</div>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="w-3 h-3 rounded-full bg-rose-500 block shrink-0" />
                                <div>
                                    <div class="font-bold text-slate-800">Cancelled: {{ customerStats.cancelled ?? 0 }}</div>
                                    <div class="text-[10px] text-muted-foreground">Failed / Cancelled</div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Active Shipments Status distribution -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="pb-3 border-b border-border/60">
                        <CardTitle class="text-base font-bold">Active Shipment Status Basis</CardTitle>
                        <CardDescription class="text-xs">Distribution of items currently on the way.</CardDescription>
                    </CardHeader>
                    <CardContent class="pt-6 space-y-3.5">
                        <!-- Pending Pickup bar -->
                        <div class="space-y-1.5">
                            <div class="flex justify-between text-xs">
                                <span class="font-semibold text-slate-700">Pending Pickup</span>
                                <span class="font-mono text-slate-500 font-bold">{{ customerStats.pending ?? 0 }}</span>
                            </div>
                            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div class="bg-yellow-500 h-full" :style="{ width: (((customerStats.pending ?? 0) / (Math.max(customerStats.pending ?? 0, customerStats.picked_up ?? 0, customerStats.in_transit ?? 0, customerStats.out_for_delivery ?? 0) || 1)) * 100) + '%' }" />
                            </div>
                        </div>

                        <!-- Picked Up bar -->
                        <div class="space-y-1.5">
                            <div class="flex justify-between text-xs">
                                <span class="font-semibold text-slate-700">Picked Up</span>
                                <span class="font-mono text-slate-500 font-bold">{{ customerStats.picked_up ?? 0 }}</span>
                            </div>
                            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div class="bg-sky-500 h-full" :style="{ width: (((customerStats.picked_up ?? 0) / (Math.max(customerStats.pending ?? 0, customerStats.picked_up ?? 0, customerStats.in_transit ?? 0, customerStats.out_for_delivery ?? 0) || 1)) * 100) + '%' }" />
                            </div>
                        </div>

                        <!-- In Transit bar -->
                        <div class="space-y-1.5">
                            <div class="flex justify-between text-xs">
                                <span class="font-semibold text-slate-700">In Transit</span>
                                <span class="font-mono text-slate-500 font-bold">{{ customerStats.in_transit ?? 0 }}</span>
                            </div>
                            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div class="bg-indigo-650 h-full" :style="{ width: (((customerStats.in_transit ?? 0) / (Math.max(customerStats.pending ?? 0, customerStats.picked_up ?? 0, customerStats.in_transit ?? 0, customerStats.out_for_delivery ?? 0) || 1)) * 100) + '%' }" />
                            </div>
                        </div>

                        <!-- Out for Delivery bar -->
                        <div class="space-y-1.5">
                            <div class="flex justify-between text-xs">
                                <span class="font-semibold text-slate-700">Out for Delivery</span>
                                <span class="font-mono text-slate-500 font-bold">{{ customerStats.out_for_delivery ?? 0 }}</span>
                            </div>
                            <div class="h-2 w-full bg-slate-100 rounded-full overflow-hidden">
                                <div class="bg-orange-500 h-full" :style="{ width: (((customerStats.out_for_delivery ?? 0) / (Math.max(customerStats.pending ?? 0, customerStats.picked_up ?? 0, customerStats.in_transit ?? 0, customerStats.out_for_delivery ?? 0) || 1)) * 100) + '%' }" />
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Live Tracking & Recent History Split Grid -->
            <div class="grid gap-6 md:grid-cols-3">
                <!-- Left 2 Cols: Live Tracking product list -->
                <Card class="md:col-span-2 border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="flex flex-row items-center justify-between border-b border-border/60 pb-4">
                        <div>
                            <CardTitle class="text-lg">Live Shipment Tracking</CardTitle>
                            <CardDescription class="text-xs">Follow active {{ activeTab === 'incoming' ? 'incoming' : 'outgoing' }} parcels in real-time.</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent class="pt-4 space-y-4">
                        <div v-for="shipment in customerActiveShipments" :key="shipment.id" class="border border-slate-200/70 p-4 rounded-xl space-y-3 bg-white shadow-3xs flex flex-col md:flex-row md:items-center md:justify-between gap-4">
                            <div class="space-y-1.5 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono font-black text-sm text-indigo-600">{{ shipment.tracking_number }}</span>
                                    <Badge :class="getStatusBadge(shipment.status)" class="text-[9px] font-extrabold uppercase font-mono px-2 py-0.5 border">
                                        {{ shipment.status.replace('_', ' ') }}
                                    </Badge>
                                </div>
                                <div class="text-xs text-slate-500 flex items-center gap-4">
                                    <span>From: <strong class="text-slate-700">{{ shipment.sender_name }}</strong></span>
                                    <span>To: <strong class="text-indigo-750 font-bold">{{ shipment.recipient_name }} ({{ shipment.recipient_city }})</strong></span>
                                    <span>Weight: <strong class="text-slate-750">{{ shipment.weight }} kg</strong></span>
                                </div>

                                <!-- Simple 4-step Visual Status Bar -->
                                <div class="flex items-center gap-1.5 pt-2 max-w-sm">
                                    <div class="h-1.5 flex-1 rounded-full" :class="[shipment.status !== 'cancelled' ? 'bg-indigo-600' : 'bg-slate-200']" />
                                    <div class="h-1.5 flex-1 rounded-full" :class="[['picked_up', 'in_transit', 'out_for_delivery', 'delivered'].includes(shipment.status) ? 'bg-indigo-600' : 'bg-slate-200']" />
                                    <div class="h-1.5 flex-1 rounded-full" :class="[['in_transit', 'out_for_delivery', 'delivered'].includes(shipment.status) ? 'bg-indigo-600' : 'bg-slate-200']" />
                                    <div class="h-1.5 flex-1 rounded-full" :class="[['out_for_delivery', 'delivered'].includes(shipment.status) ? 'bg-indigo-600' : 'bg-slate-200']" />
                                </div>
                            </div>
                            <Link :href="dashboardTrackShow.url(shipment.tracking_number)" class="shrink-0">
                                <Button class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-xs h-9.5 px-4 rounded-xl cursor-pointer">
                                    Track Live
                                </Button>
                            </Link>
                        </div>

                        <div v-if="customerActiveShipments.length === 0" class="text-center py-10 text-slate-400 font-medium italic border border-dashed border-slate-200 rounded-xl bg-slate-50/50">
                            No active {{ activeTab === 'incoming' ? 'incoming' : 'outgoing' }} shipments.
                        </div>
                    </CardContent>
                </Card>

                <!-- Right Column: Recent Shipment History -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs flex flex-col">
                    <CardHeader class="flex flex-row items-center justify-between border-b border-border/60 pb-4">
                        <div>
                            <CardTitle class="text-base font-bold">Recent History</CardTitle>
                            <CardDescription class="text-xs">Your last 5 shipments.</CardDescription>
                        </div>
                    </CardHeader>
                    <CardContent class="pt-4 flex-1">
                        <div class="space-y-3.5">
                            <div v-for="shipment in customerRecentShipments" :key="shipment.id" class="flex justify-between items-start text-xs border-b border-slate-100 pb-3 last:border-0 last:pb-0">
                                <div class="space-y-1">
                                    <div class="font-mono font-bold text-slate-800">{{ shipment.tracking_number }}</div>
                                    <div class="text-[10px] text-slate-400 font-mono">{{ formatDate(shipment.created_at) }}</div>
                                </div>
                                <div class="text-right space-y-1">
                                    <Badge :class="getStatusBadge(shipment.status)" class="text-[8px] font-bold uppercase tracking-wider font-mono px-1.5 py-0 border">
                                        {{ shipment.status.replace('_', ' ') }}
                                    </Badge>
                                    <div class="text-[10px] text-slate-700 font-bold font-mono">{{ formatCurrency(shipment.shipping_charge) }}</div>
                                </div>
                            </div>

                            <div v-if="customerRecentShipments.length === 0" class="text-center py-10 text-slate-400 font-medium italic">
                                No shipment history found.
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>
        </div>
    </div>
</template>
