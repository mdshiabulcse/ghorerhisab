<script setup>
import { X } from 'lucide-vue-next';
import { nextTick, onBeforeUnmount, ref, watch } from 'vue';
import bn from '@/lang/bn';

const open = defineModel({ type: Boolean, default: false });

defineProps({
    title: { type: String, required: true },
});

const panel = ref(null);

const onKey = (e) => {
    if (e.key === 'Escape') open.value = false;
};

watch(open, async (value) => {
    if (value) {
        document.addEventListener('keydown', onKey);
        await nextTick();
        panel.value?.focus();
    } else {
        document.removeEventListener('keydown', onKey);
    }
});

onBeforeUnmount(() => document.removeEventListener('keydown', onKey));
</script>

<template>
    <Teleport to="body">
        <Transition enter-from-class="opacity-0" leave-to-class="opacity-0" enter-active-class="transition" leave-active-class="transition">
            <div v-if="open" class="fixed inset-0 z-40 flex items-end justify-center bg-ink/40" @click.self="open = false">
                <div
                    ref="panel"
                    role="dialog"
                    aria-modal="true"
                    :aria-label="title"
                    tabindex="-1"
                    class="w-full max-w-phone rounded-t-card bg-white px-5 pb-[calc(20px+env(safe-area-inset-bottom))] pt-4 outline-none"
                >
                    <div class="mb-3 flex items-center justify-between gap-2">
                        <h2 class="text-[17px] font-semibold">{{ title }}</h2>
                        <button type="button" :aria-label="bn.actions.close" class="flex h-11 w-11 items-center justify-center rounded-full text-ink-muted" @click="open = false">
                            <X :size="20" :stroke-width="2" aria-hidden="true" />
                        </button>
                    </div>
                    <slot />
                </div>
            </div>
        </Transition>
    </Teleport>
</template>
