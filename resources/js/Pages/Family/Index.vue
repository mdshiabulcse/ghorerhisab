<script setup>
import AppHeader from '@/Components/gh/AppHeader.vue';
import BottomSheet from '@/Components/gh/BottomSheet.vue';
import NoticeBox from '@/Components/gh/NoticeBox.vue';
import PrimaryButton from '@/Components/gh/PrimaryButton.vue';
import SelectField from '@/Components/gh/SelectField.vue';
import MobileLayout from '@/Layouts/MobileLayout.vue';
import bn from '@/lang/bn';
import { initials } from '@/lib/format';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { Plus } from 'lucide-vue-next';
import { computed, ref } from 'vue';

const props = defineProps({
    connections: { type: Array, required: true },
    relationTypes: { type: Array, required: true },
});

const acceptOpen = ref(false);
const accepting = ref(null);
const form = useForm({ relation_type_id: null });

const pending = computed(() => props.connections.filter((c) => c.status === 'pending'));
const accepted = computed(() => props.connections.filter((c) => c.status === 'accepted'));
const other = computed(() => props.connections.filter((c) => !['pending', 'accepted'].includes(c.status)));

function openAccept(row) {
    accepting.value = row;
    form.clearErrors();
    form.relation_type_id = null;
    acceptOpen.value = true;
}

function submitAccept() {
    if (!accepting.value) return;
    form.post(route('family.accept', accepting.value.id), {
        preserveScroll: true,
        onSuccess: () => {
            acceptOpen.value = false;
            accepting.value = null;
        },
    });
}

function decline(row) {
    if (!window.confirm('এই রিকোয়েস্ট বাতিল করবেন?')) return;
    router.post(route('family.decline', row.id), {}, { preserveScroll: true });
}

function cancel(row) {
    if (!window.confirm('রিকোয়েস্ট তুলে নেবেন?')) return;
    router.delete(route('family.destroy', row.id), { preserveScroll: true });
}
</script>

<template>
    <Head title="পরিবার ও বন্ধু" />

    <MobileLayout active="people">
        <div class="flex flex-col gap-3 px-5 pt-4">
            <AppHeader title="পরিবার ও বন্ধু" :back="route('contacts.index')">
                <template #right>
                    <Link
                        :href="route('family.create')"
                        class="flex h-11 items-center gap-1.5 rounded-full bg-brand px-4 text-[15px] font-semibold text-white"
                    >
                        <Plus :size="18" :stroke-width="2.5" aria-hidden="true" />যোগ
                    </Link>
                </template>
            </AppHeader>

            <NoticeBox>নতুন সদস্য যোগ করতে তাদের ফোন বা ইমেইল লাগবে। অ্যাপের নাম এডিট করা যায় না।</NoticeBox>

            <section v-if="pending.length" class="flex flex-col gap-1.5">
                <h2 class="text-[13px] font-semibold text-ink-muted">অপেক্ষমাণ</h2>
                <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                    <div
                        v-for="row in pending"
                        :key="row.id"
                        class="flex flex-col gap-2 border-b border-surface-divider py-3 last:border-b-0"
                    >
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold-soft text-sm font-bold text-gold-ink" aria-hidden="true">
                                {{ initials(row.other_name) }}
                            </span>
                            <div class="min-w-0 flex-grow">
                                <p class="truncate text-[15px] font-semibold">{{ row.other_name }}</p>
                                <p class="truncate text-[12px] text-ink-muted">
                                    {{ [row.other_phone || row.other_email, row.relation, row.direction === 'incoming' ? 'আপনাকে পাঠিয়েছে' : 'আপনি পাঠিয়েছেন'].filter(Boolean).join(' · ') }}
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <PrimaryButton v-if="row.can_accept" size="md" class="!min-h-10 !px-3" @click="openAccept(row)">গ্রহণ</PrimaryButton>
                            <PrimaryButton v-if="row.can_decline" variant="outline-out" size="md" class="!min-h-10 !px-3" @click="decline(row)">বাতিল</PrimaryButton>
                            <PrimaryButton v-if="row.can_cancel" variant="ghost" size="md" class="!min-h-10 !px-3" @click="cancel(row)">তুলে নিন</PrimaryButton>
                        </div>
                    </div>
                </div>
            </section>

            <section class="flex flex-col gap-1.5">
                <h2 class="text-[13px] font-semibold text-ink-muted">গ্রহণ করা</h2>
                <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                    <div
                        v-for="row in accepted"
                        :key="row.id"
                        class="flex min-h-[56px] items-center gap-3 border-b border-surface-divider last:border-b-0"
                    >
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-brand-tint text-sm font-bold text-brand" aria-hidden="true">
                            {{ initials(row.other_name) }}
                        </span>
                        <div class="min-w-0 flex-grow">
                            <p class="truncate text-[15px] font-semibold">{{ row.other_name }}</p>
                            <p class="truncate text-[12px] text-ink-muted">
                                {{ [row.relation, row.other_phone || row.other_email].filter(Boolean).join(' · ') }}
                            </p>
                        </div>
                        <span class="shrink-0 rounded-full bg-in-tint px-2 py-0.5 text-[11px] font-medium text-brand">{{ row.status_label }}</span>
                    </div>
                    <p v-if="!accepted.length" class="py-6 text-center text-sm text-ink-muted">এখনো কেউ নেই। + যোগ দিয়ে ফোন/ইমেইল দিয়ে যোগ করুন।</p>
                </div>
            </section>

            <section v-if="other.length" class="flex flex-col gap-1.5">
                <h2 class="text-[13px] font-semibold text-ink-muted">অন্যান্য</h2>
                <div class="rounded-2xl border border-surface-border bg-white px-3.5">
                    <div
                        v-for="row in other"
                        :key="row.id"
                        class="flex min-h-[56px] items-center gap-3 border-b border-surface-divider last:border-b-0"
                    >
                        <div class="min-w-0 flex-grow">
                            <p class="truncate text-[15px] font-medium">{{ row.other_name }}</p>
                            <p class="truncate text-[12px] text-ink-muted">{{ row.status_label }}</p>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <BottomSheet v-model="acceptOpen" title="রিকোয়েস্ট গ্রহণ">
            <form class="flex flex-col gap-3" @submit.prevent="submitAccept">
                <p v-if="accepting" class="text-sm text-ink-2">
                    <strong>{{ accepting.other_name }}</strong> কে আপনার হিসাবে কী সম্পর্ক বলবেন?
                </p>
                <SelectField
                    id="accept-relation"
                    v-model="form.relation_type_id"
                    label="সম্পর্ক"
                    :options="relationTypes"
                    :placeholder="bn.labels.choose"
                    :error="form.errors.relation_type_id"
                />
                <PrimaryButton type="submit" :loading="form.processing">গ্রহণ করুন</PrimaryButton>
            </form>
        </BottomSheet>
    </MobileLayout>
</template>
