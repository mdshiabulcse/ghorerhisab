<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { bnTime, daysAgo, relativeDateTime } from '@/lib/format';
import { Head, router } from '@inertiajs/vue3';
import { ArrowDown, ArrowUp, Bell, CircleAlert, ShieldAlert } from 'lucide-vue-next';
import { computed } from 'vue';

const props = defineProps({
    notifications: { type: Array, required: true },
    // [{ key, label, in_app, email, locked }]
    settings: { type: Array, required: true },
});

const kinds = {
    transfer: { icon: ArrowUp, tone: 'bg-out-tint text-out-ink' },
    out: { icon: ArrowUp, tone: 'bg-out-tint text-out-ink' },
    in: { icon: ArrowDown, tone: 'bg-in-tint text-in-deep' },
    due: { icon: CircleAlert, tone: 'bg-gold-soft text-gold-ink' },
    security: { icon: ShieldAlert, tone: 'bg-info-tint text-info-ink' },
};
const kind = (n) => kinds[n.kind] ?? { icon: Bell, tone: 'bg-brand-tint text-brand' };

const today = computed(() => props.notifications.filter((n) => daysAgo(n.created_at) === 0));
const earlier = computed(() => props.notifications.filter((n) => daysAgo(n.created_at) !== 0));
const hasUnread = computed(() => props.notifications.some((n) => !n.read));

const when = (n) => {
    const time = daysAgo(n.created_at) === 0 ? bnTime(n.created_at) : relativeDateTime(n.created_at);
    return n.emailed ? `${time} · ইমেইলেও গেছে` : time;
};

const open = (n) => {
    const go = () => n.url && router.visit(n.url);
    if (n.read) return go();
    router.post(route('notifications.read', n.id), {}, { preserveScroll: true, onSuccess: go });
};

const readAll = () => router.post(route('notifications.read-all'), {}, { preserveScroll: true });

const toggle = (setting, channel, event) =>
    router.patch(
        route('notifications.settings'),
        { key: setting.key, channel, enabled: event.target.checked },
        { preserveScroll: true, preserveState: true },
    );
</script>

<template>
    <Head title="নোটিফিকেশন" />

    <MobileLayout active="home">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="নোটিফিকেশন" :back="route('home')">
                <template #right>
                    <button v-if="hasUnread" type="button" class="h-11 shrink-0 text-sm font-medium text-brand hover:text-brand-dark" @click="readAll">
                        সব পড়া হয়েছে
                    </button>
                </template>
            </AppHeader>

            <template v-for="section in [{ title: 'আজ', items: today }, { title: 'আগে', items: earlier }]" :key="section.title">
                <section v-if="section.items.length" class="flex flex-col gap-2" :aria-label="section.title">
                    <h2 class="mt-1 text-[13px] font-semibold text-ink-muted">{{ section.title }}</h2>
                    <button
                        v-for="n in section.items"
                        :key="n.id"
                        type="button"
                        class="flex w-full items-start gap-3 rounded-2xl border border-surface-border px-3.5 py-3 text-left"
                        :class="n.read ? 'bg-white' : 'bg-surface-unread'"
                        @click="open(n)"
                    >
                        <span class="flex h-[38px] w-[38px] shrink-0 items-center justify-center rounded-xl" :class="kind(n).tone" aria-hidden="true">
                            <component :is="kind(n).icon" :size="20" :stroke-width="2.2" />
                        </span>
                        <span class="flex min-w-0 flex-grow flex-col">
                            <span class="text-[15px] font-semibold">{{ n.title }}</span>
                            <span class="mt-0.5 text-[13px] leading-[1.45] text-ink-2">{{ n.body }}</span>
                            <span class="mt-1 text-xs text-ink-muted">{{ when(n) }}</span>
                        </span>
                        <span v-if="!n.read" class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full bg-brand">
                            <span class="sr-only">নতুন</span>
                        </span>
                    </button>
                </section>
            </template>

            <p v-if="!notifications.length" class="rounded-2xl border border-surface-border bg-white py-6 text-center text-sm text-ink-muted">
                {{ bn.empty.notifications }}
            </p>

            <section class="rounded-2xl border border-surface-border bg-white px-3.5 py-2.5" aria-labelledby="settings-title">
                <div class="grid h-[30px] grid-cols-[1fr_52px_52px] items-center text-[13px] font-semibold text-ink-2">
                    <h2 id="settings-title">নোটিফিকেশন সেটিংস</h2>
                    <span class="text-center">অ্যাপ</span>
                    <span class="text-center">ইমেইল</span>
                </div>
                <div v-for="s in settings" :key="s.key" class="grid h-11 grid-cols-[1fr_52px_52px] items-center border-t border-surface-divider text-sm">
                    <span>{{ s.label }}</span>
                    <label class="flex h-11 items-center justify-center">
                        <input
                            type="checkbox"
                            :checked="s.in_app"
                            :disabled="s.locked"
                            :aria-label="`${s.label}, অ্যাপে${s.locked ? ', সবসময় চালু' : ''}`"
                            class="h-5 w-5 rounded border-surface-input text-brand focus:ring-brand disabled:opacity-60"
                            @change="toggle(s, 'in_app', $event)"
                        />
                    </label>
                    <label class="flex h-11 items-center justify-center">
                        <input
                            type="checkbox"
                            :checked="s.email"
                            :disabled="s.locked"
                            :aria-label="`${s.label}, ইমেইলে${s.locked ? ', সবসময় চালু' : ''}`"
                            class="h-5 w-5 rounded border-surface-input text-brand focus:ring-brand disabled:opacity-60"
                            @change="toggle(s, 'email', $event)"
                        />
                    </label>
                </div>
            </section>
        </div>
    </MobileLayout>
</template>
