<script setup>
import { usePwaInstall } from '@/pwa/install';
import { Download, Share, X } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    /** Leave space above the bottom navigation bar. */
    aboveNav: { type: Boolean, default: true },
});

const { state, canShowInstallCue, promptInstall, dismissInstallCue, closeIosHelp } = usePwaInstall();

const bannerClass = computed(() =>
    props.aboveNav
        ? 'bottom-[calc(88px+env(safe-area-inset-bottom))]'
        : 'bottom-[calc(16px+env(safe-area-inset-bottom))]',
);

async function onInstall() {
    await promptInstall();
}
</script>

<template>
    <Teleport to="body">
        <Transition
            enter-from-class="translate-y-4 opacity-0"
            leave-to-class="translate-y-4 opacity-0"
            enter-active-class="transition"
            leave-active-class="transition"
        >
            <div
                v-if="canShowInstallCue && !state.showIosHelp"
                class="fixed inset-x-0 z-40 mx-auto w-[calc(100%-24px)] max-w-[350px]"
                :class="bannerClass"
                role="dialog"
                aria-label="অ্যাপ ইনস্টল"
            >
                <div class="rounded-2xl border border-surface-border bg-white p-3.5 shadow-lg">
                    <div class="flex items-start gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-brand-tint text-brand" aria-hidden="true">
                            <Download :size="22" :stroke-width="2" />
                        </span>
                        <div class="min-w-0 flex-1">
                            <p class="text-[15px] font-semibold text-ink">অ্যাপ হিসেবে ইনস্টল করুন</p>
                            <p class="mt-0.5 text-[13px] leading-snug text-ink-muted">
                                হোম স্ক্রিনে আইকন বসবে — অ্যান্ড্রয়েড অ্যাপের মতো খুলবে।
                            </p>
                            <div class="mt-2.5 flex gap-2">
                                <button
                                    type="button"
                                    class="min-h-10 flex-1 rounded-field bg-brand px-3 text-[14px] font-semibold text-white"
                                    @click="onInstall"
                                >
                                    ইনস্টল
                                </button>
                                <button
                                    type="button"
                                    class="min-h-10 rounded-field border border-surface-border px-3 text-[14px] font-medium text-ink-muted"
                                    @click="dismissInstallCue"
                                >
                                    পরে
                                </button>
                            </div>
                        </div>
                        <button
                            type="button"
                            class="shrink-0 rounded-lg p-1 text-ink-muted"
                            aria-label="বন্ধ"
                            @click="dismissInstallCue"
                        >
                            <X :size="18" :stroke-width="2" />
                        </button>
                    </div>
                </div>
            </div>
        </Transition>

        <Transition
            enter-from-class="opacity-0"
            leave-to-class="opacity-0"
            enter-active-class="transition"
            leave-active-class="transition"
        >
            <div
                v-if="state.showIosHelp"
                class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 p-4"
                role="dialog"
                aria-modal="true"
                aria-label="iPhone এ ইনস্টল"
                @click.self="closeIosHelp"
            >
                <div class="w-full max-w-[380px] rounded-2xl bg-white p-5">
                    <div class="mb-3 flex items-center justify-between">
                        <h2 class="text-lg font-semibold">iPhone / iPad এ যোগ করুন</h2>
                        <button type="button" class="rounded-lg p-1 text-ink-muted" aria-label="বন্ধ" @click="closeIosHelp">
                            <X :size="18" :stroke-width="2" />
                        </button>
                    </div>
                    <ol class="space-y-3 text-[14px] leading-relaxed text-ink">
                        <li class="flex gap-2">
                            <span class="font-semibold text-brand">১.</span>
                            <span>Safari এর নিচের <Share :size="16" class="inline align-text-bottom text-brand" /> Share বাটনে চাপুন।</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="font-semibold text-brand">২.</span>
                            <span><strong>Add to Home Screen</strong> বেছে নিন।</span>
                        </li>
                        <li class="flex gap-2">
                            <span class="font-semibold text-brand">৩.</span>
                            <span><strong>Add</strong> চাপলে হোম স্ক্রিনে অ্যাপ আইকন বসবে।</span>
                        </li>
                    </ol>
                    <button
                        type="button"
                        class="mt-4 min-h-11 w-full rounded-field bg-brand text-[15px] font-semibold text-white"
                        @click="dismissInstallCue"
                    >
                        বুঝেছি
                    </button>
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
