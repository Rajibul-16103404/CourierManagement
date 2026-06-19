<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import InputError from '@/components/InputError.vue';
import { update, index } from '@/routes/admin/users';
import { computed } from 'vue';

interface User {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    role: string;
    branch_id: number | null;
    hub_id: number | null;
    is_active: boolean;
}

const props = defineProps<{
    user: User;
    branches: { id: number; name: string; city: string; hubs: { id: number; name: string }[] }[];
    roles: Record<string, string>;
}>();

const form = useForm({
    name: props.user.name,
    email: props.user.email,
    phone: props.user.phone ?? '',
    role: props.user.role,
    branch_id: props.user.branch_id?.toString() ?? '',
    hub_id: props.user.hub_id?.toString() ?? '',
    is_active: props.user.is_active,
    password: '',
    password_confirmation: '',
});

const availableHubs = computed(() => {
    if (!form.branch_id) return [];
    const branch = props.branches.find(b => b.id === Number(form.branch_id));
    return branch?.hubs ?? [];
});

function submit() {
    form.put(update({ user: props.user.id }));
}
</script>

<template>
    <Head title="Edit User" />
    <div class="flex flex-col gap-6 p-6 max-w-2xl">
        <div>
            <h1 class="text-2xl font-bold tracking-tight">Edit User</h1>
            <p class="text-sm text-muted-foreground mt-1">Update profile and role settings for {{ user.name }}</p>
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

            <div class="border-t border-border pt-4">
                <p class="text-xs font-semibold text-muted-foreground uppercase tracking-wider mb-3">Change Password (Optional)</p>
                <div class="grid sm:grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <Label for="password">New Password</Label>
                        <Input id="password" type="password" v-model="form.password" placeholder="Leave blank to keep current" />
                        <InputError :message="form.errors.password" />
                    </div>
                    <div class="space-y-1.5">
                        <Label for="password_confirmation">Confirm Password</Label>
                        <Input id="password_confirmation" type="password" v-model="form.password_confirmation" placeholder="Repeat password" />
                    </div>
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
                    Save Changes
                </Button>
                <Button type="button" variant="outline" @click="router.visit(index())">Cancel</Button>
            </div>
        </form>
    </div>
</template>
