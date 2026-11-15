<script setup>
import { ref, watch, onMounted, onUnmounted } from 'vue';
import { usePage, router } from '@inertiajs/vue3';
import axios from 'axios';

const page = usePage();
const isOpen = ref(false);
const notifications = ref([]);
const unreadCount = ref(page.props.unread_notifications_count || 0);
const isLoading = ref(false);

const dropdownRef = ref(null);

watch(
    () => page.props.unread_notifications_count,
    (newVal) => {
        if (newVal !== undefined && newVal !== null) {
            unreadCount.value = newVal;
        }
    }
);

const toggleDropdown = async () => {
    isOpen.value = !isOpen.value;
    if (isOpen.value) {
        await fetchNotifications();
    }
};

const fetchNotifications = async () => {
    isLoading.value = true;
    try {
        const response = await axios.get(route('notifications.index'));
        const data = response.data;
        notifications.value = Array.isArray(data) ? data : (data.notifications || []);
        if (data && typeof data.unread_count === 'number') {
            unreadCount.value = data.unread_count;
        }
    } catch (error) {
        console.error('Failed to fetch notifications:', error);
    } finally {
        isLoading.value = false;
    }
};

const markAllAsRead = async () => {
    try {
        await axios.post(route('notifications.read_all'));
        unreadCount.value = 0;
        notifications.value = notifications.value.map(item => ({
            ...item,
            read_at: item.read_at || new Date().toISOString()
        }));
    } catch (error) {
        console.error('Failed to mark all notifications as read:', error);
    }
};

const handleNotificationClick = async (item) => {
    if (!item.read_at) {
        item.read_at = new Date().toISOString();
        unreadCount.value = Math.max(0, unreadCount.value - 1);
        try {
            await axios.post(route('notifications.read', item.id));
        } catch (error) {
            console.error('Failed to mark notification as read:', error);
        }
    }

    isOpen.value = false;

    if (item.data && item.data.action_url) {
        let targetUrl = item.data.action_url;
        if (targetUrl.startsWith('/student/booking/')) {
            targetUrl = targetUrl.replace('/student/booking/', '/booking/');
        }
        router.visit(targetUrl);
    }
};

const getCategoryType = (item) => {
    const rawCategory = (
        (item.data?.category || '') + ' ' +
        (item.type || '') + ' ' +
        (item.data?.type || '') + ' ' +
        (item.data?.title || '')
    ).toLowerCase();

    if (rawCategory.includes('booking') || rawCategory.includes('jadwal') || rawCategory.includes('schedule') || rawCategory.includes('sesi')) {
        return 'booking';
    }
    if (rawCategory.includes('payout') || rawCategory.includes('wallet') || rawCategory.includes('dompet') || rawCategory.includes('payment') || rawCategory.includes('transaksi') || rawCategory.includes('bayar')) {
        return 'wallet';
    }
    if (rawCategory.includes('dispute') || rawCategory.includes('sengketa') || rawCategory.includes('komplain') || rawCategory.includes('warning') || rawCategory.includes('alert')) {
        return 'alert';
    }
    return 'general';
};

const formatTime = (item) => {
    if (item.formatted_created_at) {
        return item.formatted_created_at;
    }
    if (!item.created_at) return '';
    try {
        const date = new Date(item.created_at);
        const now = new Date();
        const diffSeconds = Math.floor((now - date) / 1000);

        if (diffSeconds < 60) return 'Baru saja';
        if (diffSeconds < 3600) return `${Math.floor(diffSeconds / 60)}m lalu`;
        if (diffSeconds < 86400) return `${Math.floor(diffSeconds / 3600)}j lalu`;
        if (diffSeconds < 86400 * 7) return `${Math.floor(diffSeconds / 86400)}h lalu`;
        return date.toLocaleDateString('id-ID', { day: 'numeric', month: 'short' });
    } catch {
        return '';
    }
};

const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div class="relative inline-block text-left" ref="dropdownRef">
        <!-- Bell Trigger Button -->
        <button
            type="button"
            @click="toggleDropdown"
            class="relative inline-flex items-center justify-center p-2 rounded-xl text-slate-600 hover:text-[#355982] hover:bg-slate-100 transition focus:outline-none focus:ring-2 focus:ring-[#355982]/20"
            aria-label="Notifikasi"
            :aria-expanded="isOpen"
        >
            <!-- Bell Icon SVG -->
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
            </svg>

            <!-- Sleek / Animated Red Badge -->
            <span
                v-if="unreadCount > 0"
                class="absolute -top-0.5 -right-0.5 flex h-4 min-w-[16px] px-1 items-center justify-center rounded-full bg-rose-500 text-[10px] font-bold text-white shadow-xs ring-2 ring-white"
            >
                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-rose-400 opacity-75"></span>
                <span class="relative">{{ unreadCount > 99 ? '99+' : unreadCount }}</span>
            </span>
        </button>

        <!-- Dropdown Popover -->
        <transition
            enter-active-class="transition ease-out duration-200"
            enter-from-class="transform opacity-0 scale-95"
            enter-to-class="transform opacity-100 scale-100"
            leave-active-class="transition ease-in duration-150"
            leave-from-class="transform opacity-100 scale-100"
            leave-to-class="transform opacity-0 scale-95"
        >
            <div
                v-if="isOpen"
                class="absolute right-0 mt-2 w-80 sm:w-96 max-w-[calc(100vw-2rem)] bg-white rounded-2xl shadow-xl border border-slate-200/90 py-1 z-50 overflow-hidden"
            >
                <!-- Popover Header -->
                <div class="px-4 py-3 border-b border-slate-100 flex items-center justify-between bg-slate-50/70">
                    <div class="flex items-center gap-2">
                        <span class="font-extrabold text-slate-800 text-sm">Notifikasi</span>
                        <span
                            v-if="unreadCount > 0"
                            class="px-2 py-0.5 bg-rose-100 text-rose-700 text-[10px] font-bold rounded-full"
                        >
                            {{ unreadCount }} belum dibaca
                        </span>
                    </div>
                    <button
                        v-if="unreadCount > 0"
                        type="button"
                        @click="markAllAsRead"
                        class="text-xs font-semibold text-[#355982] hover:text-[#284464] hover:underline transition"
                    >
                        Tandai Semua Dibaca
                    </button>
                </div>

                <!-- Notification List (max height 360px) -->
                <div class="max-h-[360px] overflow-y-auto divide-y divide-slate-100">
                    <!-- Loading state -->
                    <div v-if="isLoading && notifications.length === 0" class="py-10 text-center text-xs text-slate-400">
                        <svg class="animate-spin h-5 w-5 mx-auto mb-2 text-[#355982]" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                        </svg>
                        Memuat notifikasi...
                    </div>

                    <!-- Items list -->
                    <template v-else-if="notifications.length > 0">
                        <div
                            v-for="item in notifications"
                            :key="item.id"
                            @click="handleNotificationClick(item)"
                            :class="[
                                'p-3.5 flex items-start gap-3 cursor-pointer transition select-none text-left',
                                !item.read_at ? 'bg-blue-50/60 hover:bg-blue-50/90' : 'bg-white hover:bg-slate-50'
                            ]"
                        >
                            <!-- Category Icon Badge (Heroicons SVG) -->
                            <div
                                :class="[
                                    'w-9 h-9 rounded-xl border flex items-center justify-center shrink-0 shadow-2xs',
                                    getCategoryType(item) === 'booking' ? 'bg-blue-50 border-blue-200/80 text-[#355982]' :
                                    getCategoryType(item) === 'wallet' ? 'bg-emerald-50 border-emerald-200/80 text-emerald-600' :
                                    getCategoryType(item) === 'alert' ? 'bg-rose-50 border-rose-200/80 text-rose-600' :
                                    'bg-slate-100 border-slate-200/80 text-slate-600'
                                ]"
                            >
                                <svg v-if="getCategoryType(item) === 'booking'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 0 1 2.25-2.25h13.5A2.25 2.25 0 0 1 21 7.5v11.25m-18 0A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75m-18 0v-7.5A2.25 2.25 0 0 1 5.25 9h13.5A2.25 2.25 0 0 1 21 11.25v7.5" />
                                </svg>
                                <svg v-else-if="getCategoryType(item) === 'wallet'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 8.25h19.5M2.25 9h19.5m-16.5 5.25h6m-6 2.25h3m-3.75 3h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15A2.25 2.25 0 0 0 2.25 6.75v10.5A2.25 2.25 0 0 0 4.5 19.5Z" />
                                </svg>
                                <svg v-else-if="getCategoryType(item) === 'alert'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126ZM12 15.75h.007v.008H12v-.008Z" />
                                </svg>
                                <svg v-else class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" />
                                </svg>
                            </div>

                            <!-- Text Content -->
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-1 mb-0.5">
                                    <p class="text-xs font-bold text-slate-800 truncate">
                                        {{ item.data?.title || 'Notifikasi' }}
                                    </p>
                                    <span class="text-[10px] text-slate-400 shrink-0">
                                        {{ formatTime(item) }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-600 line-clamp-2 leading-relaxed">
                                    {{ item.data?.message || item.data?.description || item.data?.body || '' }}
                                </p>
                            </div>

                            <!-- Unread Dot Indicator -->
                            <div v-if="!item.read_at" class="shrink-0 self-center">
                                <span class="block w-2 h-2 rounded-full bg-[#355982] ring-2 ring-blue-100"></span>
                            </div>
                        </div>
                    </template>

                    <!-- Empty State -->
                    <div v-else class="py-12 px-4 text-center">
                        <div class="w-12 h-12 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3 text-slate-400">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.75" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                            </svg>
                        </div>
                        <p class="text-xs font-bold text-slate-700">Belum ada notifikasi baru</p>
                        <p class="text-[11px] text-slate-400 mt-0.5">Semua pembaruan aktivitas akan muncul di sini</p>
                    </div>
                </div>
            </div>
        </transition>
    </div>
</template>
