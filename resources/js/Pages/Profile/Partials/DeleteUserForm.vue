<script setup>
import DangerButton from '@/Components/DangerButton.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import Modal from '@/Components/Modal.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import SecondaryButton from '@/Components/SecondaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { useForm, usePage } from '@inertiajs/vue3';
import { nextTick, ref } from 'vue';

const props = defineProps({
    hasPassword: {
        type: Boolean,
        default: true,
    },
});

const page = usePage();
const confirmingUserDeletion = ref(false);
const passwordInput = ref(null);
const confirmEmailInput = ref(null);

const form = useForm({
    password: '',
    confirm_email: '',
});

const confirmUserDeletion = () => {
    confirmingUserDeletion.value = true;

    nextTick(() => {
        if (props.hasPassword) {
            passwordInput.value?.focus();
        } else {
            confirmEmailInput.value?.focus();
        }
    });
};

const deleteUser = () => {
    form.delete(route('profile.destroy'), {
        preserveScroll: true,
        onSuccess: () => closeModal(),
        onError: () => {
            if (props.hasPassword) {
                passwordInput.value?.focus();
            } else {
                confirmEmailInput.value?.focus();
            }
        },
        onFinish: () => form.reset(),
    });
};

const closeModal = () => {
    confirmingUserDeletion.value = false;

    form.clearErrors();
    form.reset();
};
</script>

<template>
    <section class="space-y-6">
        <header>
            <h2 class="text-lg font-bold text-slate-900">
                Hapus Akun
            </h2>

            <p class="mt-1 text-sm text-slate-600">
                Setelah akun Anda dihapus, seluruh data dan sumber daya akun akan dihapus secara permanen. Pastikan Anda telah menyimpan informasi penting sebelum menghapus akun.
            </p>
        </header>

        <DangerButton @click="confirmUserDeletion">Hapus Akun</DangerButton>

        <Modal :show="confirmingUserDeletion" @close="closeModal">
            <div class="p-6">
                <h2 class="text-lg font-bold text-slate-900">
                    Apakah Anda yakin ingin menghapus akun?
                </h2>

                <p class="mt-1 text-sm text-slate-600">
                    <template v-if="hasPassword">
                        Setelah akun dihapus, seluruh data akan hilang secara permanen. Masukkan kata sandi Anda untuk mengonfirmasi penghapusan akun.
                    </template>
                    <template v-else>
                        Setelah akun dihapus, seluruh data akan hilang secara permanen. Ketik alamat email Anda (<strong>{{ page.props.auth?.user?.email }}</strong>) untuk mengonfirmasi penghapusan akun.
                    </template>
                </p>

                <div v-if="hasPassword" class="mt-6">
                    <InputLabel
                        for="delete_password"
                        value="Kata Sandi"
                        class="sr-only"
                    />

                    <PasswordInput
                        id="delete_password"
                        ref="passwordInput"
                        v-model="form.password"
                        class="mt-1 block w-3/4 rounded-xl"
                        placeholder="Masukkan kata sandi"
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.password" class="mt-2" />
                </div>

                <div v-else class="mt-6">
                    <InputLabel
                        for="confirm_email"
                        value="Konfirmasi Alamat Email"
                        class="sr-only"
                    />

                    <TextInput
                        id="confirm_email"
                        ref="confirmEmailInput"
                        type="email"
                        v-model="form.confirm_email"
                        class="mt-1 block w-3/4 rounded-xl"
                        placeholder="Masukkan alamat email akun Anda"
                        @keyup.enter="deleteUser"
                    />

                    <InputError :message="form.errors.confirm_email" class="mt-2" />
                </div>

                <div class="mt-6 flex justify-end">
                    <SecondaryButton @click="closeModal">
                        Batal
                    </SecondaryButton>

                    <DangerButton
                        class="ms-3"
                        :class="{ 'opacity-25': form.processing }"
                        :disabled="form.processing"
                        @click="deleteUser"
                    >
                        Hapus Akun
                    </DangerButton>
                </div>
            </div>
        </Modal>
    </section>
</template>
