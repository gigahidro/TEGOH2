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
    canGoPrevWeek: {
        type: Boolean,
        default: false,
    },
    prevWeekDate: {
        type: String,
        default: null,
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

const selectDay = (dayStr, isPast = false) => {
    if (isPast) return;
    router.get(route('student.schedule'), { date: dayStr }, {
        preserveState: true,
        preserveScroll: true,
    });
};

const goToWeek = (targetDate) => {
    if (!targetDate) return;
    router.get(route('student.schedule'), { date: targetDate }, {
        preserveState: true,
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Jadwal Belajar Siswa - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-8 pb-28 sm:pb-12 bg-[#F8FAFC] min-h-screen">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- TOP BAR (HEADER) -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                    <div>
                        <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                            Jadwal Belajar
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">
                            Atur dan pantau seluruh agenda sesi bimbingan tatap muka Anda.
                        </p>
                    </div>
                    <div class="h-8 flex items-center self-start sm:self-auto shrink-0">
                        <span
                            v-if="totalWeekBookings > 0"
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-blue-50 text-[#355982] border border-blue-100"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-[#355982]"></span>
                            {{ totalWeekBookings }} sesi minggu ini
                        </span>
                        <span
                            v-else
                            class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-500 border border-slate-200"
                        >
                            <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>
                            0 sesi minggu ini
                        </span>
                    </div>
                </div>

                <!-- SECTION 1: CALENDAR DATE STRIP -->
                <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-xs space-y-4">
                    <!-- Month Header & Week Navigation Arrows -->
                    <div class="flex items-center justify-between">
                        <span class="text-sm sm:text-base font-bold text-slate-900 tracking-tight">
                            {{ monthYearLabel }}
                        </span>

                        <div class="flex items-center gap-1">
                            <button
                                type="button"
                                @click="canGoPrevWeek && goToWeek(prevWeekDate)"
                                :disabled="!canGoPrevWeek"
                                :class="[
                                    'p-1.5 rounded-lg transition border',
                                    canGoPrevWeek
                                        ? 'text-slate-600 hover:text-slate-900 hover:bg-slate-100 border-slate-200 cursor-pointer'
                                        : 'text-slate-300 border-slate-100 bg-slate-50 cursor-not-allowed opacity-40'
                                ]"
                                title="Minggu Sebelumnya"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                                </svg>
                            </button>
                            <button
                                type="button"
                                @click="goToWeek(nextWeekDate)"
                                class="p-1.5 rounded-lg text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition border border-slate-200 cursor-pointer"
                                title="Minggu Berikutnya"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Horizontal Day List -->
                    <div class="grid grid-cols-7 gap-1.5 sm:gap-2.5 text-center">
                        <button
                            type="button"
                            v-for="d in weekDays"
                            :key="d.full_date"
                            @click="selectDay(d.full_date, d.is_past)"
                            :disabled="d.is_past"
                            :class="[
                                'py-2.5 sm:py-3 px-0.5 sm:px-1 rounded-lg transition-all flex flex-col items-center justify-center relative select-none border min-w-0 overflow-hidden',
                                d.is_selected
                                    ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                                    : d.is_past
                                        ? 'bg-slate-50 text-slate-300 border-slate-100 cursor-not-allowed opacity-50'
                                        : 'bg-white hover:bg-slate-50 text-slate-700 border-slate-200 hover:border-slate-300 cursor-pointer'
                            ]"
                        >
                            <span :class="['text-[10px] sm:text-xs font-medium uppercase tracking-wider truncate max-w-full', d.is_selected ? 'text-blue-100' : d.is_past ? 'text-slate-400' : 'text-slate-500']">
                                {{ d.day_short }}
                            </span>
                            <span :class="['text-sm sm:text-lg font-bold mt-0.5', d.is_selected ? 'text-white' : d.is_past ? 'text-slate-400' : 'text-slate-900']">
                                {{ d.day_number }}
                            </span>

                            <!-- Active Dot Indicator (Hanya muncul jika ada sesi aktif pada tanggal tersebut) -->
                            <div class="h-1.5 flex items-center justify-center mt-1">
                                <span
                                    v-if="!d.is_past && d.has_bookings"
                                    :class="[
                                        'w-1.5 h-1.5 rounded-full block',
                                        d.is_selected ? 'bg-emerald-300 ring-2 ring-emerald-300/40' : 'bg-emerald-500'
                                    ]"
                                ></span>
                            </div>
                        </button>
                    </div>
                </div>

                <!-- SECTION 2: SESI BIMBINGAN PADA TANGGAL INI -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between px-0.5">
                        <h2 class="text-xs font-bold text-slate-500 uppercase tracking-wider">
                            Sesi Terjadwal ({{ dayBookings.length }})
                        </h2>
                        <span class="text-xs text-slate-500 font-medium">
                            Tanggal: {{ selectedDate }}
                        </span>
                    </div>

                    <!-- EMPTY STATE -->
                    <div v-if="dayBookings.length === 0" class="bg-white rounded-xl p-8 sm:p-10 text-center border border-slate-200 shadow-xs space-y-3">
                        <div class="w-11 h-11 mx-auto rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-semibold text-slate-900">
                                Tidak ada jadwal bimbingan pada tanggal ini
                            </h3>
                            <p class="text-xs text-slate-500 mt-1">
                                Pilih tanggal lain pada kalender atau cari tentor untuk mengatur sesi baru.
                            </p>
                        </div>
                        <div class="pt-1">
                            <Link
                                :href="route('student.search')"
                                class="inline-block px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold shadow-xs transition"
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
                            class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-slate-300 hover:shadow-sm transition flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 w-full min-w-0 overflow-hidden"
                        >
                            <div class="flex items-center gap-3 sm:gap-3.5 w-full sm:w-auto min-w-0 flex-1 overflow-hidden">
                                <UserAvatar :src="b.tutor_avatar_full_url" :name="b.tutor_name" size="lg" class="shrink-0" />
                                <div class="min-w-0 flex-1 overflow-hidden">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <h3 class="text-sm font-bold text-slate-900 truncate min-w-0">{{ b.tutor_name }}</h3>
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold bg-blue-50 text-[#355982] border border-blue-100 shrink-0">
                                            {{ b.status }}
                                        </span>
                                    </div>
                                    <p class="text-xs font-medium text-[#355982] mt-0.5 truncate min-w-0">
                                        {{ b.subject_name }}
                                    </p>
                                    <div class="text-xs text-slate-500 mt-1 space-y-0.5 min-w-0">
                                        <p class="flex items-center gap-1.5 min-w-0">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <span class="truncate min-w-0">{{ b.start_time.substring(0, 5) }} - {{ b.end_time.substring(0, 5) }} WIB</span>
                                        </p>
                                        <p class="flex items-center gap-1.5 min-w-0">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            </svg>
                                            <span class="truncate min-w-0">{{ b.learning_address }}</span>
                                        </p>
                                    </div>
                                </div>
                            </div>

                            <div class="flex items-center gap-2 w-full sm:w-auto shrink-0 pt-1 sm:pt-0">
                                <Link
                                    :href="route('chat.show', b.id)"
                                    class="flex-1 sm:flex-initial px-3 sm:px-3.5 py-2 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border border-emerald-200 text-xs font-semibold text-center transition flex items-center justify-center gap-1.5 min-w-0 whitespace-nowrap"
                                >
                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                    <span>Chat Tentor</span>
                                </Link>
                                <Link
                                    :href="route('student.booking.show', b.id)"
                                    class="flex-1 sm:flex-initial px-3 sm:px-3.5 py-2 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold text-center transition shadow-xs min-w-0 whitespace-nowrap"
                                >
                                    Check-in / Detail
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SECTION 3: PANDUAN & KETENTUAN SESI BELAJAR -->
                <div class="bg-white rounded-xl p-5 sm:p-6 border border-slate-200 shadow-xs space-y-4">
                    <div class="flex items-center gap-2.5 border-b border-slate-100 pb-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#355982] flex items-center justify-center">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </div>
                        <h2 class="text-sm font-bold text-slate-900">
                            Panduan Sesi Bimbingan Tatap Muka
                        </h2>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
                        <div class="p-3.5 rounded-lg bg-slate-50/70 border border-slate-100 space-y-1">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <h3 class="text-xs font-semibold text-slate-900">Ketepatan Waktu Sesi</h3>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Mohon bersiap di lokasi bimbingan 10 menit sebelum jam mulai. Koordinasikan patokan alamat melalui fitur Chat sebelum tentor berangkat.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-lg bg-slate-50/70 border border-slate-100 space-y-1">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                                </svg>
                                <h3 class="text-xs font-semibold text-slate-900">Keamanan PIN Penyelesaian</h3>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Jangan pernah memberikan 6 digit PIN tatap muka kepada siapa pun sebelum sesi belajar tatap muka benar-benar selesai dilaksanakan.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-lg bg-slate-50/70 border border-slate-100 space-y-1">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                </svg>
                                <h3 class="text-xs font-semibold text-slate-900">Komunikasi Materi &amp; Target</h3>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Anda dapat mengirimkan modul, tugas sekolah, atau kisi-kisi ujian ke tentor melalui fitur pesan untuk persiapan bimbingan yang optimal.
                            </p>
                        </div>

                        <div class="p-3.5 rounded-lg bg-slate-50/70 border border-slate-100 space-y-1">
                            <div class="flex items-center gap-2">
                                <svg class="w-4 h-4 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                                <h3 class="text-xs font-semibold text-slate-900">Proteksi Garansi Escrow</h3>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Seluruh pembayaran ditahan aman oleh sistem Escrow TEGOH. Jika sesi bimbingan dibatalkan sesuai ketentuan, dana Anda terlindungi penuh.
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
