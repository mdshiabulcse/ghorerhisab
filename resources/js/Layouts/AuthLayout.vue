<script setup>
import AppLogo from '@/Components/gh/AppLogo.vue';
import InstallAppBanner from '@/Components/gh/InstallAppBanner.vue';
import bn from '@/lang/bn';

defineProps({
    // full: login-size header · compact: smaller header for the other auth screens
    compact: { type: Boolean, default: false },
});
</script>

<template>
    <div class="min-h-dvh bg-surface-segment">
        <div class="mx-auto flex min-h-dvh w-full max-w-phone flex-col bg-surface-bg">
            <header
                class="flex flex-col items-center gap-3.5 rounded-b-[32px] bg-brand px-7 text-center"
                :class="compact ? 'pb-8 pt-10' : 'pb-12 pt-16'"
            >
                <AppLogo variant="light" :size="compact ? 60 : 76" />
                <p class="text-[28px] font-bold leading-tight text-white">{{ bn.appName }}</p>
                <p class="text-[15px] text-ink-light">{{ bn.tagline }}</p>
            </header>

            <main class="flex flex-grow flex-col">
                <slot />
            </main>
        </div>
        <InstallAppBanner :above-nav="false" />
    </div>
</template>
