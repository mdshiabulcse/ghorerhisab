<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import { Menu, X } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';

defineProps({
    title: { type: String, default: '' },
});

const page = usePage();
const admin = computed(() => page.props.auth?.admin);
const flashSuccess = computed(() => page.props.flash?.success);
const flashError = computed(() => page.props.flash?.error);
const menuOpen = ref(false);

const nav = [
    { label: 'Dashboard', href: 'admin.dashboard' },
    { label: 'Mail', href: 'admin.mail.edit' },
    { label: 'User errors', href: 'admin.logs.index' },
    { label: 'Scheduler', href: 'admin.scheduler.index' },
    { label: 'Defaults', href: 'admin.settings.edit' },
    { label: 'Help', href: 'admin.help' },
];

watch(
    () => page.url,
    () => {
        menuOpen.value = false;
    },
);
</script>

<template>
    <div class="min-h-screen bg-slate-100 text-slate-900 lg:flex">
        <!-- Desktop sidebar -->
        <aside class="hidden w-60 shrink-0 flex-col bg-slate-900 text-white lg:flex">
            <div class="border-b border-slate-800 px-4 py-4">
                <p class="text-[11px] uppercase tracking-wide text-slate-400">Manage panel</p>
                <p class="truncate text-base font-semibold">ঘরের হিসাব Ops</p>
                <p class="mt-1 truncate text-xs text-slate-400">{{ admin?.email }}</p>
            </div>
            <nav class="flex flex-grow flex-col gap-1 p-3">
                <Link
                    v-for="item in nav"
                    :key="item.href"
                    :href="route(item.href)"
                    class="rounded-lg px-3 py-2.5 text-sm"
                    :class="route().current(item.href) ? 'bg-emerald-500 text-white' : 'text-slate-200 hover:bg-slate-800'"
                >
                    {{ item.label }}
                </Link>
            </nav>
            <div class="border-t border-slate-800 p-3">
                <Link
                    :href="route('admin.logout')"
                    method="post"
                    as="button"
                    class="w-full rounded-lg border border-slate-600 px-3 py-2 text-sm hover:bg-slate-800"
                >
                    Logout
                </Link>
            </div>
        </aside>

        <div class="flex min-w-0 flex-grow flex-col">
            <!-- Mobile top bar -->
            <header class="sticky top-0 z-30 border-b border-slate-200 bg-slate-900 text-white lg:hidden">
                <div class="flex items-center gap-2 px-3 py-3">
                    <button
                        type="button"
                        class="flex h-10 w-10 items-center justify-center rounded-lg bg-slate-800"
                        :aria-expanded="menuOpen ? 'true' : 'false'"
                        aria-label="Menu"
                        @click="menuOpen = !menuOpen"
                    >
                        <X v-if="menuOpen" :size="20" :stroke-width="2" aria-hidden="true" />
                        <Menu v-else :size="20" :stroke-width="2" aria-hidden="true" />
                    </button>
                    <div class="min-w-0 flex-grow">
                        <p class="text-[11px] uppercase tracking-wide text-slate-400">Manage · /manage</p>
                        <h1 class="truncate text-base font-semibold">{{ title || 'Ops' }}</h1>
                    </div>
                    <Link
                        :href="route('admin.logout')"
                        method="post"
                        as="button"
                        class="rounded-lg border border-slate-600 px-2.5 py-1.5 text-xs"
                    >
                        Logout
                    </Link>
                </div>

                <nav v-if="menuOpen" class="border-t border-slate-800 px-3 pb-3 pt-2">
                    <div class="flex flex-col gap-1">
                        <Link
                            v-for="item in nav"
                            :key="item.href"
                            :href="route(item.href)"
                            class="rounded-lg px-3 py-2.5 text-sm"
                            :class="route().current(item.href) ? 'bg-emerald-500 text-white' : 'bg-slate-800 text-slate-200'"
                        >
                            {{ item.label }}
                        </Link>
                    </div>
                    <p class="mt-2 truncate px-1 text-xs text-slate-400">{{ admin?.email }}</p>
                </nav>

                <!-- Horizontal quick nav on mobile when menu closed -->
                <nav v-else class="flex gap-1 overflow-x-auto px-3 pb-3" aria-label="Quick nav">
                    <Link
                        v-for="item in nav"
                        :key="`m-${item.href}`"
                        :href="route(item.href)"
                        class="shrink-0 rounded-full px-3 py-1.5 text-xs"
                        :class="route().current(item.href) ? 'bg-emerald-500 text-white' : 'bg-slate-800 text-slate-200'"
                    >
                        {{ item.label }}
                    </Link>
                </nav>
            </header>

            <!-- Desktop page title -->
            <div class="hidden border-b border-slate-200 bg-white px-6 py-4 lg:block">
                <h1 class="text-xl font-semibold text-slate-900">{{ title || 'Ops dashboard' }}</h1>
                <p class="text-sm text-slate-500">Separate manage panel · desktop &amp; mobile</p>
            </div>

            <main class="mx-auto w-full max-w-6xl flex-grow px-3 py-4 sm:px-4 lg:px-6 lg:py-6">
                <div class="flex flex-col gap-4">
                    <div v-if="flashSuccess" class="rounded-xl border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">{{ flashSuccess }}</div>
                    <div v-if="flashError" class="rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 text-sm text-rose-800">{{ flashError }}</div>
                    <slot />
                </div>
            </main>
        </div>
    </div>
</template>
