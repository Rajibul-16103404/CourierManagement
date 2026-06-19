<script setup lang="ts">
import { Head, Link, router, usePoll } from '@inertiajs/vue3';
import { Package, CheckCircle2, Clock, Truck, MapPin, Phone, X, KeyRound } from '@lucide/vue';
import { ref } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { pickup as pickupRoute, confirm as confirmRoute } from '@/routes/rider/deliveries';

interface Shipment {
    id: number; tracking_number: string;
    recipient_name: string; recipient_phone: string; recipient_address: string; recipient_city: string;
    sender_name: string; weight: string; type: string; delivery_mode: string;
    payment_method: string; cod_amount: string; shipping_charge: string;
    status: string; otp_code: string | null;
}
interface Paginated { data: Shipment[]; }

const props = defineProps<{
    deliveries: Paginated;
    todayCount: number;
    deliveredToday: number;
    pendingCount: number;
    filters: { status?: string };
}>();

// Live polling every 15 seconds
usePoll(15000);

const statusFilter = ref(props.filters.status ?? '');
function setFilter(s: string) {
    statusFilter.value = s;
    router.get('/rider/deliveries', { status: s }, { preserveState: true, replace: true });
}

// OTP modal
const otpModal = ref<{ shipment: Shipment | null; code: string; error: string; loading: boolean }>({
    shipment: null, code: '', error: '', loading: false,
});

function openOtpModal(shipment: Shipment) {
    otpModal.value = { shipment, code: '', error: '', loading: false };
}
function closeOtpModal() { otpModal.value.shipment = null; }

function confirmDelivery() {
    const { shipment, code } = otpModal.value;
    if (!shipment || code.length !== 6) {
        otpModal.value.error = 'Please enter the 6-digit OTP.';
        return;
    }
    otpModal.value.loading = true;
    otpModal.value.error = '';
    router.post(confirmRoute({ shipment: shipment.id }), { otp: code }, {
        onSuccess: () => closeOtpModal(),
        onError: () => {
            otpModal.value.error = 'Invalid OTP. Please try again.';
            otpModal.value.loading = false;
        },
    });
}

function markPickedUp(shipment: Shipment) {
    router.post(pickupRoute({ shipment: shipment.id }));
}

const statusColors: Record<string, string> = {
    pending: 'bg-yellow-500/10 text-yellow-600 border border-yellow-500/20',
    assigned: 'bg-blue-500/10 text-blue-500 border border-blue-500/20',
    out_for_delivery: 'bg-indigo-500/10 text-indigo-500 border border-indigo-500/20',
    delivered: 'bg-green-500/10 text-green-600 border border-green-500/20',
};
const statusLabel: Record<string, string> = {
    pending: 'Pending', assigned: 'Assigned', out_for_delivery: 'Out for Delivery', delivered: 'Delivered',
};
</script>

<template>
    <Head title="My Deliveries — Rider" />

    <!-- Mobile-first full-screen layout -->
    <div class="min-h-screen bg-background flex flex-col">

        <!-- Stats bar -->
        <div class="grid grid-cols-3 gap-px bg-border border-b border-border">
            <div class="bg-card px-4 py-4 text-center">
                <div class="text-2xl font-black text-indigo-500">{{ todayCount }}</div>
                <div class="text-xs text-muted-foreground mt-0.5">Today's</div>
            </div>
            <div class="bg-card px-4 py-4 text-center">
                <div class="text-2xl font-black text-amber-500">{{ pendingCount }}</div>
                <div class="text-xs text-muted-foreground mt-0.5">Pending</div>
            </div>
            <div class="bg-card px-4 py-4 text-center">
                <div class="text-2xl font-black text-green-500">{{ deliveredToday }}</div>
                <div class="text-xs text-muted-foreground mt-0.5">Delivered</div>
            </div>
        </div>

        <!-- Filter tabs -->
        <div class="flex gap-2 px-4 pt-4 pb-2 overflow-x-auto scrollbar-hide">
            <button v-for="[key, label] in [['', 'All'], ['assigned', 'Assigned'], ['out_for_delivery', 'Out for Delivery'], ['delivered', 'Done']]"
                :key="key"
                @click="setFilter(String(key))"
                :class="['px-3 py-1.5 rounded-full text-xs font-medium whitespace-nowrap transition-colors shrink-0',
                    statusFilter === String(key)
                        ? 'bg-indigo-600 text-white'
                        : 'bg-muted text-muted-foreground hover:bg-muted/80']">
                {{ label }}
            </button>
        </div>

        <!-- Delivery cards -->
        <div class="flex-1 px-4 pb-6 space-y-3 overflow-y-auto">
            <div v-for="delivery in deliveries.data" :key="delivery.id"
                class="rounded-2xl border border-border bg-card overflow-hidden shadow-sm">

                <!-- Header: tracking + status -->
                <div class="flex items-center justify-between px-4 pt-4 pb-2">
                    <div class="flex items-center gap-2">
                        <Package class="h-4 w-4 text-indigo-500 shrink-0" />
                        <span class="text-xs font-mono font-semibold text-indigo-500">{{ delivery.tracking_number }}</span>
                    </div>
                    <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-semibold', statusColors[delivery.status] ?? 'bg-muted text-muted-foreground']">
                        {{ statusLabel[delivery.status] ?? delivery.status }}
                    </span>
                </div>

                <!-- Recipient info -->
                <div class="px-4 pb-3 space-y-1.5">
                    <div class="flex items-start gap-2">
                        <MapPin class="h-3.5 w-3.5 text-muted-foreground mt-0.5 shrink-0" />
                        <div>
                            <p class="text-sm font-semibold">{{ delivery.recipient_name }}</p>
                            <p class="text-xs text-muted-foreground">{{ delivery.recipient_address }}, {{ delivery.recipient_city }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <Phone class="h-3.5 w-3.5 text-muted-foreground shrink-0" />
                        <a :href="`tel:${delivery.recipient_phone}`" class="text-xs text-blue-500 underline">
                            {{ delivery.recipient_phone }}
                        </a>
                    </div>
                </div>

                <!-- Parcel details row -->
                <div class="flex gap-3 px-4 pb-3">
                    <span class="text-xs bg-muted px-2 py-0.5 rounded">{{ delivery.weight }} kg</span>
                    <span class="text-xs bg-muted px-2 py-0.5 rounded capitalize">{{ delivery.delivery_mode }}</span>
                    <span :class="['text-xs px-2 py-0.5 rounded font-medium', delivery.payment_method === 'cod' ? 'bg-amber-500/10 text-amber-600' : 'bg-green-500/10 text-green-600']">
                        {{ delivery.payment_method === 'cod' ? `COD ৳${Number(delivery.cod_amount).toFixed(0)}` : 'PREPAID' }}
                    </span>
                </div>

                <!-- Action buttons -->
                <div class="px-4 pb-4 flex gap-2" v-if="delivery.status !== 'delivered' && delivery.status !== 'cancelled'">
                    <!-- Pickup button (when assigned) -->
                    <Button v-if="delivery.status === 'assigned'"
                        @click="markPickedUp(delivery)"
                        class="flex-1 h-10 bg-gradient-to-r from-blue-600 to-indigo-600 border-0 text-white text-sm font-semibold">
                        <Truck class="h-4 w-4 mr-1.5" /> Mark Picked Up
                    </Button>

                    <!-- OTP confirm (when out for delivery) -->
                    <Button v-if="delivery.status === 'out_for_delivery'"
                        @click="openOtpModal(delivery)"
                        class="flex-1 h-10 bg-gradient-to-r from-green-600 to-emerald-600 border-0 text-white text-sm font-semibold">
                        <KeyRound class="h-4 w-4 mr-1.5" /> Confirm Delivery (OTP)
                    </Button>

                    <!-- Open in maps -->
                    <Button as-child variant="outline" class="h-10 px-3 shrink-0">
                        <a :href="`https://maps.google.com/?q=${encodeURIComponent(delivery.recipient_address + ', ' + delivery.recipient_city)}`" target="_blank">
                            <MapPin class="h-4 w-4" />
                        </a>
                    </Button>
                </div>

                <!-- Delivered badge -->
                <div v-if="delivery.status === 'delivered'" class="px-4 pb-4 flex items-center gap-2 text-green-600">
                    <CheckCircle2 class="h-4 w-4" />
                    <span class="text-sm font-semibold">Delivered successfully</span>
                </div>
            </div>

            <!-- Empty state -->
            <div v-if="deliveries.data.length === 0" class="flex flex-col items-center justify-center py-16 text-center">
                <div class="p-4 rounded-full bg-muted/40 mb-4">
                    <Package class="h-8 w-8 text-muted-foreground" />
                </div>
                <p class="font-semibold text-muted-foreground">No deliveries found</p>
                <p class="text-sm text-muted-foreground/70 mt-1">Check back later for new assignments</p>
            </div>
        </div>
    </div>

    <!-- OTP Modal -->
    <Teleport to="body">
        <div v-if="otpModal.shipment" class="fixed inset-0 z-50 flex items-end sm:items-center justify-center">
            <div class="absolute inset-0 bg-black/60 backdrop-blur-sm" @click="closeOtpModal" />
            <div class="relative w-full max-w-sm mx-4 mb-4 sm:mb-0 bg-card rounded-2xl border border-border p-6 shadow-2xl">
                <!-- Header -->
                <div class="flex items-center justify-between mb-5">
                    <div>
                        <h3 class="text-lg font-bold">Confirm Delivery</h3>
                        <p class="text-xs text-muted-foreground mt-0.5">{{ otpModal.shipment.tracking_number }}</p>
                    </div>
                    <button @click="closeOtpModal" class="p-1.5 rounded-full hover:bg-muted transition-colors">
                        <X class="h-4 w-4" />
                    </button>
                </div>

                <!-- Recipient summary -->
                <div class="bg-muted/40 rounded-xl p-3 mb-5">
                    <p class="font-semibold text-sm">{{ otpModal.shipment.recipient_name }}</p>
                    <p class="text-xs text-muted-foreground">{{ otpModal.shipment.recipient_address }}</p>
                    <p class="text-xs text-indigo-500 font-medium mt-1">
                        {{ otpModal.shipment.payment_method === 'cod' ? `Collect ৳${Number(otpModal.shipment.cod_amount).toFixed(0)} COD` : 'Prepaid — no collection' }}
                    </p>
                </div>

                <!-- OTP input -->
                <div class="space-y-2 mb-5">
                    <label class="text-sm font-medium">Enter 6-Digit OTP from Customer</label>
                    <Input
                        v-model="otpModal.code"
                        type="text"
                        inputmode="numeric"
                        maxlength="6"
                        placeholder="000000"
                        class="text-center text-2xl font-mono tracking-[0.5em] h-14 border-2 focus:border-indigo-500"
                        autofocus
                    />
                    <p v-if="otpModal.error" class="text-xs text-destructive font-medium">{{ otpModal.error }}</p>
                    <p class="text-xs text-muted-foreground">Ask the customer for their delivery OTP shown on the tracking page.</p>
                </div>

                <!-- Buttons -->
                <div class="flex gap-3">
                    <Button variant="outline" class="flex-1" @click="closeOtpModal">Cancel</Button>
                    <Button @click="confirmDelivery" :disabled="otpModal.loading || otpModal.code.length !== 6"
                        class="flex-1 bg-gradient-to-r from-green-600 to-emerald-600 border-0 text-white font-semibold">
                        <CheckCircle2 class="h-4 w-4 mr-1.5" />
                        {{ otpModal.loading ? 'Verifying...' : 'Confirm' }}
                    </Button>
                </div>
            </div>
        </div>
    </Teleport>
</template>
