<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import InputError from '@/components/InputError.vue';
import { store, index } from '@/routes/admin/shipping-zones';

const props = defineProps<{ cities: string[] }>();

const form = useForm({
    origin_city: '', destination_city: '',
    base_rate: 60, per_kg_rate: 20,
    express_multiplier: 1.80, overnight_multiplier: 3.50,
    is_active: true,
});
</script>

<template>
    <Head title="Add Shipping Zone" />
    <div class="flex flex-col gap-6 p-6 max-w-xl">
        <div>
            <h1 class="text-2xl font-bold">Add Shipping Zone</h1>
            <p class="text-sm text-muted-foreground mt-1">Configure delivery fee for a route</p>
        </div>
        <form @submit.prevent="form.post(store())" class="space-y-4 bg-card rounded-xl border border-border p-6">
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label>Origin City <span class="text-destructive">*</span></Label>
                    <select v-model="form.origin_city" class="w-full px-3 py-2 rounded-md border border-border bg-background text-sm h-10">
                        <option value="">— Select —</option>
                        <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
                    </select>
                    <InputError :message="form.errors.origin_city" />
                </div>
                <div class="space-y-1.5">
                    <Label>Destination City <span class="text-destructive">*</span></Label>
                    <select v-model="form.destination_city" class="w-full px-3 py-2 rounded-md border border-border bg-background text-sm h-10">
                        <option value="">— Select —</option>
                        <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
                    </select>
                    <InputError :message="form.errors.destination_city" />
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label>Base Rate (৳) <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" v-model.number="form.base_rate" />
                    <p class="text-xs text-muted-foreground">Standard price for first 1 kg</p>
                </div>
                <div class="space-y-1.5">
                    <Label>Per KG Rate (৳) <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" v-model.number="form.per_kg_rate" />
                    <p class="text-xs text-muted-foreground">Additional charge per kg above 1 kg</p>
                </div>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label>Express Multiplier <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" min="1" v-model.number="form.express_multiplier" />
                    <p class="text-xs text-muted-foreground">e.g. 1.8 = Express is 1.8× standard</p>
                </div>
                <div class="space-y-1.5">
                    <Label>Overnight Multiplier <span class="text-destructive">*</span></Label>
                    <Input type="number" step="0.01" min="1" v-model.number="form.overnight_multiplier" />
                    <p class="text-xs text-muted-foreground">e.g. 3.5 = Overnight is 3.5× standard</p>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" id="active" v-model="form.is_active" class="rounded" />
                <Label for="active" class="cursor-pointer">Active zone</Label>
            </div>
            <div class="flex gap-3 pt-2">
                <Button type="submit" :disabled="form.processing"
                    class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 border-0">
                    <Spinner v-if="form.processing" class="mr-2" /> Create Zone
                </Button>
                <Button type="button" variant="outline" @click="router.visit(index())">Cancel</Button>
            </div>
        </form>
    </div>
</template>
