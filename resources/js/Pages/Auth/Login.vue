<script setup>
import { ref } from 'vue';
import Checkbox from '@/Components/Checkbox.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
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
                <Link :href="'/'" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-600 hover:text-[#355982] transition">
                    <span>←</span> Pemilihan Role
                </Link>

                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 bg-[#355982] rounded-lg flex items-center justify-center text-white font-bold text-xs shadow-xs">
                        TGO
                    </div>
                    <span class="font-extrabold text-lg tracking-wider text-[#355982]">TEGOH</span>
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
                    <span>📖</span> Portal Murid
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
                    <span>🎓</span> Portal Tentor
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
                        <TextInput
                            id="password"
                            type="password"
                            class="mt-1 block w-full rounded-xl"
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
                            {{ activeRole === 'TUTOR' ? 'Masuk sebagai Tentor' : 'Masuk sebagai Murid' }} →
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
