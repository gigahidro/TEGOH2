<script setup>
import { computed } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    tutor: Object,
    availabilitySlots: {
        type: Array,
        default: () => [],
    },
    reviews: {
        type: Array,
        default: () => [],
    },
});

const hasActiveSlots = computed(() => {
    return (props.availabilitySlots || []).some((d) => d.is_active);
});

const dayLabels = {
    0: 'Minggu',
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
};

const isSessionPassedToday = (sessionStartTime) => {
    if (!sessionStartTime) return false;
    const now = new Date();
    const currentMinutes = now.getHours() * 60 + now.getMinutes() + 60; // buffer 60 menit
    const [h, m] = sessionStartTime.substring(0, 5).split(':').map(Number);
    return (h * 60 + m) < currentMinutes;
};

const hasActiveUpcomingSessionsToday = (day) => {
    if (!day || !day.is_active) return false;
    const now = new Date();
    const currentMinutes = now.getHours() * 60 + now.getMinutes() + 60; // buffer 60 menit

    if (day.sessions && day.sessions.length > 0) {
        return day.sessions.some((s) => {
            if (!s.start_time) return false;
            const [h, m] = s.start_time.substring(0, 5).split(':').map(Number);
            return (h * 60 + m) >= currentMinutes;
        });
    }

    if (day.start_time) {
        const [h, m] = day.start_time.substring(0, 5).split(':').map(Number);
        return (h * 60 + m) >= currentMinutes;
    }

    return false;
};

const getNextDateForDay = (dayOfWeek, dayObj = null) => {
    const now = new Date();
    const currentDay = now.getDay();
    let diff = dayOfWeek - currentDay;
    if (diff < 0) {
        diff += 7;
    } else if (diff === 0) {
        const targetDay = dayObj || (props.availabilitySlots || []).find((d) => d.day_of_week === dayOfWeek);
        if (targetDay && !hasActiveUpcomingSessionsToday(targetDay)) {
            diff += 7;
        }
    }
    const target = new Date();
    target.setDate(now.getDate() + diff);
    const y = target.getFullYear();
    const m = String(target.getMonth() + 1).padStart(2, '0');
    const d = String(target.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
};

const getTutorStartTimeForDay = (day) => {
    const now = new Date();
    const isToday = day.day_of_week === now.getDay();

    if (day.sessions && day.sessions.length > 0) {
        if (isToday) {
            const upcoming = day.sessions.find((s) => !isSessionPassedToday(s.start_time));
            if (upcoming && upcoming.start_time) {
                return upcoming.start_time.substring(0, 5);
            }
        }
        if (day.sessions[0].start_time) {
            return day.sessions[0].start_time.substring(0, 5);
        }
    }
    if (day.start_time) {
        return day.start_time.substring(0, 5);
    }
    return null;
};
</script>

<template>
    <Head :title="`Profil Tentor ${tutor.name} - TEGOH`" />

    <div>
        <!-- Top Navy Banner -->
        <div class="bg-[#355982] pt-8 pb-16 text-white">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('student.search')"
                    class="p-2 -ml-2 rounded-full hover:bg-white/15 text-white/90 hover:text-white transition shrink-0 inline-flex items-center justify-center"
                    title="Kembali"
                >
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
            </div>
        </div>

        <!-- Main Profile Container Overlapping Header -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 -mt-10 pb-16">
            <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
                <!-- Top Header: Avatar & Main Identifiers -->
                <div class="p-6 sm:p-8 border-b border-slate-200/80 flex flex-col sm:flex-row items-center sm:items-start gap-6 text-center sm:text-left">
                    <UserAvatar
                        :src="tutor.avatar_full_url"
                        :name="tutor.name"
                        size="2xl"
                        class="w-24 h-24 sm:w-28 sm:h-28 rounded-xl shadow-xs border border-slate-200 shrink-0"
                    />

                    <div class="flex-1 space-y-2.5">
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                            <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">
                                {{ tutor.name }}
                            </h1>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-medium bg-emerald-50 text-emerald-700 border border-emerald-200/80">
                                <svg class="w-3.5 h-3.5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd"/>
                                </svg>
                                Tentor Terverifikasi
                            </span>
                        </div>

                        <p class="text-xs sm:text-sm text-slate-600 font-medium">
                            <span class="font-bold text-slate-900">{{ tutor.university }}</span>
                            • {{ tutor.major }} (Semester {{ tutor.semester }})
                        </p>

                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-3 pt-1">
                            <div class="inline-flex items-center gap-1.5 bg-amber-50/80 px-2.5 py-1 rounded-lg border border-amber-200/70 text-xs">
                                <svg class="w-3.5 h-3.5 fill-amber-400 text-amber-500" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                                </svg>
                                <span class="font-bold text-amber-900">{{ Number(tutor.rating_avg).toFixed(1) }}</span>
                                <span class="text-slate-500 font-normal">({{ tutor.total_reviews }} ulasan)</span>
                            </div>

                            <div class="inline-flex items-center gap-1 bg-slate-50 px-2.5 py-1 rounded-lg border border-slate-200 text-xs text-slate-600">
                                <span class="text-slate-500 font-normal">Tarif Bimbingan:</span>
                                <span class="font-bold text-slate-900 ml-0.5">Rp 60.000</span>
                                <span class="text-slate-400 font-normal">/ jam</span>
                            </div>
                        </div>
                    </div>

                    <!-- Primary Booking Button -->
                    <div class="flex flex-col gap-2 w-full sm:w-auto shrink-0">
                        <button
                            v-if="!hasActiveSlots"
                            disabled
                            class="inline-flex items-center justify-center gap-2 py-2.5 px-5 rounded-lg bg-slate-200 text-slate-500 font-semibold text-xs sm:text-sm cursor-not-allowed whitespace-nowrap"
                        >
                            <span>Jadwal Belum Tersedia</span>
                        </button>
                        <Link
                            v-else
                            :href="route('student.booking.create', tutor.id)"
                            class="inline-flex items-center justify-center gap-2 py-2.5 px-5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs sm:text-sm shadow-xs transition-colors whitespace-nowrap"
                        >
                            <span>Pesan Sesi Bimbingan</span>
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                            </svg>
                        </Link>
                    </div>
                </div>

                <!-- Body Details Grid -->
                <div class="p-6 sm:p-8 grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Left: Bio, Subjects, and Coverage -->
                    <div class="lg:col-span-2 space-y-7">
                        <!-- Tentang Tentor -->
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">
                                Tentang Tentor
                            </h2>
                            <p class="text-slate-700 leading-relaxed text-sm">
                                {{ tutor.bio || 'Tentor ini belum menuliskan bio tambahan. Berkas CV dan rekam jejak akademik telah diverifikasi oleh tim kurikulum TEGOH.' }}
                            </p>
                        </div>

                        <!-- Mata Pelajaran Yang Diajar -->
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-2">
                                Mata Pelajaran yang Diajar
                            </h2>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="s in (tutor.subjects_list || [])"
                                    :key="s"
                                    class="px-3 py-1.5 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium"
                                >
                                    {{ s }}
                                </span>
                            </div>
                        </div>

                        <!-- Wilayah Jangkauan Ajar (Zonasi) -->
                        <div>
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">
                                Wilayah Jangkauan Ajar (Zonasi)
                            </h2>
                            <p class="text-xs text-slate-500 mb-2.5">
                                Tentor ini bersedia melakukan bimbingan tatap muka di kecamatan berikut:
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="area in (tutor.coverage_districts || [])"
                                    :key="area.id"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-slate-50 border border-slate-200 text-slate-700 text-xs font-medium"
                                >
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
                                    </svg>
                                    <span>{{ area.city }} - {{ area.district_name }}</span>
                                </span>
                            </div>
                        </div>

                        <!-- MATRIKS JADWAL KETERSEDIAAN JAM MENGAJAR TENTOR -->
                        <div class="pt-6 border-t border-slate-100 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5"/>
                                        </svg>
                                        <h2 class="text-xs font-bold uppercase tracking-wider text-slate-800">
                                            Matriks Ketersediaan Jam Mengajar
                                        </h2>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Jadwal ketersediaan tatap muka {{ tutor.name }} sepanjang minggu.
                                    </p>
                                </div>

                                <div class="flex items-center gap-3 text-xs font-medium shrink-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                                        <span class="text-slate-600">Tersedia</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                                        <span class="text-slate-400">Libur / Tutup</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="availabilitySlots.length === 0" class="p-6 rounded-xl bg-slate-50 border border-slate-200 text-center text-xs text-slate-500">
                                Tentor ini belum mengatur rincian matriks jam luang rutin. Anda tetap dapat mengajukan reservasi melalui tombol pemesanan di atas.
                            </div>

                            <div v-else class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5 pt-1">
                                <div
                                    v-for="day in availabilitySlots"
                                    :key="day.day_of_week"
                                    class="p-3.5 rounded-xl border flex flex-col justify-between transition-colors"
                                    :class="day.is_active ? 'bg-emerald-50/40 border-emerald-200/90' : 'bg-slate-50/60 border-slate-200/70 opacity-60'"
                                >
                                    <div>
                                        <div class="flex items-center justify-between pb-2 border-b" :class="day.is_active ? 'border-emerald-200/70' : 'border-slate-200/70'">
                                            <span class="text-xs font-bold text-slate-900">
                                                {{ day.day_name || dayLabels[day.day_of_week] }}
                                            </span>
                                            <span
                                                class="text-[10px] font-semibold px-2 py-0.5 rounded-md"
                                                :class="day.is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200/80 text-slate-600'"
                                            >
                                                {{ day.is_active ? (day.total_sessions ? day.total_sessions + ' Sesi' : 'Tersedia') : 'Libur' }}
                                            </span>
                                        </div>

                                        <!-- Multi-sesi list per hari -->
                                        <div class="my-2.5 space-y-1.5">
                                            <template v-if="day.is_active && day.sessions && day.sessions.length > 0">
                                                <template v-for="(session, sIdx) in day.sessions" :key="session.id || sIdx">
                                                    <!-- Sesi hari ini yang sudah lewat waktu -->
                                                    <div
                                                        v-if="day.day_of_week === new Date().getDay() && isSessionPassedToday(session.start_time)"
                                                        class="text-[11px] font-medium text-slate-400 bg-slate-100/70 border border-slate-200/60 rounded-md px-2.5 py-1.5 flex items-center justify-between cursor-not-allowed opacity-75"
                                                        title="Sesi hari ini sudah lewat waktu"
                                                    >
                                                        <span class="text-[10px] font-semibold text-slate-500">Sesi {{ sIdx + 1 }}</span>
                                                        <div class="flex items-center gap-1.5">
                                                            <span class="text-slate-400 line-through">{{ session.formatted_time || (session.start_time + ' - ' + session.end_time + ' WIB') }}</span>
                                                            <span class="text-[9px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 font-medium">Lewat Waktu</span>
                                                        </div>
                                                    </div>
                                                    <!-- Sesi aktif / mendatang -->
                                                    <Link
                                                        v-else
                                                        :href="route('student.booking.create', { id: tutor.id, date: getNextDateForDay(day.day_of_week, day), time: session.start_time ? session.start_time.substring(0, 5) : null })"
                                                        class="text-[11px] font-medium text-slate-800 bg-white hover:bg-emerald-50 border border-emerald-200/80 rounded-md px-2.5 py-1.5 flex items-center justify-between transition-colors cursor-pointer group"
                                                        title="Pilih sesi ini"
                                                    >
                                                        <span class="text-[10px] font-semibold text-emerald-700">Sesi {{ sIdx + 1 }}</span>
                                                        <span class="font-medium text-slate-700 group-hover:text-[#355982]">{{ session.formatted_time || (session.start_time + ' - ' + session.end_time + ' WIB') }}</span>
                                                    </Link>
                                                </template>
                                            </template>
                                            <div v-else-if="day.is_active && day.start_time" class="text-xs font-medium text-emerald-800 flex items-center justify-between py-0.5">
                                                <div class="flex items-center gap-1.5">
                                                    <svg class="w-3.5 h-3.5 text-emerald-600 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                                    </svg>
                                                    <span :class="{'line-through text-slate-400': day.day_of_week === new Date().getDay() && isSessionPassedToday(day.start_time)}">
                                                        {{ day.start_time.substring(0, 5) }} - {{ day.end_time.substring(0, 5) }} WIB
                                                    </span>
                                                </div>
                                                <span v-if="day.day_of_week === new Date().getDay() && isSessionPassedToday(day.start_time)" class="text-[9px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-600 font-medium">
                                                    Lewat Waktu
                                                </span>
                                            </div>
                                            <div v-else class="text-[11px] text-slate-400 italic py-1">
                                                Tidak membuka sesi belajar
                                            </div>
                                        </div>
                                    </div>

                                    <Link
                                        v-if="day.is_active"
                                        :href="route('student.booking.create', { id: tutor.id, date: getNextDateForDay(day.day_of_week, day), time: getTutorStartTimeForDay(day) })"
                                        class="mt-1 text-[11px] font-semibold text-[#355982] hover:text-[#264263] flex items-center justify-between pt-2 border-t border-emerald-200/60 transition-colors"
                                    >
                                        <span>{{ (day.day_of_week === new Date().getDay() && !hasActiveUpcomingSessionsToday(day)) ? 'Pilih Minggu Depan' : 'Pilih Jadwal' }}</span>
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                                        </svg>
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Riwayat Review Siswa -->
                        <div class="pt-4 border-t border-slate-100">
                            <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-3">
                                Ulasan Siswa <span class="text-slate-400 font-normal">({{ reviews.length }})</span>
                            </h2>
                            <div v-if="reviews.length === 0" class="text-xs text-slate-400 italic py-2">
                                Belum ada ulasan untuk tentor ini. Jadilah yang pertama memberikan review setelah sesi selesai!
                            </div>
                            <div v-else class="space-y-3">
                                <div
                                    v-for="rev in reviews"
                                    :key="rev.id"
                                    class="p-4 rounded-xl bg-slate-50/70 border border-slate-200/80 space-y-2"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2.5">
                                            <UserAvatar :src="rev.student_avatar_full_url" :name="rev.student_name" size="xs" class="rounded-md" />
                                            <span class="text-xs font-semibold text-slate-800">{{ rev.student_name }}</span>
                                        </div>
                                        <div class="flex items-center gap-0.5">
                                            <svg
                                                v-for="star in 5"
                                                :key="star"
                                                class="w-3.5 h-3.5"
                                                :class="star <= rev.rating ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'"
                                                viewBox="0 0 20 20"
                                            >
                                                <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                                            </svg>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        {{ rev.comment }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Quick Booking Escrow Guarantee Card -->
                    <div class="space-y-6">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-6 space-y-4">
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 border border-emerald-200/80 flex items-center justify-center shrink-0">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9.75m-3-7.036A11.959 11.959 0 0 1 3.598 6 11.99 11.99 0 0 0 3 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285Z"/>
                                    </svg>
                                </div>
                                <div>
                                    <h3 class="text-sm font-bold text-slate-900 leading-tight">
                                        Jaminan Keamanan Escrow
                                    </h3>
                                    <span class="text-[11px] text-slate-500 font-medium">Rekening Bersama TEGOH</span>
                                </div>
                            </div>

                            <p class="text-xs text-slate-600 leading-relaxed">
                                Pembayaran Anda disimpan aman dalam sistem Rekening Bersama dan dilindungi hingga proses belajar selesai diverifikasi.
                            </p>

                            <div class="space-y-2.5 text-xs text-slate-700">
                                <div class="flex items-start gap-2.5">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                    </svg>
                                    <span>Dana baru dicairkan ke tentor setelah sesi tatap muka selesai.</span>
                                </div>
                                <div class="flex items-start gap-2.5">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                    </svg>
                                    <span>Verifikasi kehadiran fisik tatap muka via PIN / Check-in.</span>
                                </div>
                                <div class="flex items-start gap-2.5">
                                    <svg class="w-4 h-4 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/>
                                    </svg>
                                    <span>Garansi pengembalian dana penuh jika tentor berhalangan hadir.</span>
                                </div>
                            </div>

                            <button
                                v-if="!hasActiveSlots"
                                disabled
                                class="w-full py-2.5 px-4 rounded-lg bg-slate-200 text-slate-500 font-semibold text-xs text-center cursor-not-allowed flex items-center justify-center gap-2 mt-2"
                            >
                                <span>Jadwal Belum Tersedia</span>
                            </button>
                            <Link
                                v-else
                                :href="route('student.booking.create', tutor.id)"
                                class="w-full py-2.5 px-4 rounded-lg bg-[#355982] hover:bg-[#264263] text-white font-semibold text-xs text-center shadow-xs transition-colors flex items-center justify-center gap-2 mt-2"
                            >
                                <span>Pesan Bimbingan Sekarang</span>
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                                </svg>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
