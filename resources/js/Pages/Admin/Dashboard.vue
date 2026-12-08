<script setup>
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    totalUsers: { type: Number, required: true },
});
</script>

<template>
    <Head title="Admin Dashboard" />
    <AdminLayout title="Admin Dashboard">
        <div class="mx-auto max-w-xl rounded-2xl border border-slate-200 bg-white p-6 text-center sm:p-10">
            <p class="text-sm font-medium text-slate-500">Total registered users</p>
            <p class="mt-3 text-5xl font-semibold tabular-nums text-slate-900 sm:text-6xl">{{ totalUsers }}</p>
            <p class="mt-3 text-sm text-slate-500">App account registrations only</p>
            <Link
                :href="route('admin.logs.index')"
                class="mt-6 inline-flex min-h-11 items-center justify-center rounded-full bg-slate-900 px-5 text-sm font-semibold text-white"
            >
                User error logs
            </Link>
        </div>
    </AdminLayout>
</template>
