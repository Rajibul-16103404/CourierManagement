<script setup lang="ts">
import { ref, computed, onMounted } from 'vue';
import { Head, router, usePoll } from '@inertiajs/vue3';
import { Search, MapPin, Clock, ShieldAlert, Package, Truck, Compass, CheckCircle2, KeyRound, Calendar, Weight } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { search as dashboardTrackSearchRoute } from '@/routes/dashboard/track';

interface Log {
    id: number;
    status: string;
    location: string;
    notes: string;
    created_at: string;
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
    notes: string | null;
    created_at: string;
    updated_at?: string | null;
    otp_code?: string | null;
    logs: Log[];
}

const props = defineProps<{
    shipment: Shipment | null;
    searchedCode: string | null;
}>();

const trackingCode = ref(props.searchedCode || '');
const error = ref(props.searchedCode && !props.shipment ? 'No shipment found with that tracking number.' : '');
const history = ref<string[]>([]);

// Live polling when tracking an active shipment (every 10 seconds)
if (props.shipment && !['delivered', 'cancelled'].includes(props.shipment.status)) {
    usePoll(10000);
}

onMounted(() => {
    // Load tracking history from localStorage
    const saved = localStorage.getItem('swiftship_track_history_internal');
    if (saved) {
        try {
            history.value = JSON.parse(saved);
        } catch (e) {
            history.value = [];
        }
    }

    // Add current tracked code to history if found successfully
    if (props.shipment) {
        addToHistory(props.shipment.tracking_number);
    }
});

const addToHistory = (code: string) => {
    history.value = history.value.filter(c => c !== code);
    history.value.unshift(code);
    if (history.value.length > 5) {
        history.value = history.value.slice(0, 5);
    }
    localStorage.setItem('swiftship_track_history_internal', JSON.stringify(history.value));
};

const clearHistory = () => {
    history.value = [];
    localStorage.removeItem('swiftship_track_history_internal');
};

const trackCode = (code: string) => {
    trackingCode.value = code;
    search();
};

const search = () => {
    if (!trackingCode.value) {
        error.value = 'Please enter a tracking number.';
        return;
    }
    error.value = '';
    router.get(
        dashboardTrackSearchRoute(),
        { code: trackingCode.value },
        {
            preserveState: true,
            onSuccess: (page) => {
                if (!(page.props as { shipment?: unknown }).shipment) {
                    error.value = 'Tracking code not found. Please double check and try again.';
                }
            }
        }
    );
};

const getStatusBadge = (status: string) => {
    switch (status) {
        case 'pending':
            return { label: 'Pending Pickup', class: 'bg-amber-50 text-amber-700 border-amber-200' };
        case 'picked_up':
            return { label: 'Picked Up', class: 'bg-sky-50 text-sky-700 border-sky-200' };
        case 'in_transit':
            return { label: 'In Transit', class: 'bg-indigo-50 text-indigo-700 border-indigo-200' };
        case 'out_for_delivery':
            return { label: 'Out for Delivery', class: 'bg-orange-50 text-orange-700 border-orange-200' };
        case 'delivered':
            return { label: 'Delivered', class: 'bg-emerald-50 text-emerald-700 border-emerald-200' };
        case 'cancelled':
            return { label: 'Cancelled', class: 'bg-rose-50 text-rose-700 border-rose-200' };
        default:
            return { label: status, class: 'bg-slate-50 text-slate-700 border-slate-200' };
    }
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

// Privacy helper: mask name (e.g. Sarah Shipper -> S***h S***r)
const maskName = (name: string) => {
    return name.replace(/\b(\w)\w*(\w)\b/g, '$1***$2');
};

// Privacy helper: mask phone (e.g. 01711122233 -> 017*****233)
const maskPhone = (phone: string) => {
    if (phone.length < 8) {
        return '****';
    }
    return phone.substring(0, 3) + '*****' + phone.substring(phone.length - 3);
};

// Step definition for timeline mapping
const steps = [
    { key: 'pending', label: 'Booked', icon: Package, desc: 'Package registered & awaiting pickup' },
    { key: 'picked_up', label: 'Picked Up', icon: Compass, desc: 'Rider collected package' },
    { key: 'in_transit', label: 'In Transit', icon: Truck, desc: 'Moving between hubs/sorting facilities' },
    { key: 'out_for_delivery', label: 'Out for Delivery', icon: MapPin, desc: 'Package is with rider for delivery' },
    { key: 'delivered', label: 'Delivered', icon: CheckCircle2, desc: 'Delivered successfully to recipient' }
];

const currentStepIndex = computed(() => {
    const s = props.shipment;
    if (!s) return -1;
    if (s.status === 'cancelled') return -1;
    return steps.findIndex(step => step.key === s.status);
});

// Group transit logs by their step status for vertical timeline integration
const logsByStep = computed(() => {
    if (!props.shipment) return {};
    const groups: Record<string, Log[]> = {};
    props.shipment.logs.forEach(log => {
        if (!groups[log.status]) {
            groups[log.status] = [];
        }
        groups[log.status].push(log);
    });
    return groups;
});
</script>

<template>
    <Head title="Track Parcel - SwiftShip" />

    <div class="flex flex-1 flex-col gap-6 p-6">
        <!-- Title and actions header -->
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between border-b border-border pb-5">
            <div>
                <h1 class="text-3xl font-black tracking-tight bg-gradient-to-r from-indigo-600 to-purple-600 bg-clip-text text-transparent dark:from-indigo-400 dark:to-purple-400">Track Parcel</h1>
                <p class="text-muted-foreground mt-1">Search and trace active shipments inside your dashboard.</p>
            </div>
        </div>

        <!-- Search Bar Card -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-xs p-6 space-y-4">
            <div class="w-full flex flex-col sm:flex-row gap-2 bg-slate-100 p-1.5 rounded-xl border border-slate-200 focus-within:ring-2 focus-within:ring-indigo-500/20 focus-within:bg-white focus-within:border-indigo-500 transition-all">
                <div class="relative flex-1">
                    <Search class="absolute left-3 top-3 h-4 w-4 text-slate-400" />
                    <Input
                        v-model="trackingCode"
                        placeholder="Enter Tracking Code (e.g. SW-2026-XXXX)..."
                        class="bg-transparent border-0 text-slate-800 pl-9 focus-visible:ring-0 focus-visible:ring-offset-0 h-10 placeholder:text-slate-400 text-sm"
                        @keyup.enter="search"
                    />
                </div>
                <Button @click="search" class="bg-indigo-600 hover:bg-indigo-700 text-white h-10 font-bold px-6 rounded-lg cursor-pointer transition-all shadow-sm">
                    Search Shipment
                </Button>
            </div>

            <!-- Clickable Local Storage History Pills -->
            <div v-if="history.length > 0" class="flex flex-wrap items-center gap-2 text-xs">
                <span class="text-slate-400 font-medium">Recent Searches:</span>
                <button 
                    v-for="code in history" 
                    :key="code" 
                    @click="trackCode(code)"
                    class="bg-indigo-100 hover:bg-indigo-200 text-indigo-850 font-mono font-bold px-2.5 py-1 rounded-lg border border-indigo-200/50 cursor-pointer transition-all text-[11px]"
                >
                    {{ code }}
                </button>
                <button @click="clearHistory" class="text-rose-600 hover:text-rose-800 font-bold transition-colors underline decoration-dotted cursor-pointer">
                    Clear
                </button>
            </div>

            <p v-if="error" class="text-xs text-rose-600 flex items-center gap-1.5 mt-1 font-medium bg-rose-50 border border-rose-100 px-3 py-1.5 rounded-lg w-fit">
                <ShieldAlert class="h-4 w-4" /> {{ error }}
            </p>

            <!-- OTP box (visible when out for delivery) -->
            <div v-if="shipment?.status === 'out_for_delivery' && shipment?.otp_code"
                class="bg-amber-50 border border-amber-200 rounded-xl p-4 text-center w-full">
                <div class="flex items-center justify-center gap-1.5 mb-1.5">
                    <KeyRound class="h-4 w-4 text-amber-600" />
                    <span class="text-amber-700 font-bold text-xs">Delivery Verification Code</span>
                </div>
                <p class="text-2xl font-black font-mono tracking-widest text-slate-900">{{ shipment.otp_code }}</p>
                <p class="text-[11px] text-amber-700/80 mt-1">Provide this code to the rider to verify delivery.</p>
            </div>
        </div>

        <!-- Shipment Tracking Detail Panel -->
        <div v-if="shipment" class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden animate-in fade-in slide-in-from-bottom-2 duration-300">
            <!-- Status Header Banner -->
            <div class="bg-slate-50/50 p-6 border-b border-slate-200/80 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="space-y-1">
                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 font-mono">Current Status</span>
                    <div class="flex items-center gap-2">
                        <h2 class="text-lg font-bold text-slate-900 capitalize">{{ shipment.status.replace('_', ' ') }}</h2>
                        <Badge :class="getStatusBadge(shipment.status).class" class="border font-bold uppercase text-[9px] px-2 py-0.5 font-mono">
                            {{ getStatusBadge(shipment.status).label }}
                        </Badge>
                    </div>
                </div>
                <div>
                    <span class="text-[10px] uppercase font-bold tracking-wider text-slate-400 block mb-1 font-mono">Tracking Number</span>
                    <span class="font-mono text-slate-800 font-bold text-sm bg-white border border-slate-200 px-2.5 py-1 rounded shadow-4xs select-all">{{ shipment.tracking_number }}</span>
                </div>
            </div>

            <div class="p-6 space-y-8">
                <!-- Transit Timeline -->
                <div class="space-y-6">
                    <h3 class="text-xs font-bold text-slate-400 tracking-widest uppercase font-mono border-b border-slate-100 pb-3">Shipment Progress Timeline</h3>
                    
                    <!-- If Cancelled: Show single custom state -->
                    <div v-if="shipment.status === 'cancelled'" class="flex gap-4 items-start">
                        <div class="h-8 w-8 rounded-full flex items-center justify-center bg-rose-50 border border-rose-200 text-rose-600 shrink-0">
                            <ShieldAlert class="h-4.5 w-4.5" />
                        </div>
                        <div class="space-y-1">
                            <h4 class="text-sm font-bold text-rose-800">Cancelled</h4>
                            <p class="text-xs text-rose-600/80 leading-relaxed font-medium">This shipment booking was cancelled.</p>
                            <span class="text-[10px] text-slate-400 font-mono block mt-1">{{ formatTime(shipment.updated_at ?? shipment.created_at) }}</span>
                        </div>
                    </div>

                    <!-- Standard Delivery Stepper Timeline -->
                    <div v-else class="relative pl-6 border-l-2 border-slate-100 flex flex-col gap-8 ml-3">
                        <!-- Loop milestones in chronological order -->
                        <div 
                            v-for="(step, idx) in steps" 
                            :key="step.key"
                            class="relative group/step"
                        >
                            <!-- Stepper Node Connector Circle -->
                            <span 
                                class="absolute -left-[35px] top-0 flex h-6 w-6 items-center justify-center rounded-full border shadow-sm transition-all duration-300 bg-white"
                                :class="[
                                    currentStepIndex > idx ? 'bg-indigo-600 border-indigo-600 text-white' :
                                    currentStepIndex === idx ? 'bg-indigo-50 border-indigo-600 text-indigo-600 scale-110' :
                                    'border-slate-200 text-slate-300'
                                ]"
                            >
                                <component :is="step.icon" class="h-3 w-3" />
                                <span v-if="currentStepIndex === idx" class="absolute inset-0 bg-indigo-500 rounded-full animate-ping opacity-20"></span>
                            </span>

                            <!-- Stepper Step Details -->
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <h4 
                                        class="text-sm font-bold transition-colors"
                                        :class="[
                                            currentStepIndex >= idx ? 'text-slate-900' : 'text-slate-400'
                                        ]"
                                    >
                                        {{ step.label }}
                                    </h4>
                                    <span v-if="currentStepIndex > idx" class="text-[10px] text-indigo-600 font-semibold">✓ Done</span>
                                    <span v-else-if="currentStepIndex === idx" class="text-[9px] bg-indigo-600 text-white font-bold px-1.5 py-0.5 rounded-full uppercase tracking-wider font-mono">Active</span>
                                </div>
                                <p class="text-xs text-slate-500 font-normal leading-relaxed" v-if="currentStepIndex >= idx">
                                    {{ step.desc }}
                                </p>

                                <!-- Render actual transit logs matched with this status step -->
                                <div 
                                    v-if="logsByStep[step.key]?.length"
                                    class="mt-2.5 bg-slate-50 border border-slate-200/50 rounded-xl p-3.5 space-y-3 shadow-4xs"
                                >
                                    <div 
                                        v-for="log in logsByStep[step.key]"
                                        :key="log.id"
                                        class="flex justify-between items-start gap-4 text-xs group/log border-l-2 border-indigo-500/30 pl-2.5 py-0.5"
                                    >
                                        <div class="space-y-1">
                                            <div class="font-bold text-slate-800">{{ log.notes }}</div>
                                            <div class="text-[10px] text-slate-500 flex items-center gap-1 font-medium">
                                                <MapPin class="h-3 w-3 text-slate-400" /> {{ log.location }}
                                            </div>
                                        </div>
                                        <span class="text-[9px] text-slate-400 font-mono shrink-0 flex items-center gap-1 mt-0.5">
                                            <Clock class="h-2.5 w-2.5 text-indigo-400" /> {{ formatTime(log.created_at) }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Package Details Section -->
                <div class="border-t border-slate-100 pt-6">
                    <h3 class="text-xs font-bold text-slate-400 tracking-widest uppercase font-mono mb-4">Shipment Specs</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="bg-slate-50 border border-slate-200/50 p-4 rounded-xl space-y-2">
                            <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest block font-mono">Sender Info (Secured)</span>
                            <div class="font-bold text-slate-800 text-xs">{{ maskName(shipment.sender_name) }}</div>
                            <div class="text-[10px] text-slate-500 font-mono">Phone: {{ maskPhone(shipment.sender_phone) }}</div>
                        </div>

                        <div class="bg-slate-50 border border-slate-200/50 p-4 rounded-xl space-y-2">
                            <span class="text-[9px] font-extrabold text-slate-400 uppercase tracking-widest block font-mono">Recipient Info (Secured)</span>
                            <div class="font-bold text-slate-800 text-xs">{{ maskName(shipment.recipient_name) }}</div>
                            <div class="text-[10px] text-slate-500 font-mono">Phone: {{ maskPhone(shipment.recipient_phone) }}</div>
                            <div class="text-[10px] text-indigo-700 font-bold mt-1.5 flex items-center gap-1.5">
                                <MapPin class="h-3 w-3 text-indigo-500" /> Destination: {{ shipment.recipient_city }}
                            </div>
                        </div>
                    </div>
                    
                    <div class="mt-4 flex flex-wrap gap-2 text-xs">
                        <div class="bg-slate-50 border border-slate-200/50 px-3 py-2 rounded-lg flex items-center gap-1.5 font-medium text-slate-600">
                            <Weight class="h-3.5 w-3.5 text-slate-400" />
                            <span>Weight: <strong class="text-slate-800 font-mono">{{ shipment.weight }} kg</strong></span>
                        </div>
                        <div class="bg-slate-50 border border-slate-200/50 px-3 py-2 rounded-lg flex items-center gap-1.5 font-medium text-slate-600">
                            <Calendar class="h-3.5 w-3.5 text-slate-400" />
                            <span>Booked: <strong class="text-slate-800 font-mono">{{ formatTime(shipment.created_at).split(',')[0] }}</strong></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
