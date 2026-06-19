<script setup lang="ts">
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { GitBranch, Plus, Pencil, Trash2 } from '@lucide/vue';
import { Button } from '@/components/ui/button';
import { index, create, destroy } from '@/routes/admin/branches';
import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';

interface Branch {
    id: number; name: string; city: string; address: string;
    phone: string | null; email: string | null; is_active: boolean;
    hubs_count: number; users_count: number; shipments_count: number;
}
interface Paginated { data: Branch[]; current_page: number; last_page: number; total: number; }

defineProps<{ branches: Paginated }>();

const isDeleteModalOpen = ref(false);
const selectedBranch = ref<Branch | null>(null);

function deleteBranch(b: Branch) {
    selectedBranch.value = b;
    isDeleteModalOpen.value = true;
}

function confirmDelete() {
    if (selectedBranch.value) {
        router.delete(destroy({ branch: selectedBranch.value.id }), {
            onSuccess: () => {
                isDeleteModalOpen.value = false;
                selectedBranch.value = null;
            }
        });
    }
}
</script>

<template>
    <Head title="Branches" />
    <div class="flex flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-xl bg-blue-500/10 border border-blue-500/20">
                    <GitBranch class="h-5 w-5 text-blue-500" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold">Branches</h1>
                    <p class="text-sm text-muted-foreground">{{ branches.total }} city branches</p>
                </div>
            </div>
            <Button as-child class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 border-0">
                <Link :href="create()"><Plus class="h-4 w-4 mr-1.5" /> Add Branch</Link>
            </Button>
        </div>

        <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
            <div v-for="b in branches.data" :key="b.id"
                class="rounded-xl border border-border bg-card p-5 hover:border-indigo-500/30 transition-colors group">
                <div class="flex items-start justify-between mb-3">
                    <div>
                        <h3 class="font-semibold text-sm">{{ b.name }}</h3>
                        <p class="text-xs text-muted-foreground mt-0.5">{{ b.city }}</p>
                    </div>
                    <span :class="['px-2 py-0.5 rounded-full text-xs font-medium', b.is_active ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500']">
                        {{ b.is_active ? 'Active' : 'Inactive' }}
                    </span>
                </div>
                <p class="text-xs text-muted-foreground mb-4 line-clamp-2">{{ b.address }}</p>
                <div class="grid grid-cols-3 gap-2 text-center mb-4">
                    <div class="bg-muted/40 rounded-lg p-2">
                        <div class="text-lg font-bold">{{ b.hubs_count }}</div>
                        <div class="text-[10px] text-muted-foreground">Hubs</div>
                    </div>
                    <div class="bg-muted/40 rounded-lg p-2">
                        <div class="text-lg font-bold">{{ b.users_count }}</div>
                        <div class="text-[10px] text-muted-foreground">Staff</div>
                    </div>
                    <div class="bg-muted/40 rounded-lg p-2">
                        <div class="text-lg font-bold">{{ b.shipments_count }}</div>
                        <div class="text-[10px] text-muted-foreground">Shipments</div>
                    </div>
                </div>
                <div class="flex gap-2">
                    <Button as-child variant="outline" size="sm" class="flex-1 text-xs h-7">
                        <Link :href="`/admin/branches/${b.id}/edit`"><Pencil class="h-3 w-3 mr-1" />Edit</Link>
                    </Button>
                    <Button variant="outline" size="sm" class="h-7 w-7 p-0 text-destructive hover:text-destructive" @click="deleteBranch(b)">
                        <Trash2 class="h-3 w-3" />
                    </Button>
                </div>
            </div>
            <div v-if="branches.data.length === 0" class="col-span-3 py-12 text-center text-muted-foreground">
                No branches found.
            </div>
        </div>
        <ConfirmDeleteModal
            :isOpen="isDeleteModalOpen"
            title="Delete Branch"
            :itemName="selectedBranch?.name || ''"
            @close="isDeleteModalOpen = false"
            @confirm="confirmDelete"
        />
    </div>
</template>
