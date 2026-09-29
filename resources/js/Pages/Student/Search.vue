<script setup>
import { ref } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    tutors: {
        type: Array,
        default: () => [],
    },
    query: {
        type: String,
        default: '',
    },
    selectedSubject: {
        type: String,
        default: '',
    },
    selectedDistrictId: {
        type: [Number, String],
        default: null,
    },
    selectedDistrict: {
        type: Object,
        default: null,
    },
    isDefaultDistrict: {
        type: Boolean,
        default: false,
    },
    districts: {
        type: Array,
        default: () => [],
    },
    availableSubjects: {
        type: Array,
        default: () => [],
    },
});

const searchQuery = ref(props.query || '');
const districtFilter = ref(props.selectedDistrictId || '');
const subjectFilter = ref(props.selectedSubject || '');

const applyFilters = () => {
    router.get(route('student.search'), {
        q: searchQuery.value || undefined,
        district_id: districtFilter.value || undefined,
        subject: subjectFilter.value || undefined,
    }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const clearDistrict = () => {
    districtFilter.value = '';
    applyFilters();
};

const clearSubject = () => {
    subjectFilter.value = '';
    applyFilters();
};

const clearQuery = () => {
    searchQuery.value = '';
    applyFilters();
};
</script>

<template>
    <Head title="Cari Tentor Bimbingan - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-8 bg-[#F4F7FB] min-h-screen">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- HEADER & FILTER PANEL -->
                <div class="bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-sm space-y-5">
                    <div>
                        <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">
                            Pencarian Tentor Tatap Muka
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-600 mt-1">
                            Temukan pengajar mahasiswa berprestasi berdasarkan zonasi tempat tinggal dan mata pelajaran SMA yang Anda butuhkan.
                        </p>
                    </div>

                    <!-- Filter Bar Inputs -->
                    <form @submit.prevent="applyFilters" class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                        <!-- Input Search Keyword -->
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Cari Tentor</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                    🔍
                                </span>
                                <input
                                    type="text"
                                    v-model="searchQuery"
                                    placeholder="Nama tentor, kampus, keahlian..."
                                    class="w-full pl-9 text-xs sm:text-sm font-semibold border-slate-200 bg-slate-50 rounded-xl p-2.5 focus:border-[#355982] focus:ring-[#355982] text-slate-800"
                                />
                            </div>
                        </div>

                        <!-- Dropdown Zonasi -->
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Wilayah Zonasi</label>
                            <select
                                v-model="districtFilter"
                                class="w-full text-xs sm:text-sm font-semibold border-slate-200 bg-slate-50 rounded-xl p-2.5 focus:border-[#355982] focus:ring-[#355982] text-slate-800"
                            >
                                <option value="">Semua Wilayah</option>
                                <option v-for="d in districts" :key="d.id" :value="d.id">
                                    {{ d.city }} - {{ d.district_name }}
                                </option>
                            </select>
                        </div>

                        <!-- Dropdown Mapel -->
                        <div class="sm:col-span-3">
                            <label class="block text-[11px] font-bold uppercase tracking-wider text-slate-400 mb-1">Mata Pelajaran</label>
                            <select
                                v-model="subjectFilter"
                                class="w-full text-xs sm:text-sm font-semibold border-slate-200 bg-slate-50 rounded-xl p-2.5 focus:border-[#355982] focus:ring-[#355982] text-slate-800"
                            >
                                <option value="">Semua Mapel</option>
                                <option v-for="s in availableSubjects" :key="s" :value="s">
                                    {{ s }}
                                </option>
                            </select>
                        </div>

                        <!-- Apply Button -->
                        <div class="sm:col-span-1 flex sm:self-end">
                            <button
                                type="submit"
                                class="w-full py-2.5 px-3 rounded-xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-xs sm:text-sm shadow-md transition flex items-center justify-center"
                            >
                                Terapkan
                            </button>
                        </div>
                    </form>

                    <!-- Active Filter Badges -->
                    <div class="flex flex-wrap items-center gap-2 pt-2 border-t border-slate-100 text-xs">
                        <span class="text-slate-400 font-semibold">Filter Aktif:</span>

                        <span v-if="selectedDistrict" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 font-medium">
                            <span>📍 Zonasi: {{ selectedDistrict.city }} - {{ selectedDistrict.district_name }}</span>
                            <span v-if="isDefaultDistrict" class="text-[10px] bg-emerald-200/80 px-1.5 py-0.2 rounded-full font-bold">Domisili Anda</span>
                            <button type="button" @click="clearDistrict" class="hover:text-red-600 font-bold ml-1">×</button>
                        </span>

                        <span v-if="selectedSubject" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-blue-50 text-[#355982] border border-blue-200 font-medium">
                            <span>📚 Mapel: {{ selectedSubject }}</span>
                            <button type="button" @click="clearSubject" class="hover:text-red-600 font-bold ml-1">×</button>
                        </span>

                        <span v-if="query" class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-100 text-slate-700 border border-slate-200 font-medium">
                            <span>🔍 "{{ query }}"</span>
                            <button type="button" @click="clearQuery" class="hover:text-red-600 font-bold ml-1">×</button>
                        </span>

                        <span v-if="!selectedDistrict && !selectedSubject && !query" class="text-slate-400 italic">
                            Tidak ada filter spesifik (menampilkan semua tentor)
                        </span>
                    </div>
                </div>

                <!-- SEARCH RESULTS COUNT & GRID -->
                <div>
                    <div class="flex items-center justify-between mb-4 px-1">
                        <h2 class="text-base font-extrabold text-slate-900">
                            Daftar Tentor Tersedia ({{ tutors.length }})
                        </h2>
                        <span class="text-xs text-slate-500">Urutan: Rating Tertinggi</span>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-if="tutors.length === 0" class="bg-white rounded-3xl p-12 text-center border border-slate-200/80 shadow-xs space-y-3">
                        <div class="text-4xl">🔍</div>
                        <h3 class="text-base font-bold text-slate-900">Tidak ada tentor yang cocok</h3>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-md mx-auto">
                            Coba ubah pilihan zonasi wilayah ajar atau mata pelajaran untuk menemukan opsi tentor lain di sekitar Anda.
                        </p>
                    </div>

                    <!-- TUTORS GRID -->
                    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div
                            v-for="tutor in tutors"
                            :key="tutor.id"
                            class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs hover:shadow-md transition flex flex-col justify-between"
                        >
                            <div>
                                <!-- Top: Avatar, Name, Rating -->
                                <div class="flex items-start justify-between gap-4 mb-4">
                                    <div class="flex items-center gap-3">
                                        <UserAvatar :src="tutor.avatar_full_url" :name="tutor.name" size="lg" />
                                        <div>
                                            <div class="flex items-center gap-2">
                                                <h3 class="font-bold text-base text-slate-900 leading-tight">
                                                    {{ tutor.name }}
                                                </h3>
                                                <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold">
                                                    Verified
                                                </span>
                                            </div>
                                            <p class="text-xs text-slate-500 font-medium mt-0.5">
                                                {{ tutor.university }}
                                            </p>
                                            <p class="text-xs text-slate-400">
                                                {{ tutor.major }} • Semester {{ tutor.semester }}
                                            </p>
                                        </div>
                                    </div>

                                    <div class="text-right">
                                        <div class="inline-flex items-center gap-1 bg-amber-50 px-2.5 py-1 rounded-xl border border-amber-200/60">
                                            <span class="text-amber-500 text-xs">★</span>
                                            <span class="text-xs font-bold text-amber-800">{{ Number(tutor.rating_avg).toFixed(1) }}</span>
                                        </div>
                                        <span class="text-[10px] text-slate-400 block mt-0.5">({{ tutor.total_reviews }} ulasan)</span>
                                    </div>
                                </div>

                                <!-- Bio Snippet -->
                                <p v-if="tutor.bio" class="text-xs text-slate-600 line-clamp-2 mb-4 leading-relaxed">
                                    {{ tutor.bio }}
                                </p>

                                <!-- Subjects Taught -->
                                <div class="mb-3">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Mata Pelajaran:</span>
                                    <div class="flex flex-wrap gap-1.5">
                                        <span
                                            v-for="subj in (tutor.subjects_list || [])"
                                            :key="subj"
                                            class="px-2.5 py-0.5 rounded-lg bg-blue-50 text-[#355982] text-xs font-bold"
                                        >
                                            {{ subj }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Coverage Districts -->
                                <div class="mb-5">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">Zonasi Jangkauan Ajar:</span>
                                    <div class="flex flex-wrap gap-1">
                                        <span
                                            v-for="cName in (tutor.coverage_names || [])"
                                            :key="cName"
                                            :class="[
                                                'px-2 py-0.5 rounded-md text-[10px] font-semibold border',
                                                selectedDistrict && cName === selectedDistrict.district_name
                                                    ? 'bg-emerald-100 text-emerald-900 border-emerald-300 font-bold'
                                                    : 'bg-slate-50 text-slate-700 border-slate-200'
                                            ]"
                                        >
                                            📍 {{ cName }}
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Footer: Hourly Rate & Action Buttons -->
                            <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] text-slate-400 block">Tarif Bimbingan</span>
                                    <span class="text-sm font-black text-[#355982]">
                                        Rp {{ parseInt(tutor.hourly_rate).toLocaleString('id-ID') }} <span class="text-xs font-normal text-slate-500">/ jam</span>
                                    </span>
                                </div>

                                <div class="flex items-center gap-2">
                                    <Link
                                        :href="route('student.tutor_profile', tutor.id)"
                                        class="px-3.5 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
                                    >
                                        Profil &amp; Jadwal
                                    </Link>
                                    <Link
                                        :href="route('student.booking.create', tutor.id)"
                                        class="px-4 py-2 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold transition shadow-xs"
                                    >
                                        Pesan Sesi →
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
