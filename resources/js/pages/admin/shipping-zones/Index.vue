<script setup lang="ts">
import { Head, Link, router } from '@inertiajs/vue3';
import { MapPin, Plus, Pencil, Trash2 } from '@lucide/vue';
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { index, create, destroy } from '@/routes/admin/shipping-zones';

interface Zone {
    id: number; origin_city: string; destination_city: string;
    base_rate: string; per_kg_rate: string; express_multiplier: string;
    overnight_multiplier: string; is_active: boolean;
}
interface Paginated { data: Zone[]; total: number; current_page: number; last_page: number; }

const props = defineProps<{
    zones: Paginated;
    cities: string[];
    filters: { origin?: string; destination?: string };
}>();

const origin = ref(props.filters.origin ?? '');
const destination = ref(props.filters.destination ?? '');

watch([origin, destination], () => {
    router.get(index(), { origin: origin.value, destination: destination.value }, { preserveState: true, replace: true });
});

import ConfirmDeleteModal from '@/components/ConfirmDeleteModal.vue';

const isDeleteModalOpen = ref(false);
const selectedZone = ref<Zone | null>(null);

function deleteZone(z: Zone) {
    selectedZone.value = z;
    isDeleteModalOpen.value = true;
}

function confirmDelete() {
    if (selectedZone.value) {
        router.delete(destroy({ shippingZone: selectedZone.value.id }), {
            onSuccess: () => {
                isDeleteModalOpen.value = false;
                selectedZone.value = null;
            }
        });
    }
}
</script>

<template>
    <Head title="Shipping Zones" />
    <div class="flex flex-col gap-6 p-6">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <div class="p-2 rounded-xl bg-green-500/10 border border-green-500/20">
                    <MapPin class="h-5 w-5 text-green-500" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold">Shipping Zones & Fees</h1>
                    <p class="text-sm text-muted-foreground">{{ zones.total }} zone configurations</p>
                </div>
            </div>
            <Button as-child class="bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 border-0">
                <Link :href="create()"><Plus class="h-4 w-4 mr-1.5" /> Add Zone</Link>
            </Button>
        </div>

        <!-- Filter -->
        <div class="flex gap-3">
            <select v-model="origin" class="px-3 py-2 rounded-md border border-border bg-background text-sm h-9">
                <option value="">All Origins</option>
                <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
            </select>
            <select v-model="destination" class="px-3 py-2 rounded-md border border-border bg-background text-sm h-9">
                <option value="">All Destinations</option>
                <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
            </select>
        </div>

        <!-- Table -->
        <div class="rounded-xl border border-border overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-muted/40 border-b border-border">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-muted-foreground">Route</th>
                        <th class="px-4 py-3 text-right font-semibold text-muted-foreground">Base Rate</th>
                        <th class="px-4 py-3 text-right font-semibold text-muted-foreground hidden md:table-cell">Per KG</th>
                        <th class="px-4 py-3 text-right font-semibold text-muted-foreground hidden lg:table-cell">Express ×</th>
                        <th class="px-4 py-3 text-right font-semibold text-muted-foreground hidden lg:table-cell">Overnight ×</th>
                        <th class="px-4 py-3 text-center font-semibold text-muted-foreground">Status</th>
                        <th class="px-4 py-3 text-right font-semibold text-muted-foreground">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-border">
                    <tr v-for="z in zones.data" :key="z.id" class="hover:bg-muted/20 transition-colors">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-2">
                                <span class="font-medium text-indigo-500">{{ z.origin_city }}</span>
                                <span class="text-muted-foreground">→</span>
                                <span class="font-medium">{{ z.destination_city }}</span>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-right font-mono font-semibold">৳{{ z.base_rate }}</td>
                        <td class="px-4 py-3 text-right font-mono hidden md:table-cell text-muted-foreground">৳{{ z.per_kg_rate }}</td>
                        <td class="px-4 py-3 text-right hidden lg:table-cell">
                            <span class="px-2 py-0.5 rounded bg-amber-500/10 text-amber-600 text-xs font-mono">{{ z.express_multiplier }}×</span>
                        </td>
                        <td class="px-4 py-3 text-right hidden lg:table-cell">
                            <span class="px-2 py-0.5 rounded bg-purple-500/10 text-purple-600 text-xs font-mono">{{ z.overnight_multiplier }}×</span>
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span :class="['px-2 py-0.5 rounded-full text-xs font-medium', z.is_active ? 'bg-green-500/10 text-green-500' : 'bg-red-500/10 text-red-500']">
                                {{ z.is_active ? 'Active' : 'Off' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <div class="flex items-center justify-end gap-1">
                                <Button as-child variant="ghost" size="icon" class="h-7 w-7">
                                    <Link :href="`/admin/shipping-zones/${z.id}/edit`"><Pencil class="h-3.5 w-3.5" /></Link>
                                </Button>
                                <Button variant="ghost" size="icon" class="h-7 w-7 text-destructive" @click="deleteZone(z)">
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
            title="Delete Shipping Zone"
            :itemName="selectedZone ? `${selectedZone.origin_city} → ${selectedZone.destination_city}` : ''"
            @close="isDeleteModalOpen = false"
            @confirm="confirmDelete"
        />
    </div>
</template>
