<script setup>
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import { Head, useForm } from '@inertiajs/vue3';

const form = useForm({
    email: '',
    password: '',
    remember: true,
});

const submit = () => {
    form.post(route('admin.login.store'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <Head title="Manage Login" />

    <div class="flex min-h-screen flex-col bg-slate-900 lg:flex-row">
        <!-- Desktop brand panel -->
        <aside class="hidden flex-col justify-between bg-slate-950 px-10 py-12 text-white lg:flex lg:w-[42%]">
            <div>
                <p class="text-xs font-semibold uppercase tracking-[0.2em] text-emerald-400">Manage panel</p>
                <h1 class="mt-4 text-4xl font-semibold leading-tight">ঘরের হিসাব<br />Ops Console</h1>
                <p class="mt-4 max-w-sm text-sm leading-relaxed text-slate-400">
                    Separate login from the user app. Check mail settings, error logs, scheduler, and defaults — on desktop or phone.
                </p>
            </div>
            <p class="text-xs text-slate-500">URL: /manage/login · User app stays at /login</p>
        </aside>

        <!-- Form: mobile full width + desktop right -->
        <div class="flex flex-grow items-center justify-center px-4 py-8 sm:px-6">
            <form
                class="w-full max-w-md rounded-2xl bg-white p-5 shadow-xl sm:p-7"
                novalidate
                @submit.prevent="submit"
            >
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Separate login</p>
                <h2 class="mt-1 text-2xl font-semibold text-slate-900">Manage login</h2>
                <p class="mt-1 text-sm text-slate-600">
                    Not the family app. Use this only for ops: mail, logs, scheduler.
                </p>
                <p class="mt-2 rounded-lg bg-slate-100 px-2.5 py-1.5 font-mono text-xs text-slate-600">/manage/login</p>

                <div class="mt-5 flex flex-col gap-3">
                    <TextField
                        id="email"
                        v-model="form.email"
                        type="email"
                        label="Admin email"
                        placeholder="admin@ghorerhisab.local"
                        autocomplete="username"
                        required
                        autofocus
                        :error="form.errors.email"
                    />
                    <TextField
                        id="password"
                        v-model="form.password"
                        type="password"
                        label="Password"
                        autocomplete="current-password"
                        required
                        :error="form.errors.password"
                    />
                    <label class="flex min-h-11 items-center gap-2 text-sm text-slate-700">
                        <input v-model="form.remember" type="checkbox" class="h-4 w-4 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                        Remember me
                    </label>
                    <PrimaryButton type="submit" :loading="form.processing">Login to manage panel</PrimaryButton>
                </div>
            </form>
        </div>
    </div>
</template>
