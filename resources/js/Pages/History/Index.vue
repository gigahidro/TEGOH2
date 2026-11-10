<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';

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
            return { label: 'Siap Belajar', class: 'bg-blue-50 text-[#355982] border-blue-200/80' };
        case 'CONFIRMED':
        case 'CONFIRMED_BY_TUTOR':
            return { label: 'Terkonfirmasi', class: 'bg-indigo-50 text-indigo-700 border-indigo-200/80' };
        case 'CHECKED_IN':
        case 'IN_PROGRESS':
            return { label: 'Sedang Berlangsung', class: 'bg-purple-50 text-purple-700 border-purple-200/80' };
        case 'PENDING_PAYMENT':
            return { label: 'Menunggu Bayar', class: 'bg-amber-50 text-amber-700 border-amber-200/80' };
        case 'CANCELLED':
            return { label: 'Dibatalkan', class: 'bg-rose-50 text-rose-700 border-rose-200/80' };
        case 'DISPUTED':
            return { label: 'Sengketa', class: 'bg-amber-50 text-amber-800 border-amber-300 font-semibold' };
        default:
            return { label: status, class: 'bg-slate-100 text-slate-700 border-slate-200' };
    }
};

const formatRupiah = (val) => {
    return 'Rp ' + Number(val || 0).toLocaleString('id-ID');
};
</script>

<template>
    <Head :title="isTutor ? 'Riwayat Sesi Mengajar - TEGOH' : 'Riwayat Belajar - TEGOH'" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F8FAFC] pb-16">
            <div class="max-w-3xl mx-auto px-4 pt-6 sm:px-6">
                <!-- Top Header -->
                <div class="flex items-center justify-between mb-5">
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('profile.show')"
                            class="p-2 -ml-2 rounded-full hover:bg-slate-200/60 text-slate-600 transition shrink-0"
                            title="Kembali"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <div>
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                                {{ isTutor ? 'Riwayat Sesi Mengajar' : 'Riwayat Belajar' }}
                            </h1>
                            <p class="text-xs text-slate-500 mt-0.5">
                                {{ isTutor ? 'Daftar bimbingan tatap muka dengan murid dan ringkasan honor.' : 'Daftar pesanan sesi bimbingan belajar tatap muka Anda.' }}
                            </p>
                        </div>
                    </div>

                    <Link
                        v-if="!isTutor"
                        :href="route('student.search')"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-lg bg-[#355982] hover:bg-[#284464] text-white text-xs font-semibold shadow-2xs transition"
                    >
                        <span>Cari Tentor</span>
                    </Link>
                </div>

                <!-- Tabs Filter Row -->
                <div class="flex items-center gap-2 overflow-x-auto pb-2 mb-4 scrollbar-thin">
                    <button
                        type="button"
                        @click="changeTab('all')"
                        :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'all'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-2xs'
                                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                        ]"
                    >
                        Semua ({{ counts.all }})
                    </button>
                    <button
                        type="button"
                        @click="changeTab('upcoming')"
                        :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'upcoming'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-2xs'
                                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                        ]"
                    >
                        Aktif ({{ counts.upcoming }})
                    </button>
                    <button
                        type="button"
                        @click="changeTab('completed')"
                        :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'completed'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-2xs'
                                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                        ]"
                    >
                        Selesai ({{ counts.completed }})
                    </button>
                    <button
                        type="button"
                        @click="changeTab('cancelled')"
                        :class="[
                            'px-3.5 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition cursor-pointer border',
                            selectedTab === 'cancelled'
                                ? 'bg-[#355982] text-white border-[#355982] shadow-2xs'
                                : 'bg-white text-slate-600 border-slate-200 hover:bg-slate-50'
                        ]"
                    >
                        Dibatalkan ({{ counts.cancelled }})
                    </button>
                </div>

                <!-- Empty State -->
                <div v-if="bookings.length === 0" class="bg-white rounded-xl p-8 sm:p-10 text-center border border-slate-200 shadow-2xs">
                    <div class="w-12 h-12 rounded-xl bg-blue-50 text-[#355982] flex items-center justify-center mx-auto mb-3">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 0 0 6 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 0 1 6 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 0 1 6-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0 0 18 18a8.967 8.967 0 0 0-6 2.292m0-14.25v14.25" />
                        </svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-900 mb-1">Belum Ada Sesi di Kategori Ini</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto mb-5">
                        {{ isTutor ? 'Jadwal sesi mengajar Anda akan muncul di sini setelah murid melakukan pemesanan.' : 'Anda belum memiliki riwayat bimbingan pada kategori ini.' }}
                    </p>
                    <Link
                        v-if="!isTutor"
                        :href="route('student.search')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#284464] text-white font-semibold text-xs transition shadow-2xs"
                    >
                        <span>Cari Tentor di Sekitarmu</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                        </svg>
                    </Link>
                    <Link
                        v-else
                        :href="route('tutor.schedule')"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-[#355982] hover:bg-[#284464] text-white font-semibold text-xs transition shadow-2xs"
                    >
                        <span>Atur Jadwal Mengajar</span>
                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3"/>
                        </svg>
                    </Link>
                </div>

                <!-- Minimalist & Informative Bookings List -->
                <div v-else class="space-y-3">
                    <div
                        v-for="item in bookings"
                        :key="item.id"
                        class="bg-white rounded-xl p-4 sm:p-5 border border-slate-200/90 shadow-2xs hover:border-slate-300 transition-all duration-150"
                    >
                        <!-- Top Row: Code, Date & Status Badge -->
                        <div class="flex items-center justify-between gap-3 pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2 text-xs truncate">
                                <span class="font-mono font-semibold text-slate-400">#{{ item.booking_code }}</span>
                                <span class="text-slate-300">•</span>
                                <span class="text-slate-600 font-medium truncate">{{ item.formatted_date }}</span>
                            </div>

                            <span
                                :class="[
                                    'px-2.5 py-0.5 rounded-md text-[10px] font-bold border uppercase tracking-wider shrink-0',
                                    getStatusBadge(item.status).class
                                ]"
                            >
                                {{ getStatusBadge(item.status).label }}
                            </span>
                        </div>

                        <!-- Mid Row: Partner Profile, Subject & Session Details -->
                        <div class="py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <!-- Partner Avatar & Info -->
                            <div class="flex items-center gap-3 min-w-0">
                                <UserAvatar
                                    :src="item.partner_avatar_url"
                                    :name="item.partner_name"
                                    size="md"
                                    class="rounded-lg shrink-0"
                                />
                                <div class="min-w-0">
                                    <h3 class="text-sm font-bold text-slate-900 truncate">
                                        {{ item.subject_name }}
                                    </h3>
                                    <p class="text-xs text-slate-600 truncate mt-0.5">
                                        {{ item.partner_name }}
                                        <span v-if="item.partner_subtext" class="text-slate-400 font-normal"> • {{ item.partner_subtext }}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Schedule Time & District -->
                            <div class="text-xs text-slate-500 sm:text-right space-y-1 shrink-0">
                                <div class="flex sm:justify-end items-center gap-1.5 font-medium text-slate-700">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>
                                    </svg>
                                    <span>{{ item.formatted_time }}</span>
                                    <span class="text-slate-400 font-normal">({{ item.total_hours }} Jam)</span>
                                </div>
                                <div class="flex sm:justify-end items-center gap-1.5 text-[11px] text-slate-500">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/>
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z"/>
                                    </svg>
                                    <span class="truncate max-w-[200px]">
                                        {{ item.district ? 'Kec. ' + item.district.district_name : item.learning_address }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Review Quote (If Completed & Reviewed) -->
                        <div v-if="item.review" class="mb-3 p-2.5 bg-amber-50/60 rounded-lg border border-amber-200/60 text-xs flex items-center gap-2">
                            <div class="flex items-center text-amber-500 shrink-0">
                                <svg
                                    v-for="star in 5"
                                    :key="star"
                                    class="w-3 h-3"
                                    :class="star <= item.review.rating ? 'fill-amber-400 text-amber-400' : 'fill-slate-200 text-slate-200'"
                                    viewBox="0 0 20 20"
                                >
                                    <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                                </svg>
                            </div>
                            <span class="text-slate-600 truncate italic">"{{ item.review.comment || 'Sesi bimbingan selesai.' }}"</span>
                        </div>

                        <!-- Bottom Row: Price/Honor & Actions -->
                        <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                            <div>
                                <span class="text-[10px] font-semibold text-slate-400 uppercase tracking-wider block">
                                    {{ isTutor ? 'Honor' : 'Total Biaya' }}
                                </span>
                                <span class="text-sm font-bold text-[#355982]">
                                    {{ isTutor ? formatRupiah(item.tutor_earnings) : formatRupiah(item.total_amount) }}
                                </span>
                            </div>

                            <div class="flex items-center gap-2">
                                <!-- Chat Button -->
                                <Link
                                    :href="route('chat.show', item.id)"
                                    class="p-2 rounded-lg border border-slate-200 text-slate-600 hover:text-[#355982] hover:bg-slate-50 transition"
                                    title="Kirim Pesan"
                                >
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-.874-.794l.214-2.14c-1.077-1.39-1.75-3.08-1.75-4.786 0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                                    </svg>
                                </Link>

                                <!-- Detail / Review Button -->
                                <Link
                                    :href="route('student.booking.show', item.id)"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-[#355982] hover:bg-[#284464] text-white text-xs font-semibold shadow-2xs transition"
                                >
                                    <span v-if="!isTutor && item.status === 'COMPLETED' && !item.review">Beri Ulasan</span>
                                    <span v-else>Detail</span>
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                                    </svg>
                                </Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
