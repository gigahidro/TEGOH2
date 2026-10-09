<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    bookings: Array,
    selectedTab: String,
    counts: Object,
    isTutor: Boolean,
});

const changeTab = (tab) => {
    router.get(route('history.index', { tab }), {}, { preserveState: true, preserveScroll: true });
};

const getStatusBadge = (status) => {
    switch (status) {
        case 'COMPLETED':
            return { label: 'Selesai', class: 'bg-emerald-50 text-emerald-700 border-emerald-200/80' };
        case 'PAID':
            return { label: 'Siap Belajar', class: 'bg-blue-50 text-blue-700 border-blue-200/80' };
        case 'CONFIRMED':
            return { label: 'Terkonfirmasi', class: 'bg-indigo-50 text-indigo-700 border-indigo-200/80' };
        case 'CHECKED_IN':
            return { label: 'Sedang Berlangsung', class: 'bg-amber-50 text-amber-700 border-amber-200/80 animate-pulse' };
        case 'PENDING_PAYMENT':
            return { label: 'Menunggu Bayar', class: 'bg-orange-50 text-orange-700 border-orange-200/80' };
        case 'CANCELLED':
            return { label: 'Dibatalkan', class: 'bg-rose-50 text-rose-700 border-rose-200/80' };
        case 'DISPUTED':
            return { label: '⚠️ Sengketa Aktif', class: 'bg-amber-50 text-amber-800 border-amber-300 font-bold' };
        default:
            return { label: status, class: 'bg-slate-100 text-slate-700 border-slate-200' };
    }
};

const formatRupiah = (val) => {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
};
</script>

<template>
    <Head :title="isTutor ? 'Riwayat Sesi Mengajar' : 'Riwayat Bimbingan Belajar'" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F4F7FB] pb-24">
            <div class="max-w-3xl mx-auto px-4 pt-6 sm:px-6">
                <!-- Top Header -->
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('profile.show')"
                            class="p-2 -ml-2 rounded-full hover:bg-slate-200/70 text-slate-600 transition"
                            title="Kembali ke Profil"
                        >
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                {{ isTutor ? 'Riwayat Sesi Mengajar' : 'Riwayat Belajar' }}
                            </h1>
                            <p class="text-xs text-slate-500">
                                {{ isTutor ? 'Daftar bimbingan tatap muka dengan murid dan ringkasan honor' : 'Daftar pesanan bimbingan belajar tatap muka dan status pembayaran' }}
                            </p>
                        </div>
                    </div>

                    <Link
                        v-if="!isTutor"
                        :href="route('student.search')"
                        class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#355982] text-white text-xs font-bold hover:bg-[#284464] shadow-xs transition"
                    >
                        <span>+ Cari Tentor Baru</span>
                    </Link>
                </div>

                <!-- Tabs Filter Row -->
                <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-5 no-scrollbar">
                    <button
                        type="button"
                        @click="changeTab('all')"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'all'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                                : 'bg-white text-slate-600 border-slate-200/80 hover:bg-slate-50'
                        ]"
                    >
                        Semua Sesi ({{ counts.all }})
                    </button>
                    <button
                        type="button"
                        @click="changeTab('upcoming')"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'upcoming'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                                : 'bg-white text-slate-600 border-slate-200/80 hover:bg-slate-50'
                        ]"
                    >
                        Mendatang / Aktif ({{ counts.upcoming }})
                    </button>
                    <button
                        type="button"
                        @click="changeTab('completed')"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'completed'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                                : 'bg-white text-slate-600 border-slate-200/80 hover:bg-slate-50'
                        ]"
                    >
                        Selesai ({{ counts.completed }})
                    </button>
                    <button
                        type="button"
                        @click="changeTab('cancelled')"
                        :class="[
                            'px-4 py-2 rounded-xl text-xs font-bold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'cancelled'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-xs'
                                : 'bg-white text-slate-600 border-slate-200/80 hover:bg-slate-50'
                        ]"
                    >
                        Dibatalkan / Pending ({{ counts.cancelled }})
                    </button>
                </div>

                <!-- Bookings List -->
                <div v-if="bookings.length === 0" class="bg-white rounded-3xl p-8 sm:p-12 text-center border border-slate-200/80 shadow-sm">
                    <div class="w-16 h-16 rounded-2xl bg-blue-50 text-[#355982] flex items-center justify-center mx-auto mb-4 text-3xl shadow-xs">
                        📖
                    </div>
                    <h3 class="text-base font-bold text-slate-900 mb-1">Belum Ada Sesi di Kategori Ini</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto mb-6">
                        {{ isTutor ? 'Jadwal sesi mengajar Anda akan muncul di sini setelah murid melakukan pemesanan.' : 'Anda belum memiliki sesi bimbingan pada filter ini. Siap tingkatkan prestasi belajarmu?' }}
                    </p>
                    <Link
                        v-if="!isTutor"
                        :href="route('student.search')"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-[#355982] text-white font-bold text-xs shadow-md hover:bg-[#284464] transition"
                    >
                        <span>Cari Tentor di Sekitarmu →</span>
                    </Link>
                    <Link
                        v-else
                        :href="route('tutor.schedule')"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-2xl bg-[#355982] text-white font-bold text-xs shadow-md hover:bg-[#284464] transition"
                    >
                        <span>Atur Jadwal Ketersediaan Mengajar →</span>
                    </Link>
                </div>

                <div v-else class="space-y-4">
                    <div
                        v-for="item in bookings"
                        :key="item.id"
                        class="bg-white rounded-3xl p-5 sm:p-6 shadow-sm border border-slate-200/80 hover:border-slate-300 transition-all duration-200 flex flex-col justify-between gap-4"
                    >
                        <!-- Header Card: Subject & Status -->
                        <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-3.5">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="text-xs font-mono font-bold text-slate-400">#{{ item.booking_code }}</span>
                                    <span class="text-xs font-bold text-slate-300">•</span>
                                    <span class="text-xs font-semibold text-slate-500">{{ item.formatted_date }}</span>
                                </div>
                                <h3 class="text-base font-bold text-slate-900 mt-0.5">{{ item.subject_name }}</h3>
                            </div>

                            <span
                                :class="[
                                    'px-3 py-1 rounded-full text-[11px] font-bold border uppercase tracking-wider shrink-0',
                                    getStatusBadge(item.status).class
                                ]"
                            >
                                {{ getStatusBadge(item.status).label }}
                            </span>
                        </div>

                        <!-- Body Card: Partner Info & Time -->
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <!-- Partner Profile -->
                            <div class="flex items-center gap-3.5">
                                <UserAvatar
                                    :src="item.partner_avatar_url"
                                    :name="item.partner_name"
                                    size="md"
                                    class="ring-2 ring-slate-100"
                                />
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">
                                        {{ isTutor ? 'Murid / Siswa' : 'Tentor Pembimbing' }}
                                    </span>
                                    <h4 class="text-sm font-bold text-slate-900">{{ item.partner_name }}</h4>
                                    <p class="text-xs text-slate-500">{{ item.partner_subtext }}</p>
                                </div>
                            </div>

                            <!-- Session Time & Location -->
                            <div class="sm:text-right bg-slate-50 sm:bg-transparent p-3 sm:p-0 rounded-2xl sm:rounded-none">
                                <div class="text-xs font-bold text-slate-800 flex sm:justify-end items-center gap-1.5">
                                    <span>⏰</span>
                                    <span>{{ item.formatted_time }}</span>
                                    <span class="text-slate-400 font-normal">({{ item.total_hours }} Jam)</span>
                                </div>
                                <div class="text-[11px] text-slate-500 mt-1 flex sm:justify-end items-center gap-1">
                                    <span>📍</span>
                                    <span class="truncate max-w-[220px]">
                                        {{ item.district ? 'Kec. ' + item.district.district_name : item.learning_address }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Review Quote (If Completed & Reviewed) -->
                        <div v-if="item.review" class="p-3 bg-amber-50/70 rounded-2xl border border-amber-200/50 text-xs">
                            <div class="flex items-center gap-1 text-amber-600 font-bold mb-0.5">
                                <span>{{ '★'.repeat(item.review.rating) }}</span>
                                <span class="text-[10px] text-slate-500 ml-1">Ulasan Sesi:</span>
                            </div>
                            <p class="text-slate-700 italic">"{{ item.review.comment || 'Sesi bimbingan berjalan lancar dan sangat membantu!' }}"</p>
                        </div>

                        <!-- Footer Card: Financial & Actions -->
                        <div class="pt-3.5 border-t border-slate-100 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                            <!-- Amount -->
                            <div>
                                <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block">
                                    {{ isTutor ? 'Honor Diterima' : 'Total Pembayaran (Escrow)' }}
                                </span>
                                <span class="text-base font-black text-[#355982]">
                                    {{ isTutor ? formatRupiah(item.tutor_earnings) : formatRupiah(item.total_amount) }}
                                </span>
                            </div>

                            <!-- Buttons Action -->
                            <div class="flex items-center gap-2 w-full sm:w-auto">
                                <!-- Chat Button -->
                                <Link
                                    :href="route('chat.show', item.id)"
                                    class="p-2.5 rounded-xl border border-slate-200 text-slate-700 hover:text-[#355982] hover:bg-slate-50 transition"
                                    title="Kirim Pesan"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                                    </svg>
                                </Link>

                                <!-- Detail / Review Button -->
                                <Link
                                    :href="route('student.booking.show', item.id)"
                                    class="flex-1 sm:flex-none text-center px-4 py-2.5 rounded-xl bg-[#355982] text-white font-bold text-xs shadow-xs hover:bg-[#284464] active:scale-[0.99] transition"
                                >
                                    <span v-if="!isTutor && item.status === 'COMPLETED' && !item.review">⭐ Beri Rating &amp; Ulasan</span>
                                    <span v-else>Lihat Detail Sesi →</span>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
