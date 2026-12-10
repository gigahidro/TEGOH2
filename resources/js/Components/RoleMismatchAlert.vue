<script setup>
defineProps({
    message: {
        type: String,
        required: true,
    },
    activeRole: {
        type: String,
        required: true,
    },
    isPortalLocked: {
        type: Boolean,
        default: false,
    },
    portalUrls: {
        type: Object,
        default: () => ({}),
    },
});

const emit = defineEmits(['switch-role']);
</script>

<template>
    <div class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5">
        <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
        </svg>
        <div class="flex-1">
            <p class="font-medium leading-relaxed">{{ message }}</p>
            <a
                v-if="isPortalLocked"
                :href="activeRole === 'STUDENT' ? portalUrls.tutorLogin : portalUrls.studentLogin"
                class="mt-2 inline-flex items-center gap-1.5 font-bold text-[#355982] hover:text-[#233d5a] underline"
            >
                <span>Beralih ke {{ activeRole === 'STUDENT' ? 'Portal Tentor' : 'Portal Murid' }} sekarang</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </a>
            <button
                v-else
                type="button"
                @click="emit('switch-role', activeRole === 'STUDENT' ? 'TUTOR' : 'STUDENT')"
                class="mt-2 inline-flex items-center gap-1.5 font-bold text-[#355982] hover:text-[#233d5a] underline"
            >
                <span>Beralih ke {{ activeRole === 'STUDENT' ? 'Portal Tentor' : 'Portal Murid' }} sekarang</span>
                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
            </button>
        </div>
    </div>
</template>
