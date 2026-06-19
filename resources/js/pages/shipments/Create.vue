<script setup lang="ts">
import { computed, ref } from 'vue';
import { Head, useForm, usePage, router } from '@inertiajs/vue3';
import { store as shipmentStore, index as shipmentIndex } from '@/actions/App/Http/Controllers/ShipmentController';
import {
    ArrowLeft,
    ArrowRight,
    CheckCircle2,
    Sparkles,
    Scale,
    Compass,
    Landmark,
    User,
    MapPin,
    Package,
    ClipboardList,
} from '@lucide/vue';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Select, SelectContent, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';

defineOptions({
    layout: AppLayout,
});

const page = usePage();
const authUser = computed(() => page.props.auth.user as { name: string; email: string } | null);

// ── Stepper state ────────────────────────────────────────────────────────────
const currentStep = ref(1);
const totalSteps = 4;

const steps = [
    { id: 1, label: 'Sender',    icon: User },
    { id: 2, label: 'Recipient', icon: MapPin },
    { id: 3, label: 'Parcel',    icon: Package },
    { id: 4, label: 'Review',    icon: ClipboardList },
];

// ── Form ─────────────────────────────────────────────────────────────────────
const isCustomer = computed(() => (page.props.auth.user as any)?.role === 'customer');
const bookingRole = ref<'sender' | 'receiver'>('sender');

const form = useForm({
    sender_name:          (page.props.auth.user as any)?.name  || '',
    sender_phone:         (page.props.auth.user as any)?.phone || '',
    sender_address:       '',
    sender_email:         (page.props.auth.user as any)?.email || '',
    recipient_name:       '',
    recipient_phone:      '',
    recipient_address:    '',
    recipient_city:       'Dhaka',
    recipient_postal_code:'',
    weight:               0.5,
    type:                 'parcel',
    delivery_mode:        'standard',
    payment_method:       'prepaid',
    cod_amount:           0,
    notes:                '',
});

function selectBookingRole(role: 'sender' | 'receiver') {
    bookingRole.value = role;
    if (role === 'sender') {
        form.sender_name = (page.props.auth.user as any)?.name || '';
        form.sender_email = (page.props.auth.user as any)?.email || '';
        form.sender_phone = (page.props.auth.user as any)?.phone || '';
        
        // Reset recipient
        form.recipient_name = '';
        form.recipient_phone = '';
        form.recipient_address = '';
    } else {
        form.recipient_name = (page.props.auth.user as any)?.name || '';
        form.recipient_phone = (page.props.auth.user as any)?.phone || '';
        
        // Reset sender
        form.sender_name = '';
        form.sender_phone = '';
        form.sender_email = '';
        form.sender_address = '';
    }
}

// ── Computed ─────────────────────────────────────────────────────────────────
const calculatedCharge = computed(() => {
    const baseCharges = { standard: 60.0, express: 120.0, overnight: 250.0 };
    const base = baseCharges[form.delivery_mode as 'standard' | 'express' | 'overnight'] || 60.0;
    const extraCharge = form.weight > 1.0 ? Math.ceil(form.weight - 1.0) * 40.0 : 0;
    return base + extraCharge;
});

const deliveryModeLabel = computed(() => {
    const labels: Record<string, string> = { standard: 'Standard (3–5 Days)', express: 'Express (1–2 Days)', overnight: 'Overnight (Next Morning)' };
    return labels[form.delivery_mode] || form.delivery_mode;
});

const parcelTypeLabel = computed(() => {
    const labels: Record<string, string> = { document: 'Document', parcel: 'Standard Parcel', box: 'Heavy Box / Cargo' };
    return labels[form.type] || form.type;
});

// ── Step validation ───────────────────────────────────────────────────────────
function validateStep(step: number): boolean {
    if (step === 1) {
        return !!(form.sender_name.trim() && form.sender_phone.trim() && form.sender_address.trim());
    }
    if (step === 2) {
        return !!(form.recipient_name.trim() && form.recipient_phone.trim() && form.recipient_address.trim() && form.recipient_city);
    }
    if (step === 3) {
        return form.weight > 0;
    }
    return true;
}

const stepErrors = ref<Record<number, string>>({});
// Track whether user has attempted to proceed from each step
const attempted = ref<Set<number>>(new Set());

/** Returns red-border class when the field value is empty after an attempt */
function fieldErr(value: string | number, step: number): string {
    if (!attempted.value.has(step)) return '';
    const empty = typeof value === 'string' ? !value.trim() : value <= 0;
    return empty ? '!border-destructive focus-visible:!ring-destructive/40' : '';
}

/** Returns red-border class for Select triggers */
function selectErr(value: string, step: number): string {
    if (!attempted.value.has(step)) return '';
    return !value ? '!border-destructive' : '';
}

function nextStep() {
    if (!validateStep(currentStep.value)) {
        attempted.value = new Set([...attempted.value, currentStep.value]);
        stepErrors.value[currentStep.value] = 'Please fill in all required fields before continuing.';
        return;
    }
    stepErrors.value = {};
    if (currentStep.value < totalSteps) {
        currentStep.value++;
    }
}

function prevStep() {
    stepErrors.value = {};
    if (currentStep.value > 1) {
        currentStep.value--;
    } else {
        router.visit(shipmentIndex.url());
    }
}

function goToStep(step: number) {
    // Only allow jumping to already-completed steps
    if (step < currentStep.value) {
        stepErrors.value = {};
        currentStep.value = step;
    }
}

// ── Submit ────────────────────────────────────────────────────────────────────
const submit = () => {
    form.post(shipmentStore.url(), {
        onError: (errors) => {
            console.error('Shipment booking errors:', errors);
        },
    });
};
</script>

<template>
    <Head title="Book Shipment" />

    <div class="flex flex-1 flex-col gap-0 p-6 w-full">

        <!-- ── Stepper indicators ── -->
        <div class="mb-8 max-w-2xl mx-auto w-full">
            <div class="flex items-center justify-between relative">
                <!-- Connecting line -->
                <div class="absolute top-5 left-0 right-0 h-px bg-border/60 -z-0 mx-10" />
                <div
                    class="absolute top-5 left-0 h-px bg-indigo-500 -z-0 mx-10 transition-all duration-500"
                    :style="{ width: `calc(${((currentStep - 1) / (totalSteps - 1)) * 100}% - 1.25rem)` }"
                />

                <div v-for="step in steps" :key="step.id" class="flex flex-col items-center gap-2 z-10">
                    <button
                        type="button"
                        :disabled="step.id >= currentStep"
                        class="flex h-10 w-10 items-center justify-center rounded-full border-2 transition-all duration-300 font-bold text-xs"
                        :class="{
                            'bg-indigo-600 border-indigo-600 text-white shadow-lg shadow-indigo-500/30 scale-110': step.id === currentStep,
                            'bg-indigo-500 border-indigo-500 text-white cursor-pointer hover:bg-indigo-400': step.id < currentStep,
                            'bg-background border-border text-muted-foreground': step.id > currentStep,
                        }"
                        @click="goToStep(step.id)"
                    >
                        <CheckCircle2 v-if="step.id < currentStep" class="h-5 w-5" />
                        <component :is="step.icon" v-else class="h-4 w-4" />
                    </button>
                    <span
                        class="text-xs font-semibold transition-colors duration-300"
                        :class="{
                            'text-indigo-600 dark:text-indigo-400': step.id === currentStep,
                            'text-muted-foreground': step.id !== currentStep,
                        }"
                    >
                        {{ step.label }}
                    </span>
                </div>
            </div>
        </div>

        <!-- ── Step error banner ── -->
        <div
            v-if="stepErrors[currentStep]"
            class="mb-4 rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive font-medium"
        >
            {{ stepErrors[currentStep] }}
        </div>

        <!-- ─────────────────────────────────────────────────── -->
        <!-- STEP 1 – Sender Information                        -->
        <!-- ─────────────────────────────────────────────────── -->
        <Card v-if="currentStep === 1" class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
            <CardHeader class="pb-3 border-b border-border/50">
                <CardTitle class="text-base flex items-center gap-2 text-foreground">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-500 text-[10px] font-bold text-white shadow-sm shadow-indigo-500/20">1</span>
                    Sender Information
                </CardTitle>
                <CardDescription class="text-xs">Details of the person booking / sending the parcel.</CardDescription>
            </CardHeader>
            <CardContent class="grid gap-4 sm:grid-cols-2 pt-4">
                <!-- Customer booking role toggle -->
                <div v-if="isCustomer" class="sm:col-span-2 flex border-b border-border pb-3 mb-2 gap-4">
                    <button 
                        type="button"
                        @click="selectBookingRole('sender')"
                        class="px-4 py-2 text-xs font-bold border-b-2 transition-all cursor-pointer"
                        :class="[bookingRole === 'sender' ? 'border-indigo-650 text-indigo-605 dark:border-indigo-500 dark:text-indigo-400 font-extrabold' : 'border-transparent text-muted-foreground hover:text-foreground']"
                    >
                        I am the Sender
                    </button>
                    <button 
                        type="button"
                        @click="selectBookingRole('receiver')"
                        class="px-4 py-2 text-xs font-bold border-b-2 transition-all cursor-pointer"
                        :class="[bookingRole === 'receiver' ? 'border-indigo-650 text-indigo-605 dark:border-indigo-500 dark:text-indigo-400 font-extrabold' : 'border-transparent text-muted-foreground hover:text-foreground']"
                    >
                        I am the Receiver
                    </button>
                </div>

                <div class="grid gap-1.5">
                    <Label for="sender_name" class="text-xs font-semibold text-muted-foreground">Sender Name <span class="text-destructive">*</span></Label>
                    <Input id="sender_name" v-model="form.sender_name" placeholder="Full name" :class="['h-9.5 text-sm dark:bg-input/20 border-border', fieldErr(form.sender_name, 1)]" />
                    <span v-if="form.errors.sender_name" class="text-[11px] text-destructive font-medium">{{ form.errors.sender_name }}</span>
                </div>
                <div class="grid gap-1.5">
                    <Label for="sender_phone" class="text-xs font-semibold text-muted-foreground">Sender Phone <span class="text-destructive">*</span></Label>
                    <Input id="sender_phone" v-model="form.sender_phone" placeholder="Phone number" :class="['h-9.5 text-sm dark:bg-input/20 border-border', fieldErr(form.sender_phone, 1)]" />
                    <span v-if="form.errors.sender_phone" class="text-[11px] text-destructive font-medium">{{ form.errors.sender_phone }}</span>
                </div>
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="sender_email" class="text-xs font-semibold text-muted-foreground">Sender Email <span class="text-muted-foreground/60 font-normal">(Optional)</span></Label>
                    <Input id="sender_email" v-model="form.sender_email" placeholder="Email address" type="email" class="h-9.5 text-sm dark:bg-input/20 border-border" />
                    <span v-if="form.errors.sender_email" class="text-[11px] text-destructive font-medium">{{ form.errors.sender_email }}</span>
                </div>
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="sender_address" class="text-xs font-semibold text-muted-foreground">Pickup Address <span class="text-destructive">*</span></Label>
                    <textarea
                        id="sender_address"
                        v-model="form.sender_address"
                        placeholder="Full pickup address, street, house number, area"
                        :class="['placeholder:text-muted-foreground dark:bg-input/35 border-border w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-sm shadow-2xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] min-h-[75px]', fieldErr(form.sender_address, 1)]"
                    />
                    <span v-if="form.errors.sender_address" class="text-[11px] text-destructive font-medium">{{ form.errors.sender_address }}</span>
                </div>
            </CardContent>
        </Card>

        <!-- ─────────────────────────────────────────────────── -->
        <!-- STEP 2 – Recipient Information                     -->
        <!-- ─────────────────────────────────────────────────── -->
        <Card v-else-if="currentStep === 2" class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
            <CardHeader class="pb-3 border-b border-border/50">
                <CardTitle class="text-base flex items-center gap-2 text-foreground">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-500 text-[10px] font-bold text-white shadow-sm shadow-indigo-500/20">2</span>
                    Recipient Information
                </CardTitle>
                <CardDescription class="text-xs">Details of the person receiving the parcel.</CardDescription>
            </CardHeader>
            <CardContent class="grid gap-4 sm:grid-cols-2 pt-4">
                <div class="grid gap-1.5">
                    <Label for="recipient_name" class="text-xs font-semibold text-muted-foreground">Recipient Name <span class="text-destructive">*</span></Label>
                    <Input id="recipient_name" v-model="form.recipient_name" placeholder="Full name" :class="['h-9.5 text-sm dark:bg-input/20 border-border', fieldErr(form.recipient_name, 2)]" />
                    <span v-if="form.errors.recipient_name" class="text-[11px] text-destructive font-medium">{{ form.errors.recipient_name }}</span>
                </div>
                <div class="grid gap-1.5">
                    <Label for="recipient_phone" class="text-xs font-semibold text-muted-foreground">Recipient Phone <span class="text-destructive">*</span></Label>
                    <Input id="recipient_phone" v-model="form.recipient_phone" placeholder="Phone number" :class="['h-9.5 text-sm dark:bg-input/20 border-border', fieldErr(form.recipient_phone, 2)]" />
                    <span v-if="form.errors.recipient_phone" class="text-[11px] text-destructive font-medium">{{ form.errors.recipient_phone }}</span>
                </div>
                <div class="grid gap-1.5">
                    <Label for="recipient_city" class="text-xs font-semibold text-muted-foreground">Recipient City <span class="text-destructive">*</span></Label>
                    <Select v-model="form.recipient_city">
                        <SelectTrigger :class="['h-9.5 dark:bg-input/20 border-border text-sm', selectErr(form.recipient_city, 2)]">
                            <SelectValue placeholder="Select city" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="Dhaka">Dhaka</SelectItem>
                            <SelectItem value="Chittagong">Chittagong</SelectItem>
                            <SelectItem value="Sylhet">Sylhet</SelectItem>
                            <SelectItem value="Khulna">Khulna</SelectItem>
                            <SelectItem value="Rajshahi">Rajshahi</SelectItem>
                            <SelectItem value="Barisal">Barisal</SelectItem>
                            <SelectItem value="Rangpur">Rangpur</SelectItem>
                            <SelectItem value="Mymensingh">Mymensingh</SelectItem>
                        </SelectContent>
                    </Select>
                    <span v-if="form.errors.recipient_city" class="text-[11px] text-destructive font-medium">{{ form.errors.recipient_city }}</span>
                </div>
                <div class="grid gap-1.5">
                    <Label for="recipient_postal_code" class="text-xs font-semibold text-muted-foreground">Postal Code <span class="text-muted-foreground/60 font-normal">(Optional)</span></Label>
                    <Input id="recipient_postal_code" v-model="form.recipient_postal_code" placeholder="e.g. 1209" class="h-9.5 text-sm dark:bg-input/20 border-border" />
                    <span v-if="form.errors.recipient_postal_code" class="text-[11px] text-destructive font-medium">{{ form.errors.recipient_postal_code }}</span>
                </div>
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="recipient_address" class="text-xs font-semibold text-muted-foreground">Delivery Address <span class="text-destructive">*</span></Label>
                    <textarea
                        id="recipient_address"
                        v-model="form.recipient_address"
                        placeholder="Full delivery address, street, house number, landmarks"
                        :class="['placeholder:text-muted-foreground dark:bg-input/35 border-border w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-sm shadow-2xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] min-h-[75px]', fieldErr(form.recipient_address, 2)]"
                    />
                    <span v-if="form.errors.recipient_address" class="text-[11px] text-destructive font-medium">{{ form.errors.recipient_address }}</span>
                </div>
            </CardContent>
        </Card>

        <!-- ─────────────────────────────────────────────────── -->
        <!-- STEP 3 – Parcel Specification                      -->
        <!-- ─────────────────────────────────────────────────── -->
        <Card v-else-if="currentStep === 3" class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
            <CardHeader class="pb-3 border-b border-border/50">
                <CardTitle class="text-base flex items-center gap-2 text-foreground">
                    <span class="flex h-6 w-6 items-center justify-center rounded-full bg-indigo-500 text-[10px] font-bold text-white shadow-sm shadow-indigo-500/20">3</span>
                    Parcel Specification
                </CardTitle>
                <CardDescription class="text-xs">Weights, sizes, and package properties.</CardDescription>
            </CardHeader>
            <CardContent class="grid gap-4 sm:grid-cols-2 pt-4">
                <div class="grid gap-1.5">
                    <Label for="weight" class="text-xs font-semibold text-muted-foreground">Weight (kg) <span class="text-destructive">*</span></Label>
                    <Input id="weight" type="number" step="0.1" min="0.1" v-model.number="form.weight" :class="['h-9.5 text-sm dark:bg-input/20 border-border', fieldErr(form.weight, 3)]" />
                    <span v-if="form.errors.weight" class="text-[11px] text-destructive font-medium">{{ form.errors.weight }}</span>
                </div>
                <div class="grid gap-1.5">
                    <Label for="type" class="text-xs font-semibold text-muted-foreground">Parcel Type</Label>
                    <Select v-model="form.type">
                        <SelectTrigger class="h-9.5 dark:bg-input/20 border-border text-sm">
                            <SelectValue placeholder="Select type" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="document">Document (Letter / Envelopes)</SelectItem>
                            <SelectItem value="parcel">Standard Parcel (Bag / Box under 5kg)</SelectItem>
                            <SelectItem value="box">Heavy Box / Cargo (Above 5kg)</SelectItem>
                        </SelectContent>
                    </Select>
                    <span v-if="form.errors.type" class="text-[11px] text-destructive font-medium">{{ form.errors.type }}</span>
                </div>
                <div class="grid gap-1.5">
                    <Label for="delivery_mode" class="text-xs font-semibold text-muted-foreground">Delivery Speed</Label>
                    <Select v-model="form.delivery_mode">
                        <SelectTrigger class="h-9.5 dark:bg-input/20 border-border text-sm">
                            <SelectValue placeholder="Select speed" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="standard">Standard (3–5 Days)</SelectItem>
                            <SelectItem value="express">Express (1–2 Days)</SelectItem>
                            <SelectItem value="overnight">Overnight (Next Morning)</SelectItem>
                        </SelectContent>
                    </Select>
                    <span v-if="form.errors.delivery_mode" class="text-[11px] text-destructive font-medium">{{ form.errors.delivery_mode }}</span>
                </div>
                <div class="grid gap-1.5">
                    <Label for="payment_method" class="text-xs font-semibold text-muted-foreground">Payment Method</Label>
                    <Select v-model="form.payment_method">
                        <SelectTrigger class="h-9.5 dark:bg-input/20 border-border text-sm">
                            <SelectValue placeholder="Select payment" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="prepaid">Prepaid (Sender Paid)</SelectItem>
                            <SelectItem value="cod">Cash on Delivery (COD)</SelectItem>
                        </SelectContent>
                    </Select>
                    <span v-if="form.errors.payment_method" class="text-[11px] text-destructive font-medium">{{ form.errors.payment_method }}</span>
                </div>
                <div v-if="form.payment_method === 'cod'" class="grid gap-1.5 sm:col-span-2">
                    <Label for="cod_amount" class="text-xs font-semibold text-muted-foreground">Collect COD Amount (BDT) <span class="text-destructive">*</span></Label>
                    <Input id="cod_amount" type="number" min="0" v-model.number="form.cod_amount" class="h-9.5 text-sm dark:bg-input/20 border-border font-mono font-bold" />
                    <span v-if="form.errors.cod_amount" class="text-[11px] text-destructive font-medium">{{ form.errors.cod_amount }}</span>
                </div>
                <div class="grid gap-1.5 sm:col-span-2">
                    <Label for="notes" class="text-xs font-semibold text-muted-foreground">Delivery Notes <span class="text-muted-foreground/60 font-normal">(Optional)</span></Label>
                    <textarea
                        id="notes"
                        v-model="form.notes"
                        placeholder="Describe items, instructions for rider, gate codes, etc."
                        class="placeholder:text-muted-foreground dark:bg-input/35 border-border w-full min-w-0 rounded-md border bg-transparent px-3 py-2 text-sm shadow-2xs transition-[color,box-shadow] outline-none disabled:cursor-not-allowed disabled:opacity-50 focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] min-h-[75px]"
                    />
                    <span v-if="form.errors.notes" class="text-[11px] text-destructive font-medium">{{ form.errors.notes }}</span>
                </div>

                <!-- Live charge preview inside parcel step -->
                <div class="sm:col-span-2 bg-indigo-500/10 dark:bg-indigo-950/60 p-4 rounded-lg flex items-center justify-between border border-indigo-200/50 dark:border-indigo-800/40 shadow-2xs mt-2">
                    <div class="flex items-center gap-2 text-indigo-700 dark:text-indigo-300 text-sm font-semibold">
                        <Scale class="h-4 w-4" />
                        Estimated Delivery Charge
                    </div>
                    <span class="text-2xl font-black text-indigo-600 dark:text-indigo-400 font-mono">{{ calculatedCharge.toFixed(2) }} BDT</span>
                </div>
            </CardContent>
        </Card>

        <!-- ─────────────────────────────────────────────────── -->
        <!-- STEP 4 – Review & Confirm                          -->
        <!-- ─────────────────────────────────────────────────── -->
        <div v-else-if="currentStep === 4" class="flex flex-col gap-4">
            <!-- Sender summary -->
            <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                <CardHeader class="pb-3 border-b border-border/50">
                    <CardTitle class="text-sm flex items-center gap-2 text-foreground">
                        <User class="h-4 w-4 text-indigo-500" /> Sender
                    </CardTitle>
                </CardHeader>
                <CardContent class="pt-4 grid sm:grid-cols-2 gap-y-2 gap-x-6 text-sm">
                    <div><span class="text-muted-foreground text-xs block">Name</span><span class="font-semibold">{{ form.sender_name }}</span></div>
                    <div><span class="text-muted-foreground text-xs block">Phone</span><span class="font-semibold">{{ form.sender_phone }}</span></div>
                    <div v-if="form.sender_email"><span class="text-muted-foreground text-xs block">Email</span><span class="font-semibold">{{ form.sender_email }}</span></div>
                    <div class="sm:col-span-2"><span class="text-muted-foreground text-xs block">Pickup Address</span><span class="font-semibold">{{ form.sender_address }}</span></div>
                </CardContent>
            </Card>

            <!-- Recipient summary -->
            <Card class="border-border/70 bg-card/45 backdrop-blur-md shadow-xs">
                <CardHeader class="pb-3 border-b border-border/50">
                    <CardTitle class="text-sm flex items-center gap-2 text-foreground">
                        <MapPin class="h-4 w-4 text-indigo-500" /> Recipient
                    </CardTitle>
                </CardHeader>
                <CardContent class="pt-4 grid sm:grid-cols-2 gap-y-2 gap-x-6 text-sm">
                    <div><span class="text-muted-foreground text-xs block">Name</span><span class="font-semibold">{{ form.recipient_name }}</span></div>
                    <div><span class="text-muted-foreground text-xs block">Phone</span><span class="font-semibold">{{ form.recipient_phone }}</span></div>
                    <div><span class="text-muted-foreground text-xs block">City</span><span class="font-semibold">{{ form.recipient_city }}</span></div>
                    <div v-if="form.recipient_postal_code"><span class="text-muted-foreground text-xs block">Postal Code</span><span class="font-semibold">{{ form.recipient_postal_code }}</span></div>
                    <div class="sm:col-span-2"><span class="text-muted-foreground text-xs block">Delivery Address</span><span class="font-semibold">{{ form.recipient_address }}</span></div>
                </CardContent>
            </Card>

            <!-- Parcel & Cost summary -->
            <Card class="border-indigo-200 dark:border-indigo-900 bg-gradient-to-br from-indigo-500/10 via-purple-500/5 to-transparent backdrop-blur-md shadow-sm">
                <CardHeader class="border-b border-indigo-100 dark:border-indigo-900/60 pb-3">
                    <CardTitle class="text-indigo-900 dark:text-indigo-200 flex items-center gap-2 text-sm">
                        <Sparkles class="h-4 w-4 text-indigo-500 animate-pulse" />
                        Booking Summary &amp; Cost Breakdown
                    </CardTitle>
                </CardHeader>
                <CardContent class="grid gap-3 text-xs pt-4">
                    <div class="flex justify-between pb-1.5 border-b border-indigo-100/50 dark:border-indigo-950/40">
                        <span class="text-indigo-800/80 dark:text-indigo-300/80 flex items-center gap-1"><Package class="h-3.5 w-3.5" /> Parcel Type:</span>
                        <span class="font-bold text-indigo-950 dark:text-indigo-100">{{ parcelTypeLabel }}</span>
                    </div>
                    <div class="flex justify-between pb-1.5 border-b border-indigo-100/50 dark:border-indigo-950/40">
                        <span class="text-indigo-800/80 dark:text-indigo-300/80 flex items-center gap-1"><Compass class="h-3.5 w-3.5" /> Delivery Mode:</span>
                        <span class="font-bold text-indigo-950 dark:text-indigo-100">{{ deliveryModeLabel }}</span>
                    </div>
                    <div class="flex justify-between pb-1.5 border-b border-indigo-100/50 dark:border-indigo-950/40">
                        <span class="text-indigo-800/80 dark:text-indigo-300/80 flex items-center gap-1"><Scale class="h-3.5 w-3.5" /> Weight:</span>
                        <span class="font-bold text-indigo-950 dark:text-indigo-100">{{ form.weight }} kg</span>
                    </div>
                    <div class="flex justify-between pb-1.5 border-b border-indigo-100/50 dark:border-indigo-950/40">
                        <span class="text-indigo-800/80 dark:text-indigo-300/80 flex items-center gap-1"><Landmark class="h-3.5 w-3.5" /> Payment:</span>
                        <span class="font-bold uppercase text-indigo-950 dark:text-indigo-100">{{ form.payment_method }}</span>
                    </div>
                    <div v-if="form.payment_method === 'cod'" class="flex justify-between pb-1.5 border-b border-indigo-100/50 dark:border-indigo-950/40">
                        <span class="text-indigo-800/80 dark:text-indigo-300/80">COD to Collect:</span>
                        <span class="font-bold text-indigo-950 dark:text-indigo-100 font-mono">{{ form.cod_amount.toFixed(2) }} BDT</span>
                    </div>
                    <div v-if="form.notes" class="pb-1.5 border-b border-indigo-100/50 dark:border-indigo-950/40">
                        <span class="text-indigo-800/80 dark:text-indigo-300/80 block mb-1">Notes:</span>
                        <span class="font-medium text-indigo-950 dark:text-indigo-100">{{ form.notes }}</span>
                    </div>

                    <!-- Total charge -->
                    <div class="bg-indigo-500/10 dark:bg-indigo-950/60 p-4 rounded-lg flex flex-col gap-1 items-center mt-1 border border-indigo-200/50 dark:border-indigo-800/40 shadow-2xs">
                        <span class="text-[10px] uppercase tracking-wider text-indigo-600 dark:text-indigo-400 font-extrabold">Delivery Charge</span>
                        <span class="text-4xl font-black text-indigo-600 dark:text-indigo-400 font-mono">{{ calculatedCharge.toFixed(2) }} BDT</span>
                        <span class="text-[9px] text-slate-500 text-center mt-1">First 1 kg included · BDT 40 per extra kg</span>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- ── Server validation errors on Review step ── -->
        <div
            v-if="currentStep === 4 && form.hasErrors"
            class="mt-4 rounded-lg border border-destructive/30 bg-destructive/10 px-4 py-3 text-sm text-destructive font-medium space-y-1"
        >
            <p class="font-semibold">Please fix the following errors:</p>
            <ul class="list-disc list-inside space-y-0.5">
                <li v-for="(error, field) in form.errors" :key="field">
                    <span class="capitalize">{{ String(field).replace(/_/g, ' ') }}</span>: {{ error }}
                </li>
            </ul>
        </div>

        <!-- ── Navigation buttons ── -->
        <div class="flex items-center justify-between mt-6 pt-4 border-t border-border/50">
            <Button
                v-if="currentStep > 1"
                variant="outline"
                class="gap-2 cursor-pointer"
                type="button"
                @click="prevStep"
            >
                <ArrowLeft class="h-4 w-4" />
                Back
            </Button>
            <div v-else />

            <!-- Next / Submit -->
            <Button
                v-if="currentStep < totalSteps"
                class="gap-2 bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white font-bold cursor-pointer shadow-md hover:shadow-indigo-500/25 transition-all hover:scale-[1.01]"
                type="button"
                @click="nextStep"
            >
                Continue
                <ArrowRight class="h-4 w-4" />
            </Button>

            <Button
                v-else
                class="gap-2 bg-indigo-600 hover:bg-indigo-700 dark:bg-indigo-500 dark:hover:bg-indigo-600 text-white font-bold cursor-pointer shadow-md hover:shadow-indigo-500/25 transition-all hover:scale-[1.01]"
                type="button"
                :disabled="form.processing"
                @click="submit"
            >
                <Sparkles class="h-4 w-4" />
                {{ form.processing ? 'Booking Shipment…' : 'Confirm & Book' }}
            </Button>
        </div>

    </div>
</template>
