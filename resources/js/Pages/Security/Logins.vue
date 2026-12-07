<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { relativeDateTime } from '@/lib/format';
import { Head } from '@inertiajs/vue3';
import { Monitor, Smartphone, Tablet } from 'lucide-vue-next';

defineProps({
    logins: { type: Array, required: true },
});

const icons = { mobile: Smartphone, tablet: Tablet };
const statusText = { success: 'সফল', failed: 'ব্যর্থ চেষ্টা', locked: 'লক করা হয়েছে' };
</script>

<template>
    <Head title="লগইন ইতিহাস" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="লগইন ইতিহাস" :back="route('more')" />
            <p class="text-sm text-ink-muted">অচেনা ডিভাইস দেখলে এখনই পাসওয়ার্ড বদলান।</p>

            <ul class="rounded-2xl border border-surface-border bg-white px-3.5">
                <li v-for="h in logins" :key="h.id" class="flex min-h-[60px] items-center gap-3 border-b border-surface-divider py-2 last:border-b-0">
                    <span
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl"
                        :class="h.status === 'success' ? 'bg-brand-tint text-brand' : 'bg-out-tint text-out'"
                        aria-hidden="true"
                    >
                        <component :is="icons[h.device_type] ?? Monitor" :size="20" :stroke-width="2" />
                    </span>
                    <span class="flex min-w-0 flex-grow flex-col">
                        <span class="truncate text-[15px] font-medium">{{ h.browser || 'অজানা' }} · {{ h.os || 'অজানা' }}</span>
                        <span class="truncate text-xs text-ink-muted">{{ relativeDateTime(h.login_at, { timeForOlder: true }) }} · IP {{ h.ip ?? '—' }}</span>
                    </span>
                    <span class="shrink-0 text-xs font-semibold" :class="h.status === 'success' ? 'text-in' : 'text-out'">{{ statusText[h.status] ?? h.status }}</span>
                </li>
                <li v-if="!logins.length" class="py-6 text-center text-sm text-ink-muted">কোনো লগইন নেই।</li>
            </ul>
        </div>
    </MobileLayout>
</template>
