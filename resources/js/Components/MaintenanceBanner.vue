<script setup>
import { computed, onMounted, onUnmounted, watch } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();

const notice = computed(() => page.props.maintenance_notice || { enabled: false });

const syncBodyLock = (locked) => {
    if (typeof document === 'undefined') return;
    document.body.style.overflow = locked ? 'hidden' : '';
};

watch(
    () => notice.value.enabled,
    (enabled) => syncBodyLock(Boolean(enabled)),
    { immediate: true },
);

onMounted(() => syncBodyLock(Boolean(notice.value.enabled)));
onUnmounted(() => syncBodyLock(false));

const reloadPage = () => {
    if (typeof window !== 'undefined') {
        window.location.reload();
    }
};
</script>

<template>
    <div
        v-if="notice.enabled"
        role="dialog"
        aria-modal="true"
        aria-labelledby="maintenance-modal-title"
        class="fixed inset-0 z-[9999] bg-slate-900/75 backdrop-blur-md flex items-center justify-center p-4 sm:p-6 overflow-y-auto"
    >
        <div class="w-full max-w-lg bg-white rounded-2xl border border-slate-200 shadow-2xl overflow-hidden my-auto">
            <!-- Top Brand Accent -->
            <div class="h-1.5 w-full bg-[#355982]"></div>

            <div class="p-6 sm:p-8 text-center space-y-5">
                <!-- Brand Header -->
                <div class="flex items-center justify-center gap-2.5">
                    <img
                        src="/images/logo-color.png"
                        alt="TEGOH Logo"
                        class="w-8 h-8 rounded-lg object-contain shadow-2xs"
                    />
                    <span class="font-poppins font-extrabold text-xl tracking-wider text-[#355982]">
                        TEGOH
                    </span>
                </div>

                <!-- Minimalist Icon -->
                <div class="w-14 h-14 mx-auto rounded-2xl bg-amber-50 border border-amber-200 text-amber-700 flex items-center justify-center">
                    <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                        <path
                            stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M11.42 15.17L17.25 21A2.652 2.652 0 0021 17.25l-5.877-5.877M11.42 15.17l2.496-3.03c.317-.384.74-.626 1.208-.766M11.42 15.17l-4.655 5.653a2.548 2.548 0 11-3.586-3.586l6.837-5.63m5.108-.233c.55-.164 1.163-.188 1.743-.14a4.5 4.5 0 004.486-6.336l-3.276 3.277a3.004 3.004 0 01-2.25-2.25l3.276-3.276a4.5 4.5 0 00-6.336 4.486c.091 1.076-.071 2.264-.904 2.95l-.102.085m-1.745 1.437L5.909 7.5H4.5L2.25 3.75l1.5-1.5L7.5 4.5v1.409l4.26 4.26m-1.745 1.437l1.745-1.437m6.615 8.206L15.75 15.75M4.867 19.125h.008v.008h-.008v-.008z"
                        />
                    </svg>
                </div>

                <!-- Status Pill & Headings -->
                <div class="space-y-2">
                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 border border-amber-200 text-[11px] font-bold uppercase tracking-wider">
                        Pemeliharaan Sistem
                    </span>
                    <h2 id="maintenance-modal-title" class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        {{ notice.title }}
                    </h2>
                    <p class="text-sm text-slate-600 leading-relaxed">
                        {{ notice.message }}
                    </p>
                </div>

                <!-- Notice Scope Note -->
                <div class="bg-slate-50 border border-slate-200 rounded-xl p-4 text-xs text-slate-600 leading-relaxed">
                    Akses masuk (login), pendaftaran akun baru, dan seluruh transaksi pemesanan sementara dinonaktifkan selama pemeliharaan berlangsung.
                </div>

                <!-- Action -->
                <div class="pt-1">
                    <button
                        type="button"
                        @click="reloadPage"
                        class="w-full py-3 px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-sm font-semibold transition shadow-xs"
                    >
                        Muat Ulang Halaman
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
