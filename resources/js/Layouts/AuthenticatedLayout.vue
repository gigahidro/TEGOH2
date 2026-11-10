<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import NotificationBell from '@/Components/NotificationBell.vue';
import { Link, usePage } from '@inertiajs/vue3';
import axios from 'axios';

const props = defineProps({
    hideNavigation: {
        type: Boolean,
        default: false,
    },
});

const page = usePage();
const showingNavigationDropdown = ref(false);

let pingInterval = null;

const sendHeartbeat = () => {
    if (typeof document !== 'undefined' && document.visibilityState === 'visible') {
        axios.post(route('user.ping')).catch(() => {});
    }
};

onMounted(() => {
    // Heartbeat setiap 90 detik saat pengguna aktif melihat tab/halaman
    pingInterval = setInterval(sendHeartbeat, 90000);
    document.addEventListener('visibilitychange', sendHeartbeat);
});

onUnmounted(() => {
    if (pingInterval) clearInterval(pingInterval);
    document.removeEventListener('visibilitychange', sendHeartbeat);
});

const isMainTabPage = computed(() => {
    if (props.hideNavigation || route().current('student.wallet')) {
        return false;
    }
    // page.url ensures reactivity on Inertia route navigation
    const _url = page.url;
    return !!(
        route().current('dashboard') ||
        route().current('bank_soal.*') ||
        route().current('tutor.settings') ||
        route().current('chats.index') ||
        route().current('student.schedule') ||
        route().current('tutor.schedule') ||
        route().current('profile.show')
    );
});
</script>

<template>
    <div>
        <div :class="[
            'bg-[#F4F7FB] font-poppins selection:bg-[#355982] selection:text-white',
            route().current('chat.show') ? 'h-dvh overflow-hidden flex flex-col overscroll-none' : 'min-h-screen'
        ]">
            <!-- Desktop Top Navigation Bar (Hidden if hideNavigation, student.wallet, or on mobile for 1-on-1 chat) -->
            <nav
                v-if="!hideNavigation && !route().current('student.wallet')"
                :class="[
                    'border-b border-slate-200/80 bg-white shadow-xs',
                    route().current('chat.show') ? 'hidden md:block sticky top-0 z-40' : 'sticky top-0 z-40'
                ]"
            >
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between items-center w-full min-w-0">
                        <div class="flex items-center min-w-0">
                            <!-- Logo Brand -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')" class="flex items-center gap-2.5 shrink-0">
                                    <img src="/images/logo-color.png" alt="TEGOH Logo" class="w-8 h-8 md:w-9 md:h-9 rounded-xl shadow-xs object-contain shrink-0" />
                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <span class="font-extrabold text-lg md:text-xl tracking-wider text-[#355982]">TEGOH</span>
                                        <span class="hidden lg:inline-block text-[10px] font-bold px-2 py-0.5 rounded-full bg-blue-50 text-[#355982] border border-blue-200/60 uppercase">
                                            {{ $page.props.auth.user.role === 'TUTOR' ? 'Tentor' : 'Siswa' }}
                                        </span>
                                    </div>
                                </Link>
                            </div>

                            <!-- Desktop Navigation Links (Responsive, no wrapping, clean spacing) -->
                            <div class="hidden md:flex space-x-2 lg:space-x-6 sm:-my-px ms-4 md:ms-8 lg:ms-10 flex-nowrap shrink-0 items-center">
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Beranda
                                </NavLink>

                                <!-- STUDENT LINKS -->
                                <template v-if="$page.props.auth.user.role === 'STUDENT'">
                                    <NavLink
                                        :href="route('bank_soal.index')"
                                        :active="route().current('bank_soal.*')"
                                    >
                                        Bank Soal
                                    </NavLink>
                                    <NavLink
                                        :href="route('student.schedule')"
                                        :active="route().current('student.schedule')"
                                    >
                                        Jadwal Belajar
                                    </NavLink>
                                    <NavLink
                                        :href="route('student.search')"
                                        :active="route().current('student.search')"
                                    >
                                        Cari Tentor
                                    </NavLink>
                                    <NavLink
                                        :href="route('student.wallet')"
                                        :active="route().current('student.wallet')"
                                    >
                                        Dompet
                                    </NavLink>
                                    <NavLink
                                        :href="route('chats.index')"
                                        :active="route().current('chats.*') || route().current('chat.*')"
                                    >
                                        Pesan
                                    </NavLink>
                                </template>

                                <!-- TUTOR LINKS -->
                                <template v-if="$page.props.auth.user.role === 'TUTOR'">
                                    <NavLink
                                        :href="route('tutor.schedule')"
                                        :active="route().current('tutor.schedule')"
                                    >
                                        Jadwal Mengajar
                                    </NavLink>
                                    <NavLink
                                        :href="route('tutor.settings')"
                                        :active="route().current('tutor.settings')"
                                    >
                                        Mapel &amp; Zonasi
                                    </NavLink>
                                    <NavLink
                                        :href="route('tutor.payouts')"
                                        :active="route().current('tutor.payouts')"
                                    >
                                        Dompet &amp; Payout
                                    </NavLink>
                                    <NavLink
                                        :href="route('chats.index')"
                                        :active="route().current('chats.*') || route().current('chat.*')"
                                    >
                                        Pesan
                                    </NavLink>
                                </template>
                            </div>
                        </div>

                        <!-- Right Navbar: Notification Bell & Profile Dropdown -->
                        <div class="flex items-center gap-1.5 sm:gap-3 ms-2 shrink-0">
                            <!-- Notification Bell (Desktop & Mobile Top Bar) -->
                            <NotificationBell />

                            <!-- Desktop Profile Dropdown Menu -->
                            <div class="hidden md:block relative shrink-0">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-50 focus:outline-none shadow-xs"
                                            >
                                                <UserAvatar
                                                    :src="$page.props.auth.user.avatar_full_url"
                                                    :name="$page.props.auth.user.name"
                                                    size="xs"
                                                />
                                                <span class="max-w-[120px] truncate">{{ $page.props.auth.user.name }}</span>

                                                <svg
                                                    class="-me-0.5 ms-1 h-3.5 w-3.5 text-slate-400"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink :href="route('profile.show')">
                                            Profil Saya
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="$page.props.auth.user.role === 'TUTOR' ? route('tutor.payouts') : route('student.wallet')"
                                        >
                                            Dompet &amp; Saldo
                                        </DropdownLink>
                                        <DropdownLink :href="route('history.index')">
                                            Riwayat Sesi
                                        </DropdownLink>
                                        <DropdownLink :href="route('profile.edit')">
                                            Edit Data &amp; Alamat
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="$page.props.auth.user.role === 'TUTOR'"
                                            :href="route('tutor.settings')"
                                        >
                                            Mapel &amp; Zonasi Ajar
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="$page.props.auth.user.role === 'STUDENT'"
                                            :href="route('student.schedule')"
                                        >
                                            Jadwal Belajar
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                    </div>
                </div>
            </nav>

            <!-- Page Heading Optional Slot -->
            <header
                class="bg-white border-b border-slate-100 shadow-2xs"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-5 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Main Content Area (padding bottom on mobile for floating bar, or full fixed flex container for 1-on-1 chat) -->
            <main :class="route().current('chat.show') ? 'flex-1 min-h-0 overflow-hidden flex flex-col' : (isMainTabPage ? 'pb-28 sm:pb-12' : 'pb-12')">
                <slot />
            </main>

            <!-- ========================================================= -->
            <!-- FLOATING 5-TAB BOTTOM NAVIGATION BAR (FIGMA PROTOTYPE SPEC) -->
            <!-- ========================================================= -->
            <div v-if="isMainTabPage" class="md:hidden fixed bottom-3 inset-x-3 z-50">
                <nav class="bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-2xl p-1 shadow-2xl shadow-blue-950/15 grid grid-cols-5 gap-0.5 items-center justify-items-stretch w-full overflow-hidden select-none">
                    <!-- TAB 1: BERANDA -->
                    <Link
                        :href="route('dashboard')"
                        prefetch
                        replace
                        :class="[
                            'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition duration-150 active:scale-95 w-full min-w-0 overflow-hidden select-none',
                            route().current('dashboard')
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        <svg class="w-5 h-5 mb-0.5 shrink-0" fill="currentColor" viewBox="0 0 20 20">
                            <path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path>
                        </svg>
                        <span class="text-[9px] min-[375px]:text-[10px] font-semibold tracking-tight truncate max-w-full text-center block">Beranda</span>
                    </Link>

                    <!-- TAB 2: BANK SOAL (OR MAPEL/ZONASI FOR TUTOR) -->
                    <Link
                        :href="$page.props.auth.user.role === 'TUTOR' ? route('tutor.settings') : route('bank_soal.index')"
                        prefetch
                        replace
                        :class="[
                            'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition duration-150 active:scale-95 w-full min-w-0 overflow-hidden select-none',
                            ($page.props.auth.user.role === 'TUTOR' ? route().current('tutor.settings') : route().current('bank_soal.*'))
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                        </svg>
                        <span class="text-[9px] min-[375px]:text-[10px] font-semibold tracking-tight truncate max-w-full text-center block">{{ $page.props.auth.user.role === 'TUTOR' ? 'Zonasi' : 'Bank Soal' }}</span>
                    </Link>

                    <!-- TAB 3: PESAN (CHAT) -->
                    <Link
                        :href="route('chats.index')"
                        prefetch
                        replace
                        :class="[
                            'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition duration-150 active:scale-95 w-full min-w-0 overflow-hidden select-none',
                            route().current('chats.index')
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path>
                        </svg>
                        <span class="text-[9px] min-[375px]:text-[10px] font-semibold tracking-tight truncate max-w-full text-center block">Pesan</span>
                    </Link>

                    <!-- TAB 4: JADWAL -->
                    <Link
                        :href="$page.props.auth.user.role === 'TUTOR' ? route('tutor.schedule') : route('student.schedule')"
                        prefetch
                        replace
                        :class="[
                            'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition duration-150 active:scale-95 w-full min-w-0 overflow-hidden select-none',
                            (route().current('student.schedule') || route().current('tutor.schedule'))
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        <svg class="w-5 h-5 mb-0.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                        <span class="text-[9px] min-[375px]:text-[10px] font-semibold tracking-tight truncate max-w-full text-center block">Jadwal</span>
                    </Link>

                    <!-- TAB 5: PROFIL -->
                    <Link
                        :href="route('profile.show')"
                        prefetch
                        replace
                        :class="[
                            'flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl transition duration-150 active:scale-95 w-full min-w-0 overflow-hidden select-none',
                            route().current('profile.show')
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'text-slate-600 hover:text-slate-900'
                        ]"
                    >
                        <div class="w-5 h-5 mb-0.5 shrink-0 flex items-center justify-center">
                            <UserAvatar
                                :src="$page.props.auth.user.avatar_full_url"
                                :name="$page.props.auth.user.name"
                                size="xs"
                                class="!w-5 !h-5 shrink-0 ring-1 ring-white object-cover rounded-full"
                            />
                        </div>
                        <span class="text-[9px] min-[375px]:text-[10px] font-semibold tracking-tight truncate max-w-full text-center block">Profil</span>
                    </Link>
                </nav>
            </div>
        </div>
    </div>
</template>
