<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    mustVerifyEmail: { type: Boolean, default: false },
    status: { type: String, default: null },
});

const user = usePage().props.auth.user;

const profile = useForm({ name: user.name, phone: user.phone ?? '', email: user.email });
const password = useForm({ current_password: '', password: '', password_confirmation: '' });
const closing = useForm({ password: '' });
const closeOpen = ref(false);

const saveProfile = () => profile.patch(route('profile.update'), { preserveScroll: true });

const savePassword = () =>
    password.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: () => password.reset(),
        onError: () => password.reset('password', 'password_confirmation'),
    });

const closeAccount = () =>
    closing.delete(route('profile.destroy'), {
        preserveScroll: true,
        onFinish: () => closing.reset(),
    });
</script>

<template>
    <Head title="প্রোফাইল" />

    <MobileLayout active="more">
        <div class="flex flex-col gap-4 px-5 pt-4">
            <AppHeader title="প্রোফাইল ও পাসওয়ার্ড" :back="route('more')" />

            <form class="flex flex-col gap-3 rounded-card border border-surface-border bg-white p-4" novalidate @submit.prevent="saveProfile">
                <h2 class="text-[17px] font-semibold">আপনার তথ্য</h2>
                <TextField id="name" v-model="profile.name" label="নাম" required autocomplete="name" :error="profile.errors.name" />
                <TextField id="phone" v-model="profile.phone" type="tel" label="মোবাইল নম্বর" inputmode="tel" autocomplete="tel" placeholder="01XXXXXXXXX" :error="profile.errors.phone" />
                <TextField id="email" v-model="profile.email" type="email" label="ইমেইল" required autocomplete="email" :error="profile.errors.email" />

                <p v-if="mustVerifyEmail && user.email_verified_at === null" class="text-sm text-ink-2">
                    ইমেইল এখনো যাচাই হয়নি।
                    <Link :href="route('verification.send')" method="post" as="button" class="font-medium text-brand underline">আবার লিংক পাঠান</Link>
                </p>
                <p v-if="status === 'verification-link-sent'" class="text-sm text-in">নতুন যাচাই লিংক পাঠানো হয়েছে।</p>

                <PrimaryButton type="submit" size="md" :loading="profile.processing">{{ bn.actions.save }}</PrimaryButton>
            </form>

            <form class="flex flex-col gap-3 rounded-card border border-surface-border bg-white p-4" novalidate @submit.prevent="savePassword">
                <h2 class="text-[17px] font-semibold">পাসওয়ার্ড বদলান</h2>
                <TextField id="current_password" v-model="password.current_password" type="password" label="বর্তমান পাসওয়ার্ড" autocomplete="current-password" :error="password.errors.current_password" />
                <TextField id="new_password" v-model="password.password" type="password" label="নতুন পাসওয়ার্ড" autocomplete="new-password" :error="password.errors.password" />
                <TextField id="password_confirmation" v-model="password.password_confirmation" type="password" label="নতুন পাসওয়ার্ড আবার" autocomplete="new-password" :error="password.errors.password_confirmation" />
                <p v-if="password.recentlySuccessful" class="text-sm text-in" role="status">পাসওয়ার্ড বদলানো হয়েছে।</p>
                <PrimaryButton type="submit" size="md" :loading="password.processing">পাসওয়ার্ড সেভ করুন</PrimaryButton>
            </form>

            <section class="flex flex-col gap-3 rounded-card border border-surface-border bg-white p-4">
                <h2 class="text-[17px] font-semibold text-out">অ্যাকাউন্ট বন্ধ করুন</h2>
                <p class="text-sm text-ink-2">অ্যাকাউন্ট বন্ধ করলে আপনার সব খাতা, ওয়ালেট, লেনদেন ও রসিদ চিরতরে মুছে যাবে। আগে স্টেটমেন্টের PDF নামিয়ে রাখুন।</p>
                <PrimaryButton variant="outline-out" size="md" @click="closeOpen = true">অ্যাকাউন্ট বন্ধ করুন</PrimaryButton>
            </section>
        </div>

        <BottomSheet v-model="closeOpen" title="সত্যিই অ্যাকাউন্ট বন্ধ করবেন?">
            <form class="flex flex-col gap-3" novalidate @submit.prevent="closeAccount">
                <NoticeBox variant="danger">এটা আর ফেরানো যাবে না। নিশ্চিত করতে পাসওয়ার্ড লিখুন।</NoticeBox>
                <TextField id="close_password" v-model="closing.password" type="password" label="পাসওয়ার্ড" autocomplete="current-password" :error="closing.errors.password" />
                <PrimaryButton type="submit" variant="out" :loading="closing.processing">চিরতরে বন্ধ করুন</PrimaryButton>
            </form>
        </BottomSheet>
    </MobileLayout>
</template>
