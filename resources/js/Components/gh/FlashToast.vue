<script setup>
import { usePage } from '@inertiajs/vue3';
import { CircleCheck } from 'lucide-vue-next';
import { ref, watch } from 'vue';

const page = usePage();
const message = ref('');
let timer = null;

watch(
    () => page.props.flash?.success,
    (value) => {
        if (!value) return;
        message.value = value;
        clearTimeout(timer);
        timer = setTimeout(() => (message.value = ''), 3000);
    },
    { immediate: true },
);
</script>

<template>
    <Transition enter-from-class="-translate-y-4 opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
        <div
            v-if="message"
            role="status"
            class="fixed left-1/2 top-3 z-50 flex w-[calc(100%-40px)] max-w-[350px] -translate-x-1/2 items-center gap-2 rounded-field bg-ink px-4 py-3 text-sm text-white"
        >
            <CircleCheck :size="20" :stroke-width="2" class="shrink-0 text-gold" aria-hidden="true" />
            {{ message }}
        </div>
    </Transition>
</template>
