<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    defaults: { type: Object, required: true },
    help: { type: Object, required: true },
    app: { type: Object, required: true },
});

const form = useForm({
    support_email: props.help.support_email ?? '',
    support_phone: props.help.support_phone ?? '',
    notes: props.help.notes ?? '',
});

const save = () => form.put(route('admin.settings.help'));
</script>

<template>
    <Head title="Default settings" />
    <AdminLayout title="Default settings">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs text-slate-500">System categories</p>
                <p class="text-2xl font-semibold">{{ defaults.system_categories }}</p>
                <p class="text-xs text-slate-500">user_id null · locked for users</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs text-slate-500">System purposes</p>
                <p class="text-2xl font-semibold">{{ defaults.system_purposes }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs text-slate-500">System relations</p>
                <p class="text-2xl font-semibold">{{ defaults.system_relations }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs text-slate-500">Queue jobs</p>
                <p class="text-2xl font-semibold">{{ defaults.jobs }}</p>
            </div>
            <div class="rounded-2xl border border-slate-200 bg-white p-4">
                <p class="text-xs text-slate-500">Failed jobs</p>
                <p class="text-2xl font-semibold" :class="defaults.failed_jobs ? 'text-rose-700' : ''">{{ defaults.failed_jobs }}</p>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-4 text-sm text-slate-700">
            <p class="font-semibold">App runtime (read-only)</p>
            <dl class="mt-2 grid gap-1 sm:grid-cols-2">
                <div><dt class="inline text-slate-500">name:</dt> {{ app.name }}</div>
                <div><dt class="inline text-slate-500">url:</dt> {{ app.url }}</div>
                <div><dt class="inline text-slate-500">env:</dt> {{ app.env }}</div>
                <div><dt class="inline text-slate-500">debug:</dt> {{ app.debug ? 'true' : 'false' }}</div>
                <div><dt class="inline text-slate-500">timezone:</dt> {{ app.timezone }}</div>
                <div><dt class="inline text-slate-500">queue:</dt> {{ app.queue }}</div>
                <div><dt class="inline text-slate-500">cache:</dt> {{ app.cache }}</div>
                <div><dt class="inline text-slate-500">session:</dt> {{ app.session }}</div>
            </dl>
        </div>

        <form class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4" @submit.prevent="save">
            <p class="font-semibold">Help / support defaults</p>
            <TextField id="support_email" v-model="form.support_email" type="email" label="Support email" :error="form.errors.support_email" />
            <TextField id="support_phone" v-model="form.support_phone" label="Support phone" :error="form.errors.support_phone" />
            <label class="flex flex-col gap-1 text-[13px] font-medium text-ink-2">
                Help notes
                <textarea v-model="form.notes" rows="4" class="rounded-xl border border-surface-input px-3 py-2 text-[15px] font-normal" />
                <span v-if="form.errors.notes" class="text-[13px] text-out">{{ form.errors.notes }}</span>
            </label>
            <PrimaryButton type="submit" :loading="form.processing">Save help settings</PrimaryButton>
        </form>
    </AdminLayout>
</template>
