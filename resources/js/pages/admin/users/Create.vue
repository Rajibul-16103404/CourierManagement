<script setup lang="ts">
import { Head, useForm } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import InputError from '@/components/InputError.vue';
import { store, index } from '@/routes/admin/users';
import { router } from '@inertiajs/vue3';

const props = defineProps<{
    branches: { id: number; name: string; city: string; hubs: { id: number; name: string }[] }[];
    roles: Record<string, string>;
}>();

const form = useForm({
    name: '', email: '', phone: '', role: 'customer',
    branch_id: '', hub_id: '', password: '', password_confirmation: '', is_active: true,
});

const availableHubs = computed(() => {
    if (!form.branch_id) return [];
    const branch = props.branches.find(b => b.id === Number(form.branch_id));
    return branch?.hubs ?? [];
});

import { computed } from 'vue';

function submit() {
    form.post(store());
}
</script>

<template>
    <Head title="Add User" />
    <div class="flex flex-col gap-6 p-6 max-w-2xl">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Add New User</h1>
            <p class="text-sm text-muted-foreground mt-1">Create a new SwiftShip platform user</p>
        </div>

        <form @submit.prevent="submit" class="space-y-5 bg-card rounded-xl border border-border p-6">
            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label for="name">Full Name <span class="text-destructive">*</span></Label>
                    <Input id="name" v-model="form.name" placeholder="Tanvir Ahmed" />
                    <InputError :message="form.errors.name" />
                </div>
                <div class="space-y-1.5">
                    <Label for="phone">Phone</Label>
                    <Input id="phone" v-model="form.phone" placeholder="01700-000000" />
                    <InputError :message="form.errors.phone" />
                </div>
            </div>

            <div class="space-y-1.5">
                <Label for="email">Email <span class="text-destructive">*</span></Label>
                <Input id="email" type="email" v-model="form.email" placeholder="user@swiftship.com" />
                <InputError :message="form.errors.email" />
            </div>

            <div class="space-y-1.5">
                <Label for="role">Role <span class="text-destructive">*</span></Label>
                <select id="role" v-model="form.role"
                    class="w-full px-3 py-2 rounded-md border border-border bg-background text-sm h-10">
                    <option v-for="(label, key) in roles" :key="key" :value="key">{{ label }}</option>
                </select>
                <InputError :message="form.errors.role" />
            </div>

            <div class="grid sm:grid-cols-2 gap-4" v-if="['branch_manager', 'hub_manager', 'rider'].includes(form.role)">
                <div class="space-y-1.5">
                    <Label>Branch</Label>
                    <select v-model="form.branch_id" class="w-full px-3 py-2 rounded-md border border-border bg-background text-sm h-10">
                        <option value="">— Select Branch —</option>
                        <option v-for="b in branches" :key="b.id" :value="b.id">{{ b.name }} ({{ b.city }})</option>
                    </select>
                </div>
                <div class="space-y-1.5" v-if="['hub_manager', 'rider'].includes(form.role)">
                    <Label>Hub</Label>
                    <select v-model="form.hub_id" class="w-full px-3 py-2 rounded-md border border-border bg-background text-sm h-10">
                        <option value="">— Select Hub —</option>
                        <option v-for="h in availableHubs" :key="h.id" :value="h.id">{{ h.name }}</option>
                    </select>
                </div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4">
                <div class="space-y-1.5">
                    <Label for="password">Password <span class="text-destructive">*</span></Label>
                    <Input id="password" type="password" v-model="form.password" placeholder="Min. 8 characters" />
                    <InputError :message="form.errors.password" />
                </div>
                <div class="space-y-1.5">
                    <Label for="password_confirmation">Confirm Password</Label>
                    <Input id="password_confirmation" type="password" v-model="form.password_confirmation" placeholder="Repeat password" />
                </div>
            </div>

            <div class="flex items-center gap-2">
                <input type="checkbox" id="is_active" v-model="form.is_active" class="rounded" />
                <Label for="is_active" class="cursor-pointer">Active account</Label>
            </div>

            <div class="flex gap-3 pt-2">
                <Button type="submit" :disabled="form.processing"
                    class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 border-0">
                    <Spinner v-if="form.processing" class="mr-2" />
                    Create User
                </Button>
                <Button type="button" variant="outline" @click="router.visit(index())">Cancel</Button>
            </div>
        </form>
    </div>
</template>
