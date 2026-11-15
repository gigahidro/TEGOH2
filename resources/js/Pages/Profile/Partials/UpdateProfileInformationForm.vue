<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';

const props = defineProps({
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

const user = usePage().props.auth.user;

const form = useForm({
    name: user.name || '',
    email: user.email || '',
    phone: user.phone || '',
    district_id: user.district_id || '',
    address: user.address || '',
    school_name: user.school_name || '',
    grade: user.grade || 'Kelas 11 SMA',
});
</script>

<template>
    <section>
        <header>
            <h2 class="text-lg font-bold text-slate-900">
                Informasi Akun &amp; Domisili
            </h2>

            <p class="mt-1 text-sm text-slate-600">
                Perbarui data nama, kontak, dan alamat zonasi domisili Anda.
            </p>
        </header>

        <form
            @submit.prevent="form.patch(route('profile.update'))"
            class="mt-6 space-y-6"
        >
            <div>
                <InputLabel for="name" value="Nama Lengkap" />

                <TextInput
                    id="name"
                    type="text"
                    class="mt-1 block w-full rounded-xl"
                    v-model="form.name"
                    required
                    autofocus
                    autocomplete="name"
                />

                <InputError class="mt-2" :message="form.errors.name" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <InputLabel for="email" value="Alamat Email" />

                    <TextInput
                        id="email"
                        type="email"
                        class="mt-1 block w-full rounded-xl"
                        v-model="form.email"
                        required
                        autocomplete="username"
                    />

                    <InputError class="mt-2" :message="form.errors.email" />
                </div>

                <div>
                    <InputLabel for="phone" value="No. WhatsApp / Telepon" />

                    <TextInput
                        id="phone"
                        type="text"
                        class="mt-1 block w-full rounded-xl"
                        v-model="form.phone"
                        placeholder="081234567890"
                    />

                    <InputError class="mt-2" :message="form.errors.phone" />
                </div>
            </div>

            <!-- KHUSUS MURID: PENGATURAN ZONASI & ALAMAT -->
            <div v-if="user.role === 'STUDENT'" class="space-y-4 pt-4 border-t border-slate-100">
                <h3 class="text-xs font-bold uppercase tracking-wider text-[#355982]">
                    Zonasi Belajar &amp; Sekolah
                </h3>

                <div>
                    <InputLabel for="profile_district_id" value="Zona Domisili / Kecamatan" />
                    <select
                        id="profile_district_id"
                        v-model="form.district_id"
                        class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                    >
                        <option value="">-- Pilih Kecamatan Domisili --</option>
                        <option v-for="d in districts" :key="d.id" :value="d.id">
                            {{ d.city }} - {{ d.district_name }}
                        </option>
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500 flex items-start gap-1.5">
                        <svg class="w-4 h-4 text-[#355982] shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
                        </svg>
                        <span>Rekomendasi tentor di Beranda akan otomatis memprioritaskan tentor yang mencakup kecamatan ini.</span>
                    </p>
                    <InputError class="mt-2" :message="form.errors.district_id" />
                </div>

                <div>
                    <InputLabel for="profile_address" value="Alamat Lengkap Bimbingan" />
                    <textarea
                        id="profile_address"
                        v-model="form.address"
                        rows="3"
                        class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                        placeholder="Contoh: Jl. Slamet Riyadi No. 123..."
                    ></textarea>
                    <InputError class="mt-2" :message="form.errors.address" />
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <InputLabel for="profile_school_name" value="Asal Sekolah" />
                        <TextInput
                            id="profile_school_name"
                            type="text"
                            class="mt-1 block w-full rounded-xl"
                            v-model="form.school_name"
                            placeholder="Contoh: SMA Negeri 1 Surakarta"
                        />
                        <InputError class="mt-2" :message="form.errors.school_name" />
                    </div>

                    <div>
                        <InputLabel for="profile_grade" value="Jenjang / Kelas" />
                        <select
                            id="profile_grade"
                            v-model="form.grade"
                            class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                        >
                            <option value="Kelas 10 SMA">Kelas 10 SMA</option>
                            <option value="Kelas 11 SMA">Kelas 11 SMA</option>
                            <option value="Kelas 12 SMA">Kelas 12 SMA</option>
                            <option value="Alumni / Persiapan UTBK">Alumni / Persiapan UTBK</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.grade" />
                    </div>
                </div>
            </div>

            <!-- KHUSUS TENTOR: LINK KE SETTING ZONASI -->
            <div v-if="user.role === 'TUTOR'" class="p-4 rounded-2xl bg-blue-50 border border-blue-200 flex items-center justify-between">
                <div>
                    <span class="text-xs font-bold uppercase tracking-wider text-[#355982] block">Pengaturan Mengajar</span>
                    <span class="text-sm font-semibold text-slate-700">Mata pelajaran, wilayah jangkauan ajar (zonasi), dan CV Anda dapat diatur secara lengkap di menu Pengaturan Ajar.</span>
                </div>
                <Link
                    :href="route('tutor.settings')"
                    class="px-4 py-2 rounded-xl bg-[#355982] text-white text-xs font-bold hover:bg-[#284464] transition whitespace-nowrap ml-4"
                >
                    Atur Mapel &amp; Zonasi →
                </Link>
            </div>

            <div v-if="mustVerifyEmail && user.email_verified_at === null">
                <p class="mt-2 text-sm text-gray-800">
                    Your email address is unverified.
                    <Link
                        :href="route('verification.send')"
                        method="post"
                        as="button"
                        class="rounded-md text-sm text-gray-600 underline hover:text-gray-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
                    >
                        Click here to re-send the verification email.
                    </Link>
                </p>

                <div
                    v-show="status === 'verification-link-sent'"
                    class="mt-2 text-sm font-medium text-green-600"
                >
                    A new verification link has been sent to your email address.
                </div>
            </div>

            <div class="flex items-center gap-4">
                <PrimaryButton :disabled="form.processing" class="rounded-xl px-6 py-2.5 bg-[#355982] hover:bg-[#284464]">
                    Simpan Perubahan
                </PrimaryButton>

                <Transition
                    enter-active-class="transition ease-in-out"
                    enter-from-class="opacity-0"
                    leave-active-class="transition ease-in-out"
                    leave-to-class="opacity-0"
                >
                    <p
                        v-if="form.recentlySuccessful"
                        class="text-sm font-semibold text-emerald-600"
                    >
                        ✓ Berhasil disimpan.
                    </p>
                </Transition>
            </div>
        </form>
    </section>
</template>
