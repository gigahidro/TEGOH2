<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    upcomingBookings: Array,
    activeSlots: Array,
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
    switch(status) {
        case 'PAID': return 'bg-blue-100 text-blue-700';
        case 'IN_PROGRESS': return 'bg-purple-100 text-purple-700';
        case 'COMPLETED': return 'bg-green-100 text-green-700';
        default: return 'bg-slate-100 text-slate-700';
    }
};
</script>

<template>
    <Head title="Dashboard Tentor" />

    <AuthenticatedLayout>
        <template #header>
            <div class="flex justify-between items-center">
                <h2 class="text-xl font-bold leading-tight text-slate-800">
                    Halo, Tentor {{ $page.props.auth.user.name }}! 🎓
                </h2>
                <div v-if="profile && profile.verification_status === 'APPROVED'" class="px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full border border-green-200">
                    Verified Tutor
                </div>
                <div v-else class="px-3 py-1 bg-yellow-100 text-yellow-700 text-xs font-bold rounded-full border border-yellow-200">
                    Menunggu Verifikasi
                </div>
            </div>
        </template>

        <div class="py-12 bg-slate-50 min-h-screen">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-8">
                
                <!-- Quick Stats / Actions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-slate-100 flex items-center gap-4 hover:shadow-md transition relative">
                        <div class="absolute top-0 right-0 w-24 h-24 bg-green-500/5 rounded-bl-full -z-0 pointer-events-none"></div>
                        <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center text-green-600 relative z-10">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        </div>
                        <div class="relative z-10">
                            <h3 class="text-sm text-slate-500">Saldo Dompet (Siap Cair)</h3>
                            <p class="font-bold text-2xl text-slate-800">Rp {{ profile ? parseInt(profile.wallet_balance).toLocaleString('id-ID') : 0 }}</p>
                            <Link :href="route('tutor.payouts')" class="text-xs text-[#6981A4] font-bold hover:underline inline-flex items-center gap-1 mt-0.5">
                                Tarik Saldo Dana &rarr;
                            </Link>
                        </div>
                    </div>
                    
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-slate-100 flex items-center gap-4 hover:shadow-md transition">
                        <div class="w-12 h-12 rounded-full bg-[#E5DB91]/20 flex items-center justify-center text-[#9c8e23]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-sm text-slate-500">Total Sesi Bimbingan</h3>
                            <p class="font-bold text-2xl text-slate-800">{{ upcomingBookings.length }} <span class="text-xs text-slate-400 font-normal">Sesi</span></p>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-slate-100 flex items-center gap-4 hover:shadow-md transition">
                        <div class="w-12 h-12 rounded-full bg-[#6981A4]/10 flex items-center justify-center text-[#6981A4]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"></path></svg>
                        </div>
                        <div>
                            <h3 class="text-sm text-slate-500">Rating Rata-rata</h3>
                            <p class="font-bold text-2xl text-slate-800">{{ profile ? profile.rating_avg : '0.0' }} <span class="text-xs text-slate-400 font-normal">/ 5.0 ({{ profile ? profile.total_reviews : 0 }} Ulasan)</span></p>
                        </div>
                    </div>
                </div>

                <!-- Main Content Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Left Column: Upcoming Sessions -->
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-100">
                            <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                                <h3 class="text-lg font-bold text-slate-800">Permintaan &amp; Jadwal Sesi</h3>
                            </div>
                            <div class="p-6">
                                <div v-if="upcomingBookings.length === 0" class="text-slate-500 text-sm italic text-center py-8">
                                    Belum ada murid yang memesan sesi untuk saat ini.
                                </div>
                                <div v-for="booking in upcomingBookings" :key="booking.id" class="flex flex-col sm:flex-row gap-4 items-start sm:items-center p-5 bg-white rounded-xl border border-slate-200 shadow-sm mb-4">
                                    <UserAvatar :src="booking.student_avatar_full_url" :name="booking.student_name" size="lg" />
                                    <div class="flex-1">
                                        <div class="flex items-center gap-2 mb-2">
                                            <span class="px-2 py-0.5 bg-[#6981A4]/10 text-[#6981A4] text-xs font-bold rounded">{{ booking.subject_name }}</span>
                                            <span :class="['px-2 py-0.5 text-xs font-bold rounded', statusBadge(booking.status)]">{{ booking.status }}</span>
                                        </div>
                                        <h4 class="font-bold text-slate-800 text-lg">{{ booking.student_name }}</h4>
                                        <p class="text-sm text-slate-500 mt-1 flex items-center gap-1">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                            {{ booking.scheduled_date }} • {{ booking.start_time.substring(0, 5) }} - {{ booking.end_time.substring(0, 5) }}
                                        </p>
                                        <p class="text-sm text-slate-500 mt-1 flex items-start gap-1">
                                            <svg class="w-4 h-4 mt-0.5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.242-4.243a8 8 0 1111.314 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                                            <span class="line-clamp-2">{{ booking.learning_address }}</span>
                                        </p>
                                        <div class="mt-3 text-sm font-bold text-slate-800">
                                            Pendapatan Bersih: <span class="text-green-600 font-black">Rp {{ parseInt(booking.tutor_earnings).toLocaleString('id-ID') }}</span>
                                        </div>
                                    </div>
                                    <div class="flex flex-col gap-2 w-full sm:w-auto">
                                        <div class="flex gap-2">
                                            <a :href="booking.gmaps_link" target="_blank" class="flex-1 text-center px-4 py-2 bg-slate-100 text-slate-700 rounded-lg text-sm font-semibold hover:bg-slate-200 transition">
                                                Peta
                                            </a>
                                            <Link :href="route('chat.show', booking.id)" class="flex-1 text-center px-4 py-2 bg-blue-100 text-blue-700 rounded-lg text-sm font-semibold hover:bg-blue-200 transition">
                                                Chat
                                            </Link>
                                        </div>
                                        <Link :href="route('student.booking.show', booking.id)" class="w-full sm:w-auto text-center px-4 py-2 bg-[#6981A4] text-white rounded-lg text-sm font-semibold hover:bg-[#5b7294] transition shadow-md shadow-[#6981A4]/20">
                                            Kelola Sesi &amp; PIN
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Availability Schedule Card -->
                    <div class="space-y-6">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-100">
                            <div class="p-6 border-b border-slate-100 bg-slate-50/50 flex justify-between items-center">
                                <h3 class="text-lg font-bold text-slate-800">Ketersediaan Mengajar</h3>
                                <Link :href="route('tutor.schedule')" class="text-xs font-bold text-[#6981A4] hover:underline">
                                    Edit
                                </Link>
                            </div>
                            <div class="p-6">
                                <div v-if="!activeSlots || activeSlots.length === 0" class="text-center py-4">
                                    <div class="w-14 h-14 bg-[#E5DB91]/20 rounded-full flex items-center justify-center mx-auto mb-3 text-[#9c8e23]">
                                        <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                    </div>
                                    <h4 class="font-bold text-slate-800 text-sm mb-1">Jadwal Belum Diatur</h4>
                                    <p class="text-xs text-slate-500 mb-4">Tambahkan jam luang agar murid dapat memesan sesi belajar Anda.</p>
                                    <Link :href="route('tutor.schedule')" class="px-4 py-2.5 bg-[#6981A4] text-white rounded-xl text-xs font-bold hover:bg-[#586e8d] transition block text-center">
                                        Atur Jadwal Sekarang
                                    </Link>
                                </div>

                                <div v-else class="space-y-2">
                                    <div
                                        v-for="slot in activeSlots"
                                        :key="slot.id"
                                        class="flex items-center justify-between text-xs p-2.5 rounded-xl bg-slate-50 border border-slate-100"
                                    >
                                        <span class="font-bold text-slate-700">{{ dayNames[slot.day_of_week] }}</span>
                                        <span class="font-mono text-slate-500 font-semibold">{{ slot.start_time.substring(0, 5) }} - {{ slot.end_time.substring(0, 5) }} WIB</span>
                                    </div>

                                    <div class="pt-4">
                                        <Link :href="route('tutor.schedule')" class="w-full py-2.5 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold hover:bg-slate-200 transition block text-center">
                                            ⚙️ Kelola Jam Luang
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
