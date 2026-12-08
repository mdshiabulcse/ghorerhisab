<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { Head } from '@inertiajs/vue3';
import { ChevronRight, ExternalLink } from 'lucide-vue-next';

defineProps({
    links: { type: Array, required: true },
});
</script>

<template>
    <Head title="সোশ্যাল লিংক" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4">
            <AppHeader title="সোশ্যাল লিংক" :back="route('apps.index')" />
            <p class="text-[13px] text-ink-muted">আমাদের অফিসিয়াল পেজ ও চ্যানেল — এক ট্যাপে খুলুন।</p>

            <ul v-if="links.length" class="rounded-2xl border border-surface-border bg-white px-3.5">
                <li v-for="link in links" :key="link.key" class="border-b border-surface-divider last:border-b-0">
                    <a :href="link.url" target="_blank" rel="noopener" class="flex min-h-[54px] items-center gap-3">
                        <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand-tint text-brand" aria-hidden="true">
                            <ExternalLink :size="18" :stroke-width="2" />
                        </span>
                        <span class="min-w-0 flex-grow">
                            <span class="block text-[15px] font-semibold">{{ link.label }}</span>
                            <span class="block truncate text-[12px] text-ink-muted">{{ link.url }}</span>
                        </span>
                        <ChevronRight :size="18" class="text-ink-muted" aria-hidden="true" />
                    </a>
                </li>
            </ul>
            <p v-else class="rounded-2xl border border-dashed border-surface-dash px-3 py-6 text-center text-sm text-ink-muted">
                এখনো কোনো সোশ্যাল লিংক সেট করা নেই।
            </p>
        </div>
    </MobileLayout>
</template>
