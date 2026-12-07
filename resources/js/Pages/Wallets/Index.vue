<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { money } from '@/lib/format';
import { Head, Link } from '@inertiajs/vue3';
import { Banknote, ChevronRight, CreditCard, Landmark, Plus, Smartphone } from 'lucide-vue-next';

defineProps({
    wallets: { type: Array, required: true },
});

const icons = { cash: Banknote, bank: Landmark, mfs: Smartphone, credit_card: CreditCard };
</script>

<template>
    <Head title="ওয়ালেট" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="ওয়ালেট" :back="route('more')">
                <template #right>
                    <Link :href="route('wallets.create')" class="flex h-11 shrink-0 items-center gap-1.5 rounded-full bg-brand px-4 text-[15px] font-semibold text-white hover:bg-brand-dark">
                        <Plus :size="18" :stroke-width="2.5" aria-hidden="true" />{{ bn.actions.new }}
                    </Link>
                </template>
            </AppHeader>

            <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                <Link
                    v-for="w in wallets"
                    :key="w.id"
                    :href="w.type === 'credit_card' ? route('cards.show', w.id) : route('wallets.edit', w.id)"
                    class="flex min-h-[60px] items-center gap-3 border-b border-surface-divider py-2 last:border-b-0"
                    :class="{ 'opacity-60': !w.is_active }"
                >
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-tint text-brand" aria-hidden="true">
                        <component :is="icons[w.type] ?? Banknote" :size="20" :stroke-width="2" />
                    </span>
                    <span class="flex min-w-0 flex-grow flex-col">
                        <span class="truncate text-[15px] font-medium">{{ w.name }}</span>
                        <span class="truncate text-xs text-ink-muted">
                            {{ w.type_label }}<template v-if="w.credit_limit"> · লিমিট {{ money(w.credit_limit) }}</template><template v-if="!w.is_active"> · বন্ধ</template>
                        </span>
                    </span>
                    <span class="shrink-0 whitespace-nowrap text-[15px] font-semibold" :class="{ 'text-out': Number(w.balance) < 0 }">{{ money(w.balance) }}</span>
                    <ChevronRight :size="18" :stroke-width="2" class="shrink-0 text-ink-muted" aria-hidden="true" />
                </Link>
                <p v-if="!wallets.length" class="py-6 text-center text-sm text-ink-muted">এখনো কোনো ওয়ালেট নেই।</p>
            </div>

            <p class="text-xs text-ink-muted">ক্রেডিট কার্ডের ব্যালেন্স মাইনাস মানে কার্ডে এত টাকা বকেয়া। মোট ব্যালেন্সে কার্ড ধরা হয় না।</p>
        </div>
    </MobileLayout>
</template>
