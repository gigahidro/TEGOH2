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
});
</script>

<template>
    <Head title="Profil & Pengaturan Akun" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <h2 class="text-xl font-bold leading-tight text-slate-800">
                    Profil &amp; Pengaturan Akun
                </h2>

                <Link
                    v-if="$page.props.auth.user.role === 'TUTOR'"
                    :href="route('tutor.settings')"
                    class="px-4 py-2 rounded-xl bg-[#355982] text-white text-xs font-bold hover:bg-[#284464] transition shadow-xs"
                >
                    Pengaturan Mapel &amp; Zonasi Ajar →
                </Link>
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
