<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { Users, Plus, Search, Pencil, Trash2, ChevronLeft, ChevronRight } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Badge } from '@/components/ui/badge';
import { index, create, destroy } from '@/routes/admin/users';

interface User {
    id: number; name: string; email: string; phone: string | null;
    role: string; is_active: boolean; branch?: { name: string } | null; hub?: { name: string } | null;
    created_at: string;
}
interface PaginatedUsers { data: User[]; current_page: number; last_page: number; total: number; }

const props = defineProps<{
    users: PaginatedUsers;
    filters: { search?: string; role?: string };
    branches: { id: number; name: string; city: string }[];
}>();

const search = ref(props.filters.search ?? '');
const roleFilter = ref(props.filters.role ?? '');

let searchTimer: ReturnType<typeof setTimeout>;
watch([search, roleFilter], () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(index(), { search: search.value, role: roleFilter.value }, { preserveState: true, replace: true });
    }, 350);
});

const roleBadge: Record<string, string> = {
    super_admin: 'bg-red-500/15 text-red-400 border-red-500/20',
    admin: 'bg-orange-500/15 text-orange-400 border-orange-500/20',
    branch_manager: 'bg-blue-500/15 text-blue-400 border-blue-500/20',
    hub_manager: 'bg-purple-500/15 text-purple-400 border-purple-500/20',
    rider: 'bg-green-500/15 text-green-400 border-green-500/20',
    customer: 'bg-slate-500/15 text-slate-400 border-slate-500/20',
};
const roleLabel: Record<string, string> = {
    super_admin: 'Super Admin', admin: 'Admin', branch_manager: 'Branch Mgr',
    hub_manager: 'Hub Mgr', rider: 'Rider', customer: 'Customer',
};

import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';

const isDeleteModalOpen = ref(false);
const selectedUser = ref<User | null>(null);

function deleteUser(user: User) {
    selectedUser.value = user;
    isDeleteModalOpen.value = true;
}

function confirmDelete() {
    if (selectedUser.value) {
        router.delete(destroy({ user: selectedUser.value.id }), {
            onSuccess: () => {
                isDeleteModalOpen.value = false;
                selectedUser.value = null;
            }
        });
    }
}
</script>

<template>
    <Head title="Manage Users" />

    <div class="flex flex-col gap-6 p-6">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-xl bg-indigo-500/10 border border-indigo-500/20">
                    <Users class="h-5 w-5 text-indigo-500" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold tracking-tight">Manage Users</h1>
                    <p class="text-sm text-muted-foreground">{{ users.total }} total users across all roles</p>
                </div>
            </div>
            <Button as-child class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 border-0">
                <Link :href="create()"><Plus class="h-4 w-4 mr-1.5" /> Add User</Link>
            </Button>
        </div>

        <!-- Filters -->
        <div class="flex flex-wrap gap-3">
            <div class="relative flex-1 min-w-[200px]">
                <Search class="absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
                <Input v-model="search" placeholder="Search name, email, phone..." class="pl-9 h-9" />
            </div>
            <select v-model="roleFilter"
                class="px-3 py-2 rounded-md border border-border bg-background text-sm h-9 focus:outline-none focus:ring-2 focus:ring-ring">
                <option value="">All Roles</option>
                <option value="super_admin">Super Admin</option>
                <option value="admin">Admin</option>
                <option value="branch_manager">Branch Manager</option>
                <option value="hub_manager">Hub Manager</option>
                <option value="rider">Rider</option>
                <option value="customer">Customer</option>
            </select>
        </div>

        <!-- Table -->
        <div class="rounded-xl border border-border overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-muted/40 border-b border-border">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground">User</th>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground">Role</th>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground hidden md:table-cell">Branch / Hub</th>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground hidden lg:table-cell">Phone</th>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground">Status</th>
                        <th class="px-4 py-3 text-right font-semibold text-muted-foreground">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="user in users.data" :key="user.id" class="hover:bg-muted/20 transition-colors">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white text-xs font-bold shrink-0">
                                    {{ user.name.charAt(0).toUpperCase() }}
                                </div>
                                <div>
                                    <div class="font-medium">{{ user.name }}</div>
                                    <div class="text-xs text-muted-foreground">{{ user.email }}</div>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">
                            <span :class="['px-2 py-0.5 rounded-full border text-xs font-medium', roleBadge[user.role] ?? 'bg-muted text-muted-foreground']">
                                {{ roleLabel[user.role] ?? user.role }}
                            </span>
                        </td>
                        <td class="px-4 py-3 hidden md:table-cell text-muted-foreground text-xs">
                            {{ user.branch?.name ?? '—' }}
                            <span v-if="user.hub"> / {{ user.hub.name }}</span>
                        </td>
                        <td class="px-4 py-3 hidden lg:table-cell text-muted-foreground text-xs">{{ user.phone ?? '—' }}</td>
                        <td class="px-4 py-3">
                            <span :class="['px-2 py-0.5 rounded-full text-xs font-medium', user.is_active ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500']">
                                {{ user.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button as-child variant="ghost" size="icon" class="h-7 w-7">
                                    <Link :href="`/admin/users/${user.id}/edit`"><Pencil class="h-3.5 w-3.5" /></Link>
                                </Button>
                                <Button variant="ghost" size="icon" class="h-7 w-7 text-destructive hover:text-destructive" @click="deleteUser(user)">
                                    <Trash2 class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="users.data.length === 0">
                        <td colspan="6" class="px-4 py-12 text-center text-muted-foreground">No users found.</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <div v-if="users.last_page > 1" class="flex items-center justify-between text-sm text-muted-foreground">
            <span>Page {{ users.current_page }} of {{ users.last_page }}</span>
            <div class="flex gap-2">
                <Button variant="outline" size="sm" :disabled="users.current_page === 1"
                    @click="router.get(index(), { page: users.current_page - 1, search: search, role: roleFilter })">
                    <ChevronLeft class="h-4 w-4" />
                </Button>
                <Button variant="outline" size="sm" :disabled="users.current_page === users.last_page"
                    @click="router.get(index(), { page: users.current_page + 1, search: search, role: roleFilter })">
                    <ChevronRight class="h-4 w-4" />
                </Button>
            </div>
        </div>
        <ConfirmDeleteModal
            :isOpen="isDeleteModalOpen"
            title="Delete User"
            :itemName="selectedUser?.name || ''"
            @close="isDeleteModalOpen = false"
            @confirm="confirmDelete"
        />
    </div>
</template>
