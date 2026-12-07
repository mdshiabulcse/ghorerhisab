<script setup>
import LoanCard from '@/Components/gh/LoanCard.vue';
import PaySheet from '@/Components/gh/PaySheet.vue';
import SegmentedTabs from '@/Components/gh/SegmentedTabs.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import { money } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { CreditCard } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    tab: { type: String, default: 'taken' },
    now: { type: String, required: true },
    wallets: { type: Array, required: true },
    hasCards: { type: Boolean, default: false },
    owed: { type: String, required: true },
    assets: { type: String, required: true },
    loans: { type: Array, required: true },
});

const tabs = [
    { value: 'taken', label: 'নেওয়া লোন' },
    { value: 'given', label: 'দেওয়া লোন' },
    { value: 'dps', label: 'DPS / সঞ্চয়' },
];
const empty = {
    taken: 'কোনো নেওয়া লোন নেই।',
    given: 'কাউকে ধার দেওয়া নেই।',
    dps: 'কোনো DPS বা সঞ্চয় নেই।',
};

const current = ref(props.tab);
const visible = computed(() => props.loans.filter((l) => l.kind === current.value));

const paying = ref(null);
const payOpen = ref(false);
const pay = (loan) => {
    paying.value = loan;
    payOpen.value = true;
};
</script>

<template>
    <Head title="লোন ও সঞ্চয়" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <div class="flex items-center gap-2">
                <h1 class="flex-grow text-xl font-semibold">লোন ও সঞ্চয়</h1>
                <Link
                    :href="hasCards ? route('cards.index') : route('wallets.create', { type: 'credit_card' })"
                    class="flex h-11 items-center gap-1.5 rounded-full border border-surface-border bg-white px-3.5 text-sm font-medium text-ink"
                >
                    <CreditCard :size="18" :stroke-width="2" aria-hidden="true" />কার্ড
                </Link>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <div class="rounded-field border border-surface-border bg-white px-3.5 py-2.5">
                    <p class="text-xs text-ink-muted">মোট দেনা</p>
                    <p class="truncate text-lg font-bold text-out">{{ money(owed) }}</p>
                </div>
                <div class="rounded-field border border-surface-border bg-white px-3.5 py-2.5">
                    <p class="text-xs text-ink-muted">মোট সঞ্চয় ও পাওনা</p>
                    <p class="truncate text-lg font-bold text-in">{{ money(assets) }}</p>
                </div>
            </div>

            <SegmentedTabs v-model="current" :options="tabs" size="sm" label="লোনের ধরন" />

            <div role="tabpanel" class="flex flex-col gap-3">
                <LoanCard v-for="loan in visible" :key="loan.id" :loan="loan" @pay="pay" />
                <p v-if="!visible.length" class="rounded-card border border-surface-border bg-white py-6 text-center text-sm text-ink-muted">{{ empty[current] }}</p>
            </div>

            <Link
                :href="route('loans.create', { kind: current })"
                class="flex h-12 items-center justify-center rounded-xl border-[1.5px] border-dashed border-surface-dash text-[15px] text-ink-2"
            >
                + নতুন লোন / DPS যোগ করুন
            </Link>
        </div>

        <PaySheet
            v-model="payOpen"
            :title="paying ? `${paying.action} · ${paying.title}` : ''"
            :action="paying ? route('loans.pay', paying.id) : ''"
            :amount="paying?.pay_amount ?? ''"
            :wallets="wallets"
            :now="now"
            :accent="paying?.accent ?? 'brand'"
            :submit-label="paying?.action ?? 'সেভ করুন'"
            :wallet-label="paying?.pay_direction === 'in' ? 'কোন ওয়ালেটে এলো' : 'কোন ওয়ালেট থেকে'"
        />
    </MobileLayout>
</template>
