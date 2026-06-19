<script setup lang="ts">
import { ref, watch } from 'vue';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

const props = defineProps<{
    isOpen: boolean;
    title?: string;
    itemName: string;
    placeholderText?: string;
}>();

const emit = defineEmits<{
    (e: 'close'): void;
    (e: 'confirm'): void;
}>();

const inputVal = ref('');
const isMatched = ref(false);

watch(inputVal, (newVal) => {
    isMatched.value = newVal.trim() === props.itemName.trim();
});

watch(() => props.isOpen, (open) => {
    if (open) {
        inputVal.value = '';
        isMatched.value = false;
    }
});

function handleConfirm() {
    if (isMatched.value) {
        emit('confirm');
    }
}
</script>

<template>
    <Dialog :open="isOpen" @update:open="(val) => !val && emit('close')">
        <DialogContent class="sm:max-w-[425px]">
            <DialogHeader>
                <DialogTitle class="text-lg font-bold text-destructive flex items-center gap-2">
                    {{ title || 'Confirm Deletion' }}
                </DialogTitle>
                <DialogDescription class="text-sm text-muted-foreground mt-2">
                    This action is permanent and cannot be undone. All associated data will be deleted.
                </DialogDescription>
            </DialogHeader>

            <div class="space-y-3 py-4">
                <p class="text-sm font-semibold text-foreground">
                    To confirm deletion, type <span class="font-mono bg-muted px-1.5 py-0.5 rounded text-destructive select-all">{{ itemName }}</span> below:
                </p>
                <div class="grid gap-1.5">
                    <Label for="confirm-name" class="sr-only">Item Name</Label>
                    <Input
                        id="confirm-name"
                        v-model="inputVal"
                        class="h-9.5 text-sm"
                        :placeholder="placeholderText || 'Type the name to confirm'"
                        autocomplete="off"
                    />
                </div>
            </div>

            <DialogFooter class="flex flex-col-reverse sm:flex-row gap-2 sm:justify-end">
                <Button variant="outline" @click="emit('close')" class="h-9.5 text-xs font-semibold cursor-pointer">
                    Cancel
                </Button>
                <Button
                    variant="destructive"
                    :disabled="!isMatched"
                    @click="handleConfirm"
                    class="h-9.5 text-xs font-bold shadow-xs cursor-pointer"
                >
                    Confirm Delete
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
