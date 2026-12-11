<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import {
    reloadAndGetVerifiedToken,
    resendCurrentFirebaseVerification,
} from '@/lib/firebase';

const props = defineProps({
    status: {
        type: String,
        default: '',
    },
});

const page = usePage();
const userEmail = computed(() => page.props.auth?.user?.email || '');

const verifyForm = useForm({
    id_token: '',
});

const checking = ref(false);
const resending = ref(false);
const infoMessage = ref('');
const errorMessage = ref('');
const cooldownSeconds = ref(0);

let pollTimer = null;
let cooldownTimer = null;

const verificationLinkSent = computed(
    () => props.status === 'verification-link-sent' || infoMessage.value !== '',
);

const startCooldown = (seconds = 45) => {
    cooldownSeconds.value = seconds;
    if (cooldownTimer) clearInterval(cooldownTimer);
    cooldownTimer = setInterval(() => {
        if (cooldownSeconds.value <= 1) {
            cooldownSeconds.value = 0;
            clearInterval(cooldownTimer);
            cooldownTimer = null;
        } else {
            cooldownSeconds.value -= 1;
        }
    }, 1000);
};

const submitVerifiedToken = (idToken) => {
    verifyForm.id_token = idToken;
    verifyForm.post(route('verification.firebase'), {
        onError: (errors) => {
            errorMessage.value =
                errors.firebase ||
                'Verifikasi gagal dikonfirmasi. Silakan coba lagi.';
        },
        onFinish: () => {
            checking.value = false;
        },
    });
};

const checkVerification = async ({ silent = false } = {}) => {
    if (checking.value || verifyForm.processing) return;
    if (!silent) {
        errorMessage.value = '';
        infoMessage.value = '';
    }
    checking.value = true;
    try {
        const result = await reloadAndGetVerifiedToken();
        if (result.emailVerified && result.idToken) {
            submitVerifiedToken(result.idToken);
            return;
        }
        checking.value = false;
        if (!silent) {
            errorMessage.value = !result.hasUser
                ? 'Sesi tidak aktif di browser ini. Setelah klik tautan di email, keluar lalu masuk kembali.'
                : 'Email belum terverifikasi. Klik tautan di email Anda terlebih dahulu.';
        }
    } catch (error) {
        checking.value = false;
        if (!silent) {
            errorMessage.value =
                error?.message || 'Gagal memeriksa status verifikasi.';
        }
    }
};

const resendVerification = async () => {
    if (resending.value || cooldownSeconds.value > 0) return;
    errorMessage.value = '';
    infoMessage.value = '';
    resending.value = true;
    try {
        const result = await resendCurrentFirebaseVerification();
        if (result.alreadyVerified && result.idToken) {
            submitVerifiedToken(result.idToken);
            return;
        }
        infoMessage.value = 'Email verifikasi baru sudah dikirim.';
        startCooldown(45);
    } catch (error) {
        errorMessage.value =
            error?.code === 'auth/too-many-requests'
                ? 'Terlalu sering mengirim ulang. Tunggu sebentar.'
                : error?.message || 'Gagal mengirim ulang email verifikasi.';
    } finally {
        resending.value = false;
    }
};

const handleWindowFocus = () => {
    checkVerification({ silent: true });
};

onMounted(() => {
    window.addEventListener('focus', handleWindowFocus);
    pollTimer = setInterval(() => {
        checkVerification({ silent: true });
    }, 5000);
});

onBeforeUnmount(() => {
    window.removeEventListener('focus', handleWindowFocus);
    if (pollTimer) clearInterval(pollTimer);
    if (cooldownTimer) clearInterval(cooldownTimer);
});
</script>

<template>
    <GuestLayout>
        <Head title="Verifikasi Email" />

        <div class="space-y-6 text-center">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-[#355982]/10 text-[#355982]">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                </svg>
            </div>

            <div class="space-y-2">
                <h1 class="text-xl font-semibold text-slate-900">
                    Cek Email Anda
                </h1>
                <p class="text-sm text-slate-600">
                    Klik tautan verifikasi yang dikirim ke
                    <span v-if="userEmail" class="mt-0.5 block font-semibold text-slate-900">{{ userEmail }}</span>
                    <span v-else>email Anda.</span>
                </p>
            </div>

            <div
                v-if="verificationLinkSent"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-700"
            >
                {{ infoMessage || 'Tautan verifikasi baru telah dikirim.' }}
            </div>

            <div
                v-if="errorMessage"
                class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-sm text-rose-700"
            >
                {{ errorMessage }}
            </div>

            <div class="space-y-2.5">
                <button
                    type="button"
                    class="w-full rounded-xl bg-[#355982] px-4 py-3 text-sm font-semibold text-white transition hover:bg-[#2a4769] disabled:cursor-not-allowed disabled:opacity-60"
                    :disabled="checking || verifyForm.processing"
                    @click="checkVerification({ silent: false })"
                >
                    <span v-if="checking || verifyForm.processing">Memeriksa Status...</span>
                    <span v-else>Saya Sudah Verifikasi</span>
                </button>

                <button
                    type="button"
                    class="w-full rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"
                    :disabled="resending || cooldownSeconds > 0"
                    @click="resendVerification"
                >
                    <span v-if="resending">Mengirim Ulang...</span>
                    <span v-else-if="cooldownSeconds > 0">Kirim Ulang ({{ cooldownSeconds }}d)</span>
                    <span v-else>Kirim Ulang Email</span>
                </button>
            </div>

            <p class="text-xs text-slate-400">
                Belum masuk? Periksa folder Spam atau Promosi.
            </p>

            <div class="border-t border-slate-100 pt-4 text-sm">
                <Link
                    :href="route('logout')"
                    method="post"
                    as="button"
                    class="font-medium text-[#355982] hover:underline"
                >
                    Keluar &amp; Ganti Email
                </Link>
            </div>
        </div>
    </GuestLayout>
</template>
