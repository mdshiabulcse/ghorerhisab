<script setup>
import ChipGroup from '@/Components/gh/ChipGroup.vue';
import ProgressBar from '@/Components/gh/ProgressBar.vue';
import StatTile from '@/Components/gh/StatTile.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { initials, money, signedMoney, toBn } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { Pencil, Plus, Search, Send } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    year: { type: Number, required: true },
    selected: { type: Number, default: null },
    contacts: { type: Array, required: true },
});

const groups = [
    { value: 'all', label: 'সব' },
    { value: 'family', label: 'পরিবার' },
    { value: 'friend', label: 'বন্ধু' },
    { value: 'organization', label: 'প্রতিষ্ঠান' },
];
const avatarTones = ['bg-in-tint', 'bg-gold-soft', 'bg-info-tint', 'bg-plum-tint'];

const search = ref('');
const group = ref('all');
const selectedId = ref(props.selected ?? props.contacts[0]?.id ?? null);

const visible = computed(() => {
    const q = search.value.trim().toLowerCase();
    return props.contacts.filter(
        (c) => (group.value === 'all' || c.group === group.value) && (!q || c.name.toLowerCase().includes(q) || (c.phone ?? '').includes(q)),
    );
});

const current = computed(() => props.contacts.find((c) => c.id === selectedId.value) ?? visible.value[0] ?? null);
const tone = (contact) => avatarTones[props.contacts.indexOf(contact) % avatarTones.length];

/** Open loans first ("পাবো" / "দেবো"), otherwise what came in minus what went out. */
function balance(c) {
    if (Number(c.receivable) > 0) return { text: `পাবো ${money(c.receivable)}`, colour: 'text-in', note: 'ধার দেওয়া আছে' };
    if (Number(c.payable) > 0) return { text: `দেবো ${money(c.payable)}`, colour: 'text-out', note: 'ধার নেওয়া আছে' };
    const net = Number(c.received) - Number(c.given);
    if (net === 0) return { text: money(0), colour: 'text-ink-muted', note: '' };
    return { text: signedMoney(Math.abs(net), net > 0 ? 'in' : 'out'), colour: net > 0 ? 'text-in' : 'text-out', note: '' };
}

function whatsappUrl(c) {
    const lines = [
        `${c.name} · ${toBn(props.year)} সালের হিসাব`,
        `দিয়েছি: ${money(c.given)}`,
        `পেয়েছি: ${money(c.received)}`,
        ...c.purposes.map((p) => `${p.name}: ${money(p.amount)}`),
    ];
    if (Number(c.receivable) > 0) lines.push(`পাবো: ${money(c.receivable)}`);
    if (Number(c.payable) > 0) lines.push(`দেবো: ${money(c.payable)}`);
    lines.push('— ঘরের হিসাব');

    const phone = c.phone ? `88${c.phone.replace(/\D/g, '').replace(/^88/, '')}` : '';
    return `https://wa.me/${phone}?text=${encodeURIComponent(lines.join('\n'))}`;
}
</script>

<template>
    <Head title="মানুষ ও পরিবার" />

    <MobileLayout active="people">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <div class="flex items-center gap-2">
                <h1 class="flex-grow text-xl font-semibold">মানুষ ও পরিবার</h1>
                <Link
                    :href="route('family.index')"
                    class="flex h-11 items-center gap-1.5 rounded-full border border-surface-border bg-white px-3 text-[13px] font-semibold text-brand"
                >
                    অ্যাপ পরিবার
                </Link>
                <Link :href="route('contacts.create')" class="flex h-11 items-center gap-1.5 rounded-full bg-brand px-4 text-[15px] font-semibold text-white hover:bg-brand-dark">
                    <Plus :size="18" :stroke-width="2.5" aria-hidden="true" />{{ bn.actions.new }}
                </Link>
            </div>

            <div class="relative">
                <Search :size="18" :stroke-width="2" class="pointer-events-none absolute left-3.5 top-[13px] text-ink-muted" aria-hidden="true" />
                <input
                    v-model="search"
                    type="search"
                    aria-label="নাম দিয়ে খুঁজুন"
                    placeholder="নাম দিয়ে খুঁজুন"
                    class="h-11 w-full rounded-xl border border-surface-input bg-white pl-[42px] pr-3.5 text-[15px] focus:border-brand focus:ring-brand"
                />
            </div>

            <ChipGroup v-model="group" :options="groups" size="xs" label="দল" />

            <section v-if="current" class="flex flex-col gap-3 rounded-card border border-surface-border bg-white p-4" aria-live="polite">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-in-tint text-lg font-bold text-brand" aria-hidden="true">
                        {{ initials(current.short_name) }}
                    </span>
                    <div class="min-w-0 flex-grow">
                        <div class="flex min-w-0 items-center gap-2">
                            <h2 class="truncate text-lg font-semibold">{{ current.short_name }}</h2>
                            <span
                                v-if="current.linked"
                                class="shrink-0 rounded-full bg-brand-tint px-2 py-0.5 text-[11px] font-semibold text-brand"
                            >অ্যাপে আছেন</span>
                        </div>
                        <p class="truncate text-[13px] text-ink-muted">
                            {{ current.relation ?? 'অন্যান্য' }}
                            <template v-if="current.linked_user_name"> · {{ current.linked_user_name }}</template>
                            · {{ toBn(year) }} সালের হিসাব
                        </p>
                    </div>
                    <Link
                        :href="route('contacts.edit', current.id)"
                        :aria-label="`${current.name} — ${bn.actions.edit}`"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-surface-border bg-white text-ink"
                    >
                        <Pencil :size="18" :stroke-width="2" aria-hidden="true" />
                    </Link>
                    <a
                        :href="whatsappUrl(current)"
                        target="_blank"
                        rel="noopener"
                        aria-label="WhatsApp-এ হিসাব পাঠান"
                        class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-surface-border bg-white text-ink"
                    >
                        <Send :size="20" :stroke-width="2" aria-hidden="true" />
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-2">
                    <StatTile label="দিয়েছি" :amount="current.given" variant="out" />
                    <StatTile label="পেয়েছি" :amount="current.received" variant="in" />
                </div>

                <div v-if="current.purposes.length" class="flex flex-col gap-1.5">
                    <h3 class="text-[13px] font-semibold text-ink-2">কোন কারণে কত</h3>
                    <div v-for="p in current.purposes" :key="p.name" class="grid grid-cols-[96px_1fr_76px] items-center gap-2 text-[13px]">
                        <span class="truncate">{{ p.name }}</span>
                        <ProgressBar :value="Number(p.percent)" :label="`${p.name} ${toBn(Math.round(p.percent))}%`" />
                        <span class="whitespace-nowrap text-right font-semibold">{{ money(p.amount) }}</span>
                    </div>
                </div>
            </section>

            <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                <button
                    v-for="c in visible"
                    :key="c.id"
                    type="button"
                    class="flex h-14 w-full items-center gap-3 border-b border-surface-divider text-left last:border-b-0"
                    :aria-pressed="current?.id === c.id"
                    @click="selectedId = c.id"
                >
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-bold text-ink" :class="tone(c)" aria-hidden="true">
                        {{ initials(c.short_name) }}
                    </span>
                    <span class="flex min-w-0 flex-grow flex-col">
                        <span class="truncate text-[15px]" :class="current?.id === c.id ? 'font-semibold text-brand' : 'font-medium'">{{ c.name }}</span>
                        <span class="truncate text-xs text-ink-muted">{{ [c.relation ?? 'অন্যান্য', balance(c).note].filter(Boolean).join(' · ') }}</span>
                    </span>
                    <span class="shrink-0 whitespace-nowrap text-[13px] font-semibold" :class="balance(c).colour">{{ balance(c).text }}</span>
                </button>
                <p v-if="!visible.length" class="py-6 text-center text-sm text-ink-muted">
                    {{ contacts.length ? 'কাউকে পাওয়া যায়নি।' : bn.empty.people }}
                </p>
            </div>
        </div>
    </MobileLayout>
</template>
