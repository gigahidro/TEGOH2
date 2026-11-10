<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AvatarUploader from '@/Components/AvatarUploader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link, router } from '@inertiajs/vue3';

defineProps({
    mustVerifyEmail: {
        type: Boolean,
    },
    status: {
        type: String,
    },
    districts: {
        type: Array,
        default: () => [],
    },
});

const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
    } else {
        router.visit(route('profile.show'));
    }
};
</script>

<template>
    <Head title="Profil & Pengaturan Akun" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="goBack"
                        class="p-2 -ml-2 rounded-full hover:bg-slate-100 text-slate-600 transition shrink-0 inline-flex items-center justify-center cursor-pointer focus:outline-hidden"
                        title="Kembali"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <h2 class="text-xl font-bold leading-tight text-slate-800">
                        Edit Data &amp; Pengaturan Akun
                    </h2>
                </div>

                <div class="flex items-center gap-2">
                    <Link
                        v-if="$page.props.auth.user.role === 'TUTOR'"
                        :href="route('tutor.settings')"
                        class="px-4 py-2 rounded-xl bg-[#355982] text-white text-xs font-bold hover:bg-[#284464] transition shadow-xs"
                    >
                        Pengaturan Mapel &amp; Zonasi Ajar →
                    </Link>
                </div>
            </div>
        </template>

        <div class="py-10 bg-[#F4F7FB] min-h-screen">
            <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- ── Avatar Uploader ── -->
                <div class="bg-white p-6 shadow-sm border border-slate-200/80 rounded-3xl flex flex-col items-center">
                    <h3 class="text-base font-bold text-slate-800 mb-4">Foto Profil</h3>
                    <AvatarUploader />
                </div>

                <!-- ── Update Profile & Zonasi Info ── -->
                <div class="bg-white p-6 sm:p-8 shadow-sm border border-slate-200/80 rounded-3xl">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        :districts="districts"
                    />
                </div>

                <!-- ── Update Password ── -->
                <div class="bg-white p-6 sm:p-8 shadow-sm border border-slate-200/80 rounded-3xl">
                    <UpdatePasswordForm />
                </div>

                <!-- ── Delete Account ── -->
                <div class="bg-white p-6 sm:p-8 shadow-sm border border-slate-200/80 rounded-3xl">
                    <DeleteUserForm />
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
