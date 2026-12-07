<script setup>
import { computed } from 'vue';

const props = defineProps({
    size: { type: Number, default: 76 },
    // icon: green tile · light: white tile (login header) · mono: dark mark · white: white mark
    variant: { type: String, default: 'icon' },
});

const TAKA =
    'M51.1 60.76Q54.1 60.76 55.96 62.66Q57.82 64.56 57.82 68.04V69.52H59.22V74.32H57.82L57.86 81.08Q57.86 82.32 58.68 82.96Q59.5 83.6 60.78 83.6Q63.18 83.6 64.46 81.9Q65.74 80.2 65.74 77.68Q65.74 74.28 62.74 74.28Q61.86 74.28 61.06 74.44V69.56Q62.3 69.28 63.58 69.28Q67.42 69.28 69.38 71.58Q71.34 73.88 71.34 77.68Q71.34 82.16 68.5 85.28Q65.66 88.4 60.78 88.4Q57.22 88.4 54.74 86.46Q52.26 84.52 52.26 81.08V74.32H49.1V69.52H52.26V69.08Q52.26 65.96 49.62 65.96Q48.5 65.96 48.14 66V61.04Q49.78 60.76 51.1 60.76Z';

const colors = computed(() => ({
    icon: { tile: '#0B6E4F', house: '#FFFFFF', taka: '#F2B544' },
    light: { tile: '#FFFFFF', house: '#0B6E4F', taka: '#E09A2D' },
    mono: { tile: null, house: '#14201B', taka: '#14201B' },
    white: { tile: null, house: '#FFFFFF', taka: '#FFFFFF' },
})[props.variant] ?? { tile: '#0B6E4F', house: '#FFFFFF', taka: '#F2B544' });
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 120 120" role="img" aria-label="ঘরের হিসাব লোগো">
        <rect v-if="colors.tile" width="120" height="120" rx="30" :fill="colors.tile" />
        <path d="M22 58 L60 26 L98 58" fill="none" :stroke="colors.house" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" />
        <path d="M33 54 V90 a6 6 0 0 0 6 6 H81 a6 6 0 0 0 6 -6 V54" fill="none" :stroke="colors.house" stroke-width="9" stroke-linecap="round" stroke-linejoin="round" />
        <path :d="TAKA" :fill="colors.taka" />
    </svg>
</template>
