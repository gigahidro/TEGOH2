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
                        <div class="w-12 h-12 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-2xl shrink-0">
                            ⏳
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
                        Cek / Update CV &amp; Zonasi →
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
                                            Halo, Kak {{ $page.props.auth.user.name }}! 🎓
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
                                <span class="text-base font-extrabold text-slate-900">★ {{ Number(profile.rating_avg || 0).toFixed(1) }}</span>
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
                                <span class="text-lg">💳</span>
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
                                Tarik Dana Sekarang →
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
                                Edit →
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
                                    class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-800 text-[10px] font-semibold border border-emerald-200/70"
                                >
                                    📍 {{ dName }}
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
                                Atur Jam Ketersediaan &rarr;
                            </Link>
                        </div>

                        <div v-if="upcomingBookings.length === 0" class="text-center py-8">
                            <div class="text-3xl mb-2">📚</div>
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
                                        <p class="text-[11px] text-slate-600 mt-0.5 font-medium">
                                            {{ booking.subject_name }} • 📅 {{ booking.scheduled_date }} ({{ booking.start_time.substring(0, 5) }} - {{ booking.end_time.substring(0, 5) }} WIB)
                                        </p>
                                        <p class="text-[10px] text-slate-400 mt-0.5 truncate max-w-sm">
                                            📍 {{ booking.learning_address }}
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
