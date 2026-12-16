<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref, onMounted } from 'vue';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    user: Object,
    tutorProfile: Object,
    stats: Object,
    recentBookings: Array,
    status: String,
});

// Modal States
const goBack = () => {
    if (typeof window !== 'undefined' && window.history.length > 1) {
        window.history.back();
    } else {
        router.visit(route('dashboard'));
    }
};
const showLogoutModal = ref(false);
const showNotificationModal = ref(false);
const showHelpModal = ref(false);
const showLegalModal = ref(false);
const legalModalTitle = ref('');
const legalModalContent = ref('');

// Notification Preferences (Persisted to localStorage)
const notificationSettings = ref({
    sessionReminder: true,
    chatMessages: true,
    promoAndMaterials: false,
    soundAlerts: true,
});

const toastMessage = ref('');
const showToast = (msg) => {
    toastMessage.value = msg;
    setTimeout(() => {
        toastMessage.value = '';
    }, 3000);
};

onMounted(() => {
    try {
        const saved = localStorage.getItem('tegoh_notification_settings');
        if (saved) {
            notificationSettings.value = { ...notificationSettings.value, ...JSON.parse(saved) };
        }
    } catch (e) {
        console.error('Failed to load notification settings', e);
    }
});

const saveNotificationSettings = () => {
    try {
        localStorage.setItem('tegoh_notification_settings', JSON.stringify(notificationSettings.value));
        showNotificationModal.value = false;
        showToast('Pengaturan notifikasi berhasil disimpan!');
    } catch (e) {
        console.error('Failed to save notification settings', e);
    }
};

// Logout handling
const logoutForm = useForm({});
const handleLogout = () => {
    logoutForm.post(route('logout'));
};

// Legal modal content helper
const openLegalModal = (type) => {
    if (type === 'privacy') {
        legalModalTitle.value = 'Kebijakan Privasi TEGOH';
        legalModalContent.value = `
            <p class="mb-3">Privasi Anda adalah prioritas utama TEGOH (tegoh.id). Kami berkomitmen untuk melindungi data pribadi seluruh murid, wali murid, dan tentor.</p>
            <h4 class="font-bold text-slate-800 mb-1">1. Pengumpulan Data</h4>
            <p class="mb-3 text-slate-600">Kami hanya mengumpulkan data yang diperlukan untuk verifikasi identitas, akurasi pencarian bimbingan berdasarkan zonasi, nomor kontak darurat, dan pemrosesan transaksi.</p>
            <h4 class="font-bold text-slate-800 mb-1">2. Perlindungan Alamat & Zonasi</h4>
            <p class="mb-3 text-slate-600">Alamat lengkap rumah murid hanya dibagikan kepada tentor yang telah terkonfirmasi pesanannya dan lolos verifikasi akun.</p>
            <h4 class="font-bold text-slate-800 mb-1">3. Keamanan Rekening & Transaksi</h4>
            <p class="text-slate-600">Dana transaksi bimbingan disimpan secara aman di rekening penampung (Escrow) hingga sesi selesai disetujui kedua belah pihak.</p>
        `;
    } else {
        legalModalTitle.value = 'Ketentuan Layanan TEGOH';
        legalModalContent.value = `
            <p class="mb-3">Dengan menggunakan platform TEGOH, Anda menyetujui seluruh ketentuan layanan berikut:</p>
            <h4 class="font-bold text-slate-800 mb-1">1. Integritas Sesi Belajar</h4>
            <p class="mb-3 text-slate-600">Bimbingan tatap muka wajib dilakukan secara profesional, aman, dan tepat waktu sesuai jadwal yang telah disepakati.</p>
            <h4 class="font-bold text-slate-800 mb-1">2. Sistem Check-In & Konfirmasi</h4>
            <p class="mb-3 text-slate-600">Tentor wajib melakukan check-in saat tiba di lokasi, dan murid mengonfirmasi penyelesaian sesi untuk merilis pembayaran dari Escrow.</p>
            <h4 class="font-bold text-slate-800 mb-1">3. Kebijakan Pembatalan</h4>
            <p class="text-slate-600">Pembatalan sesi wajib dilakukan minimal 3 jam sebelum jadwal mulai agar tidak dikenakan pinalti biaya kompensasi transportasi.</p>
        `;
    }
    showLegalModal.value = true;
};
</script>

<template>
    <Head title="Profil Pengguna" />

    <div class="min-h-screen bg-[#F8FAFC] pb-24">
            <!-- Toast Notice -->
            <transition
                enter-active-class="transition ease-out duration-300 transform"
                enter-from-class="-translate-y-2 opacity-0"
                enter-to-class="translate-y-0 opacity-100"
                leave-active-class="transition ease-in duration-200"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div v-if="toastMessage || status" class="fixed top-20 right-4 z-50 bg-[#355982] text-white px-5 py-3 rounded-2xl shadow-xl flex items-center gap-2.5 text-sm font-semibold border border-white/20">
                    <svg class="w-4 h-4 shrink-0 text-emerald-300" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                    <span>{{ toastMessage || status }}</span>
                </div>
            </transition>

            <div class="max-w-7xl mx-auto px-4 pt-6 sm:px-6 lg:px-8">
                <!-- Top Bar Navigation -->
                <div class="mb-5 flex items-center gap-3">
                    <button
                        type="button"
                        @click="goBack"
                        class="hidden md:inline-flex p-2 -ml-2 rounded-full hover:bg-slate-200/60 text-slate-600 transition shrink-0 items-center justify-center cursor-pointer focus:outline-hidden"
                        title="Kembali"
                        aria-label="Kembali"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <h1 class="text-xl sm:text-2xl font-semibold text-slate-900">Profil Pengguna</h1>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
                    <!-- Main Profile Identity Card (Left Column on Desktop) -->
                    <div class="lg:col-span-5 bg-white rounded-2xl p-6 sm:p-8 shadow-sm border border-slate-200 text-center relative overflow-hidden">
                    <!-- Ambient Glow -->
                    <div class="absolute -top-12 -right-12 w-32 h-32 bg-blue-100/60 rounded-full blur-2xl pointer-events-none"></div>

                    <!-- Avatar with Verified Badge -->
                    <div class="relative inline-block mb-3.5">
                        <UserAvatar
                            :src="user.avatar_full_url"
                            :name="user.name"
                            size="xl"
                            class="ring-4 ring-white shadow-md mx-auto"
                        />
                        <!-- Verified Badge Icon -->
                        <div
                            class="absolute bottom-0 right-0 w-7 h-7 rounded-full bg-[#355982] text-white flex items-center justify-center border-2 border-white shadow-xs"
                            :title="user.role === 'TUTOR' ? 'Tentor Terverifikasi' : 'Murid Resmi TEGOH'"
                        >
                            <svg class="w-4 h-4 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M6.267 3.455a3.066 3.066 0 001.745-.723 3.066 3.066 0 013.976 0 3.066 3.066 0 001.745.723 3.066 3.066 0 012.812 2.812c.051.643.304 1.254.723 1.745a3.066 3.066 0 010 3.976 3.066 3.066 0 00-.723 1.745 3.066 3.066 0 01-2.812 2.812 3.066 3.066 0 00-1.745.723 3.066 3.066 0 01-3.976 0 3.066 3.066 0 00-1.745-.723 3.066 3.066 0 01-2.812-2.812 3.066 3.066 0 00-.723-1.745 3.066 3.066 0 010-3.976 3.066 3.066 0 00.723-1.745 3.066 3.066 0 012.812-2.812zm7.44 5.252a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                            </svg>
                        </div>
                    </div>

                    <!-- User Name & Role Pill -->
                    <h2 class="text-2xl font-semibold text-slate-900 mb-1">
                        {{ user.name }}
                    </h2>

                    <!-- Academic / Bio Context -->
                    <div class="text-xs sm:text-sm font-medium text-slate-600 flex items-center justify-center gap-1.5 flex-wrap">
                        <template v-if="user.role === 'STUDENT'">
                            <span class="font-semibold text-[#355982]">{{ user.school_name || 'Siswa SMA' }}</span>
                            <span>•</span>
                            <span>{{ user.grade || 'Kelas 12' }}</span>
                            <template v-if="user.district">
                                <span>•</span>
                                <span class="text-slate-500">Kec. {{ user.district.district_name }}</span>
                            </template>
                        </template>
                        <template v-else-if="user.role === 'TUTOR'">
                            <span class="font-semibold text-[#355982]">{{ tutorProfile?.university || 'Pengajar Mandiri' }}</span>
                            <span>•</span>
                            <span>{{ tutorProfile?.major || 'Bimbel Tatap Muka' }}</span>
                        </template>
                        <template v-else>
                            <span class="font-semibold text-rose-600">Administrator Sistem</span>
                        </template>
                    </div>

                    <!-- Role Badge Pill -->
                    <div class="mt-3 inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-blue-50 text-[#355982] border border-blue-200/60">
                        <span class="w-2 h-2 rounded-full bg-[#00D615]"></span>
                        <span>{{ user.role === 'TUTOR' ? 'TENTOR RESMI' : 'MURID (LEARNER)' }}</span>
                    </div>

                    <!-- Quick Metrics Chips Grid (ATM Enhancement) -->
                    <div class="grid grid-cols-3 gap-2.5 mt-6 pt-5 border-t border-slate-100 text-left">
                        <!-- Chip 1: Sesi Selesai -->
                        <div class="bg-slate-50/80 rounded-xl p-3 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Sesi Selesai</span>
                            <span class="text-lg font-bold text-slate-800">{{ stats.completed_sessions }}</span>
                            <span class="text-[10px] text-slate-500 ml-1">sesi</span>
                        </div>

                        <!-- Chip 2: Total Jam -->
                        <div class="bg-slate-50/80 rounded-xl p-3 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5">Total Jam</span>
                            <span class="text-lg font-bold text-slate-800">{{ stats.total_hours }}</span>
                            <span class="text-[10px] text-slate-500 ml-1">jam</span>
                        </div>

                        <!-- Chip 3: Saldo / Rating / Investasi -->
                        <div class="bg-slate-50/80 rounded-xl p-3 border border-slate-100">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-slate-400 block mb-0.5 truncate">
                                {{ user.role === 'TUTOR' ? 'Rating' : 'Zonasi' }}
                            </span>
                            <div v-if="user.role === 'TUTOR'" class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 fill-amber-400 text-amber-400 shrink-0" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd"/>
                                </svg>
                                <span class="text-lg font-bold text-slate-800">{{ stats.rating_avg || '5.0' }}</span>
                            </div>
                            <div v-else class="truncate text-sm font-bold text-[#355982] mt-0.5">
                                {{ user.district ? user.district.district_name : 'Belum Set' }}
                            </div>
                        </div>
                    </div>
                    </div>

                    <!-- Right Column on Desktop: Menu, Support & Logout -->
                    <div class="lg:col-span-7 space-y-5">
                        <!-- Group 1: Navigation Menu Cards (Figma Style) -->
                        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 divide-y divide-slate-100 overflow-hidden">
                    <!-- Item Dompet & Saldo (Murid) -->
                    <Link
                        v-if="user.role !== 'TUTOR'"
                        :href="route('student.wallet', { from: 'profile' })"
                        class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50/80 transition group text-left"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-700 flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition duration-200 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                            </div>
                            <div>
                                <span class="font-bold text-slate-900 text-sm block group-hover:text-emerald-700 transition">Dompet &amp; Saldo</span>
                                <span class="text-xs text-slate-400">Saldo: Rp {{ Number(user.wallet_balance || 0).toLocaleString('id-ID') }}</span>
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-1 transition duration-200 font-bold text-lg">›</span>
                    </Link>

                    <!-- Item 1: Edit Profil -->
                    <Link
                        :href="route('profile.edit')"
                        class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50/80 transition group text-left"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-blue-50 text-[#355982] flex items-center justify-center group-hover:bg-[#355982] group-hover:text-white transition duration-200 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                </svg>
                            </div>
                            <div>
                                <span class="font-bold text-slate-900 text-sm block group-hover:text-[#355982] transition">Edit Profil</span>
                                <span class="text-xs text-slate-500">Ubah foto profil, kontak, data sekolah, dan kata sandi</span>
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-[#355982] group-hover:translate-x-1 transition duration-200 font-bold text-lg">›</span>
                    </Link>

                    <!-- Item 2: History (Riwayat Belajar & Transaksi) -->
                    <Link
                        :href="route('history.index')"
                        class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50/80 transition group text-left"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center group-hover:bg-emerald-600 group-hover:text-white transition duration-200 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <span class="font-bold text-slate-900 text-sm block group-hover:text-emerald-700 transition">History</span>
                                <span class="text-xs text-slate-500">
                                    {{ user.role === 'TUTOR' ? 'Riwayat sesi mengajar, honor, dan ulasan murid' : 'Riwayat bimbingan tatap muka & bukti pembayaran' }}
                                </span>
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-emerald-600 group-hover:translate-x-1 transition duration-200 font-bold text-lg">›</span>
                    </Link>

                    <!-- Item 3 (TUTOR ONLY): Mapel & Zonasi -->
                    <Link
                        v-if="user.role === 'TUTOR'"
                        :href="route('tutor.settings')"
                        class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50/80 transition group text-left"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center group-hover:bg-indigo-600 group-hover:text-white transition duration-200 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.242-4.243a8 8 0 1111.314 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                            </div>
                            <div>
                                <span class="font-bold text-slate-900 text-sm block group-hover:text-indigo-700 transition">Mapel &amp; Zonasi Ajar</span>
                                <span class="text-xs text-slate-500">Atur tarif per jam, mata pelajaran favorit, dan kecamatan jangkauan</span>
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-indigo-600 group-hover:translate-x-1 transition duration-200 font-bold text-lg">›</span>
                    </Link>

                    <!-- Item 4 (TUTOR ONLY): Dompet & Payout -->
                    <Link
                        v-if="user.role === 'TUTOR'"
                        :href="route('tutor.payouts')"
                        class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50/80 transition group text-left"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center group-hover:bg-amber-600 group-hover:text-white transition duration-200 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                                </svg>
                            </div>
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="font-bold text-slate-900 text-sm block group-hover:text-amber-700 transition">Dompet &amp; Pencairan</span>
                                    <span class="text-[10px] font-bold px-2 py-0.5 rounded-full bg-amber-100 text-amber-800">
                                        {{ stats.secondary_stat }}
                                    </span>
                                </div>
                                <span class="text-xs text-slate-500">Tarik honor mengajar langsung ke rekening bank Anda</span>
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-amber-600 group-hover:translate-x-1 transition duration-200 font-bold text-lg">›</span>
                    </Link>

                    <!-- Item 5: Pengaturan Notifikasi -->
                    <button
                        type="button"
                        @click="showNotificationModal = true"
                        class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50/80 transition group text-left cursor-pointer"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center group-hover:bg-purple-600 group-hover:text-white transition duration-200 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                </svg>
                            </div>
                            <div>
                                <span class="font-bold text-slate-900 text-sm block group-hover:text-purple-700 transition">Pengaturan Notifikasi</span>
                                <span class="text-xs text-slate-500">Kelola pengingat jadwal, chat masuk, dan pembaruan materi</span>
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-purple-600 group-hover:translate-x-1 transition duration-200 font-bold text-lg">›</span>
                    </button>
                </div>

                <!-- Group 2: Support & Bantuan (Figma Style) -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <button
                        type="button"
                        @click="showHelpModal = true"
                        class="w-full flex items-center justify-between p-4 sm:p-5 hover:bg-slate-50/80 transition group text-left cursor-pointer"
                    >
                        <div class="flex items-center gap-3.5">
                            <div class="w-10 h-10 rounded-2xl bg-cyan-50 text-cyan-600 flex items-center justify-center group-hover:bg-cyan-600 group-hover:text-white transition duration-200 shadow-2xs">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div>
                                <span class="font-bold text-slate-900 text-sm block group-hover:text-cyan-700 transition">Bantuan &amp; FAQ</span>
                                <span class="text-xs text-slate-500">Pusat bantuan, panduan tatap muka, dan kontak CS WhatsApp</span>
                            </div>
                        </div>
                        <span class="text-slate-400 group-hover:text-cyan-600 group-hover:translate-x-1 transition duration-200 font-bold text-lg">›</span>
                    </button>
                </div>

                <!-- Group 3: Destructive Action (Logout) -->
                <div>
                    <button
                        type="button"
                        @click="showLogoutModal = true"
                        class="w-full flex items-center justify-center gap-2.5 py-3.5 px-6 rounded-xl bg-white border border-rose-200 text-rose-600 hover:bg-rose-50/60 active:scale-[0.99] font-bold text-sm shadow-xs transition duration-200 cursor-pointer"
                    >
                        <svg class="w-5 h-5 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Keluar dari Akun</span>
                    </button>
                </div>
                    </div>
                </div>

                <!-- Footer Legal Links (Figma Style) -->
                <div class="text-center pt-6 pb-6 space-y-2">
                    <div class="flex items-center justify-center gap-4 text-xs font-medium text-slate-400">
                        <button type="button" @click="openLegalModal('privacy')" class="hover:text-slate-700 hover:underline">
                            Privacy Policy
                        </button>
                        <span>•</span>
                        <button type="button" @click="openLegalModal('terms')" class="hover:text-slate-700 hover:underline">
                            Terms of Service
                        </button>
                    </div>
                    <p class="text-[11px] text-slate-400">
                        © 2026 <strong>TEGOH</strong> (tegoh.id) — Platform Bimbel Tatap Muka Terpercaya
                    </p>
                </div>
            </div>
        </div>

        <!-- ── MODAL: KONFIRMASI LOGOUT ── -->
        <div v-if="showLogoutModal" @click.self="showLogoutModal = false" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-sm w-full p-6 shadow-2xl border border-slate-200 text-center animate-in fade-in zoom-in-95 duration-200">
                <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center mx-auto mb-4 shadow-xs">
                    <svg class="w-6 h-6 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                    </svg>
                </div>
                <h3 class="text-lg font-bold text-slate-900 mb-1">Konfirmasi Keluar</h3>
                <p class="text-xs text-slate-500 mb-6 leading-relaxed">
                    Apakah Anda yakin ingin keluar dari akun TEGOH? Sesi Anda akan berakhir dan Anda harus masuk kembali.
                </p>
                <div class="flex gap-3">
                    <button
                        type="button"
                        @click="showLogoutModal = false"
                        class="flex-1 py-2.5 px-4 rounded-lg border border-slate-200 text-slate-700 font-semibold text-xs hover:bg-slate-50 transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        @click="handleLogout"
                        :disabled="logoutForm.processing"
                        class="flex-1 py-2.5 px-4 rounded-lg bg-rose-600 text-white font-semibold text-xs hover:bg-rose-700 shadow-xs transition disabled:opacity-50"
                    >
                        <span v-if="logoutForm.processing">Keluar...</span>
                        <span v-else>Ya, Keluar</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ── MODAL: PENGATURAN NOTIFIKASI ── -->
        <div v-if="showNotificationModal" @click.self="showNotificationModal = false" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-md w-full p-6 shadow-2xl border border-slate-200 animate-in fade-in zoom-in-95 duration-200">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                        </svg>
                        <h3 class="text-base font-bold text-slate-900">Pengaturan Notifikasi</h3>
                    </div>
                    <button @click="showNotificationModal = false" class="text-slate-400 hover:text-slate-700 font-bold text-sm">✕</button>
                </div>

                <div class="space-y-4 mb-6">
                    <!-- Toggle 1: Pengingat Sesi -->
                    <label class="flex items-center justify-between cursor-pointer p-2.5 rounded-xl hover:bg-slate-50">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">Pengingat Jadwal Sesi</span>
                            <span class="text-xs text-slate-500">Notifikasi WhatsApp &amp; push H-1 serta 1 jam sebelum jadwal bimbingan</span>
                        </div>
                        <input
                            type="checkbox"
                            v-model="notificationSettings.sessionReminder"
                            class="w-5 h-5 rounded-md text-[#355982] focus:ring-[#355982] border-slate-300 ml-4 cursor-pointer"
                        />
                    </label>

                    <!-- Toggle 2: Pesan Chat Masuk -->
                    <label class="flex items-center justify-between cursor-pointer p-2.5 rounded-xl hover:bg-slate-50">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">Pesan Obrolan Masuk</span>
                            <span class="text-xs text-slate-500">Beri tahu saat murid/tentor mengirim pesan baru terkait bimbingan</span>
                        </div>
                        <input
                            type="checkbox"
                            v-model="notificationSettings.chatMessages"
                            class="w-5 h-5 rounded-md text-[#355982] focus:ring-[#355982] border-slate-300 ml-4 cursor-pointer"
                        />
                    </label>

                    <!-- Toggle 3: Bank Soal & Promo -->
                    <label class="flex items-center justify-between cursor-pointer p-2.5 rounded-xl hover:bg-slate-50">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">Bank Soal &amp; Modul Baru</span>
                            <span class="text-xs text-slate-500">Rekomendasi materi ujian atau kisi-kisi latihan soal terbaru</span>
                        </div>
                        <input
                            type="checkbox"
                            v-model="notificationSettings.promoAndMaterials"
                            class="w-5 h-5 rounded-md text-[#355982] focus:ring-[#355982] border-slate-300 ml-4 cursor-pointer"
                        />
                    </label>

                    <!-- Toggle 4: Suara Notifikasi -->
                    <label class="flex items-center justify-between cursor-pointer p-2.5 rounded-xl hover:bg-slate-50">
                        <div>
                            <span class="text-sm font-bold text-slate-800 block">Suara Notifikasi</span>
                            <span class="text-xs text-slate-500">Mainkan efek suara saat menerima pesan baru</span>
                        </div>
                        <input
                            type="checkbox"
                            v-model="notificationSettings.soundAlerts"
                            class="w-5 h-5 rounded-md text-[#355982] focus:ring-[#355982] border-slate-300 ml-4 cursor-pointer"
                        />
                    </label>
                </div>

                <div class="flex justify-end gap-2.5">
                    <button
                        type="button"
                        @click="showNotificationModal = false"
                        class="px-4 py-2 rounded-lg border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50"
                    >
                        Tutup
                    </button>
                    <button
                        type="button"
                        @click="saveNotificationSettings"
                        class="px-5 py-2 rounded-lg bg-[#355982] text-white text-xs font-semibold shadow-xs hover:bg-[#264263]"
                    >
                        Simpan Preferensi
                    </button>
                </div>
            </div>
        </div>

        <!-- ── MODAL: BANTUAN & FAQ ── -->
        <div v-if="showHelpModal" @click.self="showHelpModal = false" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 max-h-[90vh] flex flex-col animate-in fade-in zoom-in-95 duration-200">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-[#355982]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.879 7.519c1.171-1.025 3.071-1.025 4.242 0 1.172 1.025 1.172 2.687 0 3.712-.203.179-.43.326-.67.442-.745.361-1.45.999-1.451 1.827v.75M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 5.25h.008v.008H12v-.008Z" />
                        </svg>
                        <h3 class="text-base font-bold text-slate-900">Pusat Bantuan &amp; FAQ</h3>
                    </div>
                    <button @click="showHelpModal = false" class="text-slate-400 hover:text-slate-700 font-bold text-sm">✕</button>
                </div>

                <div class="overflow-y-auto space-y-3.5 pr-1 flex-1 text-left">
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <h4 class="font-bold text-xs text-slate-800 mb-1">Bagaimana cara kerja pembayaran Escrow?</h4>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Dana bimbingan Anda aman ditampung di sistem TEGOH saat reservasi. Honor baru diteruskan ke rekening tentor setelah sesi tatap muka selesai dan dikonfirmasi oleh murid.
                        </p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <h4 class="font-bold text-xs text-slate-800 mb-1">Bagaimana verifikasi kehadiran tentor?</h4>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Tentor melakukan Check-In lokasi saat tiba di tempat belajar murid, dan murid memberikan konfirmasi PIN atau review di akhir sesi untuk tanda selesai.
                        </p>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-100">
                        <h4 class="font-bold text-xs text-slate-800 mb-1">Bagaimana jika tentor tidak hadir?</h4>
                        <p class="text-xs text-slate-600 leading-relaxed">
                            Jika tentor berhalangan atau tidak hadir tanpa kabar, dana Anda akan dikembalikan 100% secara utuh ke saldo Anda tanpa potongan biaya admin.
                        </p>
                    </div>
                </div>

                <div class="pt-4 mt-3 border-t border-slate-100 shrink-0 flex flex-col sm:flex-row items-center justify-between gap-3">
                    <a
                        href="https://wa.me/6281234567890?text=Halo%20Admin%20TEGOH,%20saya%20membutuhkan%20bantuan%20terkait%20layanan%20bimbingan%20belajar"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 text-white font-semibold text-xs hover:bg-emerald-700 shadow-xs transition"
                    >
                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-1.154-.683c.094-.78.43-1.637.95-2.39C3.805 16.386 3 14.302 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                        </svg>
                        <span>Hubungi CS WhatsApp</span>
                    </a>
                    <button
                        type="button"
                        @click="showHelpModal = false"
                        class="w-full sm:w-auto px-4 py-2.5 rounded-lg border border-slate-200 text-slate-600 text-xs font-semibold hover:bg-slate-50"
                    >
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- ── MODAL: LEGAL (PRIVACY / TERMS) ── -->
        <div v-if="showLegalModal" @click.self="showLegalModal = false" class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs">
            <div class="bg-white rounded-2xl max-w-lg w-full p-6 shadow-2xl border border-slate-200 max-h-[85vh] flex flex-col animate-in fade-in zoom-in-95 duration-200">
                <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100 shrink-0">
                    <h3 class="text-base font-bold text-slate-900">{{ legalModalTitle }}</h3>
                    <button @click="showLegalModal = false" class="text-slate-400 hover:text-slate-700 font-bold text-sm">✕</button>
                </div>
                <div class="overflow-y-auto space-y-3 pr-1 flex-1 text-left text-xs leading-relaxed text-slate-700" v-html="legalModalContent"></div>
                <div class="pt-4 mt-3 border-t border-slate-100 shrink-0 text-right">
                    <button
                        type="button"
                        @click="showLegalModal = false"
                        class="px-5 py-2.5 rounded-lg bg-[#355982] text-white text-xs font-semibold hover:bg-[#264263] shadow-xs"
                    >
                        Mengerti &amp; Tutup
                    </button>
                </div>
            </div>
        </div>
</template>
