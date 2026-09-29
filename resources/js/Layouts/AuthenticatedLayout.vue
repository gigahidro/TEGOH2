<script setup>
import { ref } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import NavLink from '@/Components/NavLink.vue';
import ResponsiveNavLink from '@/Components/ResponsiveNavLink.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Link } from '@inertiajs/vue3';

const showingNavigationDropdown = ref(false);
</script>

<template>
    <div>
        <div class="min-h-screen bg-slate-50">
            <nav
                class="border-b border-slate-200/80 bg-white sticky top-0 z-40"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between items-center">
                        <div class="flex items-center">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('dashboard')">
                                    <div class="flex items-center gap-2">
                                        <div class="w-9 h-9 bg-[#355982] rounded-xl flex items-center justify-center text-white font-bold text-sm shadow-xs">
                                            TGO
                                        </div>
                                        <span class="font-extrabold text-xl tracking-wider text-[#355982]">TEGOH</span>
                                    </div>
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                class="hidden space-x-6 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard')"
                                >
                                    Dashboard
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user.role === 'STUDENT'"
                                    :href="route('student.search')"
                                    :active="route().current('student.search')"
                                >
                                    Cari Tentor
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user.role === 'TUTOR'"
                                    :href="route('tutor.schedule')"
                                    :active="route().current('tutor.schedule')"
                                >
                                    Jadwal Mengajar
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user.role === 'TUTOR'"
                                    :href="route('tutor.settings')"
                                    :active="route().current('tutor.settings')"
                                >
                                    Mapel &amp; Zonasi
                                </NavLink>
                                <NavLink
                                    v-if="$page.props.auth.user.role === 'TUTOR'"
                                    :href="route('tutor.payouts')"
                                    :active="route().current('tutor.payouts')"
                                >
                                    Dompet &amp; Payout
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-1.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none shadow-sm"
                                            >
                                                <UserAvatar
                                                    :src="$page.props.auth.user.avatar_full_url"
                                                    :name="$page.props.auth.user.name"
                                                    size="sm"
                                                />
                                                <span>{{ $page.props.auth.user.name }}</span>

                                                <svg
                                                    class="-me-0.5 ms-1 h-4 w-4 text-slate-400"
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
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profil &amp; Alamat
                                        </DropdownLink>
                                        <DropdownLink
                                            v-if="$page.props.auth.user.role === 'TUTOR'"
                                            :href="route('tutor.settings')"
                                        >
                                            Mapel &amp; Zonasi Ajar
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

            <!-- Page Heading -->
            <header
                class="bg-white border-b border-slate-100 shadow-sm"
                v-if="$slots.header"
            >
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main class="pb-20 sm:pb-0">
                <slot />
            </main>

            <!-- Mobile Bottom Navigation Bar -->
            <div class="sm:hidden fixed bottom-0 left-0 z-50 w-full h-16 bg-white border-t border-slate-200 flex justify-around items-center px-2 pb-1 shadow-[0_-4px_10px_rgba(0,0,0,0.05)]">
                <Link :href="route('dashboard')" class="flex flex-col items-center justify-center w-full h-full group">
                    <svg class="w-5 h-5 mb-1" :class="route().current('dashboard') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'" fill="currentColor" viewBox="0 0 20 20" xmlns="http://www.w3.org/2000/svg"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"></path></svg>
                    <span class="text-[10px] font-semibold" :class="route().current('dashboard') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'">Beranda</span>
                </Link>

                <Link v-if="$page.props.auth.user.role === 'STUDENT'" :href="route('student.search')" class="flex flex-col items-center justify-center w-full h-full group">
                    <svg class="w-5 h-5 mb-1" :class="route().current('student.search') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    <span class="text-[10px] font-semibold" :class="route().current('student.search') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'">Cari Tentor</span>
                </Link>

                <Link v-if="$page.props.auth.user.role === 'TUTOR'" :href="route('tutor.settings')" class="flex flex-col items-center justify-center w-full h-full group">
                    <svg class="w-5 h-5 mb-1" :class="route().current('tutor.settings') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    <span class="text-[10px] font-semibold" :class="route().current('tutor.settings') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'">Zonasi</span>
                </Link>

                <Link :href="route('chats.index')" class="flex flex-col items-center justify-center w-full h-full group">
                    <svg class="w-5 h-5 mb-1" :class="route().current('chats.*') || route().current('chat.*') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    <span class="text-[10px] font-semibold" :class="route().current('chats.*') || route().current('chat.*') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'">Pesan</span>
                </Link>

                <Link
                    :href="$page.props.auth.user.role === 'TUTOR' ? route('tutor.schedule') : route('dashboard')"
                    class="flex flex-col items-center justify-center w-full h-full group"
                >
                    <svg class="w-5 h-5 mb-1" :class="route().current('tutor.schedule') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span class="text-[10px] font-semibold" :class="route().current('tutor.schedule') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'">Jadwal</span>
                </Link>

                <Link :href="route('profile.edit')" class="flex flex-col items-center justify-center w-full h-full group">
                    <UserAvatar
                        :src="$page.props.auth.user.avatar_full_url"
                        :name="$page.props.auth.user.name"
                        size="xs"
                        class="mb-0.5"
                    />
                    <span class="text-[10px] font-semibold" :class="route().current('profile.edit') ? 'text-[#355982]' : 'text-slate-400 group-hover:text-[#355982]'">Profil</span>
                </Link>
            </div>
        </div>
    </div>
</template>
