<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    selectedDistrictIds: Array,
    districts: Array,
    availableSubjects: Array,
});

const form = useForm({
    hourly_rate: Number(props.profile.hourly_rate) || 75000,
    bio: props.profile.bio || '',
    subjects: props.profile.subjects_list && props.profile.subjects_list.length > 0
        ? [...props.profile.subjects_list]
        : ['Matematika SMA'],
    coverage_district_ids: [...props.selectedDistrictIds],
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
        <Head title="Pengaturan Mengajar & Zonasi Ajar" />

        <div class="py-8 bg-[#F4F7FB] min-h-screen">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
                <!-- Header Title -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div>
                        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                            Pengaturan Mengajar & Zonasi Ajar
                        </h1>
                        <p class="text-sm text-slate-600">
                            Atur mata pelajaran yang Anda kuasai, wilayah zonasi jangkauan tatap muka, tarif bimbingan, dan berkas CV Anda.
                        </p>
                    </div>

                    <!-- Verification Badge -->
                    <div>
                        <span v-if="profile.verification_status === 'APPROVED'" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Tentor Terverifikasi Resmi
                        </span>
                        <span v-else-if="profile.verification_status === 'PENDING'" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            CV Menunggu Verifikasi Admin
                        </span>
                        <span v-else class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold bg-red-100 text-red-800 border border-red-300">
                            Verifikasi Ditolak
                        </span>
                    </div>
                </div>

                <!-- Alert Feedback -->
                <div v-if="$page.props.flash?.success" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-semibold flex items-center gap-3">
                    <span class="text-emerald-600 text-lg">✓</span>
                    <span>{{ $page.props.flash.success }}</span>
                </div>

                <form @submit.prevent="submit" class="space-y-6">
                    <!-- CARD 1: BERKAS CV & VERIFIKASI -->
                    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    Berkas CV & Verifikasi Admin
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Admin TEGOH meninjau CV Anda untuk menjamin kualitas bimbingan belajar.
                                </p>
                            </div>
                            <span class="text-2xl">📄</span>
                        </div>

                        <div class="bg-slate-50 rounded-2xl p-4 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-4">
                            <div>
                                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block">Dokumen CV Aktif</span>
                                <a
                                    v-if="profile.cv_full_url"
                                    :href="profile.cv_full_url"
                                    target="_blank"
                                    class="text-sm font-bold text-[#355982] hover:underline inline-flex items-center gap-1.5 mt-0.5"
                                >
                                    <span>📥 Lihat / Unduh Dokumen CV</span>
                                </a>
                                <span v-else class="text-sm text-slate-400 italic">Belum ada CV tersimpan</span>
                            </div>

                            <div>
                                <label for="cv_file" class="cursor-pointer inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white border border-slate-300 hover:border-[#355982] text-xs font-semibold text-slate-700 shadow-xs transition">
                                    <span>📁 Upload CV Baru (PDF)</span>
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

                        <div v-if="cvFileName" class="text-xs text-blue-800 bg-blue-50 p-3 rounded-xl border border-blue-200">
                            📌 Berkas terpilih: <strong>{{ cvFileName }}</strong> (akan diunggah saat Anda klik Simpan).
                        </div>
                        <InputError class="mt-2" :message="form.errors.cv_file" />
                    </div>

                    <!-- CARD 2: MATA PELAJARAN YANG DIAJAR -->
                    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80">
                        <div class="flex items-center justify-between mb-4">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    Mata Pelajaran yang Siap Diajar
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Mata pelajaran ini akan otomatis muncul pada profil Anda saat murid mencari tentor.
                                </p>
                            </div>
                            <span class="text-xs font-bold px-2.5 py-1 rounded-full bg-blue-50 text-[#355982]">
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
                                    'py-3 px-3.5 rounded-xl text-xs font-medium text-left border transition flex items-center justify-between',
                                    form.subjects.includes(s)
                                        ? 'bg-blue-50/80 border-[#355982] text-[#355982] font-bold shadow-xs'
                                        : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300'
                                ]"
                            >
                                <span>{{ s }}</span>
                                <span v-if="form.subjects.includes(s)" class="text-[#355982] font-extrabold">✓</span>
                            </button>
                        </div>
                        <InputError class="mt-2" :message="form.errors.subjects" />
                    </div>

                    <!-- CARD 3: WILAYAH JANGKAUAN AJAR (ZONASI KECAMATAN) -->
                    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80">
                        <div class="flex items-center justify-between mb-3">
                            <div>
                                <h2 class="text-lg font-bold text-slate-900">
                                    Wilayah Jangkauan Ajar (Zonasi Kecamatan)
                                </h2>
                                <p class="text-xs text-slate-500">
                                    Saat murid mencari tentor terdekat berdasarkan zonasi domisilinya, profil Anda akan muncul jika Anda memilih kecamatan tersebut.
                                </p>
                            </div>
                            <button
                                type="button"
                                @click="selectAllDistricts"
                                class="text-xs font-bold text-[#355982] hover:underline"
                            >
                                {{ form.coverage_district_ids.length === districts.length ? 'Batal Semua' : 'Pilih Semua' }}
                            </button>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 max-h-60 overflow-y-auto p-1 border rounded-2xl bg-slate-50">
                            <button
                                type="button"
                                v-for="d in districts"
                                :key="d.id"
                                @click="toggleDistrict(d.id)"
                                :class="[
                                    'py-2.5 px-3 rounded-xl text-xs font-medium text-left border transition flex items-center justify-between',
                                    form.coverage_district_ids.includes(d.id)
                                        ? 'bg-emerald-50 border-emerald-500 text-emerald-800 font-bold'
                                        : 'bg-white border-slate-200 text-slate-700 hover:border-slate-300'
                                ]"
                            >
                                <span class="truncate">{{ d.city }} - {{ d.district_name }}</span>
                                <span v-if="form.coverage_district_ids.includes(d.id)" class="text-emerald-600 font-bold ml-1">✓</span>
                            </button>
                        </div>
                        <InputError class="mt-2" :message="form.errors.coverage_district_ids" />
                    </div>

                    <!-- CARD 4: TARIF & BIO -->
                    <div class="bg-white rounded-3xl p-6 sm:p-8 shadow-sm border border-slate-200/80 space-y-4">
                        <h2 class="text-lg font-bold text-slate-900 border-b pb-2">
                            Tarif Bimbingan & Bio Mengajar
                        </h2>

                        <div>
                            <InputLabel for="hourly_rate" value="Tarif Bimbingan Per Jam (Rp)" />
                            <div class="mt-1 relative rounded-xl shadow-xs max-w-sm">
                                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-500 text-sm font-semibold">
                                    Rp
                                </div>
                                <TextInput
                                    id="hourly_rate"
                                    type="number"
                                    step="5000"
                                    min="25000"
                                    max="1000000"
                                    class="pl-12 block w-full rounded-xl"
                                    v-model="form.hourly_rate"
                                    required
                                />
                            </div>
                            <div class="flex gap-2 mt-2">
                                <button type="button" @click="form.hourly_rate = 50000" class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200">Rp 50.000</button>
                                <button type="button" @click="form.hourly_rate = 75000" class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200">Rp 75.000</button>
                                <button type="button" @click="form.hourly_rate = 100000" class="text-xs px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 hover:bg-slate-200">Rp 100.000</button>
                            </div>
                            <InputError class="mt-2" :message="form.errors.hourly_rate" />
                        </div>

                        <div>
                            <InputLabel for="bio" value="Bio & Pengalaman Mengajar" />
                            <textarea
                                id="bio"
                                v-model="form.bio"
                                rows="4"
                                class="mt-1 block w-full rounded-xl border-slate-300 focus:border-[#355982] focus:ring-[#355982] text-sm"
                                placeholder="Jelaskan metode mengajar Anda, prestasi akademik, atau pengalaman membimbing siswa SMA..."
                            ></textarea>
                            <InputError class="mt-2" :message="form.errors.bio" />
                        </div>
                    </div>

                    <!-- ACTION BUTTON -->
                    <div class="flex justify-end pt-2">
                        <PrimaryButton
                            class="py-3.5 px-8 rounded-xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-sm shadow-md"
                            :class="{ 'opacity-25': form.processing }"
                            :disabled="form.processing"
                        >
                            Simpan Perubahan Pengaturan
                        </PrimaryButton>
                    </div>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
