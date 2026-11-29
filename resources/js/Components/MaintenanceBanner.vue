<script setup>
import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

const notice = computed(() => page.props.maintenance_notice || { enabled: false });
</script>

<template>
    <div
        v-if="notice.enabled"
        role="status"
        aria-live="polite"
        class="w-full bg-amber-50 border-b border-amber-200 text-amber-950 relative z-50 shrink-0"
    >
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-2.5 flex items-start sm:items-center justify-center gap-2.5 text-xs sm:text-sm">
            <svg
                class="w-4 h-4 sm:w-4.5 sm:h-4.5 text-amber-700 shrink-0 mt-0.5 sm:mt-0"
                fill="none"
                viewBox="0 0 24 24"
                stroke="currentColor"
                stroke-width="2"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"
                />
            </svg>

            <div class="flex flex-wrap items-center gap-x-2 gap-y-1 leading-snug">
                <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-amber-200/80 text-amber-950 text-[10px] font-bold uppercase tracking-wider shrink-0">
                    Pemeliharaan
                </span>
                <span class="font-bold text-amber-950">
                    {{ notice.title }}:
                </span>
                <span class="text-amber-900 font-medium">
                    {{ notice.message }}
                </span>
            </div>
        </div>
    </div>
</template>
