<script setup>
import { Link } from '@inertiajs/vue3';
import { House, LayoutGrid, List, Plus, Users } from 'lucide-vue-next';
import bn from '@/lang/bn';

defineProps({
    // home | transactions | people | more
    active: { type: String, default: '' },
});

const items = [
    { key: 'home', label: bn.nav.home, route: 'home', icon: House },
    { key: 'transactions', label: bn.nav.transactions, route: 'statement.index', icon: List },
    { key: 'people', label: bn.nav.people, route: 'contacts.index', icon: Users },
    { key: 'more', label: bn.nav.more, route: 'more', icon: LayoutGrid },
];
</script>

<template>
    <nav
        :aria-label="bn.nav.label"
        class="fixed bottom-0 left-1/2 z-30 grid h-[calc(76px+env(safe-area-inset-bottom))] w-full max-w-phone -translate-x-1/2 grid-cols-5 items-center border-t border-surface-border bg-white pb-[env(safe-area-inset-bottom)]"
    >
        <template v-for="(item, index) in items" :key="item.key">
            <Link
                :href="route(item.route)"
                :aria-current="active === item.key ? 'page' : undefined"
                class="flex flex-col items-center justify-center gap-0.5 self-stretch text-xs"
                :class="active === item.key ? 'font-semibold text-brand' : 'text-ink-muted'"
            >
                <component :is="item.icon" :size="24" :stroke-width="2" aria-hidden="true" />
                {{ item.label }}
            </Link>

            <Link
                v-if="index === 1"
                :href="route('transactions.create')"
                :aria-label="bn.nav.newEntry"
                class="-mt-[30px] flex h-[58px] w-[58px] items-center justify-center justify-self-center rounded-full bg-brand text-white shadow-fab transition hover:bg-brand-dark"
            >
                <Plus :size="26" :stroke-width="2.5" aria-hidden="true" />
            </Link>
        </template>
    </nav>
</template>
