<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ArrowLeft, Printer, UserCheck, RefreshCw, AlertTriangle, Calendar, MapPin, User, Phone, ClipboardList } from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { index as shipmentsIndex, assign as assignShipment, status as statusShipment, destroy as destroyShipment } from '@/routes/shipments';

interface UserInfo {
    id: number;
    name: string;
    email: string;
    role: string;
}

interface Log {
    id: number;
    status: string;
    location: string;
    notes: string;
    created_at: string;
    user: {
        name: string;
        role: string;
    };
}

interface Shipment {
    id: number;
    tracking_number: string;
    sender_name: string;
    sender_phone: string;
    sender_address: string;
    sender_email: string | null;
    recipient_name: string;
    recipient_phone: string;
    recipient_address: string;
    recipient_city: string;
    recipient_postal_code: string | null;
    weight: string;
    type: string;
    delivery_mode: string;
    payment_method: string;
    cod_amount: string;
    shipping_charge: string;
    status: string;
    notes: string | null;
    rider_id: number | null;
    created_by: number;
    created_at: string;
    rider: UserInfo | null;
    creator: UserInfo;
    logs: Log[];
}

const props = defineProps<{
    shipment: Shipment;
    riders: UserInfo[];
}>();

defineOptions({
    layout: AppLayout,
});

const page = usePage();
const authUser = computed(() => page.props.auth.user as UserInfo | null);

const isAdmin = computed(() => authUser.value?.role === 'admin');
const isRider = computed(() => authUser.value?.role === 'rider');
const isAssignedRider = computed(() => isRider.value && props.shipment.rider_id === authUser.value?.id);
const canUpdateStatus = computed(() => isAdmin.value || isAssignedRider.value);
const canCancel = computed(() => props.shipment.status !== 'delivered' && props.shipment.status !== 'cancelled' && authUser.value?.role !== 'customer' && (isAdmin.value || props.shipment.created_by === authUser.value?.id));

const isUpdatingStatus = ref(false);

// Forms
const assignForm = useForm({
    rider_id: props.shipment.rider_id ? props.shipment.rider_id.toString() : '',
});

const statusForm = useForm({
    status: props.shipment.status,
    location: 'Logistics Hub',
    notes: '',
});

const cancelForm = useForm({});

const assignRiderSubmit = () => {
    assignForm.put(assignShipment.url(props.shipment.id));
};

const statusSubmit = () => {
    statusForm.put(statusShipment.url(props.shipment.id), {
        onSuccess: () => {
            isUpdatingStatus.value = false;
            statusForm.reset('notes');
        }
    });
};

const cancelShipmentSubmit = () => {
    if (confirm('Are you sure you want to cancel this shipment booking?')) {
        cancelForm.delete(destroyShipment.url(props.shipment.id));
    }
};

const getStatusDetails = (status: string) => {
    switch (status) {
        case 'pending':
            return { label: 'Pending Pickup', class: 'bg-yellow-50 text-yellow-700 border-yellow-200 dark:bg-yellow-950/40 dark:text-yellow-400 dark:border-yellow-900/50' };
        case 'picked_up':
            return { label: 'Picked Up', class: 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-950/40 dark:text-blue-400 dark:border-blue-900/50' };
        case 'in_transit':
            return { label: 'In Transit', class: 'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-950/40 dark:text-indigo-400 dark:border-indigo-900/50' };
        case 'out_for_delivery':
            return { label: 'Out for Delivery', class: 'bg-orange-50 text-orange-700 border-orange-200 dark:bg-orange-950/40 dark:text-orange-400 dark:border-orange-900/50' };
        case 'delivered':
            return { label: 'Delivered', class: 'bg-green-50 text-green-700 border-green-200 dark:bg-green-950/40 dark:text-green-400 dark:border-green-900/50' };
        case 'cancelled':
            return { label: 'Cancelled', class: 'bg-red-50 text-red-700 border-red-200 dark:bg-red-950/40 dark:text-red-400 dark:border-red-900/50' };
        default:
            return { label: status, class: 'bg-gray-50 text-gray-700 border-gray-200 dark:bg-gray-800 dark:text-gray-400 dark:border-gray-700' };
    }
};

const formatCurrency = (val: string) => {
    return parseFloat(val).toLocaleString('en-US', { minimumFractionDigits: 2 }) + ' BDT';
};

const formatTime = (timeStr: string) => {
    return new Date(timeStr).toLocaleString('en-US', {
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hour12: true
    });
};

const printWaybill = () => {
    window.print();
};
</script>

<template>
    <Head :title="'Shipment ' + shipment.tracking_number" />

    <div class="flex flex-1 flex-col gap-6 p-6 max-w-5xl mx-auto print:p-0">
        <!-- Breadcrumb & Top Bar -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-border pb-5 print:hidden">
            <div class="flex items-center gap-4">
                <Link :href="shipmentsIndex()">
                    <Button variant="ghost" size="icon" class="rounded-full border border-border/80 hover:bg-muted/40 h-9 w-9 cursor-pointer">
                        <ArrowLeft class="h-4 w-4" />
                    </Button>
                </Link>
                <div>
                    <div class="flex items-center gap-2.5">
                        <h1 class="text-2xl font-black tracking-tight text-foreground">Shipment Details</h1>
                        <Badge :class="getStatusDetails(shipment.status).class" class="text-[10px] font-bold px-2.5 py-0.5 border">
                            {{ getStatusDetails(shipment.status).label }}
                        </Badge>
                    </div>
                    <p class="text-xs text-muted-foreground mt-1">Tracking Code: <span class="font-mono font-bold text-indigo-600 dark:text-indigo-400">{{ shipment.tracking_number }}</span></p>
                </div>
            </div>
            <div class="flex gap-2">
                <Button @click="printWaybill" variant="outline" class="flex items-center gap-2 border-border/80 h-9.5 text-xs font-bold cursor-pointer">
                    <Printer class="h-4 w-4" />
                    Print Label
                </Button>
                <Button 
                    v-if="canUpdateStatus" 
                    @click="isUpdatingStatus = !isUpdatingStatus"
                    class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white flex items-center gap-2 h-9.5 text-xs font-bold shadow-xs hover:scale-[1.01] cursor-pointer"
                >
                    <RefreshCw class="h-4 w-4" />
                    Update Status
                </Button>
            </div>
        </div>

        <!-- Print only waybill layout (hidden on screen) -->
        <div class="hidden print:block font-sans p-8 border-4 border-black max-w-xl mx-auto bg-white text-black text-xs">
            <!-- Header Section -->
            <div class="flex justify-between items-start border-b-4 border-black pb-4 mb-4">
                <div>
                    <h2 class="text-2xl font-black tracking-tighter text-black">SWIFTSHIP</h2>
                    <p class="text-[9px] font-bold tracking-widest text-black/60 uppercase">Express Courier & Logistics</p>
                </div>
                <div class="text-right">
                    <div class="font-mono font-black text-lg bg-black text-white px-3 py-1 rounded">
                        {{ shipment.tracking_number }}
                    </div>
                    <div class="text-[9px] font-semibold text-black/60 mt-1">
                        BOOKED ON: {{ formatTime(shipment.created_at).split(',')[0] }}
                    </div>
                </div>
            </div>

            <!-- Origin & Destination Routing Badges -->
            <div class="grid grid-cols-2 border-b-4 border-black mb-4">
                <div class="border-r-2 border-black p-3 bg-black/5 text-center">
                    <div class="text-[9px] font-black text-black/50 uppercase">Origin</div>
                    <div class="text-xl font-black uppercase text-black tracking-wide">{{ shipment.sender_address.includes('Dhaka') ? 'DAC' : 'CGP' }}</div>
                    <div class="text-[10px] font-bold text-black/70">{{ shipment.sender_address.split(',').pop()?.trim() || 'Local' }}</div>
                </div>
                <div class="p-3 bg-black/5 text-center">
                    <div class="text-[9px] font-black text-black/50 uppercase">Destination</div>
                    <div class="text-xl font-black uppercase text-black tracking-wide">{{ shipment.recipient_city.substring(0, 3).toUpperCase() }}</div>
                    <div class="text-[10px] font-bold text-black/70">{{ shipment.recipient_city }}</div>
                </div>
            </div>

            <!-- Sender & Recipient Blocks -->
            <div class="grid grid-cols-2 gap-4 border-b-2 border-black/80 pb-4 mb-4">
                <div class="border-r border-black/30 pr-4">
                    <div class="text-[9px] font-extrabold text-black/50 uppercase tracking-wider mb-1.5">1. Shipper (From)</div>
                    <div class="font-bold text-black text-sm">{{ shipment.sender_name }}</div>
                    <div class="text-xs text-black font-semibold mt-0.5">{{ shipment.sender_phone }}</div>
                    <div class="text-xs text-black/80 mt-1 leading-relaxed">{{ shipment.sender_address }}</div>
                </div>
                <div class="pl-4">
                    <div class="text-[9px] font-extrabold text-black/50 uppercase tracking-wider mb-1.5">2. Consignee (To)</div>
                    <div class="font-bold text-black text-sm">{{ shipment.recipient_name }}</div>
                    <div class="text-xs text-black font-semibold mt-0.5">{{ shipment.recipient_phone }}</div>
                    <div class="text-xs text-black/80 mt-1 leading-relaxed">{{ shipment.recipient_address }}, {{ shipment.recipient_city }} {{ shipment.recipient_postal_code || '' }}</div>
                </div>
            </div>

            <!-- Parcel Metrics Grid -->
            <div class="grid grid-cols-3 gap-2 border-b-2 border-black/80 pb-4 mb-4 text-center">
                <div class="border border-black/35 p-2 rounded">
                    <div class="text-[9px] font-extrabold text-black/50 uppercase">Actual Weight</div>
                    <div class="font-bold text-black text-sm mt-0.5 font-mono">{{ shipment.weight }} kg</div>
                </div>
                <div class="border border-black/35 p-2 rounded">
                    <div class="text-[9px] font-extrabold text-black/50 uppercase">Package Type</div>
                    <div class="font-bold text-black text-sm capitalize mt-0.5">{{ shipment.type }}</div>
                </div>
                <div class="border border-black/35 p-2 rounded">
                    <div class="text-[9px] font-extrabold text-black/50 uppercase">Service Mode</div>
                    <div class="font-bold text-black text-sm capitalize mt-0.5">{{ shipment.delivery_mode }}</div>
                </div>
            </div>

            <!-- Payment & Billing Information -->
            <div class="grid grid-cols-2 gap-4 border-b-4 border-black pb-4 mb-4">
                <div class="p-3 border-2 border-black rounded flex flex-col justify-between">
                    <div>
                        <div class="text-[9px] font-extrabold text-black/50 uppercase">Payment Terms</div>
                        <div class="font-black text-black text-sm uppercase mt-0.5 tracking-wide">{{ shipment.payment_method }}</div>
                    </div>
                    <div class="text-[10px] text-black/70 mt-2">
                        Delivery Charge: <span class="font-bold font-mono">{{ formatCurrency(shipment.shipping_charge) }}</span>
                    </div>
                </div>
                <div class="p-3 bg-black text-white rounded flex flex-col justify-between text-right">
                    <div>
                        <div class="text-[9px] font-extrabold text-white/60 uppercase">Collect Cash on Delivery (COD)</div>
                        <div class="font-black text-white text-xl mt-1 font-mono">{{ formatCurrency(shipment.cod_amount) }}</div>
                    </div>
                    <div class="text-[9px] text-white/80 mt-2 font-bold uppercase tracking-wider">
                        {{ parseFloat(shipment.cod_amount) > 0 ? 'COD REQUIRED ON DELIVERY' : 'NO COD COLLECT' }}
                    </div>
                </div>
            </div>

            <!-- Barcode & Signatures Section -->
            <div class="flex justify-between items-center pt-2">
                <div class="flex flex-col items-center">
                    <!-- High quality mock barcode representation -->
                    <div class="flex gap-[1px] h-12 items-center">
                        <div v-for="i in 52" :key="i" class="bg-black" :style="{ width: (i % 7 === 0 ? '3px' : i % 5 === 0 ? '1px' : '2px'), height: (i % 9 === 0 ? '38px' : '48px') }"></div>
                    </div>
                    <div class="font-mono text-[9px] font-black mt-1 text-black">
                        *{{ shipment.tracking_number.replace(/-/g, '') }}*
                    </div>
                </div>
                <div class="text-right text-[9px] text-black/80 flex flex-col gap-4 w-1/2 pl-6">
                    <div class="border-b border-black pb-1.5">
                        <span class="text-[8px] font-bold text-black/50 block">CONSIGNOR SIGN:</span>
                        <span class="text-[10px] font-bold">{{ shipment.sender_name }}</span>
                    </div>
                    <div class="border-b border-black pb-1.5">
                        <span class="text-[8px] font-bold text-black/50 block">CONSIGNEE SIGN:</span>
                        <span class="text-[10px] font-bold text-black/30">X _______________________</span>
                    </div>
                </div>
            </div>

            <!-- Footer terms -->
            <div class="text-center text-[7px] text-black/40 mt-4 uppercase font-semibold border-t border-black/20 pt-2">
                SwiftShip Express Waybill. Subject to standard terms of carriage. Thank you for shipping with us!
            </div>
        </div>

        <!-- Main Details (Screen Only) -->
        <div class="grid gap-6 md:grid-cols-3 print:hidden">
            <!-- Left 2 Cols: Status Timeline & Package info -->
            <div class="md:col-span-2 flex flex-col gap-6">
                <!-- Status Update Form (conditionally visible) -->
                <Card v-if="isUpdatingStatus && canUpdateStatus" class="border-indigo-100 dark:border-indigo-900 bg-indigo-50/15 dark:bg-indigo-950/10 shadow-xs transition-all animate-in fade-in slide-in-from-top-2 duration-300">
                    <CardHeader class="pb-3 border-b border-indigo-100/50 dark:border-indigo-900/40">
                        <CardTitle class="text-sm flex items-center gap-2 font-bold text-indigo-950 dark:text-indigo-300">
                            <RefreshCw class="h-4 w-4 text-indigo-500 animate-spin" />
                            Update Transit Status
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="pt-4">
                        <form @submit.prevent="statusSubmit" class="grid gap-4 sm:grid-cols-2">
                            <div class="grid gap-1.5">
                                <Label for="status" class="text-xs font-semibold text-muted-foreground">Select Status</Label>
                                <Select v-model="statusForm.status">
                                    <SelectTrigger id="status" class="h-9.5 text-sm dark:bg-input/20 border-border">
                                        <SelectValue placeholder="Select status" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="pending">Pending Pickup</SelectItem>
                                        <SelectItem value="picked_up">Picked Up</SelectItem>
                                        <SelectItem value="in_transit">In Transit</SelectItem>
                                        <SelectItem value="out_for_delivery">Out for Delivery</SelectItem>
                                        <SelectItem value="delivered">Delivered (COD collected)</SelectItem>
                                        <SelectItem value="cancelled">Cancelled</SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div class="grid gap-1.5">
                                <Label for="location" class="text-xs font-semibold text-muted-foreground">Current Hub Location</Label>
                                <Input id="location" v-model="statusForm.location" required class="h-9.5 text-sm dark:bg-input/20 border-border" />
                            </div>
                            <div class="grid gap-1.5 sm:col-span-2">
                                <Label for="notes" class="text-xs font-semibold text-muted-foreground">Log Notes</Label>
                                <textarea id="notes" v-model="statusForm.notes" placeholder="e.g. Package arrived at Banani Sorting Center..." class="placeholder:text-muted-foreground dark:bg-input/35 border-border w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-sm shadow-2xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] min-h-[75px]" />
                            </div>
                            <div class="sm:col-span-2 flex justify-end gap-2 border-t border-indigo-100/50 dark:border-indigo-950/40 pt-4">
                                <Button type="button" variant="outline" @click="isUpdatingStatus = false" class="h-9 text-xs font-semibold border-border">Cancel</Button>
                                <Button type="submit" :disabled="statusForm.processing" class="bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white h-9 text-xs font-bold cursor-pointer">
                                    Save Update
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <!-- Detailed Info Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="pb-3 border-b border-border/50">
                        <CardTitle class="flex items-center gap-2 text-base">
                            <ClipboardList class="h-4.5 w-4.5 text-indigo-600 dark:text-indigo-400" />
                            Waybill Routing Information
                        </CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-6 sm:grid-cols-2 pt-4">
                        <!-- Sender -->
                        <div class="p-4 rounded-xl bg-muted/20 border border-border/60 hover:shadow-2xs transition-shadow">
                            <h3 class="text-xs font-bold flex items-center gap-2 mb-3 text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
                                <User class="h-4 w-4" />
                                Shipper (From)
                            </h3>
                            <div class="font-bold text-foreground text-sm">{{ shipment.sender_name }}</div>
                            <div class="text-xs text-muted-foreground flex items-center gap-1.5 mt-1.5 font-mono">
                                <Phone class="h-3 w-3" /> {{ shipment.sender_phone }}
                            </div>
                            <div class="text-xs text-muted-foreground flex items-center gap-1.5 mt-1" v-if="shipment.sender_email">
                                {{ shipment.sender_email }}
                            </div>
                            <div class="text-xs text-foreground mt-3 border-t pt-2.5 border-border/60 whitespace-pre-line leading-relaxed">
                                <MapPin class="h-3 w-3 inline mr-1 text-muted-foreground" /> {{ shipment.sender_address }}
                            </div>
                        </div>

                        <!-- Recipient -->
                        <div class="p-4 rounded-xl bg-muted/20 border border-border/60 hover:shadow-2xs transition-shadow">
                            <h3 class="text-xs font-bold flex items-center gap-2 mb-3 text-indigo-600 dark:text-indigo-400 uppercase tracking-wider">
                                <User class="h-4 w-4" />
                                Consignee (To)
                            </h3>
                            <div class="font-bold text-foreground text-sm">{{ shipment.recipient_name }}</div>
                            <div class="text-xs text-muted-foreground flex items-center gap-1.5 mt-1.5 font-mono">
                                <Phone class="h-3 w-3" /> {{ shipment.recipient_phone }}
                            </div>
                            <div class="text-xs text-foreground mt-3 border-t pt-2.5 border-border/60 whitespace-pre-line leading-relaxed">
                                <MapPin class="h-3 w-3 inline mr-1 text-muted-foreground" /> {{ shipment.recipient_address }}, {{ shipment.recipient_city }} {{ shipment.recipient_postal_code }}
                            </div>
                        </div>

                        <!-- Package metrics -->
                        <div class="sm:col-span-2 grid grid-cols-3 gap-2 border-t border-b border-border/65 py-4 text-center">
                            <div class="bg-muted/15 p-2 rounded-lg border border-border/30">
                                <span class="text-[10px] text-muted-foreground uppercase tracking-wider font-semibold block">Weight</span>
                                <span class="font-bold text-foreground text-sm mt-0.5 block font-mono">{{ shipment.weight }} kg</span>
                            </div>
                            <div class="bg-muted/15 p-2 rounded-lg border border-border/30">
                                <span class="text-[10px] text-muted-foreground uppercase tracking-wider font-semibold block">Pkg Type</span>
                                <span class="font-bold text-foreground text-sm mt-0.5 block capitalize">{{ shipment.type }}</span>
                            </div>
                            <div class="bg-muted/15 p-2 rounded-lg border border-border/30">
                                <span class="text-[10px] text-muted-foreground uppercase tracking-wider font-semibold block">Service Speed</span>
                                <span class="font-bold text-foreground text-sm mt-0.5 block capitalize">{{ shipment.delivery_mode }}</span>
                            </div>
                        </div>

                        <!-- Billing info -->
                        <div class="sm:col-span-2 grid grid-cols-2 gap-4">
                            <div>
                                <span class="text-xs text-muted-foreground font-semibold block">Payment Terms</span>
                                <span class="font-bold text-foreground uppercase mt-0.5 block font-mono">{{ shipment.payment_method }}</span>
                            </div>
                            <div class="text-right">
                                <span class="text-xs text-muted-foreground font-semibold block">Cash COD Collected</span>
                                <span class="font-bold text-foreground mt-0.5 block font-mono">{{ formatCurrency(shipment.cod_amount) }}</span>
                            </div>
                        </div>
                    </CardContent>
                </Card>

                <!-- Status Timeline Log -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="pb-3 border-b border-border/50">
                        <CardTitle class="text-base">Transit Log & Tracking History</CardTitle>
                        <CardDescription class="text-xs">Real-time milestones logged by couriers.</CardDescription>
                    </CardHeader>
                    <CardContent class="py-6">
                        <div class="relative pl-6 border-l-2 border-indigo-100 dark:border-indigo-950/80 flex flex-col gap-6">
                            <div 
                                v-for="(log, idx) in shipment.logs" 
                                :key="log.id"
                                class="relative group/log"
                            >
                                <!-- Stepper Nodes with Pulse animation for CURRENT state (first element in logs because order is desc) -->
                                <span class="absolute -left-[31px] top-1 flex h-4.5 w-4.5 items-center justify-center rounded-full border border-indigo-500 bg-background shadow-xs z-10">
                                    <span class="h-2 w-2 rounded-full bg-indigo-600 dark:bg-indigo-400" :class="{ 'animate-ping duration-1000': idx === 0 && shipment.status !== 'delivered' && shipment.status !== 'cancelled' }"></span>
                                </span>

                                <div class="flex flex-col sm:flex-row sm:justify-between gap-1 group-hover/log:translate-x-0.5 transition-transform">
                                    <div>
                                        <Badge :class="getStatusDetails(log.status).class" class="text-[9px] font-bold py-0.5 px-2.5 uppercase font-mono border">
                                            {{ getStatusDetails(log.status).label }}
                                        </Badge>
                                        <div class="text-sm font-bold text-foreground mt-1.5 leading-relaxed">{{ log.notes }}</div>
                                        <div class="text-xs text-muted-foreground flex flex-wrap items-center gap-1.5 mt-1 font-medium">
                                            <MapPin class="h-3 w-3 text-muted-foreground/80" /> {{ log.location }}
                                            <span class="text-muted-foreground/60">•</span>
                                            Logged by: <span class="font-bold text-foreground/80">{{ log.user.name }}</span> ({{ log.user.role }})
                                        </div>
                                    </div>
                                    <div class="text-[10px] text-muted-foreground font-mono self-start flex items-center gap-1.5 bg-muted/30 px-2 py-0.5 rounded border border-border/40">
                                        <Calendar class="h-3 w-3 text-indigo-500" /> {{ formatTime(log.created_at) }}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <!-- Right 1 Col: Rider & Actions Summary -->
            <div class="flex flex-col gap-5">
                <!-- Assign Rider (Admins only) -->
                <Card v-if="isAdmin" class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="pb-3 border-b border-border/50">
                        <CardTitle class="text-sm flex items-center gap-2 font-bold">
                            <UserCheck class="h-4.5 w-4.5 text-indigo-500" />
                            Rider Assignment
                        </CardTitle>
                        <CardDescription class="text-xs font-medium">Assign courier to delivery.</CardDescription>
                    </CardHeader>
                    <CardContent class="pt-4">
                        <form @submit.prevent="assignRiderSubmit" class="grid gap-3.5">
                            <div class="grid gap-1.5">
                                <Label for="rider_id" class="text-xs font-semibold text-muted-foreground">Select Delivery Rider</Label>
                                <Select v-model="assignForm.rider_id">
                                    <SelectTrigger id="rider_id" class="h-9.5 text-sm dark:bg-input/20 border-border">
                                        <SelectValue placeholder="Select rider..." />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem 
                                            v-for="rider in riders" 
                                            :key="rider.id" 
                                            :value="rider.id.toString()"
                                        >
                                            {{ rider.name }}
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <Button 
                                type="submit" 
                                :disabled="assignForm.processing"
                                class="w-full bg-secondary text-secondary-foreground hover:bg-secondary/80 font-bold h-9.5 text-xs shadow-2xs cursor-pointer"
                            >
                                {{ assignForm.processing ? 'Assigning...' : 'Assign Rider' }}
                            </Button>
                        </form>
                    </CardContent>
                </Card>

                <!-- Courier Assigned Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="pb-3 border-b border-border/50">
                        <CardTitle class="text-sm font-bold">Assigned Delivery Courier</CardTitle>
                    </CardHeader>
                    <CardContent class="text-sm pt-4">
                        <div v-if="shipment.rider" class="flex items-center gap-3 bg-muted/20 p-3 rounded-xl border border-border/50 shadow-2xs">
                            <div class="h-10 w-10 bg-indigo-100 dark:bg-indigo-950/45 rounded-full flex items-center justify-center font-black text-indigo-600 dark:text-indigo-400 uppercase tracking-widest text-xs shadow-3xs border border-indigo-200/40 dark:border-indigo-900/40">
                                {{ shipment.rider.name.substring(0, 2) }}
                            </div>
                            <div>
                                <div class="font-bold text-foreground text-sm">{{ shipment.rider.name }}</div>
                                <div class="text-[11px] text-muted-foreground mt-0.5 font-mono">{{ shipment.rider.email }}</div>
                            </div>
                        </div>
                        <div v-else class="text-muted-foreground italic text-center py-6 bg-muted/10 rounded-xl border border-dashed border-border/80 text-xs">
                            No delivery courier assigned yet.
                        </div>
                    </CardContent>
                </Card>

                <!-- Billing Summary Card -->
                <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                    <CardHeader class="pb-3 border-b border-border/50">
                        <CardTitle class="text-sm font-bold">Billing Details</CardTitle>
                    </CardHeader>
                    <CardContent class="grid gap-3 text-xs pt-4">
                        <div class="flex justify-between border-b border-border/50 pb-2">
                            <span class="text-muted-foreground font-semibold">Delivery Charge:</span>
                            <span class="font-bold text-foreground font-mono">{{ formatCurrency(shipment.shipping_charge) }}</span>
                        </div>
                        <div class="flex justify-between border-b border-border/50 pb-2">
                            <span class="text-muted-foreground font-semibold">COD Amount:</span>
                            <span class="font-bold text-foreground font-mono">{{ formatCurrency(shipment.cod_amount) }}</span>
                        </div>
                        <div class="flex justify-between font-extrabold text-indigo-600 dark:text-indigo-400 pt-1 text-sm">
                            <span>Total Charges:</span>
                            <span class="font-mono">{{ formatCurrency((parseFloat(shipment.shipping_charge) + parseFloat(shipment.cod_amount)).toString()) }}</span>
                        </div>
                    </CardContent>
                </Card>

                <!-- Cancel shipment actions -->
                <Button 
                    v-if="canCancel"
                    @click="cancelShipmentSubmit"
                    variant="destructive"
                    class="w-full flex items-center justify-center gap-2 font-bold h-10.5 text-xs shadow-md transition-all hover:scale-[1.01] cursor-pointer"
                    :disabled="cancelForm.processing"
                >
                    <AlertTriangle class="h-4 w-4" />
                    Cancel Shipment Booking
                </Button>
            </div>
        </div>
    </div>
</template>
