<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import { syncFirebasePassword } from '@/lib/firebase';
import { useForm, usePage } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    hasPassword: {
        type: Boolean,
        default: true,
    },
    isGoogleLinked: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const passwordInput = ref(null);
const currentPasswordInput = ref(null);
const savedFeedback = ref('');

const form = useForm({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const updatePassword = () => {
    const newPassword = form.password;
    const wasCreating = !props.hasPassword;
    savedFeedback.value = '';

    form.put(route('password.update'), {
        preserveScroll: true,
        onSuccess: async () => {
            form.reset();
            savedFeedback.value = wasCreating
                ? 'Kata sandi berhasil dibuat. Anda sekarang dapat masuk menggunakan email dan kata sandi.'
                : 'Kata sandi berhasil diperbarui.';

            const userEmail = page.props.auth?.user?.email || '';
            await syncFirebasePassword(newPassword, userEmail);
        },
        onError: () => {
            if (form.errors.password) {
                form.reset('password', 'password_confirmation');
                passwordInput.value?.focus();
            }
            if (form.errors.current_password) {
                form.reset('current_password');
                currentPasswordInput.value?.focus();
            }
        },
    });
};
</script>

<template>
    <section>
        <header>
            <div class="flex flex-wrap items-center gap-2">
                <h2 class="text-lg font-bold text-slate-900">
                    {{ hasPassword ? 'Ubah Kata Sandi' : 'Buat Kata Sandi Akun' }}
                </h2>
                <span
                    v-if="isGoogleLinked && !hasPassword"
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200"
                >
                    Akun Google &bull; Belum ada kata sandi
                </span>
                <span
                    v-else-if="isGoogleLinked && hasPassword"
                    class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                >
                    Terhubung dengan Google
                </span>
            </div>

            <p class="mt-1 text-sm text-slate-600">
                <template v-if="hasPassword">
                    Pastikan akun Anda menggunakan kata sandi yang panjang dan acak agar tetap aman.
                </template>
                <template v-else>
                    Anda masuk menggunakan Google dan belum memiliki kata sandi lokal. Buat kata sandi di bawah ini agar Anda juga dapat masuk memakai email dan kata sandi.
                </template>
            </p>
        </header>

        <form @submit.prevent="updatePassword" class="mt-6 space-y-6">
            <div v-if="hasPassword">
                <InputLabel for="current_password" value="Kata Sandi Saat Ini" />

                <PasswordInput
                    id="current_password"
                    ref="currentPasswordInput"
                    v-model="form.current_password"
                    class="mt-1 block w-full rounded-xl"
                    autocomplete="current-password"
                />

                <InputError
                    :message="form.errors.current_password"
                    class="mt-2"
                />
            </div>

            <div>
                <InputLabel
                    for="password"
                    :value="hasPassword ? 'Kata Sandi Baru' : 'Buat Kata Sandi Baru'"
                />

                <PasswordInput
                    id="password"
                    ref="passwordInput"
                    v-model="form.password"
                    class="mt-1 block w-full rounded-xl"
                    autocomplete="new-password"
                />

                <InputError :message="form.errors.password" class="mt-2" />
            </div>

            <div>
                <InputLabel
                    for="password_confirmation"
                    value="Konfirmasi Kata Sandi Baru"
                />

                <PasswordInput
                    id="password_confirmation"
                    v-model="form.password_confirmation"
                    class="mt-1 block w-full rounded-xl"
                    autocomplete="new-password"
                />

                <InputError
                    :message="form.errors.password_confirmation"
                    class="mt-2"
                />
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <PrimaryButton :disabled="form.processing">
                    {{ hasPassword ? 'Simpan Kata Sandi' : 'Buat Kata Sandi' }}
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful || savedFeedback"
                        class="text-sm font-medium text-emerald-700"
                    >
                        {{ savedFeedback || 'Tersimpan.' }}
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
