<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import TextField from '@/Components/gh/TextField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { Head, router, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    contact: { type: Object, default: null },
    relationTypes: { type: Array, required: true },
});

const editing = computed(() => !!props.contact);
const page = usePage();

const form = useForm({
    name: props.contact?.name ?? '',
    relation_type_id: props.contact?.relation_type_id ?? null,
    phone: props.contact?.phone ?? '',
    note: props.contact?.note ?? '',
});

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

            <TextField id="name" v-model="form.name" label="নাম" placeholder="যেমন: বোন (সুমি)" required autofocus :error="form.errors.name" />
            <SelectField id="relation" v-model="form.relation_type_id" label="সম্পর্ক" :options="relationTypes" :placeholder="bn.labels.choose" :error="form.errors.relation_type_id" />
            <TextField id="phone" v-model="form.phone" type="tel" label="মোবাইল নম্বর (ঐচ্ছিক)" placeholder="01XXXXXXXXX" inputmode="tel" autocomplete="tel" :error="form.errors.phone" />
            <TextField id="note" v-model="form.note" label="নোট (ঐচ্ছিক)" :error="form.errors.note" />

            <NoticeBox v-if="deleteError" variant="danger">{{ deleteError }}</NoticeBox>

            <PrimaryButton type="submit" :loading="form.processing">{{ bn.actions.save }}</PrimaryButton>
            <PrimaryButton v-if="editing" variant="outline-out" @click="destroy">{{ bn.actions.delete }}</PrimaryButton>
        </form>
    </MobileLayout>
</template>
