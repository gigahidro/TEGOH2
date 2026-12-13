<script setup>
defineProps({
    variant: {
        type: String,
        default: 'split', // 'split' | 'centered'
    },
    imageSrc: {
        type: String,
        default: '/images/hero/tutoring-2.jpg',
    },
    imageAlt: {
        type: String,
        default: 'Suasana bimbingan belajar tatap muka TEGOH',
    },
});
</script>

<template>
    <div class="absolute inset-0 pointer-events-none select-none overflow-hidden" aria-hidden="true">
        <img
            :src="imageSrc"
            :alt="imageAlt"
            loading="eager"
            decoding="async"
            class="w-full h-full object-cover scale-[1.01]"
            :class="variant === 'centered'
                ? 'object-center opacity-85 sm:opacity-90 saturate-[0.95]'
                : 'object-[center_30%] opacity-90 sm:opacity-95 saturate-[0.95]'"
        />

        <!-- Overlay Gradien agar area teks kontras tajam sementara foto di sekitar/kanan terlihat jelas -->
        <div
            class="absolute inset-0"
            :class="variant === 'centered'
                ? 'bg-[radial-gradient(ellipse_58%_72%_at_50%_48%,rgba(248,250,252,0.95)_0%,rgba(248,250,252,0.82)_48%,rgba(248,250,252,0.25)_100%)]'
                : 'bg-gradient-to-r from-[#F8FAFC]/95 via-[#F8FAFC]/75 to-[#F8FAFC]/25'"
        ></div>

        <!-- Transisi halus di batas atas dan bawah menuju warna kanvas utama (#F8FAFC) -->
        <div class="absolute inset-0 bg-gradient-to-b from-[#F8FAFC]/30 via-transparent via-75% to-[#F8FAFC]"></div>
    </div>
</template>
