<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';

const props = defineProps({
    keepDays: { type: Number, required: true },
    firstProblems: { type: Array, required: true },
    recent: { type: Array, required: true },
    dailyStatus: { type: Array, required: true },
});

function resolveOne(id) {
    router.post(route('admin.logs.resolve', id), {}, { preserveScroll: true });
}

function resolveFirst(id) {
    router.post(route('admin.logs.resolve', id), {}, { preserveScroll: true });
}

function prune() {
    if (!window.confirm(`Delete log files & error rows older than ${props.keepDays} days?`)) return;
    router.post(route('admin.logs.prune'), {}, { preserveScroll: true });
}
</script>

<template>
    <Head title="Error logs" />
    <AdminLayout title="Error logs">
        <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="font-semibold text-slate-900">Bug-fix logs</p>
                <p class="text-sm text-slate-500">First open problems · daily Laravel files · keep {{ keepDays }} days</p>
            </div>
            <PrimaryButton variant="outline-out" size="md" class="!w-auto" @click="prune">Prune &gt; {{ keepDays }} days</PrimaryButton>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">First open problems</h2>
            <p class="mt-1 text-sm text-slate-500">Oldest unresolved errors — start bug fixing here.</p>
            <div class="mt-3 divide-y divide-slate-100">
                <div v-for="row in firstProblems" :key="row.first_error.id" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p class="text-sm text-rose-800">
                            <span class="font-semibold">{{ row.first_error.exception }}</span>
                            · {{ row.first_error.message }}
                        </p>
                        <p class="text-xs text-slate-500">{{ row.first_error.created_at }} · {{ row.open_count }} open · {{ row.first_error.url }}</p>
                    </div>
                    <PrimaryButton size="md" class="!w-auto shrink-0" variant="outline-brand" @click="resolveFirst(row.first_error.id)">Resolve</PrimaryButton>
                </div>
                <p v-if="!firstProblems.length" class="py-6 text-center text-sm text-slate-500">No open errors in the last {{ keepDays }} days.</p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">Recent errors</h2>
            <div class="mt-3 divide-y divide-slate-100">
                <div v-for="row in recent" :key="row.id" class="flex flex-col gap-2 py-3 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold" :class="row.resolved ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-800'">
                                {{ row.resolved ? 'resolved' : row.level }}
                            </span>
                            <span class="text-xs text-slate-500">{{ row.created_at }}</span>
                        </div>
                        <p class="mt-1 text-sm font-medium">{{ row.exception }}</p>
                        <p class="break-words text-sm text-slate-700">{{ row.message }}</p>
                        <p class="text-xs text-slate-500">{{ row.method }} {{ row.url }}</p>
                    </div>
                    <PrimaryButton v-if="!row.resolved" size="md" class="!w-auto shrink-0" variant="ghost" @click="resolveOne(row.id)">Resolve</PrimaryButton>
                </div>
                <p v-if="!recent.length" class="py-6 text-center text-sm text-slate-500">No recent errors.</p>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-4">
            <h2 class="font-semibold">Daily Laravel log status (last {{ keepDays }} days)</h2>
            <p class="mt-1 text-sm text-slate-500">Files: storage/logs/laravel-YYYY-MM-DD.log · older than {{ keepDays }} days auto-deleted nightly</p>
            <div class="mt-3 overflow-x-auto">
                <table class="min-w-full text-left text-sm">
                    <thead class="text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-2 py-2">Date</th>
                            <th class="px-2 py-2">File</th>
                            <th class="px-2 py-2">Status</th>
                            <th class="px-2 py-2">Size</th>
                            <th class="px-2 py-2">Updated</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="day in dailyStatus" :key="day.file" class="border-t border-slate-100">
                            <td class="px-2 py-2 font-medium">{{ day.date }}</td>
                            <td class="px-2 py-2 font-mono text-xs">{{ day.file }}</td>
                            <td class="px-2 py-2">
                                <span :class="day.exists ? 'text-emerald-700' : 'text-slate-400'">{{ day.exists ? 'present' : 'none' }}</span>
                            </td>
                            <td class="px-2 py-2 tabular-nums">{{ day.size ? `${Math.round(day.size / 1024)} KB` : '—' }}</td>
                            <td class="px-2 py-2 text-slate-500">{{ day.mtime || '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </AdminLayout>
</template>
