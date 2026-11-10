<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    selectedDistrictIds: Array,
    districts: Array,
    availableSubjects: Array,
});

const form = useForm({
    hourly_rate: 50000,
    bio: props.profile?.bio || '',
    subjects: props.profile?.subjects_list && props.profile.subjects_list.length > 0
        ? [...props.profile.subjects_list]
        : ['Matematika SMA'],
    coverage_district_ids: [...(props.selectedDistrictIds || [])],
    cv_file: null,
});

const cvFileName = ref('');
const handleFileChange = (e) => {
    const file = e.target.files[0];
    if (file) {
        if (file.type !== 'application/pdf') {
            alert('File CV wajib berformat PDF!');
            e.target.value = '';
            cvFileName.value = '';
            form.cv_file = null;
            return;
        }
        form.cv_file = file;
        cvFileName.value = file.name;
    }
};

const toggleSubject = (s) => {
    const idx = form.subjects.indexOf(s);
    if (idx > -1) {
        if (form.subjects.length > 1) {
            form.subjects.splice(idx, 1);
        } else {
            alert('Minimal harus memilih 1 mata pelajaran!');
        }
    } else {
        form.subjects.push(s);
    }
};

const toggleDistrict = (id) => {
    const idx = form.coverage_district_ids.indexOf(id);
    if (idx > -1) {
        form.coverage_district_ids.splice(idx, 1);
    } else {
        form.coverage_district_ids.push(id);
    }
};

const selectAllDistricts = () => {
    if (form.coverage_district_ids.length === props.districts.length) {
        form.coverage_district_ids = [];
    } else {
        form.coverage_district_ids = props.districts.map(d => d.id);
    }
};

const submit = () => {
    form.post(route('tutor.settings.update'), {
        preserveScroll: true,
        onSuccess: () => {
            cvFileName.value = '';
        }
    });
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Pengaturan Mengajar & Zonasi Ajar - TEGOH" />

        <div class="min-h-screen bg-[#F8FAFC] pb-24 text-slate-800 font-sans">
            <div class="max-w-4xl mx-auto px-4 pt-8 sm:px-6 lg:px-8 space-y-6">
                <!-- Navigation Back & Header -->
                <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-4 pb-6 border-b border-slate-200">
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('dashboard')"
                            class="p-2 -ml-2 rounded-full hover:bg-slate-100 text-slate-600 transition shrink-0"
                            title="Kembali"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <div>
                            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">
                                Pengaturan Mengajar &amp; Zonasi Ajar
                            </h1>
                            <p class="text-sm text-slate-500 mt-0.5">
                                Kelola mata pelajaran, zonasi kecamatan bimbingan tatap muka, tarif, dan berkas CV Anda.
                            </p>
                        </div>
                    </div>

                        <!-- Verification Status Badge -->
                        <div class="shrink-0">
                            <span
                                v-if="profile?.verification_status === 'APPROVED'"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200"
                            >
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                Tentor Terverifikasi Resmi
                            </span>
                            <span
                                v-else-if="profile?.verification_status === 'PENDING'"
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200"
                            >
                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                CV Menunggu Verifikasi Admin
                            </span>
                            <span
                                v-else
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-md text-xs font-semibold bg-rose-50 text-rose-700 border border-rose-200"
                            >
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                Verifikasi Ditolak
                            </span>
                        </div>
                    </div>

                <!-- Alert Feedback -->
                <div
                    v-if="$page.props.flash?.success"
                    class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-medium flex items-center gap-3"
                >
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>{{ $page.props.flash.success }}</span>
                </div>

                <form @submit.prevent="submit" class="space-y-6">

                    <!-- CARD 1: BERKAS CV & VERIFIKASI -->
                    <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-7 shadow-xs">
                        <div class="mb-4 pb-3 border-b border-slate-100 flex items-start justify-between">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">
                                    Berkas CV &amp; Verifikasi Kualifikasi
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Tim akademik TEGOH meninjau CV Anda untuk memastikan standar mutu bimbingan belajar.
                                </p>
                            </div>
                        </div>

                        <div class="bg-slate-50/70 rounded-xl p-4 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider block">Dokumen CV Aktif</span>
                                <a
                                    v-if="profile?.cv_full_url"
                                    :href="profile.cv_full_url"
                                    target="_blank"
                                    class="text-xs sm:text-sm font-semibold text-[#355982] hover:text-[#264263] inline-flex items-center gap-1.5 mt-1 transition-colors"
                                >
                                    <svg class="w-4 h-4 text-[#355982] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                    </svg>
                                    <span>Lihat / Unduh Dokumen CV</span>
                                </a>
                                <span v-else class="text-xs sm:text-sm text-slate-400 italic mt-1 block">
                                    Belum ada CV yang tersimpan
                                </span>
                            </div>

                            <div>
                                <label
                                    for="cv_file"
                                    class="cursor-pointer inline-flex items-center gap-2 px-3.5 py-2 rounded-lg bg-white border border-slate-200 hover:border-slate-300 text-xs font-semibold text-slate-700 shadow-xs transition-colors"
                                >
                                    <svg class="w-4 h-4 text-slate-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <span>Unggah CV Baru (PDF)</span>
                                </label>
                                <input
                                    type="file"
                                    id="cv_file"
                                    accept=".pdf"
                                    @change="handleFileChange"
                                    class="hidden"
                                />
                            </div>
                        </div>

                        <div v-if="cvFileName" class="mt-3 text-xs text-blue-900 bg-blue-50/80 p-3 rounded-lg border border-blue-200 flex items-center gap-2">
                            <svg class="w-4 h-4 text-[#355982] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Berkas terpilih: <strong class="font-semibold">{{ cvFileName }}</strong> (akan diperbarui saat Anda menyimpan pengaturan).</span>
                        </div>
                        <InputError class="mt-2" :message="form.errors.cv_file" />
                    </div>

                    <!-- CARD 2: MATA PELAJARAN YANG DIAJAR -->
                    <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-7 shadow-xs">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">
                                    Mata Pelajaran yang Siap Diajar
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Mata pelajaran ini tampil pada profil Anda saat murid mencari tentor bimbingan.
                                </p>
                            </div>
                            <span class="text-xs font-semibold px-2.5 py-1 rounded-md bg-blue-50 text-[#355982] border border-blue-200/60">
                                {{ form.subjects.length }} Dipilih
                            </span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5">
                            <button
                                type="button"
                                v-for="s in availableSubjects"
                                :key="s"
                                @click="toggleSubject(s)"
                                :class="[
                                    'py-2.5 px-3 rounded-lg text-xs font-medium text-left border transition-colors flex items-center justify-between cursor-pointer',
                                    form.subjects.includes(s)
                                        ? 'bg-blue-50/80 border-[#355982] text-[#355982] font-semibold shadow-xs'
                                        : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300 hover:bg-slate-50/50'
                                ]"
                            >
                                <span class="truncate">{{ s }}</span>
                                <svg
                                    v-if="form.subjects.includes(s)"
                                    class="w-4 h-4 text-[#355982] shrink-0 ml-1.5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                        </div>
                        <InputError class="mt-2" :message="form.errors.subjects" />
                    </div>

                    <!-- CARD 3: WILAYAH JANGKAUAN AJAR (ZONASI KECAMATAN) -->
                    <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-7 shadow-xs">
                        <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                            <div>
                                <h2 class="text-base font-bold text-slate-900">
                                    Wilayah Jangkauan Ajar (Zonasi Kecamatan)
                                </h2>
                                <p class="text-xs text-slate-500 mt-0.5">
                                    Profil Anda akan direkomendasikan saat murid mencari tentor di kecamatan yang dipilih.
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="selectAllDistricts"
                                class="text-xs font-semibold text-[#355982] hover:text-[#264263] transition-colors cursor-pointer"
                            >
                                {{ form.coverage_district_ids.length === districts.length ? 'Batal Semua' : 'Pilih Semua' }}
                            </button>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 max-h-64 overflow-y-auto p-2 border border-slate-200 rounded-lg bg-slate-50/50">
                            <button
                                type="button"
                                v-for="d in districts"
                                :key="d.id"
                                @click="toggleDistrict(d.id)"
                                :class="[
                                    'py-2 px-2.5 rounded-lg text-xs font-medium text-left border transition-colors flex items-center justify-between cursor-pointer',
                                    form.coverage_district_ids.includes(d.id)
                                        ? 'bg-emerald-50 border-emerald-500 text-emerald-800 font-semibold shadow-xs'
                                        : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300 hover:bg-slate-50/50'
                                ]"
                            >
                                <span class="truncate">{{ d.city }} - {{ d.district_name }}</span>
                                <svg
                                    v-if="form.coverage_district_ids.includes(d.id)"
                                    class="w-4 h-4 text-emerald-600 shrink-0 ml-1.5"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                    stroke-width="2.5"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                            </button>
                        </div>
                        <InputError class="mt-2" :message="form.errors.coverage_district_ids" />
                    </div>

                    <!-- CARD 4: TARIF & BIO -->
                    <div class="bg-white rounded-xl border border-slate-200 p-6 sm:p-7 shadow-xs space-y-5">
                        <div class="pb-3 border-b border-slate-100">
                            <h2 class="text-base font-bold text-slate-900">
                                Tarif Bimbingan &amp; Bio Pengalaman
                            </h2>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Informasi tarif terstandarisasi dan deskripsi profil Anda untuk calon murid.
                            </p>
                        </div>

                        <!-- Standar Tarif Honor Tentor -->
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="flex items-center justify-between">
                                <div>
                                    <div class="text-[11px] font-semibold text-slate-500 uppercase tracking-wider">Honor Bersih Tentor</div>
                                    <div class="text-xl font-bold text-slate-900 mt-0.5">
                                        Rp 50.000 <span class="text-xs font-normal text-slate-500">/ jam</span>
                                    </div>
                                </div>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                    <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    Tarif Standar Platform
                                </span>
                            </div>
                            <p class="text-xs text-slate-500 mt-2 leading-relaxed">
                                Tarif bimbingan di TEGOH distandarisasi Rp 50.000/jam bersih untuk tentor. Murid membayar Rp 60.000/jam (termasuk biaya proteksi platform TEGOH Rp 10.000).
                            </p>
                            <input type="hidden" name="hourly_rate" :value="form.hourly_rate" />
                        </div>

                        <div>
                            <InputLabel for="bio" value="Bio & Pengalaman Mengajar" class="text-xs font-semibold text-slate-700 mb-1.5" />
                            <textarea
                                id="bio"
                                v-model="form.bio"
                                rows="4"
                                class="mt-1 block w-full rounded-lg border-slate-300 focus:border-[#355982] focus:ring-1 focus:ring-[#355982] text-xs sm:text-sm text-slate-800 placeholder-slate-400 transition-colors"
                                placeholder="Jelaskan metode mengajar Anda, prestasi akademik, atau pengalaman membimbing siswa SMA..."
                            ></textarea>
                            <InputError class="mt-1.5" :message="form.errors.bio" />
                        </div>
                    </div>

                    <!-- ACTION BUTTON -->
                    <div class="flex justify-end pt-2">
                        <button
                            type="submit"
                            :disabled="form.processing"
                            class="px-6 py-2.5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs sm:text-sm shadow-xs transition-colors disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-2 cursor-pointer"
                        >
                            <svg
                                v-if="form.processing"
                                class="animate-spin -ml-0.5 mr-1.5 h-4 w-4 text-white"
                                fill="none"
                                viewBox="0 0 24 24"
                            >
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                            <span>{{ form.processing ? 'Menyimpan Pengaturan...' : 'Simpan Perubahan Pengaturan' }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
