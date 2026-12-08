<script setup>
import BottomNav from '@/Components/gh/BottomNav.vue';
import FlashToast from '@/Components/gh/FlashToast.vue';
import InstallAppBanner from '@/Components/gh/InstallAppBanner.vue';

defineProps({
    showNav: { type: Boolean, default: true },
    // Active bottom-nav item: home | transactions | people | more
    active: { type: String, default: '' },
});
</script>

<template>
    <div class="min-h-dvh bg-surface-segment">
        <div
            class="relative mx-auto flex min-h-dvh w-full max-w-phone flex-col bg-surface-bg"
            :class="showNav ? 'pb-[calc(96px+env(safe-area-inset-bottom))]' : ''"
        >
            <slot />
        </div>
        <BottomNav v-if="showNav" :active="active" />
        <InstallAppBanner />
        <FlashToast />
    </div>
</template>
