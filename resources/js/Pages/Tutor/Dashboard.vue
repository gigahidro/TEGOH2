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

const statusBadge = (status) => {
    switch (status) {
        case 'PAID':
        case 'CONFIRMED':
            return 'bg-blue-50 text-[#355982] border-blue-200/80';
        case 'IN_PROGRESS':
            return 'bg-amber-50 text-amber-800 border-amber-200/80';
        case 'COMPLETED':
            return 'bg-emerald-50 text-emerald-800 border-emerald-200/80';
        case 'CANCELLED':
            return 'bg-rose-50 text-rose-800 border-rose-200/80';
        default:
            return 'bg-slate-50 text-slate-700 border-slate-200';
    }
};

const formatRupiah = (val) => {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
};
</script>

<template>
    <Head title="Dashboard Tentor - TEGOH" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] pb-24 text-slate-800 font-sans w-full max-w-full overflow-x-hidden">
            <div class="max-w-7xl mx-auto px-4 pt-6 sm:pt-8 sm:px-6 lg:px-8 space-y-6">

                <!-- Alert Peninjauan Berkas CV (Hanya Muncul Jika PENDING) -->
                <div
                    v-if="profile && profile.verification_status === 'PENDING'"
                    class="bg-amber-50/70 border border-amber-200 rounded-xl p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                >
                    <div class="flex items-start gap-3.5">
                        <div class="w-9 h-9 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h3 class="text-xs sm:text-sm font-bold text-amber-900">
                                    Berkas Akademik Sedang Diverifikasi Admin
                                </h3>
                                <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-200 text-amber-900">
                                    PENDING
                                </span>
                            </div>
                            <p class="text-xs text-amber-800 mt-1 leading-relaxed">
                                Dokumen Anda sedang dalam antrean verifikasi tim TEGOH. Anda tetap dapat mengatur jadwal mengajar, mata pelajaran, dan wilayah zonasi jangkauan Anda.
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('tutor.settings')"
                        class="px-3.5 py-2 rounded-lg bg-white hover:bg-amber-100/50 text-amber-900 border border-amber-300 text-xs font-semibold whitespace-nowrap text-center transition"
                    >
                        Periksa Berkas CV
                    </Link>
                </div>

                <!-- Profile Header & Navigation Strip -->
                <div class="bg-white rounded-xl p-5 sm:p-7 border border-slate-200 shadow-2xs flex flex-col md:flex-row md:items-center justify-between gap-5">
                    <div class="flex items-center gap-4 min-w-0">
                        <UserAvatar
                            :src="$page.props.auth.user.avatar_full_url"
                            :name="$page.props.auth.user.name"
                            size="lg"
                            class="ring-2 ring-slate-100 shrink-0"
                        />
                        <div class="min-w-0 flex-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight truncate">
                                    {{ $page.props.auth.user.name }}
                                </h1>
                                <span
                                    v-if="profile.verification_status === 'APPROVED'"
                                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-800 border border-emerald-200 shrink-0"
                                >
                                    <svg class="w-3 h-3 text-emerald-600" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 0 1 .143 1.052l-8 10.5a.75.75 0 0 1-1.127.075l-4.5-4.5a.75.75 0 0 1 1.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 0 1 1.05-.143Z" clip-rule="evenodd" />
                                    </svg>
                                    Terverifikasi
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5 truncate">
                                {{ profile.university || 'Perguruan Tinggi' }} • {{ profile.major || 'Akademisi' }}
                            </p>
                        </div>
                    </div>

                    <!-- Quick Navigation Actions -->
                    <div class="grid grid-cols-2 sm:flex sm:items-center gap-2.5 w-full md:w-auto">
                        <Link
                            :href="route('tutor.schedule')"
                            class="px-3.5 py-2.5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold shadow-xs transition flex items-center justify-center gap-1.5 text-center"
                        >
                            <svg class="w-4 h-4 text-white/80 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M5.75 2a.75.75 0 0 1 .75.75V4h7V2.75a.75.75 0 0 1 1.5 0V4h.25A2.75 2.75 0 0 1 18 6.75v8.5A2.75 2.75 0 0 1 15.25 18H4.75A2.75 2.75 0 0 1 2 15.25v-8.5A2.75 2.75 0 0 1 4.75 4H5V2.75A.75.75 0 0 1 5.75 2Zm-1 5.5c-.69 0-1.25.56-1.25 1.25v6.5c0 .69.56 1.25 1.25 1.25h10.5c.69 0 1.25-.56 1.25-1.25v-6.5c0-.69-.56-1.25-1.25-1.25H4.75Z" clip-rule="evenodd" />
                            </svg>
                            <span class="truncate">Jadwal Mengajar</span>
                        </Link>

                        <Link
                            :href="route('tutor.settings')"
                            class="px-3.5 py-2.5 rounded-lg bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-semibold transition text-center justify-center flex items-center"
                        >
                            <span class="truncate">Pengaturan Profil</span>
                        </Link>
                    </div>
                </div>

                <!-- 4 Metrics Overview Row -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <!-- Metric 1: Saldo Dompet -->
                    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex flex-col justify-between min-w-0">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block truncate">
                                Saldo Dompet
                            </span>
                            <div class="text-lg sm:text-2xl font-bold text-slate-900 mt-1 truncate">
                                {{ formatRupiah(profile.wallet_balance) }}
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-1 text-[11px]">
                            <span class="text-slate-500">Siap dicairkan</span>
                            <Link
                                :href="route('tutor.payouts')"
                                class="font-semibold text-[#355982] hover:underline"
                            >
                                Tarik Dana →
                            </Link>
                        </div>
                    </div>

                    <!-- Metric 2: Tarif Bersih -->
                    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex flex-col justify-between min-w-0">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block truncate">
                                Honor per Jam
                            </span>
                            <div class="text-lg sm:text-2xl font-bold text-[#355982] mt-1 truncate">
                                Rp 50.000
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500 truncate">
                            Standar tarif bersih tentor
                        </div>
                    </div>

                    <!-- Metric 3: Rating & Ulasan -->
                    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex flex-col justify-between min-w-0">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block truncate">
                                Rating Kepuasan
                            </span>
                            <div class="text-lg sm:text-2xl font-bold text-slate-900 mt-1 flex items-center gap-1.5">
                                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-amber-400 fill-amber-400 shrink-0" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                </svg>
                                <span>{{ Number(profile.rating_avg || 0).toFixed(1) }}</span>
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500 truncate">
                            Dari {{ profile.total_reviews || 0 }} ulasan murid
                        </div>
                    </div>

                    <!-- Metric 4: Sesi Selesai -->
                    <div class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200 shadow-2xs flex flex-col justify-between min-w-0">
                        <div>
                            <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block truncate">
                                Sesi Selesai
                            </span>
                            <div class="text-lg sm:text-2xl font-bold text-slate-900 mt-1 truncate">
                                {{ profile.total_reviews || 0 }} Sesi
                            </div>
                        </div>
                        <div class="mt-4 pt-3 border-t border-slate-100 text-[11px] text-slate-500 truncate">
                            Bimbingan tatap muka
                        </div>
                    </div>
                </div>

                <!-- Main Content Split (2/3 and 1/3) -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

                    <!-- Left Column: Sesi Bimbingan Mendatang (2/3) -->
                    <div class="lg:col-span-2 bg-white rounded-xl border border-slate-200 p-6 shadow-2xs space-y-4">
                        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <h2 class="text-sm font-bold text-slate-900">
                                    Sesi Bimbingan Mendatang
                                </h2>
                                <span class="px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-700">
                                    {{ upcomingBookings.length }}
                                </span>
                            </div>

                            <Link
                                :href="route('tutor.schedule')"
                                class="text-xs font-semibold text-[#355982] hover:underline"
                            >
                                Buka Kalender Lengkap →
                            </Link>
                        </div>

                        <!-- Empty State -->
                        <div v-if="upcomingBookings.length === 0" class="py-12 text-center">
                            <div class="w-10 h-10 mx-auto mb-3 rounded-lg bg-slate-100 text-slate-400 flex items-center justify-center">
                                <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-slate-700">Belum ada pesanan bimbingan aktif</p>
                            <p class="text-xs text-slate-400 mt-1 max-w-sm mx-auto">
                                Pastikan Anda telah mengaktifkan slot waktu di menu Jadwal Mengajar agar profil Anda dapat ditemukan murid.
                            </p>
                        </div>

                        <!-- Bookings List -->
                        <div v-else class="space-y-3">
                            <div
                                v-for="booking in upcomingBookings"
                                :key="booking.id"
                                class="p-4 rounded-xl border border-slate-200 bg-white hover:border-slate-300 transition-colors flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4"
                            >
                                <div class="flex items-center gap-3 min-w-0 w-full sm:w-auto">
                                    <UserAvatar
                                        :src="booking.student_avatar_full_url"
                                        :name="booking.student_name"
                                        size="md"
                                        class="shrink-0"
                                    />
                                    <div class="min-w-0 flex-1">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-xs font-bold text-slate-900 truncate">{{ booking.student_name }}</h4>
                                            <span :class="['px-2 py-0.5 rounded-md text-[10px] font-semibold border shrink-0', statusBadge(booking.status)]">
                                                {{ booking.status }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1 flex flex-wrap items-center gap-1.5">
                                            <span class="font-semibold text-slate-800">{{ booking.subject_name }}</span>
                                            <span class="text-slate-300">•</span>
                                            <span class="truncate">{{ booking.formatted_date || booking.scheduled_date }} ({{ booking.start_time.substring(0, 5) }} - {{ booking.end_time.substring(0, 5) }} WIB)</span>
                                        </p>
                                        <p class="text-xs text-slate-400 mt-0.5 truncate flex items-center gap-1">
                                            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                                <path fill-rule="evenodd" d="m9.69 18.933.003.001C9.89 19.02 10 19 10 19s.11.02.308-.066l.002-.001.006-.003.018-.008a5.741 5.741 0 0 0 .281-.14c.186-.096.446-.24.757-.433.62-.384 1.445-.966 2.274-1.765C15.302 14.988 17 12.493 17 9A7 7 0 1 0 3 9c0 3.492 1.698 5.988 3.355 7.584a13.731 13.731 0 0 0 2.273 1.765 11.742 11.742 0 0 0 1.04 5.74Z" clip-rule="evenodd" />
                                            </svg>
                                            <span class="truncate">{{ booking.learning_address }}</span>
                                        </p>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 w-full sm:w-auto">
                                    <Link
                                        :href="route('chat.show', booking.id)"
                                        class="flex-1 sm:flex-initial px-3 py-1.5 rounded-lg border border-slate-200 text-slate-700 hover:bg-slate-50 text-xs font-semibold text-center transition"
                                    >
                                        Chat Murid
                                    </Link>
                                    <Link
                                        :href="route('student.booking.show', booking.id)"
                                        class="flex-1 sm:flex-initial px-3.5 py-1.5 rounded-lg bg-[#355982] hover:bg-[#264263] text-white text-xs font-semibold text-center transition shadow-2xs"
                                    >
                                        Detail Sesi
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Mapel & Zonasi Ajar (1/3) -->
                    <div class="space-y-6">
                        <!-- Card 1: Slot Ketersediaan -->
                        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-3">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <h3 class="text-sm font-bold text-slate-900">
                                    Ketersediaan Waktu
                                </h3>
                                <Link
                                    :href="route('tutor.schedule')"
                                    class="text-xs font-semibold text-[#355982] hover:underline"
                                >
                                    Ubah
                                </Link>
                            </div>

                            <div class="flex items-center justify-between py-1">
                                <span class="text-xs text-slate-600">Slot Jam Aktif:</span>
                                <span class="text-xs font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md border border-emerald-200">
                                    {{ activeSlots.length }} Slot / Minggu
                                </span>
                            </div>

                            <Link
                                :href="route('tutor.schedule')"
                                class="w-full block py-2 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold text-center border border-slate-200 transition"
                            >
                                Buka Timesheet Jadwal →
                            </Link>
                        </div>

                        <!-- Card 2: Mapel & Zonasi Ajar -->
                        <div class="bg-white rounded-xl border border-slate-200 p-5 shadow-2xs space-y-4">
                            <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                                <h3 class="text-sm font-bold text-slate-900">
                                    Mata Pelajaran &amp; Zonasi
                                </h3>
                                <Link
                                    :href="route('tutor.settings')"
                                    class="text-xs font-semibold text-[#355982] hover:underline"
                                >
                                    Ubah
                                </Link>
                            </div>

                            <!-- Subjects -->
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-2">
                                    Mata Pelajaran
                                </span>
                                <div class="flex flex-wrap gap-1.5">
                                    <span
                                        v-for="s in (profile.subjects_list || [])"
                                        :key="s"
                                        class="px-2.5 py-1 rounded-md bg-slate-100 text-slate-700 text-xs font-medium"
                                    >
                                        {{ s }}
                                    </span>
                                </div>
                            </div>

                            <!-- Districts -->
                            <div>
                                <span class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider block mb-2">
                                    Zonasi Jangkauan ({{ coveredDistricts.length }} Kecamatan)
                                </span>
                                <div class="flex flex-wrap gap-1.5 max-h-36 overflow-y-auto">
                                    <span
                                        v-for="dName in coveredDistricts"
                                        :key="dName"
                                        class="px-2 py-0.5 rounded-md bg-slate-50 text-slate-600 text-[11px] font-medium border border-slate-200"
                                    >
                                        {{ dName }}
                                    </span>
                                </div>
                            </div>

                            <Link
                                :href="route('tutor.settings')"
                                class="w-full block py-2 rounded-lg bg-slate-50 hover:bg-slate-100 text-slate-700 text-xs font-semibold text-center border border-slate-200 transition"
                            >
                                Kelola Mapel &amp; Wilayah Ajar
                            </Link>
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
