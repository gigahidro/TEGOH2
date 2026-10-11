<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    chats: {
        type: Array,
        default: () => [],
    },
    isTutor: {
        type: Boolean,
        default: false,
    },
});

const searchQuery = ref('');
const activeFilter = ref('ALL'); // 'ALL' | 'UNREAD' | 'ACTIVE'

const filteredChats = computed(() => {
    return props.chats.filter(chat => {
        // Filter by tab
        if (activeFilter.value === 'UNREAD' && chat.unread_count === 0) {
            return false;
        }
        if (activeFilter.value === 'ACTIVE') {
            const activeStatuses = ['PAID', 'CONFIRMED', 'CHECKED_IN', 'IN_PROGRESS'];
            if (!activeStatuses.includes(chat.status)) return false;
        }

        // Filter by search query
        if (!searchQuery.value.trim()) return true;
        const query = searchQuery.value.toLowerCase();
        const matchPartner = chat.partner_name?.toLowerCase().includes(query);
        const matchSubject = chat.subject_name?.toLowerCase().includes(query);
        const matchMessage = chat.last_message?.toLowerCase().includes(query);
        const matchCode = chat.booking_code?.toLowerCase().includes(query);

        return matchPartner || matchSubject || matchMessage || matchCode;
    });
});

const totalUnread = computed(() => {
    return props.chats.reduce((acc, curr) => acc + (curr.unread_count || 0), 0);
});
</script>

<template>
    <Head title="Pesan &amp; Obrolan Bimbingan" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F4F7FB] pb-24">
            <div class="max-w-3xl mx-auto px-4 pt-6 sm:px-6 lg:px-8">
                <!-- Top Header (Figma ATM) -->
                <div class="flex items-center justify-between mb-4">
                    <div class="flex items-center gap-2">
                        <Link
                            :href="route('dashboard')"
                            class="p-2 -ml-2 rounded-full hover:bg-slate-200/70 text-slate-600 transition"
                            title="Kembali ke Dashboard"
                        >
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                                    Pesan
                                </h1>
                                <span
                                    v-if="totalUnread > 0"
                                    class="px-2 py-0.5 rounded-full text-xs font-black bg-[#355982] text-white shadow-xs"
                                >
                                    {{ totalUnread }} baru
                                </span>
                            </div>
                            <p class="text-xs text-slate-500">
                                Komunikasi langsung bimbingan tatap muka antara Siswa &amp; Tentor.
                            </p>
                        </div>
                    </div>

                    <Link
                        :href="route('dashboard')"
                        class="w-9 h-9 rounded-full bg-white border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-900 hover:border-slate-400 transition shadow-xs text-sm font-bold"
                        title="Tutup"
                    >
                        ✕
                    </Link>
                </div>

                <!-- Search Input Bar (Figma Style) -->
                <div class="relative mb-4">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </div>
                    <input
                        type="text"
                        v-model="searchQuery"
                        placeholder="Cari nama, mata pelajaran, atau isi pesan..."
                        class="w-full pl-11 pr-10 py-3 rounded-2xl border-slate-200 bg-white text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:border-[#355982] focus:ring focus:ring-[#355982]/20 shadow-xs transition"
                    />
                    <button
                        v-if="searchQuery"
                        type="button"
                        @click="searchQuery = ''"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 cursor-pointer"
                        title="Hapus pencarian"
                    >
                        ✕
                    </button>
                </div>

                <!-- Filter Chips -->
                <div class="flex items-center gap-2 mb-5 overflow-x-auto pb-1 scrollbar-none">
                    <button
                        type="button"
                        @click="activeFilter = 'ALL'"
                        :class="[
                            'px-4 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer',
                            activeFilter === 'ALL'
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                        ]"
                    >
                        Semua Percakapan ({{ chats.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeFilter = 'UNREAD'"
                        :class="[
                            'px-4 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer flex items-center gap-1.5',
                            activeFilter === 'UNREAD'
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                        ]"
                    >
                        <span>Belum Dibaca</span>
                        <span
                            v-if="totalUnread > 0"
                            :class="[
                                'px-1.5 py-0.2 rounded-full text-[10px] font-black',
                                activeFilter === 'UNREAD' ? 'bg-white text-[#355982]' : 'bg-[#355982] text-white'
                            ]"
                        >
                            {{ totalUnread }}
                        </span>
                    </button>
                    <button
                        type="button"
                        @click="activeFilter = 'ACTIVE'"
                        :class="[
                            'px-4 py-1.5 rounded-full text-xs font-bold transition whitespace-nowrap cursor-pointer',
                            activeFilter === 'ACTIVE'
                                ? 'bg-[#355982] text-white shadow-xs'
                                : 'bg-white text-slate-600 border border-slate-200 hover:bg-slate-50'
                        ]"
                    >
                        Sesi Aktif
                    </button>
                </div>

                <!-- Search Empty State -->
                <div
                    v-if="filteredChats.length === 0 && chats.length > 0"
                    class="text-center py-12 bg-white rounded-3xl p-6 shadow-sm border border-slate-200/80"
                >
                    <span class="text-3xl block mb-2">🔍</span>
                    <h3 class="text-sm font-bold text-slate-800">Percakapan Tidak Ditemukan</h3>
                    <p class="text-xs text-slate-500 max-w-xs mx-auto mt-1">
                        Tidak ada hasil yang cocok dengan kata kunci "{{ searchQuery }}".
                    </p>
                    <button
                        type="button"
                        @click="searchQuery = ''; activeFilter = 'ALL'"
                        class="mt-4 px-4 py-2 rounded-xl bg-slate-100 text-slate-700 text-xs font-bold hover:bg-slate-200 transition cursor-pointer"
                    >
                        Reset Filter
                    </button>
                </div>

                <!-- Zero Chats Empty State -->
                <div
                    v-else-if="chats.length === 0"
                    class="text-center py-16 bg-white rounded-3xl p-8 shadow-sm border border-slate-200/80"
                >
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-blue-50 text-[#355982] flex items-center justify-center text-3xl mb-4">
                        💬
                    </div>
                    <h3 class="text-base font-bold text-slate-900">Belum Ada Percakapan</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto mt-1.5 leading-relaxed">
                        {{ isTutor
                            ? 'Percakapan akan otomatis aktif saat ada murid yang memesan sesi bimbingan dengan Anda.'
                            : 'Mulai pesan bimbingan tatap muka dengan tentor favorit Anda untuk berkoordinasi langsung di sini.'
                        }}
                    </p>
                    <div class="mt-6 flex justify-center">
                        <Link
                            v-if="isTutor"
                            :href="route('tutor.schedule')"
                            class="px-6 py-2.5 rounded-xl bg-[#355982] text-white text-xs font-bold hover:bg-[#284464] shadow-sm transition"
                        >
                            📅 Cek Jadwal Mengajar
                        </Link>
                        <Link
                            v-else
                            :href="route('student.search')"
                            class="px-6 py-2.5 rounded-xl bg-[#355982] text-white text-xs font-bold hover:bg-[#284464] shadow-sm transition"
                        >
                            🔎 Cari Tentor Bimbingan
                        </Link>
                    </div>
                </div>

                <!-- Chat List Items (Figma ATM) -->
                <div v-else class="space-y-2.5">
                    <Link
                        v-for="chat in filteredChats"
                        :key="chat.booking_id"
                        :href="route('chat.show', chat.booking_id)"
                        class="flex items-center gap-3.5 bg-white p-4 rounded-2xl border border-slate-200/80 hover:border-[#355982] hover:shadow-md transition group relative overflow-hidden"
                    >
                        <!-- Active Accent Line if Unread -->
                        <div
                            v-if="chat.unread_count > 0"
                            class="absolute left-0 top-0 bottom-0 w-1.5 bg-[#355982]"
                        ></div>

                        <!-- Partner Avatar with Online Dot -->
                        <div class="relative shrink-0">
                            <UserAvatar
                                :src="chat.partner_avatar_url"
                                :name="chat.partner_name"
                                size="md"
                                class="ring-2 ring-slate-100"
                            />
                            <!-- Green Online Dot -->
                            <span class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-500 ring-2 ring-white block"></span>
                        </div>

                        <!-- Chat Details -->
                        <div class="flex-1 min-w-0">
                            <!-- Row 1: Partner Name + Time -->
                            <div class="flex items-baseline justify-between gap-2">
                                <div class="flex items-center gap-2 min-w-0">
                                    <h3
                                        :class="[
                                            'text-sm truncate transition group-hover:text-[#355982]',
                                            chat.unread_count > 0 ? 'font-black text-slate-900' : 'font-bold text-slate-800'
                                        ]"
                                    >
                                        {{ chat.partner_name }}
                                    </h3>
                                    <span
                                        v-if="chat.total_sessions > 1"
                                        class="px-1.5 py-0.2 rounded-full bg-slate-100 text-slate-600 text-[10px] font-bold shrink-0 border border-slate-200/70"
                                        :title="chat.total_sessions + ' riwayat sesi bimbingan'"
                                    >
                                        {{ chat.total_sessions }} sesi
                                    </span>
                                </div>
                                <span
                                    :class="[
                                        'text-[11px] whitespace-nowrap shrink-0',
                                        chat.unread_count > 0 ? 'font-bold text-[#355982]' : 'text-slate-400'
                                    ]"
                                >
                                    {{ chat.last_message_at }}
                                </span>
                            </div>

                            <!-- Row 2: Subject Badge + Status + Subtext -->
                            <div class="flex items-center gap-1.5 mt-0.5 mb-1 text-xs flex-wrap">
                                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-[#355982] text-[10px] font-extrabold truncate max-w-[140px] sm:max-w-xs">
                                    {{ chat.subject_name }}
                                </span>
                                <span
                                    v-if="chat.status"
                                    :class="[
                                        'px-1.5 py-0.2 rounded text-[9px] font-bold uppercase shrink-0',
                                        chat.status === 'CONFIRMED' || chat.status === 'PAID' ? 'bg-emerald-50 text-emerald-700' :
                                        chat.status === 'IN_PROGRESS' || chat.status === 'CHECKED_IN' ? 'bg-blue-50 text-blue-700' :
                                        chat.status === 'COMPLETED' ? 'bg-slate-100 text-slate-600' :
                                        chat.status === 'CANCELLED' ? 'bg-rose-50 text-rose-600' :
                                        'bg-amber-50 text-amber-700'
                                    ]"
                                >
                                    {{ chat.status }}
                                </span>
                                <span v-if="chat.partner_subtext" class="text-slate-400 text-[11px] truncate">
                                    • {{ chat.partner_subtext }}
                                </span>
                            </div>

                            <!-- Row 3: Last Message Snippet + Unread Counter -->
                            <div class="flex items-center justify-between gap-3">
                                <p
                                    :class="[
                                        'text-xs truncate flex items-center gap-1',
                                        chat.unread_count > 0 ? 'font-bold text-slate-900' : 'text-slate-500'
                                    ]"
                                >
                                    <!-- Double check if sent by me -->
                                    <span v-if="chat.last_message_mine" class="text-[#355982] font-black text-xs inline-block">
                                        ✓✓
                                    </span>
                                    <template v-if="chat.last_message && chat.last_message.includes('📷')">
                                        <span class="inline-flex items-center gap-1 font-semibold text-[#355982]">
                                            <span class="text-xs">📷</span>
                                            <span class="truncate">{{ chat.last_message.replace('📷', '').trim() || 'Foto' }}</span>
                                        </span>
                                    </template>
                                    <span v-else class="truncate">{{ chat.last_message }}</span>
                                </p>

                                <span
                                    v-if="chat.unread_count > 0"
                                    class="shrink-0 min-w-[20px] h-5 px-1.5 rounded-full bg-[#355982] text-white text-[11px] font-black flex items-center justify-center shadow-xs"
                                >
                                    {{ chat.unread_count }}
                                </span>
                            </div>
                        </div>

                        <!-- Right Chevron -->
                        <div class="text-slate-300 group-hover:text-[#355982] group-hover:translate-x-0.5 transition hidden sm:block shrink-0">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                            </svg>
                        </div>
                    </Link>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
