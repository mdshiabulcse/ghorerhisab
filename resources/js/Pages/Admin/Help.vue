<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    help: { type: Object, required: true },
    guides: { type: Array, required: true },
});
</script>

<template>
    <Head title="Admin help" />
    <AdminLayout title="Help for ops">
        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm">
            <p class="font-semibold">Support contacts</p>
            <p class="mt-1">Email: {{ help.support_email || '—' }}</p>
            <p>Phone: {{ help.support_phone || '—' }}</p>
            <p v-if="help.notes" class="mt-2 whitespace-pre-wrap text-slate-600">{{ help.notes }}</p>
        </div>

        <div class="grid gap-3 md:grid-cols-2">
            <article v-for="g in guides" :key="g.title" class="rounded-2xl border border-slate-200 bg-white p-4">
                <h2 class="font-semibold text-slate-900">{{ g.title }}</h2>
                <p class="mt-2 text-sm text-slate-600">{{ g.body }}</p>
            </article>
        </div>
    </AdminLayout>
</template>
