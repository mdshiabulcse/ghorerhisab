<script setup>
import BookSwitcher from '@/Components/gh/BookSwitcher.vue';
import GreenHeader from '@/Components/gh/GreenHeader.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import StatTile from '@/Components/gh/StatTile.vue';
import SyncDot from '@/Components/gh/SyncDot.vue';
import TransactionItem from '@/Components/gh/TransactionItem.vue';
import WalletCard from '@/Components/gh/WalletCard.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { greeting, money, relativeDateTime, toBn } from '@/lib/format';
import { flushPending, isOnline, onOfflineChange, refreshSnapshot, viewModelFromCache } from '@/offline/sync';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Bell, CalendarDays, ChevronRight, Minus, Plus } from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    user: { type: Object, required: true },
    book: { type: Object, required: true },
    totalBalance: { type: String, required: true },
    monthIn: { type: String, required: true },
    monthOut: { type: String, required: true },
    wallets: { type: Array, required: true },
    dueSummary: { type: Object, default: null },
    recent: { type: Array, required: true },
});

const page = usePage();
const unread = computed(() => page.props.unreadCount ?? 0);
const hello = greeting();

const local = ref(null);
let stop = null;

const view = computed(() => {
    const base = {
        totalBalance: props.totalBalance,
        monthIn: props.monthIn,
        monthOut: props.monthOut,
        wallets: props.wallets,
        recent: props.recent,
        dueSummary: props.dueSummary,
    };
    if (!local.value) return base;
    // Prefer merged cache when it has pending offline rows or we are offline.
    if ((local.value.pendingCount ?? 0) > 0 || !isOnline()) return { ...base, ...local.value };
    return base;
});

async function reloadLocal() {
    local.value = await viewModelFromCache();
}

onMounted(async () => {
    await reloadLocal();
    if (isOnline()) {
        await refreshSnapshot();
        await flushPending();
        await reloadLocal();
    }
    stop = onOfflineChange(async () => {
        await reloadLocal();
    });
});

onUnmounted(() => stop?.());
</script>

<template>
    <Head title="হোম" />

    <MobileLayout active="home">
        <GreenHeader>
            <div class="flex items-center justify-between gap-2">
                <div class="min-w-0">
                    <p class="text-sm text-ink-ongreen">{{ hello }},</p>
                    <h1 class="flex items-center gap-2 truncate text-xl font-semibold">
                        {{ user.name }}
                        <SyncDot />
                    </h1>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <BookSwitcher />
                    <Link
                        :href="route('notifications.index')"
                        :aria-label="unread ? `নোটিফিকেশন, ${toBn(unread)}টি নতুন` : 'নোটিফিকেশন'"
                        class="relative flex h-11 w-11 items-center justify-center rounded-full bg-brand-soft"
                    >
                        <Bell :size="22" :stroke-width="2" aria-hidden="true" />
                        <span
                            v-if="unread"
                            class="absolute right-1 top-1 flex h-[18px] min-w-[18px] items-center justify-center rounded-full bg-gold px-1 text-[11px] font-bold text-ink"
                            aria-hidden="true"
                        >
                            {{ toBn(unread > 9 ? '9+' : unread) }}
                        </span>
                    </Link>
                </div>
            </div>

            <div>
                <p class="text-sm text-ink-ongreen">{{ bn.labels.totalBalance }}</p>
                <p class="text-[38px] font-bold leading-[1.15]">{{ money(view.totalBalance) }}</p>
            </div>

            <div class="grid grid-cols-2 gap-2.5">
                <StatTile :label="bn.labels.monthIn" :amount="view.monthIn" />
                <StatTile :label="bn.labels.monthOut" :amount="view.monthOut" />
            </div>
        </GreenHeader>

        <div class="flex flex-col gap-4 px-5 pt-4">
            <div class="grid grid-cols-2 gap-3">
                <PrimaryButton variant="in" :href="route('transactions.create', { mode: 'in' })">
                    <Plus :size="20" :stroke-width="2.5" aria-hidden="true" />{{ bn.modes.in }}
                </PrimaryButton>
                <PrimaryButton variant="out" :href="route('transactions.create', { mode: 'out' })">
                    <Minus :size="20" :stroke-width="2.5" aria-hidden="true" />{{ bn.modes.out }}
                </PrimaryButton>
            </div>

            <div class="grid grid-cols-3 gap-2.5">
                <WalletCard
                    v-for="wallet in view.wallets"
                    :key="wallet.id"
                    :name="wallet.name"
                    :amount="wallet.balance"
                    :href="route('statement.index', { account_id: wallet.id })"
                />
                <Link
                    v-if="!view.wallets.length"
                    :href="route('wallets.create')"
                    class="col-span-3 flex min-h-[64px] items-center justify-center rounded-field border-[1.5px] border-dashed border-surface-dash text-[15px] text-ink-2"
                >
                    + প্রথম ওয়ালেট যোগ করুন
                </Link>
            </div>

            <Link
                v-if="view.dueSummary"
                :href="route('loans.index')"
                class="flex items-center gap-3 rounded-field border border-gold-border bg-gold-tint px-3.5 py-3 text-ink"
            >
                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gold" aria-hidden="true">
                    <CalendarDays :size="20" :stroke-width="2" />
                </span>
                <span class="flex min-w-0 flex-grow flex-col">
                    <span class="text-[15px] font-semibold">এই মাসে {{ toBn(view.dueSummary.count) }}টি কিস্তি · {{ money(view.dueSummary.total) }}</span>
                    <span class="truncate text-[13px] text-gold-ink">পরেরটি: {{ view.dueSummary.next }}</span>
                </span>
                <ChevronRight :size="18" :stroke-width="2" class="shrink-0 text-gold-ink" aria-hidden="true" />
            </Link>

            <section class="flex flex-col gap-1" aria-labelledby="recent-title">
                <div class="flex items-baseline justify-between">
                    <h2 id="recent-title" class="text-[17px] font-semibold">সাম্প্রতিক লেনদেন</h2>
                    <Link :href="route('statement.index')" class="flex min-h-touch items-center text-sm font-medium text-brand hover:text-brand-dark">
                        {{ bn.actions.seeAll }}
                    </Link>
                </div>
                <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                    <TransactionItem
                        v-for="txn in view.recent"
                        :key="txn.id"
                        :title="txn.title"
                        :subtitle="`${relativeDateTime(txn.txn_at)} · ${txn.wallet || ''}`"
                        :amount="txn.amount"
                        :direction="txn.direction"
                        :avatar="txn.avatar"
                        :href="txn.pending ? undefined : route('transactions.edit', txn.id)"
                    />
                    <p v-if="!view.recent.length" class="py-6 text-center text-sm text-ink-muted">{{ bn.empty.transactions }}</p>
                </div>
            </section>
        </div>
    </MobileLayout>
</template>
