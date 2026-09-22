<script setup>
import { computed } from 'vue';

const props = defineProps({
    src: {
        type: String,
        default: null,
    },
    name: {
        type: String,
        default: '',
    },
    size: {
        type: String,
        default: 'md',
        validator: (v) => ['xs', 'sm', 'md', 'lg', 'xl', '2xl'].includes(v),
    },
    alt: {
        type: String,
        default: '',
    },
});

const sizeClasses = {
    xs: 'w-6 h-6 text-[10px]',
    sm: 'w-8 h-8 text-xs',
    md: 'w-10 h-10 text-sm',
    lg: 'w-16 h-16 text-base',
    xl: 'w-24 h-24 text-xl',
    '2xl': 'w-32 h-32 text-2xl',
};

const fallbackUrl = computed(() => {
    const encoded = encodeURIComponent(props.name || 'U');
    return `https://ui-avatars.com/api/?name=${encoded}&background=6981A4&color=fff&bold=true`;
});

const avatarSrc = computed(() => props.src || fallbackUrl.value);
</script>

<template>
    <img
        :src="avatarSrc"
        :alt="alt || name"
        :class="[
            sizeClasses[size] || sizeClasses.md,
            'rounded-full object-cover ring-2 ring-white border border-slate-200 shrink-0 shadow-sm',
        ]"
        @error="(e) => (e.target.src = fallbackUrl)"
    />
</template>
