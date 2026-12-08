<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, router } from '@inertiajs/vue3';

defineProps({
    tasks: { type: Array, required: true },
    timezone: { type: String, required: true },
    hint: { type: String, required: true },
});

function runReminders() {
    router.post(route('admin.scheduler.reminders'));
}
</script>

<template>
    <Head title="Scheduler" />
    <AdminLayout title="Mail / reminder scheduler">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-700">
            <p>Timezone: <strong>{{ timezone }}</strong></p>
            <p class="mt-1 text-slate-500">{{ hint }}</p>
            <PrimaryButton class="mt-3 !w-auto" size="md" @click="runReminders">Run reminders now</PrimaryButton>
        </div>

        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div v-for="task in tasks" :key="task.command + task.expression" class="border-b border-slate-100 px-4 py-3 last:border-b-0">
                <p class="font-medium text-slate-900">{{ task.description }}</p>
                <p class="mt-1 text-sm text-slate-600">{{ task.command }}</p>
                <p class="mt-1 text-xs text-slate-500">cron {{ task.expression }} · next {{ task.next || '—' }} · {{ task.timezone }}</p>
            </div>
            <p v-if="!tasks.length" class="px-4 py-8 text-center text-sm text-slate-500">No scheduled tasks registered.</p>
        </div>
    </AdminLayout>
</template>
