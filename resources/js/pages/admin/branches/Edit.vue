<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import InputError from '@/components/InputError.vue';
import { update, index } from '@/routes/admin/branches';

interface Branch {
    id: number;
    name: string;
    city: string;
    address: string;
    phone: string | null;
    email: string | null;
    is_active: boolean;
}

const props = defineProps<{
    branch: Branch;
}>();

const form = useForm({
    name: props.branch.name,
    city: props.branch.city,
    address: props.branch.address,
    phone: props.branch.phone || '',
    email: props.branch.email || '',
    is_active: props.branch.is_active,
});

const submit = () => {
    form.put(update({ branch: props.branch.id }));
};
</script>

<template>
    <Head title="Edit Branch" />
    <div class="flex flex-col gap-6 p-6 max-w-xl">
        <div>
            <h1 class="text-2xl font-bold">Edit Branch</h1>
            <p class="text-sm text-muted-foreground mt-1">Modify city branch details</p>
        </div>
        <form @submit.prevent="submit" class="space-y-4 bg-card rounded-xl border border-border p-6">
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label>Branch Name <span class="text-destructive">*</span></Label>
                    <Input v-model="form.name" placeholder="Dhaka Central Branch" />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="space-y-1.5">
                    <Label>City <span class="text-destructive">*</span></Label>
                    <Input v-model="form.city" placeholder="Dhaka" />
                    <InputError :message="form.errors.city" />
                </div>
            </div>
            <div class="space-y-1.5">
                <Label>Address <span class="text-destructive">*</span></Label>
                <textarea v-model="form.address" rows="2" placeholder="Full street address..."
                    class="w-full px-3 py-2 rounded-md border border-border bg-transparent text-sm resize-none focus:outline-none focus:ring-2 focus:ring-ring" />
                <InputError :message="form.errors.address" />
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label>Phone</Label>
                    <Input v-model="form.phone" placeholder="02-9xxxxxx" />
                </div>
                <div class="space-y-1.5">
                    <Label>Email</Label>
                    <Input v-model="form.email" type="email" placeholder="branch@swiftship.com" />
                </div>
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
