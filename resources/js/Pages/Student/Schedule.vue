<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';

const props = defineProps({
    weekDays: {
        type: Array,
        default: () => [],
    },
    selectedDate: {
        type: String,
        default: '',
    },
    monthYearLabel: {
        type: String,
        default: '',
    },
    prevWeekDate: {
        type: String,
        default: '',
    },
    nextWeekDate: {
        type: String,
        default: '',
    },
    dayBookings: {
        type: Array,
        default: () => [],
    },
    totalWeekBookings: {
        type: Number,
        default: 0,
    },
});

const selectDay = (dayStr) => {
    router.get(route('student.schedule'), { date: dayStr }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const goToWeek = (targetDate) => {
    router.get(route('student.schedule'), { date: targetDate }, {
        preserveState: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Jadwal Belajar Siswa - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-10 bg-[#F4F7FB] min-h-screen">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- TOP BAR & CLOSE BUTTON (Figma Layout) -->
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">
                            Jadwal Belajar
                        </h1>
                    </div>

                    <Link
                        :href="route('dashboard')"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200/80 text-xs font-semibold text-slate-600 hover:text-slate-900 shadow-xs transition"
                    >
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                        </svg>
                        <span>Dashboard</span>
                    </Link>
                </div>

                <!-- SECTION 1: CALENDAR DATE STRIP (FIGMA SPEC) -->
                <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <!-- Month Header & Week Navigation Arrows -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm sm:text-base font-extrabold text-slate-900 tracking-tight">
                            {{ monthYearLabel }}
                        </span>

                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="goToWeek(prevWeekDate)"
                                class="w-8 h-8 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 flex items-center justify-center text-sm font-bold transition border border-slate-200"
                                title="Minggu Sebelumnya"
                            >
                                ‹
                            </button>
                            <button
                                type="button"
                                @click="goToWeek(nextWeekDate)"
                                class="w-8 h-8 rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 flex items-center justify-center text-sm font-bold transition border border-slate-200"
                                title="Minggu Berikutnya"
                            >
                                ›
                            </button>
                        </div>
                    </div>

                    <!-- Horizontal Day List -->
                    <div class="grid grid-cols-7 gap-1.5 sm:gap-3 text-center">
                        <button
                            type="button"
                            v-for="d in weekDays"
                            :key="d.full_date"
                            @click="selectDay(d.full_date)"
                            :class="[
                                'py-3 sm:py-4 px-1 rounded-2xl transition flex flex-col items-center justify-center relative select-none',
                                d.is_selected
                                    ? 'bg-[#355982] text-white shadow-md shadow-blue-900/15'
                                    : 'bg-slate-50/70 hover:bg-slate-100 text-slate-700 border border-slate-100'
                            ]"
                        >
                            <span :class="['text-[10px] sm:text-xs font-bold uppercase tracking-wider', d.is_selected ? 'text-blue-100' : 'text-slate-400']">
                                {{ d.day_short }}
                            </span>
                            <span :class="['text-base sm:text-xl font-extrabold mt-0.5', d.is_selected ? 'text-white' : 'text-slate-800']">
                                {{ d.day_number }}
                            </span>

                            <!-- Active Dot Indicator (Figma Style) -->
                            <div class="h-1.5 flex items-center justify-center mt-1">
                                <span v-if="d.is_selected" class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                <span v-else-if="d.has_bookings" class="w-1.5 h-1.5 rounded-full bg-[#00D615]"></span>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- SECTION 2: SESI BIMBINGAN PADA TANGGAL INI -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between px-1">
                        <h2 class="text-sm font-extrabold text-slate-900 uppercase tracking-wider">
                            Sesi Terjadwal ({{ dayBookings.length }})
                        </h2>
                        <span class="text-xs text-slate-500 font-semibold">
                            Tanggal: {{ selectedDate }}
                        </span>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-if="dayBookings.length === 0" class="bg-white rounded-3xl p-8 text-center border border-slate-200/80 shadow-xs space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Tidak ada jadwal bimbingan pada tanggal ini
                        </h3>
                        <div>
                            <Link
                                :href="route('student.search')"
                                class="inline-block px-5 py-2.5 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold shadow-xs transition"
                            >
                                Cari &amp; Booking Tentor
                            </Link>
                        </div>
                    </div>

                    <!-- LIST ACTIVE SESSIONS -->
                    <div v-else class="space-y-3">
                        <div
                            v-for="b in dayBookings"
                            :key="b.id"
                            class="bg-white rounded-3xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
                        >
                            <div class="flex items-center gap-4">
                                <UserAvatar :src="b.tutor_avatar_full_url" :name="b.tutor_name" size="lg" />
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h3 class="text-sm font-bold text-slate-900">{{ b.tutor_name }}</h3>
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-[#355982] border border-blue-200">
                                            {{ b.status }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-semibold text-[#355982] mt-0.5">
                                        {{ b.subject_name }}
                                    </p>
                                    <p class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        {{ b.start_time.substring(0, 5) }} - {{ b.end_time.substring(0, 5) }} WIB
                                    </p>
                                    <p class="text-[11px] text-slate-400 mt-0.5 truncate max-w-sm flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        </svg>
                                        {{ b.learning_address }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <Link
                                    :href="route('chat.show', b.id)"
                                    class="flex-1 sm:flex-initial px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold text-center transition shadow-xs"
                                >
                                    Chat Tentor
                                </Link>
                                <Link
                                    :href="route('student.booking.show', b.id)"
                                    class="flex-1 sm:flex-initial px-4 py-2 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold text-center transition shadow-xs"
                                >
                                    Check-in / Detail
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: PANDUAN & KETENTUAN SESI BELAJAR -->
                <div class="bg-white rounded-3xl p-5 sm:p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-[#355982] flex items-center justify-center">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                                </svg>
                            </div>
                            <h2 class="text-sm sm:text-base font-extrabold text-slate-900">
                                Panduan Sesi Bimbingan Tatap Muka
                            </h2>
                        </div>
                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-blue-50 text-[#355982] border border-blue-200">
                            SOP Pembelajaran Aman
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 pt-1">
                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <h3 class="text-xs font-bold text-slate-900">Ketepatan Waktu Sesi</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Mohon bersiap di lokasi bimbingan 10 menit sebelum jam mulai. Koordinasikan patokan alamat melalui fitur Chat sebelum tentor berangkat.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                <h3 class="text-xs font-bold text-slate-900">Keamanan PIN Penyelesaian</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Jangan pernah memberikan 6 digit PIN tatap muka kepada siapa pun sebelum sesi belajar tatap muka benar-benar selesai dilaksanakan.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                                <h3 class="text-xs font-bold text-slate-900">Komunikasi Materi &amp; Target</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Anda dapat mengirimkan modul, tugas sekolah, atau kisi-kisi ujian ke tentor melalui fitur pesan untuk persiapan bimbingan yang optimal.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                                <h3 class="text-xs font-bold text-slate-900">Proteksi Garansi Escrow</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Seluruh pembayaran ditahan aman oleh sistem Escrow TEGOH. Jika sesi bimbingan dibatalkan sesuai ketentuan, dana Anda terlindungi penuh.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
