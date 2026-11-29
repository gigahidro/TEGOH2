<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import MaintenanceBanner from '@/Components/MaintenanceBanner.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div
        class="flex min-h-screen flex-col bg-slate-50 font-sans text-slate-800 relative overflow-hidden"
    >
        <MaintenanceBanner />

        <!-- Background Accents -->
        <div class="absolute inset-0 z-0 overflow-hidden pointer-events-none">
            <div class="absolute -top-[20%] -left-[10%] w-[60%] h-[60%] bg-[#6981A4]/10 rounded-full blur-[100px]"></div>
            <div class="absolute top-[60%] -right-[10%] w-[50%] h-[50%] bg-[#E5DB91]/20 rounded-full blur-[100px]"></div>
        </div>

        <div class="flex-1 flex flex-col items-center pt-6 sm:justify-center sm:pt-0 relative z-10 px-4">
            <div>
                <Link href="/">
                    <!-- The logo has a background itself so adding shadow-md and rounded corners looks great -->
                    <ApplicationLogo class="h-24 w-auto rounded-2xl shadow-md" />
                </Link>
            </div>

            <div
                class="mt-8 w-full overflow-hidden bg-white/80 backdrop-blur-md px-6 py-8 shadow-2xl shadow-slate-200/50 sm:max-w-md sm:rounded-2xl border border-white"
            >
                <slot />
            </div>
        </div>
    </div>
</template>
