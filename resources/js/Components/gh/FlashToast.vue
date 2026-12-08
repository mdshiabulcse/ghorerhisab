<script setup>
import { dismissToast, pushToast, toastState } from '@/lib/toast';
import { router, usePage } from '@inertiajs/vue3';
import { CircleAlert, CircleCheck, X } from 'lucide-vue-next';
import { onMounted, watch } from 'vue';

const page = usePage();

function showFlash(flash) {
    if (flash?.success) pushToast('success', flash.success);
    if (flash?.error) pushToast('error', flash.error);
}

// First paint (redirect → page with flash)
onMounted(() => showFlash(page.props.flash));

// Every Inertia visit / reload
router.on('success', (event) => {
    showFlash(event.detail.page.props.flash);
});

// Validation / auth error bag → simple toast when there is a general message
watch(
    () => page.props.errors,
    (errors) => {
        if (!errors || typeof errors !== 'object') return;
        const general = errors.message || errors.error || errors.email || errors.phone || errors.password;
        if (general) pushToast('error', Array.isArray(general) ? general[0] : general);
    },
);
</script>

<template>
    <Teleport to="body">
        <div class="pointer-events-none fixed inset-x-0 top-3 z-[100] flex flex-col items-center gap-2 px-4" aria-live="polite">
            <TransitionGroup
                enter-from-class="-translate-y-3 opacity-0"
                leave-to-class="-translate-y-2 opacity-0"
                enter-active-class="transition duration-200"
                leave-active-class="transition duration-150"
            >
                <div
                    v-for="item in toastState.items"
                    :key="item.id"
                    role="status"
                    class="pointer-events-auto flex w-full max-w-[360px] items-start gap-2.5 rounded-2xl px-3.5 py-3 text-[14px] leading-snug text-white shadow-lg"
                    :class="item.type === 'error' ? 'bg-out' : 'bg-ink'"
                >
                    <CircleCheck v-if="item.type === 'success'" :size="20" :stroke-width="2" class="mt-0.5 shrink-0 text-gold" aria-hidden="true" />
                    <CircleAlert v-else :size="20" :stroke-width="2" class="mt-0.5 shrink-0 text-white" aria-hidden="true" />
                    <span class="min-w-0 flex-1">{{ item.message }}</span>
                    <button
                        type="button"
                        class="shrink-0 rounded-lg p-0.5 opacity-80 hover:opacity-100"
                        aria-label="বন্ধ"
                        @click="dismissToast(item.id)"
                    >
                        <X :size="16" :stroke-width="2" />
                    </button>
                </div>
            </TransitionGroup>
        </div>
    </Teleport>
</template>
