<script setup>
import { ref } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PasswordInput from '@/Components/PasswordInput.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import MaintenanceBanner from '@/Components/MaintenanceBanner.vue';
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
    role: activeRole.value,
    remember: false,
});

const switchRole = (role) => {
    activeRole.value = role;
    form.role = role;
    if (form.errors.email) {
        form.clearErrors('email');
    }
};

const submit = () => {
    form.role = activeRole.value;
    form.post(route('login'), {
        onFinish: () => form.reset('password'),
    });
};
</script>

<template>
    <div class="min-h-screen bg-[#F8FAFC] font-sans selection:bg-[#355982] selection:text-white flex flex-col">
        <Head :title="activeRole === 'TUTOR' ? 'Masuk Portal Tentor' : 'Masuk Akun Murid'" />
        <MaintenanceBanner />

        <div class="flex-1 py-12 px-4 sm:px-6 lg:px-8 flex flex-col justify-center items-center">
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
                    @click="switchRole('STUDENT')"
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
                    @click="switchRole('TUTOR')"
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
            <div class="bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-slate-200">
                <div class="mb-6">
                    <h2 class="text-2xl font-bold text-slate-900">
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
                        <InputError v-if="form.errors.email && !form.errors.email.includes('beralih ke tab')" class="mt-2" :message="form.errors.email" />

                        <!-- Role Mismatch Banner dengan Tombol Pindah Portal Cepat -->
                        <div
                            v-if="form.errors.email && form.errors.email.includes('beralih ke tab')"
                            class="mt-2.5 p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-start gap-2.5"
                        >
                            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div class="flex-1">
                                <p class="font-medium leading-relaxed">{{ form.errors.email }}</p>
                                <button
                                    type="button"
                                    @click="switchRole(activeRole === 'STUDENT' ? 'TUTOR' : 'STUDENT')"
                                    class="mt-2 inline-flex items-center gap-1.5 font-bold text-[#355982] hover:text-[#233d5a] underline"
                                >
                                    <span>Beralih ke {{ activeRole === 'STUDENT' ? 'Portal Tentor' : 'Portal Murid' }} sekarang</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                                    </svg>
                                </button>
                            </div>
                        </div>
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
                            class="w-full py-3 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-bold text-sm shadow-xs flex justify-center items-center"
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
    </div>
</template>
