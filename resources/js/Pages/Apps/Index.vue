<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { Calculator, CalendarClock, ChevronRight, Gamepad2, Share2, StickyNote, Users } from 'lucide-vue-next';

defineProps({
    items: { type: Array, required: true },
});

const icons = {
    calculator: Calculator,
    age: CalendarClock,
    notes: StickyNote,
    puzzles: Gamepad2,
    social: Users,
    share: Share2,
};
</script>

<template>
    <Head title="সহজ টুলস" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="সহজ টুলস" :back="route('more')" />
            <p class="text-[13px] text-ink-muted">ক্যালকুলেটর, বয়স, নোট, গেম, সোশ্যাল ও শেয়ার — সব এক জায়গায়।</p>

            <ul class="rounded-2xl border border-surface-border bg-white px-3.5">
                <li v-for="item in items" :key="item.key" class="border-b border-surface-divider last:border-b-0">
                    <Link :href="route(item.route)" class="flex min-h-[58px] items-center gap-3">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-tint text-brand" aria-hidden="true">
                            <component :is="icons[item.key] || StickyNote" :size="20" :stroke-width="2" />
                        </span>
                        <span class="min-w-0 flex-grow">
                            <span class="block text-[15px] font-semibold">{{ item.title }}</span>
                            <span class="block text-[12px] text-ink-muted">{{ item.hint }}</span>
                        </span>
                        <ChevronRight :size="18" class="text-ink-muted" aria-hidden="true" />
                    </Link>
                </li>
            </ul>
        </div>
    </MobileLayout>
</template>
