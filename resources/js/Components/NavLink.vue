<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: {
        type: String,
        required: true,
    },
    active: {
        type: Boolean,
    },
});

const classes = computed(() =>
    props.active
        ? 'inline-flex items-center px-1.5 lg:px-2 pt-1 border-b-2 border-[#355982] text-xs lg:text-sm font-semibold leading-5 text-slate-900 focus:outline-none transition duration-150 ease-in-out whitespace-nowrap shrink-0'
        : 'inline-flex items-center px-1.5 lg:px-2 pt-1 border-b-2 border-transparent text-xs lg:text-sm font-medium leading-5 text-slate-500 hover:text-slate-800 hover:border-slate-300 focus:outline-none transition duration-150 ease-in-out whitespace-nowrap shrink-0',
);
</script>

<template>
    <Link :href="href" prefetch :class="classes">
        <slot />
    </Link>
</template>
