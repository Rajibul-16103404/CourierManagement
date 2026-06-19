<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { Building2, Plus, Pencil, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { index, create, destroy } from '@/routes/admin/hubs';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';

interface Hub {
    id: number; name: string; address: string; phone: string | null; is_active: boolean;
    users_count: number; shipments_count: number;
    branch: { name: string; city: string };
}
interface Paginated { data: Hub[]; total: number; }

defineProps<{ hubs: Paginated }>();

const isDeleteModalOpen = ref(false);
const selectedHub = ref<Hub | null>(null);

function deleteHub(h: Hub) {
    selectedHub.value = h;
    isDeleteModalOpen.value = true;
}

function confirmDelete() {
    if (selectedHub.value) {
        router.delete(destroy({ hub: selectedHub.value.id }), {
            onSuccess: () => {
                isDeleteModalOpen.value = false;
                selectedHub.value = null;
            }
        });
    }
}
</script>

<template>
    <Head title="Delivery Hubs" />
    <div class="flex flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-xl bg-purple-500/10 border border-purple-500/20">
                    <Building2 class="h-5 w-5 text-purple-500" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold">Delivery Hubs</h1>
                    <p class="text-sm text-muted-foreground">{{ hubs.total }} sorting & dispatch hubs</p>
                </div>
            </div>
            <Button as-child class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 border-0">
                <Link :href="create()"><Plus class="h-4 w-4 mr-1.5" /> Add Hub</Link>
            </Button>
        </div>

        <div class="rounded-xl border border-border overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-muted/40 border-b border-border">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground">Hub</th>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground hidden md:table-cell">Branch</th>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground hidden lg:table-cell">Address</th>
                        <th class="px-4 py-3 text-center font-semibold text-muted-foreground">Staff</th>
                        <th class="px-4 py-3 text-center font-semibold text-muted-foreground">Shipments</th>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground">Status</th>
                        <th class="px-4 py-3 text-right font-semibold text-muted-foreground">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="h in hubs.data" :key="h.id" class="hover:bg-muted/20 transition-colors">
                        <td class="px-4 py-3">
                            <div class="font-medium">{{ h.name }}</div>
                            <div class="text-xs text-muted-foreground">{{ h.phone ?? '—' }}</div>
                        </td>
                        <td class="px-4 py-3 hidden md:table-cell">
                            <span class="text-xs bg-blue-500/10 text-blue-500 px-2 py-0.5 rounded-full">{{ h.branch.city }}</span>
                            <div class="text-xs text-muted-foreground mt-0.5">{{ h.branch.name }}</div>
                        </td>
                        <td class="px-4 py-3 hidden lg:table-cell text-xs text-muted-foreground max-w-[180px] truncate">{{ h.address }}</td>
                        <td class="px-4 py-3 text-center font-semibold">{{ h.users_count }}</td>
                        <td class="px-4 py-3 text-center font-semibold">{{ h.shipments_count }}</td>
                        <td class="px-4 py-3">
                            <span :class="['px-2 py-0.5 rounded-full text-xs font-medium', h.is_active ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500']">
                                {{ h.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button as-child variant="ghost" size="icon" class="h-7 w-7">
                                    <Link :href="`/admin/hubs/${h.id}/edit`"><Pencil class="h-3.5 w-3.5" /></Link>
                                </Button>
                                <Button variant="ghost" size="icon" class="h-7 w-7 text-destructive" @click="deleteHub(h)">
                                    <Trash2 class="h-3.5 w-3.5" />
                                </Button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
        <ConfirmDeleteModal
            :isOpen="isDeleteModalOpen"
            title="Delete Delivery Hub"
            :itemName="selectedHub?.name || ''"
            @close="isDeleteModalOpen = false"
            @confirm="confirmDelete"
        />
    </div>
</template>
