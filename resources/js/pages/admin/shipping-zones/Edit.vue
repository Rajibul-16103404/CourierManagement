<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import InputError from '@/components/InputError.vue';
import { update, index } from '@/routes/admin/shipping-zones';

interface ShippingZone {
    id: number;
    origin_city: string;
    destination_city: string;
    base_rate: string | number;
    per_kg_rate: string | number;
    express_multiplier: string | number;
    overnight_multiplier: string | number;
    is_active: boolean;
}

const props = defineProps<{
    zone: ShippingZone;
    cities: string[];
}>();

const form = useForm({
    base_rate: typeof props.zone.base_rate === 'string' ? parseFloat(props.zone.base_rate) : props.zone.base_rate,
    per_kg_rate: typeof props.zone.per_kg_rate === 'string' ? parseFloat(props.zone.per_kg_rate) : props.zone.per_kg_rate,
    express_multiplier: typeof props.zone.express_multiplier === 'string' ? parseFloat(props.zone.express_multiplier) : props.zone.express_multiplier,
    overnight_multiplier: typeof props.zone.overnight_multiplier === 'string' ? parseFloat(props.zone.overnight_multiplier) : props.zone.overnight_multiplier,
    is_active: props.zone.is_active,
});

const submit = () => {
    form.put(update({ shippingZone: props.zone.id }));
};
</script>

<template>
    <Head title="Edit Shipping Zone" />
    <div class="flex flex-col gap-6 p-6 max-w-xl">
        <div>
            <h1 class="text-2xl font-bold">Edit Shipping Zone</h1>
            <p class="text-sm text-muted-foreground mt-1">Configure delivery fee rates for a route</p>
        </div>
        <form @submit.prevent="submit" class="space-y-4 bg-card rounded-xl border border-border p-6">
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5 opacity-60">
                    <Label>Origin City</Label>
                    <Input disabled :value="zone.origin_city" />
                </div>
                <div class="space-y-1.5 opacity-60">
                    <Label>Destination City</Label>
                    <Input disabled :value="zone.destination_city" />
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label>Base Rate (৳) <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" v-model.number="form.base_rate" />
                    <InputError :message="form.errors.base_rate" />
                    <p class="text-xs text-muted-foreground">Standard price for first 1 kg</p>
                </div>
                <div class="space-y-1.5">
                    <Label>Per KG Rate (৳) <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" v-model.number="form.per_kg_rate" />
                    <InputError :message="form.errors.per_kg_rate" />
                    <p class="text-xs text-muted-foreground">Additional charge per kg above 1 kg</p>
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label>Express Multiplier <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" min="1" v-model.number="form.express_multiplier" />
                    <InputError :message="form.errors.express_multiplier" />
                    <p class="text-xs text-muted-foreground">e.g. 1.8 = Express is 1.8× standard</p>
                </div>
                <div class="space-y-1.5">
                    <Label>Overnight Multiplier <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" min="1" v-model.number="form.overnight_multiplier" />
                    <InputError :message="form.errors.overnight_multiplier" />
                    <p class="text-xs text-muted-foreground">e.g. 3.5 = Overnight is 3.5× standard</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" id="active" v-model="form.is_active" class="rounded" />
                <Label for="active" class="cursor-pointer">Active zone</Label>
            </div>
            <div class="flex gap-3 pt-2">
                <Button type="submit" :disabled="form.processing"
                    class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 border-0 cursor-pointer">
                    <Spinner v-if="form.processing" class="mr-2" /> Save Changes
                </Button>
                <Button type="button" variant="outline" @click="router.visit(index())" class="cursor-pointer">Cancel</Button>
            </div>
        </form>
    </div>
</template>
