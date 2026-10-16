<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    profile: {
        type: Object,
        default: () => ({}),
    },
    upcomingBookings: {
        type: Array,
        default: () => [],
    },
    activeSlots: {
        type: Array,
        default: () => [],
    },
    coveredDistricts: {
        type: Array,
        default: () => [],
    },
});

const dayNames = {
    0: 'Minggu',
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
};

const statusBadge = (status) => {
    switch (status) {
        case 'PAID': return 'bg-blue-100 text-blue-700 border-blue-200';
        case 'IN_PROGRESS': return 'bg-purple-100 text-purple-700 border-purple-200';
        case 'COMPLETED': return 'bg-emerald-100 text-emerald-800 border-emerald-200';
        default: return 'bg-slate-100 text-slate-700 border-slate-200';
    }
};
</script>

<template>
    <Head title="Dashboard Tentor - TEGOH" />

    <AuthenticatedLayout>
        <div class="py-8 bg-[#F4F7FB] min-h-screen">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">

                <!-- STATUS VERIFIKASI CV ALERT BANNER -->
                <div
                    v-if="profile && profile.verification_status === 'PENDING'"
                    class="bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/80 rounded-3xl p-6 shadow-xs flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                >
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-sm font-extrabold text-amber-900">
                                    Berkas CV Anda Sedang Ditinjau Admin TEGOH
                                </h3>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-200/80 text-amber-900">
                                    PENDING VERIFIKASI
                                </span>
                            </div>
                            <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                                Tim kami sedang memverifikasi kualifikasi akademik dan berkas CV Anda. Selama menunggu, Anda sudah dapat melengkapi jadwal ketersediaan mengajar, mata pelajaran, dan wilayah zonasi ajar Anda.
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('tutor.settings')"
                        class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold whitespace-nowrap shadow-xs text-center transition"
                    >
                        Cek / Update CV &amp; Zonasi
                    </Link>
                </div>

                <!-- TOP SECTION: HEADER & WALLET CARD (Figma Home Tentor) -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- GREETING & QUICK STATS -->
                    <div class="lg:col-span-2 bg-white rounded-3xl p-6 sm:p-8 border border-slate-200/80 shadow-xs flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <div class="flex items-center gap-3">
                                    <UserAvatar :src="$page.props.auth.user.avatar_full_url" :name="$page.props.auth.user.name" size="lg" />
                                    <div>
                                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900">
                                            Halo, Kak {{ $page.props.auth.user.name }}!
                                        </h1>
                                        <p class="text-xs text-slate-500">
                                            {{ profile.university }} • {{ profile.major }}
                                        </p>
                                    </div>
                                </div>

                                <span v-if="profile.verification_status === 'APPROVED'" class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                                    Tentor Terverifikasi
                                </span>
                            </div>

                            <p class="text-xs sm:text-sm text-slate-600 leading-relaxed mb-6">
                                Kelola sesi bimbingan tatap muka Anda, atur jam ketersediaan mingguan, dan pantau penghasilan honor mengajar Anda secara transparan.
                            </p>
                        </div>

                        <!-- STATS ROW -->
                        <div class="grid grid-cols-3 gap-3 pt-4 border-t border-slate-100 text-center">
                            <div class="p-3 bg-slate-50 rounded-2xl">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Rating</span>
                                <span class="text-base font-extrabold text-slate-900 inline-flex items-center justify-center gap-1">
                                    <svg class="w-4 h-4 text-amber-500 fill-amber-500" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                    </svg>
                                    {{ Number(profile.rating_avg || 0).toFixed(1) }}
                                </span>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-2xl">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Sesi Selesai</span>
                                <span class="text-base font-extrabold text-slate-900">{{ profile.total_reviews || 0 }}</span>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-2xl">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">Tarif / Jam</span>
                                <span class="text-base font-extrabold text-[#355982]">Rp {{ parseInt(profile.hourly_rate || 75000).toLocaleString('id-ID') }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- KARTU SALDO ANDA (Deep Blue Solid Card - Figma Style) -->
                    <div class="bg-gradient-to-br from-[#355982] to-[#243e5c] rounded-3xl p-6 sm:p-8 text-white shadow-xl shadow-blue-950/10 flex flex-col justify-between relative overflow-hidden">
                        <div class="absolute -right-6 -bottom-6 w-36 h-36 bg-white/5 rounded-full blur-xl pointer-events-none"></div>

                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <span class="text-xs font-bold uppercase tracking-wider text-blue-200">
                                    Saldo Dompet Anda
                                </span>
                                <div class="w-8 h-8 rounded-lg bg-white/10 flex items-center justify-center">
                                    <svg class="w-5 h-5 text-blue-200" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                    </svg>
                                </div>
                            </div>

                            <div class="text-3xl sm:text-4xl font-black tracking-tight mb-2">
                                Rp {{ parseInt(profile.wallet_balance || 0).toLocaleString('id-ID') }}
                            </div>
                            <p class="text-xs text-blue-100">
                                Saldo bersih yang siap ditarik ke rekening bank Anda kapan saja.
                            </p>
                        </div>

                        <div class="pt-6">
                            <Link
                                :href="route('tutor.payouts')"
                                class="w-full block py-3 rounded-2xl bg-white text-[#355982] hover:bg-blue-50 font-extrabold text-xs sm:text-sm text-center shadow-md transition duration-200"
                            >
                                Tarik Dana Sekarang
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- MIDDLE SECTION: MAPEL & ZONASI AKTIF + SESI MENDATANG -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    <!-- CARD: MATA PELAJARAN & ZONASI AJAR TENTOR -->
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h2 class="text-sm font-extrabold text-slate-900">
                                Mapel &amp; Zonasi Ajar Aktif
                            </h2>
                            <Link
                                :href="route('tutor.settings')"
                                class="text-xs font-bold text-[#355982] hover:underline"
                            >
                                Edit
                            </Link>
                        </div>

                        <!-- Subjects List -->
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">
                                Mata Pelajaran:
                            </span>
                            <div class="flex flex-wrap gap-1.5">
                                <span
                                    v-for="s in (profile.subjects_list || [])"
                                    :key="s"
                                    class="px-2.5 py-0.5 rounded-lg bg-blue-50 text-[#355982] text-xs font-bold"
                                >
                                    {{ s }}
                                </span>
                            </div>
                        </div>

                        <!-- Coverage Districts -->
                        <div>
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-1.5">
                                Wilayah Zonasi Jangkauan ({{ coveredDistricts.length }} Kecamatan):
                            </span>
                            <div class="flex flex-wrap gap-1 max-h-32 overflow-y-auto">
                                <span
                                    v-for="dName in coveredDistricts"
                                    :key="dName"
                                    class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 text-[10px] font-semibold border border-emerald-200/70 flex items-center gap-1"
                                >
                                    <svg class="w-3 h-3 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                    </svg>
                                    {{ dName }}
                                </span>
                            </div>
                        </div>

                        <div class="pt-2">
                            <Link
                                :href="route('tutor.settings')"
                                class="w-full block py-2 text-center rounded-xl bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-bold border border-slate-200 transition"
                            >
                                Kelola Mapel &amp; Zonasi Ajar
                            </Link>
                        </div>
                    </div>

                    <!-- CARD: JADWAL SESI MENDATANG / PERMINTAAN BARU -->
                    <div class="lg:col-span-2 bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center justify-between border-b pb-3">
                            <h2 class="text-sm font-extrabold text-slate-900">
                                Sesi Bimbingan &amp; Permintaan Murid ({{ upcomingBookings.length }})
                            </h2>
                            <Link
                                :href="route('tutor.schedule')"
                                class="text-xs font-bold text-[#355982] hover:underline"
                            >
                                Atur Jam Ketersediaan
                            </Link>
                        </div>

                        <div v-if="upcomingBookings.length === 0" class="text-center py-8">
                            <div class="w-12 h-12 mx-auto mb-2 rounded-2xl bg-slate-100 text-slate-400 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                            <p class="text-xs text-slate-500 mb-2">Belum ada pesanan bimbingan aktif saat ini.</p>
                            <p class="text-[11px] text-slate-400">Pastikan jam ketersediaan dan zonasi ajar Anda sudah diaktifkan agar profil Anda dapat ditemukan murid.</p>
                        </div>

                        <div v-else class="space-y-3">
                            <div
                                v-for="booking in upcomingBookings"
                                :key="booking.id"
                                class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
                            >
                                <div class="flex items-center gap-3">
                                    <UserAvatar :src="booking.student_avatar_full_url" :name="booking.student_name" size="md" />
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <h4 class="text-xs font-bold text-slate-900">{{ booking.student_name }}</h4>
                                            <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border', statusBadge(booking.status)]">
                                                {{ booking.status }}
                                            </span>
                                        </div>
                                        <p class="text-[11px] text-slate-600 mt-0.5 font-medium flex items-center gap-1.5">
                                            <span>{{ booking.subject_name }}</span>
                                            <span>•</span>
                                            <svg class="w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span>{{ booking.scheduled_date }} ({{ booking.start_time.substring(0, 5) }} - {{ booking.end_time.substring(0, 5) }} WIB)</span>
                                        </p>
                                        <p class="text-[10px] text-slate-400 mt-0.5 truncate max-w-sm flex items-center gap-1">
                                            <svg class="w-3 h-3 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            </svg>
                                            <span>{{ booking.learning_address }}</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 w-full sm:w-auto">
                                    <Link
                                        :href="route('chat.show', booking.id)"
                                        class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-bold shadow-xs text-center transition"
                                    >
                                        Kirim Pesan
                                    </Link>
                                    <Link
                                        :href="route('student.booking.show', booking.id)"
                                        class="flex-1 sm:flex-initial px-3 py-1.5 rounded-xl bg-[#355982] hover:bg-[#284464] text-white text-xs font-bold shadow-xs text-center transition"
                                    >
                                        Detail Sesi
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
