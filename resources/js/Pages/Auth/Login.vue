<script setup>
import { ref } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    canResetPassword: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    initialRole: {
        type: String,
        default: 'STUDENT',
    },
});

const activeRole = ref(props.initialRole === 'TUTOR' ? 'TUTOR' : 'STUDENT');

const form = useForm({
    email: '',
    password: '',
    remember: false,
});

const submit = () => {
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <div class="min-h-screen bg-[#F4F7FB] py-12 px-4 sm:px-6 lg:px-8 font-sans selection:bg-[#355982] selection:text-white flex flex-col justify-center items-center">
        <Head :title="activeRole === 'TUTOR' ? 'Masuk Portal Tentor' : 'Masuk Akun Murid'" />

        <div class="max-w-md w-full">
            <!-- Header Brand & Back Link -->
            <div class="flex items-center justify-between mb-8">
                <Link :href="'/'" class="inline-flex items-center gap-1.5 text-sm font-semibold text-slate-600 hover:text-[#355982] transition">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                    </svg>
                    <span>Pemilihan Role</span>
                </Link>

                <div class="flex items-center gap-2">
                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-8 h-8 rounded-lg shadow-xs object-contain" />
                    <span class="font-poppins font-extrabold text-xl tracking-wider text-[#355982]">TEGOH</span>
                </div>
            </div>

            <!-- Role Selector Tabs -->
            <div class="bg-slate-200/80 p-1.5 rounded-2xl flex items-center gap-2 mb-6 shadow-inner">
                <button
                    type="button"
                    @click="activeRole = 'STUDENT'"
                    :class="[
                        'flex-1 py-2.5 px-3 rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 flex items-center justify-center gap-1.5',
                        activeRole === 'STUDENT'
                            ? 'bg-white text-[#355982] shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    ]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    Portal Murid
                </button>
                <button
                    type="button"
                    @click="activeRole = 'TUTOR'"
                    :class="[
                        'flex-1 py-2.5 px-3 rounded-xl font-bold text-xs sm:text-sm transition-all duration-200 flex items-center justify-center gap-1.5',
                        activeRole === 'TUTOR'
                            ? 'bg-white text-[#355982] shadow-sm'
                            : 'text-slate-600 hover:text-slate-900'
                    ]"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l9-5-9-5-9 5 9 5z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" />
                    </svg>
                    Portal Tentor
                </button>
            </div>

            <!-- Card Container -->
            <div class="bg-white rounded-3xl p-8 sm:p-10 shadow-xl shadow-blue-900/5 border border-slate-200/80">
                <div class="mb-6">
                    <h2 class="text-2xl font-extrabold text-slate-900">
                        {{ activeRole === 'TUTOR' ? 'Masuk Portal Tentor' : 'Masuk Akun Murid' }}
                    </h2>
                    <p class="mt-1 text-sm text-slate-600">
                        {{ activeRole === 'TUTOR'
                            ? 'Silakan masuk untuk mengelola jadwal mengajar dan melihat permintaan bimbingan.'
                            : 'Silakan masuk untuk memesan tentor dan mengakses modul bimbingan Anda.' }}
                    </p>
                </div>

                <div v-if="status" class="mb-4 text-sm font-medium text-emerald-600 bg-emerald-50 p-3 rounded-xl border border-emerald-200">
                    {{ status }}
                </div>

                <form @submit.prevent="submit" class="space-y-4">
                    <div>
                        <InputLabel for="email" value="Alamat Email" />
                        <TextInput
                            id="email"
                            type="email"
                            class="mt-1 block w-full rounded-xl"
                            v-model="form.email"
                            required
                            autofocus
                            autocomplete="username"
                            placeholder="nama@email.com"
                        />
                        <InputError class="mt-2" :message="form.errors.email" />
                    </div>

                    <div>
                        <InputLabel for="password" value="Kata Sandi" />
                        <PasswordInput
                            id="password"
                            class="mt-1 block w-full"
                            v-model="form.password"
                            required
                            autocomplete="current-password"
                            placeholder="••••••••"
                        />
                        <InputError class="mt-2" :message="form.errors.password" />
                    </div>

                    <div class="flex items-center justify-between pt-1">
                        <label class="flex items-center">
                            <Checkbox name="remember" v-model:checked="form.remember" />
                            <span class="ms-2 text-xs text-slate-600 font-medium">Ingat saya</span>
                        </label>

                        <Link
                            v-if="canResetPassword"
                            :href="route('password.request')"
                            class="text-xs font-semibold text-[#355982] hover:underline"
                        >
                            Lupa kata sandi?
                        </Link>
                    </div>

                    <div class="pt-3">
                        <PrimaryButton
                            class="w-full py-3.5 rounded-xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-sm shadow-md flex justify-center items-center"
                            :class="{ 'opacity-25': form.processing }"
                            :disabled="form.processing"
                        >
                            {{ activeRole === 'TUTOR' ? 'Masuk sebagai Tentor' : 'Masuk sebagai Murid' }}
                        </PrimaryButton>
                    </div>
                </form>

                <div class="mt-6 pt-6 border-t border-slate-100 text-center text-sm text-slate-600">
                    Belum memiliki akun?
                    <Link
                        :href="route('register', { role: activeRole })"
                        class="font-bold text-[#355982] hover:underline ml-1"
                    >
                        {{ activeRole === 'TUTOR' ? 'Daftar sebagai Tentor' : 'Daftar sebagai Murid' }}
                    </Link>
                </div>
            </div>
        </div>
    </div>
</template>
