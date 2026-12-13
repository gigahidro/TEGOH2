<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import AvatarUploader from '@/Components/AvatarUploader.vue';
import DeleteUserForm from './Partials/DeleteUserForm.vue';
import UpdatePasswordForm from './Partials/UpdatePasswordForm.vue';
import UpdateProfileInformationForm from './Partials/UpdateProfileInformationForm.vue';
import { Head, Link } from '@inertiajs/vue3';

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
    hasPassword: {
        type: Boolean,
        default: true,
    },
    isGoogleLinked: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <Head title="Profil & Pengaturan Akun" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <Link
                        :href="route('profile.show')"
                        class="p-2 -ml-2 rounded-full hover:bg-slate-100 text-slate-600 transition shrink-0 inline-flex items-center justify-center cursor-pointer focus:outline-hidden"
                        title="Kembali ke Profil"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <h2 class="text-xl font-semibold leading-tight text-slate-800">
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

        <div class="py-10 bg-[#F8FAFC] min-h-screen">
            <div class="mx-auto max-w-4xl space-y-6 px-4 sm:px-6 lg:px-8">

                <!-- ── Avatar Uploader ── -->
                <div class="bg-white p-6 shadow-sm border border-slate-200 rounded-2xl flex flex-col items-center">
                    <h3 class="text-base font-bold text-slate-800 mb-4">Foto Profil</h3>
                    <AvatarUploader />
                </div>

                <!-- ── Update Profile & Zonasi Info ── -->
                <div class="bg-white p-6 sm:p-8 shadow-sm border border-slate-200 rounded-2xl">
                    <UpdateProfileInformationForm
                        :must-verify-email="mustVerifyEmail"
                        :status="status"
                        :districts="districts"
                    />
                </div>

                <!-- ── Update Password ── -->
                <div class="bg-white p-6 sm:p-8 shadow-sm border border-slate-200 rounded-2xl">
                    <UpdatePasswordForm
                        :has-password="hasPassword"
                        :is-google-linked="isGoogleLinked"
                    />
                </div>

                <!-- ── Delete Account ── -->
                <div class="bg-white p-6 sm:p-8 shadow-sm border border-slate-200 rounded-2xl">
                    <DeleteUserForm :has-password="hasPassword" />
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
