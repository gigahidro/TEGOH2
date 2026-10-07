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
                <div class="flex items-start justify-between">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-extrabold text-[#355982] tracking-tight">
                            Jadwal Belajar
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1">
                            Kelola sesi belajarmu dengan efisien.
                        </p>
                    </div>

                    <Link
                        :href="route('dashboard')"
                        class="w-10 h-10 rounded-2xl bg-white border border-slate-200/80 flex items-center justify-center text-slate-500 hover:text-slate-800 shadow-xs transition"
                        title="Kembali ke Dashboard"
                    >
                        ✕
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
                        <div class="text-3xl">🗓️</div>
                        <h3 class="text-sm font-bold text-slate-800">
                            Tidak ada jadwal bimbingan pada tanggal ini
                        </h3>
                        <p class="text-xs text-slate-500 max-w-sm mx-auto">
                            Ingin memesan bimbingan tatap muka dengan tentor favoritmu? Pilih tentor dan tentukan jam belajar sekarang.
                        </p>
                        <Link
                            :href="route('student.search')"
                            class="inline-block px-5 py-2.5 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold shadow-xs transition"
                        >
                            Cari &amp; Booking Tentor →
                        </Link>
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
                                    <p class="text-xs text-slate-500 mt-1">
                                        ⏰ {{ b.start_time.substring(0, 5) }} - {{ b.end_time.substring(0, 5) }} WIB
                                    </p>
                                    <p class="text-[11px] text-slate-400 mt-0.5 truncate max-w-sm">
                                        📍 {{ b.learning_address }}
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
                            <span class="text-lg">🛡️</span>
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
                                <span class="text-base">🕒</span>
                                <h3 class="text-xs font-bold text-slate-900">Ketepatan Waktu Sesi</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Mohon bersiap di lokasi bimbingan 10 menit sebelum jam mulai. Koordinasikan patokan alamat melalui fitur Chat sebelum tentor berangkat.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="text-base">🔑</span>
                                <h3 class="text-xs font-bold text-slate-900">Keamanan PIN Penyelesaian</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Jangan pernah memberikan 6 digit PIN tatap muka kepada siapa pun sebelum sesi belajar tatap muka benar-benar selesai dilaksanakan.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="text-base">💬</span>
                                <h3 class="text-xs font-bold text-slate-900">Komunikasi Materi &amp; Target</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Anda dapat mengirimkan modul, tugas sekolah, atau kisi-kisi ujian ke tentor melalui fitur pesan untuk persiapan bimbingan yang optimal.
                            </p>
                        </div>

                        <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="text-base">💳</span>
                                <h3 class="text-xs font-bold text-slate-900">Proteksi Garansi Escrow</h3>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">
                                Seluruh pembayaran ditahan aman oleh sistem Escrow TEGOH. Jika sesi bimbingan dibatalkan sesuai ketentuan, dana Anda terlindungi penuh.
                            </p>
                        </div>
                    </div>
                </div>

                <!-- FOOTER FIGMA LINKS -->
                <div class="pt-8 pb-4 text-center border-t border-slate-200/70 space-y-1 text-xs text-slate-400">
                    <div class="flex items-center justify-center gap-4">
                        <Link :href="'/'" class="hover:text-slate-600">Privacy Policy</Link>
                        <span>•</span>
                        <Link :href="'/'" class="hover:text-slate-600">Terms of Service</Link>
                    </div>
                    <p>© 2026 TEGOH (tegoh.id) — Platform Bimbingan Belajar Tatap Muka Terpercaya.</p>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
