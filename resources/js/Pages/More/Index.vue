<script setup>
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { usePwaInstall } from '@/pwa/install';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { Bell, BookOpen, ChevronRight, CreditCard, Download, HandCoins, ListTree, LogOut, ShieldCheck, Sparkles, Tag, User, Users, Wallet } from 'lucide-vue-next';
import { computed } from 'vue';

const page = usePage();
const user = computed(() => page.props.auth.user);
const { state, promptInstall } = usePwaInstall();

const showInstallRow = computed(() => !state.installed);

async function installApp() {
    await promptInstall();
}

const sections = [
    {
        title: 'হিসাব',
        items: [
            { label: 'লোন ও DPS', icon: HandCoins, href: route('loans.index') },
            { label: 'ক্রেডিট কার্ড', icon: CreditCard, href: route('cards.index') },
            { label: 'ওয়ালেট', icon: Wallet, href: route('wallets.index') },
            { label: 'খাতা', icon: BookOpen, href: route('books.index') },
            { label: 'নোটিফিকেশন', icon: Bell, href: route('notifications.index') },
        ],
    },
    {
        title: 'পরিবার',
        items: [
            { label: 'পরিবার ও বন্ধু (ফোন/ইমেইল)', icon: Users, href: route('family.index') },
        ],
    },
    {
        title: 'সহজ টুলস',
        items: [
            { label: 'ক্যালকুলেটর · বয়স · নোট · গেম · শেয়ার', icon: Sparkles, href: route('apps.index') },
        ],
    },
    {
        title: 'নিজের সেটিংস',
        items: [
            { label: 'খরচের তালিকা', icon: ListTree, href: route('categories.index') },
            { label: 'কারণের তালিকা', icon: Tag, href: route('purposes.index') },
            { label: 'ওয়ালেট যোগ / ম্যানেজ', icon: Wallet, href: route('wallets.index') },
        ],
    },
    {
        title: 'অ্যাকাউন্ট',
        items: [
            { label: 'প্রোফাইল ও পাসওয়ার্ড', icon: User, href: route('profile.edit') },
            { label: 'লগইন ইতিহাস', icon: ShieldCheck, href: route('security.logins') },
        ],
    },
];
</script>

<template>
    <Head title="আরও" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4">
            <h1 class="text-xl font-semibold">আরও</h1>

            <div class="flex items-center gap-3 rounded-card bg-brand p-4 text-white">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-brand-soft" aria-hidden="true">
                    <User :size="24" :stroke-width="2" />
                </span>
                <div class="min-w-0">
                    <p class="truncate text-lg font-semibold">{{ user.name }}</p>
                    <p class="truncate text-[13px] text-ink-ongreen">{{ user.phone || user.email }}</p>
                </div>
            </div>

            <button
                v-if="showInstallRow"
                type="button"
                class="flex min-h-[54px] w-full items-center gap-3 rounded-2xl border border-brand/20 bg-brand-tint px-3.5 text-left"
                @click="installApp"
            >
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-brand text-white" aria-hidden="true">
                    <Download :size="19" :stroke-width="2" />
                </span>
                <span class="flex-grow">
                    <span class="block text-[15px] font-semibold text-ink">মোবাইলে অ্যাপ ইনস্টল</span>
                    <span class="block text-[12px] text-ink-muted">হোম স্ক্রিনে আইকন — অ্যান্ড্রয়েড অ্যাপের মতো</span>
                </span>
                <ChevronRight :size="18" :stroke-width="2" class="text-brand" aria-hidden="true" />
            </button>

            <p
                v-else-if="state.installed"
                class="rounded-2xl border border-surface-border bg-white px-3.5 py-3 text-[13px] text-ink-muted"
            >
                অ্যাপ ইনস্টল করা আছে — হোম স্ক্রিনের আইকন থেকে খুলুন।
            </p>

            <section v-for="section in sections" :key="section.title" class="flex flex-col gap-1.5">
                <h2 class="text-[13px] font-semibold text-ink-muted">{{ section.title }}</h2>
                <ul class="rounded-2xl border border-surface-border bg-white px-3.5">
                    <li v-for="item in section.items" :key="item.label" class="border-b border-surface-divider last:border-b-0">
                        <component
                            :is="item.href ? Link : 'div'"
                            :href="item.href"
                            class="flex min-h-[54px] items-center gap-3"
                            :aria-disabled="item.soon ? 'true' : undefined"
                        >
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl" :class="item.soon ? 'bg-surface-divider text-ink-muted' : 'bg-brand-tint text-brand'" aria-hidden="true">
                                <component :is="item.icon" :size="19" :stroke-width="2" />
                            </span>
                            <span class="flex-grow text-[15px]" :class="item.soon ? 'text-ink-muted' : 'font-medium'">{{ item.label }}</span>
                            <span v-if="item.soon" class="rounded-full bg-gold-soft px-2 py-0.5 text-xs font-medium text-gold-ink">{{ bn.labels.soon }}</span>
                            <ChevronRight v-else :size="18" :stroke-width="2" class="text-ink-muted" aria-hidden="true" />
                        </component>
                    </li>
                </ul>
            </section>

            <Link
                :href="route('logout')"
                method="post"
                as="button"
                class="flex min-h-btn w-full items-center justify-center gap-2 rounded-field border-[1.5px] border-out bg-white text-[15px] font-semibold text-out"
            >
                <LogOut :size="19" :stroke-width="2" aria-hidden="true" />লগআউট
            </Link>
        </div>
    </MobileLayout>
</template>
