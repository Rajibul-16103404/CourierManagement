<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import InputError from '@/components/InputError.vue';
import { update, index } from '@/routes/admin/hubs';

interface Hub {
    id: number;
    name: string;
    branch_id: number;
    address: string;
    phone: string | null;
    is_active: boolean;
}

const props = defineProps<{
    hub: Hub;
    branches: { id: number; name: string; city: string }[];
}>();

const form = useForm({
    name: props.hub.name,
    branch_id: props.hub.branch_id.toString(),
    address: props.hub.address,
    phone: props.hub.phone || '',
    is_active: props.hub.is_active,
});

const submit = () => {
    form.put(update({ hub: props.hub.id }));
};
</script>

<template>
    <Head title="Edit Hub" />
    <div class="flex flex-col gap-6 p-6 max-w-xl">
        <div>
            <h1 class="text-2xl font-bold">Edit Delivery Hub</h1>
            <p class="text-sm text-muted-foreground mt-1">Modify sorting and dispatch hub details</p>
        </div>
        <form @submit.prevent="submit" class="space-y-4 bg-card rounded-xl border border-border p-6">
            <div class="space-y-1.5">
                <Label>Hub Name <span class="text-destructive">*</span></Label>
                <Input v-model="form.name" placeholder="Dhaka North Hub" />
                <InputError :message="form.errors.name" />
            </div>
            <div class="space-y-1.5">
                <Label>Branch <span class="text-destructive">*</span></Label>
                <select v-model="form.branch_id" class="w-full px-3 py-2 rounded-md border border-border bg-background text-sm h-10">
                    <option value="">— Select Branch —</option>
                    <option v-for="b in branches" :key="b.id" :value="b.id.toString()">{{ b.name }} — {{ b.city }}</option>
                </select>
                <InputError :message="form.errors.branch_id" />
            </div>
            <div class="space-y-1.5">
                <Label>Address <span class="text-destructive">*</span></Label>
                <textarea v-model="form.address" rows="2" placeholder="Full address..."
                    class="w-full px-3 py-2 rounded-md border border-border bg-transparent text-sm resize-none focus:outline-none focus:ring-2 focus:ring-ring" />
                <InputError :message="form.errors.address" />
            </div>
            <div class="space-y-1.5">
                <Label>Phone</Label>
                <Input v-model="form.phone" placeholder="01700-xxxxxx" />
            </div>
            <div class="flex items-center gap-2">
                <input type="checkbox" id="active" v-model="form.is_active" class="rounded" />
                <Label for="active" class="cursor-pointer">Active</Label>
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
