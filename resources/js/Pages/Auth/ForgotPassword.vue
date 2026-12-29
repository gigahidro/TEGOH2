<script setup>
import { ref } from 'vue';
import GuestLayout from '@/Layouts/GuestLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link } from '@inertiajs/vue3';
import { sendFirebasePasswordReset } from '@/lib/firebase';

defineProps({
    status: {
        type: String,
        default: '',
    },
});

const email = ref('');
const sending = ref(false);
const successMessage = ref('');
const errorMessage = ref('');

const submit = async () => {
    errorMessage.value = '';
    successMessage.value = '';

    const normalized = email.value.trim();
    if (!normalized) {
        errorMessage.value = 'Masukkan alamat email terdaftar Anda.';
        return;
    }

    sending.value = true;
    try {
        await sendFirebasePasswordReset(normalized);
        successMessage.value =
            'Tautan atur ulang kata sandi telah dikirim. Periksa kotak masuk atau folder Spam Anda.';
    } catch (error) {
        const code = error?.code || '';
        if (code === 'auth/invalid-email') {
            errorMessage.value = 'Format alamat email tidak valid.';
        } else if (code === 'auth/too-many-requests') {
            errorMessage.value = 'Terlalu banyak permintaan. Silakan tunggu beberapa saat lagi.';
        } else if (code === 'auth/user-not-found') {
            successMessage.value =
                'Jika email tersebut terdaftar, tautan atur ulang kata sandi telah dikirimkan.';
        } else {
            errorMessage.value =
                error?.message || 'Gagal mengirim tautan atur ulang kata sandi.';
        }
    } finally {
        sending.value = false;
    }
};
</script>

<template>
    <GuestLayout>
        <Head title="Lupa Kata Sandi" />

        <div class="space-y-5">
            <div>
                <h1 class="text-xl font-semibold text-slate-900">
                    Lupa Kata Sandi?
                </h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">
                    Masukkan alamat email akun TEGOH Anda. Kami akan mengirimkan tautan untuk mengatur ulang kata sandi ke email tersebut.
                </p>
            </div>

            <div
                v-if="status || successMessage"
                class="rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700"
            >
                {{ successMessage || status }}
            </div>

            <form @submit.prevent="submit" class="space-y-4">
                <div>
                    <InputLabel for="email" value="Alamat Email" />

                    <TextInput
                        id="email"
                        type="email"
                        class="mt-1 block w-full"
                        v-model="email"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="Masukkan alamat email"
                    />

                    <InputError class="mt-2" :message="errorMessage" />
                </div>

                <PrimaryButton
                    class="w-full justify-center py-2.5"
                    :class="{ 'opacity-60': sending }"
                    :disabled="sending"
                >
                    <span v-if="sending">Mengirim Tautan...</span>
                    <span v-else>Kirim Tautan Atur Ulang Kata Sandi</span>
                </PrimaryButton>
            </form>

            <div class="border-t border-slate-200 pt-4 text-center text-sm">
                <Link
                    :href="route('login')"
                    class="font-medium text-[#355982] hover:underline"
                >
                    Kembali ke Halaman Masuk
                </Link>
            </div>
        </div>
    </GuestLayout>
</template>
