<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import PaySheet from '@/Components/gh/PaySheet.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import ProgressBar from '@/Components/gh/ProgressBar.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { money, signedMoney, toBn } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { ChevronLeft, ChevronRight } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    // null when the book has no credit card yet
    card: { type: Object, default: null },
    position: { type: Number, default: 0 },
    count: { type: Number, default: 0 },
    prevId: { type: Number, default: null },
    nextId: { type: Number, default: null },
    wallets: { type: Array, required: true },
    now: { type: String, required: true },
});

const payOpen = ref(false);

const bill = computed(() => props.card?.bill);
const payAmount = computed(() => (bill.value && Number(bill.value.total) > 0 ? bill.value.total : props.card?.used ?? ''));

const daysText = computed(() => {
    const days = bill.value?.daysLeft;
    if (days === undefined || days === null) return '';
    if (days > 0) return `${toBn(days)} দিন বাকি`;
    if (days === 0) return 'আজ শেষ দিন';
    return 'সময় পার';
});
</script>

<template>
    <Head title="ক্রেডিট কার্ড" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="ক্রেডিট কার্ড" :back="route('loans.index')">
                <template v-if="count > 1" #right>
                    <div class="flex shrink-0 items-center">
                        <Link
                            v-if="prevId"
                            :href="route('cards.show', prevId)"
                            aria-label="আগের কার্ড"
                            class="flex h-11 w-11 items-center justify-center text-ink-muted"
                        >
                            <ChevronLeft :size="20" :stroke-width="2" aria-hidden="true" />
                        </Link>
                        <span class="text-[13px] text-ink-muted">{{ toBn(position) }} / {{ toBn(count) }}</span>
                        <Link
                            v-if="nextId"
                            :href="route('cards.show', nextId)"
                            aria-label="পরের কার্ড"
                            class="flex h-11 w-11 items-center justify-center text-ink-muted"
                        >
                            <ChevronRight :size="20" :stroke-width="2" aria-hidden="true" />
                        </Link>
                    </div>
                </template>
            </AppHeader>

            <template v-if="card">
                <section class="relative flex h-[172px] flex-col justify-between overflow-hidden rounded-[20px] bg-ink px-5 py-[18px] text-white" aria-label="কার্ড">
                    <div class="absolute -right-10 -top-10 h-40 w-40 rounded-full bg-brand" aria-hidden="true" />
                    <div class="relative flex items-start justify-between">
                        <div class="min-w-0">
                            <p class="truncate text-[13px] text-ink-oncard">{{ card.issuer || 'ক্রেডিট কার্ড' }}</p>
                            <p class="truncate text-lg font-semibold">{{ card.name }}</p>
                        </div>
                        <svg width="40" height="30" viewBox="0 0 40 30" aria-hidden="true" class="shrink-0">
                            <rect width="40" height="30" rx="6" fill="#F2B544" />
                            <path d="M0 11h40M0 19h40M14 0v30M26 0v30" stroke="#C98F25" stroke-width="1.5" />
                        </svg>
                    </div>
                    <p class="relative text-xl tracking-[3px]" :aria-label="card.last4 ? `শেষ চার সংখ্যা ${card.last4}` : undefined">
                        •••• •••• •••• {{ card.last4 || '••••' }}
                    </p>
                    <div class="relative flex items-end justify-between gap-2">
                        <div>
                            <p class="text-[11px] text-ink-oncard">বাকি লিমিট</p>
                            <p class="text-lg font-bold text-gold">{{ money(card.available) }}</p>
                        </div>
                        <p class="text-right text-[11px] text-ink-oncard">শুধু শেষ ৪ সংখ্যা সেভ হয়</p>
                    </div>
                </section>

                <section class="flex flex-col gap-1.5 rounded-2xl border border-surface-border bg-white px-3.5 py-3" aria-label="লিমিট ব্যবহার">
                    <div class="flex justify-between gap-2 text-[13px] text-ink-2">
                        <span>ব্যবহার হয়েছে {{ money(card.used) }}</span>
                        <span>লিমিট {{ money(card.limit) }}</span>
                    </div>
                    <ProgressBar size="lg" :value="card.percent" :color="card.percent >= card.alertPercent ? 'out' : 'brand'" :label="`লিমিটের ${toBn(card.percent)}% ব্যবহার`" />
                    <p class="text-xs text-ink-muted">{{ toBn(card.percent) }}% ব্যবহার · {{ toBn(card.alertPercent) }}% পার হলে নোটিফিকেশন যাবে</p>
                </section>

                <section v-if="bill" class="flex flex-col gap-2 rounded-2xl border border-gold-border bg-gold-tint px-3.5 py-3" aria-label="বিল">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-[15px] font-semibold">{{ bill.label }}</h2>
                        <span
                            v-if="Number(bill.total) > 0"
                            class="rounded-[10px] px-2.5 py-0.5 text-xs font-semibold"
                            :class="bill.daysLeft < 0 ? 'bg-out text-white' : 'bg-gold text-ink'"
                        >
                            {{ daysText }}
                        </span>
                    </div>
                    <dl v-if="Number(bill.total) > 0" class="grid grid-cols-3 gap-2">
                        <div>
                            <dt class="text-xs text-gold-ink">মোট বিল</dt>
                            <dd class="text-base font-bold">{{ money(bill.total) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gold-ink">সর্বনিম্ন</dt>
                            <dd class="text-base font-bold">{{ money(bill.minimum) }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-gold-ink">শেষ তারিখ</dt>
                            <dd class="text-base font-bold">{{ bill.due }}</dd>
                        </div>
                    </dl>
                    <p v-else class="text-sm text-gold-ink">এই বিলে কিছু বাকি নেই।</p>
                </section>
                <p v-else class="text-xs text-ink-muted">
                    বিলের হিসাব দেখতে
                    <Link :href="route('wallets.edit', card.id)" class="font-medium text-brand underline">কার্ডের স্টেটমেন্ট ও বিলের তারিখ</Link>
                    দিন।
                </p>

                <div class="grid grid-cols-[1.3fr_1fr] gap-2.5">
                    <PrimaryButton class="!h-[50px] !text-base" :disabled="!wallets.length" @click="payOpen = true">বিল পরিশোধ</PrimaryButton>
                    <PrimaryButton variant="outline-brand" class="!h-[50px]" :href="route('transactions.create', { mode: 'out', account: card.id })">খরচ লিখুন</PrimaryButton>
                </div>

                <section class="flex flex-col gap-1" aria-labelledby="card-recent">
                    <div class="flex items-baseline justify-between">
                        <h2 id="card-recent" class="text-base font-semibold">কার্ডের সাম্প্রতিক লেনদেন</h2>
                        <Link :href="route('statement.index', { account_id: card.id })" class="flex min-h-touch items-center text-sm font-medium text-brand">{{ bn.actions.seeAll }}</Link>
                    </div>
                    <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                        <Link
                            v-for="row in card.recent"
                            :key="row.id"
                            :href="route('transactions.edit', row.id)"
                            class="flex min-h-[52px] items-center gap-3 border-b border-surface-divider py-1 last:border-b-0"
                        >
                            <span class="flex min-w-0 flex-grow flex-col">
                                <span class="truncate text-[15px] font-medium">{{ row.title }}</span>
                                <span class="text-xs text-ink-muted">{{ row.date }}</span>
                            </span>
                            <span class="shrink-0 whitespace-nowrap text-[15px] font-semibold" :class="row.direction === 'in' ? 'text-in' : 'text-out'">
                                {{ signedMoney(row.amount, row.direction) }}
                            </span>
                        </Link>
                        <p v-if="!card.recent.length" class="py-6 text-center text-sm text-ink-muted">{{ bn.empty.transactions }}</p>
                    </div>
                </section>

                <Link :href="route('wallets.edit', card.id)" class="flex min-h-touch items-center justify-center text-sm font-medium text-brand">কার্ডের তথ্য বদলান</Link>

                <PaySheet
                    v-model="payOpen"
                    :title="`বিল পরিশোধ · ${card.name}`"
                    :action="route('cards.pay', card.id)"
                    :amount="payAmount"
                    :wallets="wallets"
                    :now="now"
                    submit-label="বিল পরিশোধ করুন"
                    :hint="bill && Number(bill.total) > 0 ? `মোট বিল ${money(bill.total)} · সর্বনিম্ন ${money(bill.minimum)}` : ''"
                />
            </template>

            <div v-else class="flex flex-col items-center gap-3 rounded-card border border-surface-border bg-white px-4 py-8 text-center">
                <p class="text-[15px]">এখনো কোনো ক্রেডিট কার্ড যোগ করা হয়নি।</p>
                <PrimaryButton :href="route('wallets.create', { type: 'credit_card' })" size="md">+ কার্ড যোগ করুন</PrimaryButton>
            </div>
        </div>
    </MobileLayout>
</template>
