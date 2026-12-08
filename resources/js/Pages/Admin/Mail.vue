<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import AdminLayout from '@/Layouts/AdminLayout.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    mail: { type: Object, required: true },
});

const form = useForm({
    mailer: props.mail.mailer ?? 'log',
    host: props.mail.host ?? '',
    port: props.mail.port ?? '2525',
    username: props.mail.username ?? '',
    password: '',
    scheme: props.mail.scheme ?? '',
    from_address: props.mail.from_address ?? '',
    from_name: props.mail.from_name ?? '',
});

const testForm = useForm({
    to: props.mail.from_address ?? '',
});

const mailers = [
    { value: 'log', label: 'log (file only)' },
    { value: 'smtp', label: 'smtp' },
    { value: 'sendmail', label: 'sendmail' },
    { value: 'array', label: 'array (tests)' },
];

const schemes = [
    { value: '', label: 'default' },
    { value: 'smtp', label: 'smtp' },
    { value: 'smtps', label: 'smtps' },
];

const save = () => form.put(route('admin.mail.update'));
const sendTest = () => testForm.post(route('admin.mail.test'));
</script>

<template>
    <Head title="Mail settings" />
    <AdminLayout title="Mail settings & errors">
        <div v-if="mail.issues?.length" class="rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="font-semibold">Mail check</p>
            <ul class="mt-1 list-disc pl-5">
                <li v-for="issue in mail.issues" :key="issue">{{ issue }}</li>
            </ul>
        </div>

        <form class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:grid-cols-2" @submit.prevent="save">
            <SelectField id="mailer" v-model="form.mailer" label="Mailer" :options="mailers" :error="form.errors.mailer" />
            <TextField id="from_name" v-model="form.from_name" label="From name" :error="form.errors.from_name" />
            <TextField id="from_address" v-model="form.from_address" type="email" label="From address" :error="form.errors.from_address" />
            <TextField id="host" v-model="form.host" label="SMTP host" :error="form.errors.host" />
            <TextField id="port" v-model="form.port" label="SMTP port" inputmode="numeric" :error="form.errors.port" />
            <TextField id="username" v-model="form.username" label="SMTP username" :error="form.errors.username" />
            <TextField
                id="password"
                v-model="form.password"
                type="password"
                label="SMTP password"
                :hint="mail.password_set ? 'Leave blank to keep current password' : 'Not set yet'"
                :error="form.errors.password"
            />
            <SelectField id="scheme" v-model="form.scheme" label="Scheme" :options="schemes" :error="form.errors.scheme" />
            <div class="sm:col-span-2">
                <PrimaryButton type="submit" :loading="form.processing">Save mail settings</PrimaryButton>
            </div>
        </form>

        <form class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-end" @submit.prevent="sendTest">
            <TextField id="to" v-model="testForm.to" type="email" label="Send test mail to" class="flex-grow" :error="testForm.errors.to" />
            <PrimaryButton type="submit" variant="outline-brand" :loading="testForm.processing" class="sm:w-auto">Send test</PrimaryButton>
        </form>
    </AdminLayout>
</template>
