<script setup>
import { onOfflineChange, pendingCount as readPending } from '@/offline/sync';
import { onMounted, onUnmounted, ref } from 'vue';

const pending = ref(0);
const syncing = ref(false);
let stop = null;

onMounted(async () => {
    pending.value = await readPending();
    stop = onOfflineChange((state) => {
        pending.value = state.pending ?? 0;
        syncing.value = !!state.syncing;
    });
});

onUnmounted(() => stop?.());
</script>

<template>
    <span
        v-if="pending > 0 || syncing"
        class="inline-flex h-2.5 w-2.5 rounded-full bg-gold"
        :class="{ 'animate-pulse': syncing }"
        :title="syncing ? 'সেভ হচ্ছে…' : `${pending}টি অপেক্ষমাণ`"
        aria-hidden="true"
    />
</template>
