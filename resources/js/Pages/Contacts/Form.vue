<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { initials } from '@/lib/format';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import { Check, UserRound } from 'lucide-vue-next';
import { computed, watch } from 'vue';

const props = defineProps({
    contact: { type: Object, default: null },
    relationTypes: { type: Array, required: true },
    // Accepted family/friends only — never the full user list
    linkableUsers: { type: Array, default: () => [] },
});

const editing = computed(() => !!props.contact);
const page = usePage();

const form = useForm({
    name: props.contact?.name ?? '',
    relation_type_id: props.contact?.relation_type_id ?? null,
    phone: props.contact?.phone ?? '',
    note: props.contact?.note ?? '',
    linked_user_id: props.contact?.linked_user_id ?? null,
});

const sameId = (a, b) => a != null && b != null && Number(a) === Number(b);

const selectedAppUser = computed(() => props.linkableUsers.find((u) => sameId(u.value, form.linked_user_id)) ?? null);

function pickAppUser(id) {
    form.linked_user_id = sameId(form.linked_user_id, id) ? null : id;
}

// Fill phone from the linked account when empty — never change your nickname or their User.name.
watch(
    () => form.linked_user_id,
    (id) => {
        const user = props.linkableUsers.find((u) => sameId(u.value, id));
        if (user?.phone && !form.phone) {
            form.phone = user.phone;
        }
    },
);

const submit = () => (editing.value ? form.put(route('contacts.update', props.contact.id)) : form.post(route('contacts.store')));

const destroy = () => {
    if (window.confirm(bn.confirmDelete)) router.delete(route('contacts.destroy', props.contact.id), { preserveScroll: true });
};

const deleteError = computed(() => page.props.errors?.contact);
</script>

<template>
    <Head :title="editing ? 'তথ্য সম্পাদনা' : 'নতুন মানুষ'" />

    <MobileLayout active="people">
        <form class="flex flex-col gap-4 px-5 pt-4" novalidate @submit.prevent="submit">
            <AppHeader :title="editing ? 'তথ্য সম্পাদনা' : 'নতুন মানুষ'" :back="route('contacts.index', editing ? { selected: contact.id } : {})" />

            <TextField id="name" v-model="form.name" label="নাম (আপনার ডাকনাম)" placeholder="যেমন: আব্বা" required autofocus :error="form.errors.name" />
            <SelectField id="relation" v-model="form.relation_type_id" label="সম্পর্ক" :options="relationTypes" :placeholder="bn.labels.choose" :error="form.errors.relation_type_id" />

            <div class="flex flex-col gap-2">
                <div class="flex items-baseline justify-between gap-2">
                    <p class="text-[13px] font-medium text-ink-2">অ্যাপ অ্যাকাউন্ট</p>
                    <p class="text-[12px] text-ink-muted">শুধু গ্রহণ করা পরিবার</p>
                </div>

                <div v-if="linkableUsers.length" class="overflow-hidden rounded-2xl border border-surface-border bg-white" role="listbox" aria-label="গ্রহণ করা পরিবার/বন্ধু">
                    <button
                        v-for="user in linkableUsers"
                        :key="user.value"
                        type="button"
                        role="option"
                        class="flex min-h-[56px] w-full items-center gap-3 border-b border-surface-divider px-3.5 text-left last:border-b-0"
                        :aria-selected="sameId(form.linked_user_id, user.value)"
                        :class="sameId(form.linked_user_id, user.value) ? 'bg-brand-tint' : 'bg-white'"
                        @click="pickAppUser(user.value)"
                    >
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-in-tint text-sm font-bold text-brand" aria-hidden="true">
                            {{ initials(user.label.split(' · ')[0]) }}
                        </span>
                        <span class="min-w-0 flex-grow">
                            <span class="block truncate text-[15px] font-semibold text-ink">{{ user.label.split(' · ')[0] }}</span>
                            <span class="block truncate text-[12px] text-ink-muted">{{ [user.relation, user.phone].filter(Boolean).join(' · ') }}</span>
                        </span>
                        <span
                            class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full border"
                            :class="sameId(form.linked_user_id, user.value) ? 'border-brand bg-brand text-white' : 'border-surface-input text-transparent'"
                            aria-hidden="true"
                        >
                            <Check :size="16" :stroke-width="2.5" />
                        </span>
                    </button>
                </div>

                <button
                    v-if="form.linked_user_id"
                    type="button"
                    class="self-start text-[13px] font-medium text-ink-muted underline"
                    @click="form.linked_user_id = null"
                >
                    লিংক সরান
                </button>

                <p v-if="form.errors.linked_user_id" class="text-[13px] text-out">{{ form.errors.linked_user_id }}</p>

                <NoticeBox v-if="selectedAppUser || contact?.linked_user_name">
                    অ্যাপে আছেন:
                    <strong>{{ selectedAppUser?.label?.split(' · ')[0] || contact.linked_user_name }}</strong>
                    — তাদের নাম এখান থেকে বদলানো যায় না।
                </NoticeBox>

                <NoticeBox v-else-if="!linkableUsers.length">
                    <span class="inline-flex items-start gap-2">
                        <UserRound :size="18" :stroke-width="2" class="mt-0.5 shrink-0" aria-hidden="true" />
                        <span>
                            এখানে সব ইউজার দেখাবে না। প্রথমে
                            <Link :href="route('family.create')" class="font-semibold text-brand underline">ফোন/ইমেইল দিয়ে পরিবার যোগ</Link>
                            করুন; গ্রহণ হলে এখানে আসবে।
                        </span>
                    </span>
                </NoticeBox>
            </div>

            <TextField id="phone" v-model="form.phone" type="tel" label="মোবাইল নম্বর (ঐচ্ছিক)" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel" :error="form.errors.phone" />
            <TextField id="note" v-model="form.note" label="নোট (ঐচ্ছিক)" :error="form.errors.note" />

            <NoticeBox v-if="deleteError" variant="danger">{{ deleteError }}</NoticeBox>

            <PrimaryButton type="submit" :loading="form.processing">{{ bn.actions.save }}</PrimaryButton>
            <PrimaryButton v-if="editing" variant="outline-out" @click="destroy">{{ bn.actions.delete }}</PrimaryButton>
        </form>
    </MobileLayout>
</template>
