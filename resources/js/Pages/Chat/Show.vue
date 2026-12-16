<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue';
import axios from 'axios';
import { ensureEcho } from '@/echo';

defineOptions({ layout: AuthenticatedLayout });

const props = defineProps({
    bookingId: String,
    booking: {
        type: Object,
        default: () => ({}),
    },
    messages: {
        type: Array,
        default: () => [],
    },
    partnerName: {
        type: String,
        default: 'Partner',
    },
    partnerAvatarUrl: {
        type: String,
        default: null,
    },
    partnerSubtext: {
        type: String,
        default: '',
    },
    currentUserId: String,
    sessions: {
        type: Array,
        default: () => [],
    },
    totalSessions: {
        type: Number,
        default: 1,
    },
    isTutor: {
        type: Boolean,
        default: false,
    },
    partnerIsOnline: {
        type: Boolean,
        default: false,
    },
    partnerLastSeen: {
        type: String,
        default: 'Offline',
    },
});

const currentPartnerIsOnline = ref(props.partnerIsOnline);
const currentPartnerLastSeen = ref(props.partnerLastSeen);
let partnerStatusInterval = null;

const refreshPartnerStatus = async () => {
    try {
        const res = await axios.get(route('chat.partner_status', props.bookingId));
        if (res.data) {
            currentPartnerIsOnline.value = Boolean(res.data.is_online);
            currentPartnerLastSeen.value = res.data.last_seen || 'Offline';
        }
    } catch (e) {
        // silent fail
    }
};

const inputMessage = ref('');
const isSending = ref(false);
const showSessionBanner = ref(true);
const chatContainer = ref(null);
const localMessages = ref([...props.messages]);

const activeOtherSessions = computed(() => {
    return (props.sessions || []).filter(
        (s) => !['CANCELLED', 'COMPLETED'].includes(s.status) && s.id !== props.booking?.id
    );
});

// Image attachment & preview states
const selectedFile = ref(null);
const filePreviewUrl = ref(null);
const isUploading = ref(false);
const lightboxImage = ref(null);
const fileInput = ref(null);

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
};

const showAttachMenu = ref(false);

const toggleAttachMenu = () => {
    if (!props.isTutor && props.booking.learning_address) {
        showAttachMenu.value = !showAttachMenu.value;
    } else {
        triggerFileInput();
    }
};

const selectAttachPhoto = () => {
    showAttachMenu.value = false;
    triggerFileInput();
};

const selectAttachAddress = () => {
    showAttachMenu.value = false;
    shareAddress();
};

const triggerFileInput = () => {
    if (fileInput.value) {
        fileInput.value.click();
    }
};

const formatFileSize = (bytes) => {
    if (!bytes && bytes !== 0) return '';
    if (bytes < 1024 * 1024) {
        return (bytes / 1024).toFixed(1) + ' KB';
    }
    return (bytes / (1024 * 1024)).toFixed(1) + ' MB';
};

const getBookingStatusLabel = (status) => {
    const map = {
        'PENDING_PAYMENT': 'Menunggu Pembayaran',
        'PAID': 'Lunas',
        'PENDING_CONFIRMATION': 'Menunggu Konfirmasi',
        'CONFIRMED': 'Terkonfirmasi',
        'CHECKED_IN': 'Sesi Berjalan',
        'IN_PROGRESS': 'Berlangsung',
        'COMPLETED': 'Selesai',
        'CANCELLED': 'Dibatalkan',
        'DISPUTED': 'Komplain',
    };
    return map[status] || status;
};

const getBookingStatusBadge = (status) => {
    switch (status) {
        case 'COMPLETED':
            return 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
        case 'IN_PROGRESS':
        case 'CHECKED_IN':
        case 'CONFIRMED':
            return 'bg-blue-50 text-[#355982] border-blue-200/80';
        case 'PAID':
            return 'bg-cyan-50 text-cyan-700 border-cyan-200/80';
        case 'PENDING_PAYMENT':
        case 'PENDING_CONFIRMATION':
            return 'bg-amber-50 text-amber-700 border-amber-200/80';
        case 'CANCELLED':
        case 'DISPUTED':
            return 'bg-rose-50 text-rose-700 border-rose-200/80';
        default:
            return 'bg-slate-100 text-slate-700 border-slate-200';
    }
};

const processFile = (file) => {
    if (!file) return;
    if (!file.type.startsWith('image/')) {
        alert('Hanya file gambar (JPEG, PNG, WEBP, GIF) yang diperbolehkan.');
        return;
    }
    if (file.size > 10 * 1024 * 1024) {
        alert('Ukuran file maksimal adalah 10MB.');
        return;
    }
    if (filePreviewUrl.value) {
        URL.revokeObjectURL(filePreviewUrl.value);
    }
    selectedFile.value = file;
    filePreviewUrl.value = URL.createObjectURL(file);
};

const handleFileSelect = (e) => {
    const file = e.target?.files?.[0];
    if (file) {
        processFile(file);
    }
};

const clearSelectedFile = () => {
    if (filePreviewUrl.value) {
        URL.revokeObjectURL(filePreviewUrl.value);
    }
    selectedFile.value = null;
    filePreviewUrl.value = null;
    if (fileInput.value) {
        fileInput.value.value = '';
    }
};

const openLightbox = (url) => {
    if (!url) return;
    lightboxImage.value = url;
};

const closeLightbox = () => {
    lightboxImage.value = null;
};

// Clipboard paste handler
const handlePaste = (e) => {
    const items = e.clipboardData?.items;
    if (!items) return;
    for (const item of items) {
        if (item.type && item.type.startsWith('image/')) {
            const file = item.getAsFile();
            if (file) {
                e.preventDefault();
                processFile(file);
                break;
            }
        }
    }
};

const handleKeydownGlobal = (e) => {
    if (e.key === 'Escape' && lightboxImage.value) {
        closeLightbox();
    }
};

const formatMessage = (text) => {
    if (!text) return '';
    const escaped = text
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
    const urlRegex = /(https?:\/\/[^\s]+)/g;
    return escaped.replace(urlRegex, (url) => {
        return `<a href="${url}" target="_blank" rel="noopener noreferrer" class="underline font-semibold hover:opacity-80 break-all">${url}</a>`;
    });
};

const shouldShowDateDivider = (index) => {
    if (index === 0) return true;
    const currentMsg = localMessages.value[index];
    const prevMsg = localMessages.value[index - 1];

    if (!currentMsg?.created_at || !prevMsg?.created_at) return false;

    const d1 = new Date(currentMsg.created_at);
    const d2 = new Date(prevMsg.created_at);

    return (
        d1.getFullYear() !== d2.getFullYear() ||
        d1.getMonth() !== d2.getMonth() ||
        d1.getDate() !== d2.getDate()
    );
};

const getDateDividerLabel = (dateStr) => {
    if (!dateStr) return 'Hari Ini';
    const d = new Date(dateStr);
    const today = new Date();
    const yesterday = new Date();
    yesterday.setDate(today.getDate() - 1);

    const isSameDay = (a, b) =>
        a.getFullYear() === b.getFullYear() &&
        a.getMonth() === b.getMonth() &&
        a.getDate() === b.getDate();

    if (isSameDay(d, today)) {
        return 'Hari Ini';
    }
    if (isSameDay(d, yesterday)) {
        return 'Kemarin';
    }

    const days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    const months = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    const dayName = days[d.getDay()] || '';
    const dateNum = d.getDate();
    const monthName = months[d.getMonth()] || '';
    const year = d.getFullYear();

    if (year === today.getFullYear()) {
        return `${dayName}, ${dateNum} ${monthName}`;
    }

    return `${dayName}, ${dateNum} ${monthName} ${year}`;
};

const sendMessage = (customText = null) => {
    const text = typeof customText === 'string' ? customText.trim() : inputMessage.value.trim();
    const file = typeof customText === 'string' ? null : selectedFile.value;

    if ((!text && !file) || isSending.value) return;

    isSending.value = true;
    isUploading.value = !!file;

    // Optimistic message
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const tempId = 'temp-' + Date.now();
    const previewUrlSnapshot = filePreviewUrl.value;

    const tempMsg = {
        id: tempId,
        booking_id: props.bookingId,
        sender_id: props.currentUserId,
        message: text,
        attachment_url: previewUrlSnapshot || null,
        formatted_time: `${hours}:${minutes}`,
        created_at: now.toISOString(),
        is_read: false,
    };

    localMessages.value.push(tempMsg);
    if (typeof customText !== 'string') {
        inputMessage.value = '';
        selectedFile.value = null;
        filePreviewUrl.value = null;
        if (fileInput.value) {
            fileInput.value.value = '';
        }
    }
    scrollToBottom();

    // Prepare payload
    let payload;
    let config = {};

    if (file) {
        const formData = new FormData();
        if (text) formData.append('message', text);
        formData.append('attachment', file);
        payload = formData;
        config = {
            headers: {
                'Content-Type': 'multipart/form-data',
            },
        };
    } else {
        payload = { message: text };
    }

    axios.post(route('chat.store', props.bookingId), payload, config)
        .then(response => {
            if (response.data && response.data.message) {
                // If the optimistic message used an object URL, revoke it
                if (previewUrlSnapshot && previewUrlSnapshot.startsWith('blob:')) {
                    URL.revokeObjectURL(previewUrlSnapshot);
                }
                // Replace temp message with server saved message
                const idx = localMessages.value.findIndex(m => m.id === tempId);
                if (idx !== -1) {
                    localMessages.value[idx] = response.data.message;
                }
            }
        })
        .catch(err => {
            console.error('Failed to send message:', err);
            // Remove optimistic message on error
            localMessages.value = localMessages.value.filter(m => m.id !== tempId);
            inputMessage.value = text;
            if (file) {
                selectedFile.value = file;
                filePreviewUrl.value = previewUrlSnapshot;
            }
            alert('Gagal mengirim pesan. Silakan coba kembali.');
        })
        .finally(() => {
            isSending.value = false;
            isUploading.value = false;
            scrollToBottom();
        });
};

// Handle Enter to send, Shift+Enter for newline
const handleKeydown = (e) => {
    if (e.key === 'Enter' && !e.shiftKey) {
        e.preventDefault();
        sendMessage();
    }
};

const shareAddress = () => {
    if (isSending.value) return;
    if (!props.booking.learning_address) {
        alert('Alamat belajar belum diatur pada data pesanan ini.');
        return;
    }

    if (!confirm('Kirim info alamat dan lokasi belajar Anda ke tentor?')) {
        return;
    }

    let text = `Lokasi Belajar Tatap Muka:\n${props.booking.learning_address}`;
    if (props.booking.district_name && !props.booking.learning_address.toLowerCase().includes(props.booking.district_name.toLowerCase())) {
        text += ` (Kec. ${props.booking.district_name})`;
    }
    if (props.booking.address_notes) {
        text += `\nPatokan: ${props.booking.address_notes}`;
    }
    if (props.booking.gmaps_link) {
        text += `\nGoogle Maps: ${props.booking.gmaps_link}`;
    }

    sendMessage(text);
};

let isDestroyed = false;

onMounted(async () => {
    scrollToBottom();
    window.addEventListener('paste', handlePaste);
    window.addEventListener('keydown', handleKeydownGlobal);

    // Cek status online lawan bicara secara berkala (setiap 30 detik)
    partnerStatusInterval = setInterval(refreshPartnerStatus, 30000);

    const echo = await ensureEcho();
    if (!isDestroyed && echo) {
        echo.private(`chat.${props.bookingId}`)
            .listen('MessageSent', (e) => {
                if (e.chatMessage && e.chatMessage.sender_id !== props.currentUserId) {
                    // Check if already in list
                    const exists = localMessages.value.some(m => m.id === e.chatMessage.id);
                    if (!exists) {
                        localMessages.value.push(e.chatMessage);
                        scrollToBottom();
                    }
                }
            });
    }
});

onUnmounted(() => {
    isDestroyed = true;
    window.removeEventListener('paste', handlePaste);
    window.removeEventListener('keydown', handleKeydownGlobal);
    if (partnerStatusInterval) {
        clearInterval(partnerStatusInterval);
    }
    if (filePreviewUrl.value) {
        URL.revokeObjectURL(filePreviewUrl.value);
    }
    if (window.Echo) {
        window.Echo.leave(`chat.${props.bookingId}`);
    }
});
</script>

<template>
    <Head :title="`Obrolan - ${partnerName}`" />

    <div class="h-full w-full bg-[#F8FAFC] flex flex-col overflow-hidden sm:p-4">
            <div class="max-w-3xl w-full mx-auto flex-1 flex flex-col min-h-0 bg-white sm:rounded-2xl shadow-sm border-x sm:border border-slate-200 overflow-hidden">
                <!-- Top Navigation Bar (Fixed Top) -->
                <div class="px-4 py-3 bg-white border-b border-slate-100 flex items-center justify-between gap-3 shrink-0 z-10">
                    <div class="flex items-center gap-3 min-w-0">
                        <Link
                            :href="route('chats.index')"
                            class="p-2 -ml-2 rounded-full hover:bg-slate-100 text-slate-600 transition shrink-0"
                            title="Kembali ke Daftar Pesan"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>

                        <div class="relative shrink-0">
                            <UserAvatar
                                :src="partnerAvatarUrl"
                                :name="partnerName"
                                size="sm"
                                class="ring-2 ring-slate-100"
                            />
                            <!-- Real Online Indicator Dot -->
                            <span
                                :class="currentPartnerIsOnline ? 'bg-emerald-500' : 'bg-slate-300'"
                                class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full ring-2 ring-white block transition-colors duration-300"
                                :title="currentPartnerIsOnline ? 'Online' : currentPartnerLastSeen"
                            ></span>
                        </div>

                        <div class="min-w-0">
                            <h2 class="text-sm font-bold text-slate-900 truncate">
                                {{ partnerName }}
                            </h2>
                            <p class="text-[11px] text-slate-500 truncate flex items-center gap-1.5">
                                <span
                                    v-if="currentPartnerIsOnline"
                                    class="text-emerald-600 font-bold flex items-center gap-1"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 inline-block animate-pulse"></span>
                                    Online
                                </span>
                                <span
                                    v-else
                                    class="text-slate-400 font-medium flex items-center gap-1"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full bg-slate-300 inline-block"></span>
                                    {{ currentPartnerLastSeen || 'Offline' }}
                                </span>
                                <span v-if="partnerSubtext" class="text-slate-400 font-normal truncate">• {{ partnerSubtext }}</span>
                            </p>
                        </div>
                    </div>

                    <!-- Header Right Actions -->
                    <div class="flex items-center gap-1.5 shrink-0">
                        <button
                            type="button"
                            @click="showSessionBanner = !showSessionBanner"
                            :class="[
                                'px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1.5 cursor-pointer',
                                showSessionBanner
                                    ? 'bg-blue-50 text-[#355982] border border-blue-200/60'
                                    : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                            ]"
                            title="Tampilkan Info Sesi"
                        >
                            <svg class="w-3.5 h-3.5 text-slate-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                            </svg>
                            <span class="hidden sm:inline">Info Sesi</span>
                        </button>
                    </div>
                </div>

                <!-- Collapsible Session Banner (Figma ATM) -->
                <transition
                    enter-active-class="transition duration-200 ease-out"
                    enter-from-class="transform -translate-y-2 opacity-0"
                    enter-to-class="transform translate-y-0 opacity-100"
                    leave-active-class="transition duration-150 ease-in"
                    leave-from-class="transform translate-y-0 opacity-100"
                    leave-to-class="transform -translate-y-2 opacity-0"
                >
                    <div
                        v-if="showSessionBanner && booking.id"
                        class="bg-white border-b border-slate-200/80 px-3 py-2 shrink-0"
                    >
                        <div class="flex items-center gap-2">
                            <!-- Info: Subject, Code, Schedule & Location -->
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="font-extrabold text-slate-900 text-xs truncate">
                                        {{ booking.subject_name }}
                                    </span>
                                    <span class="font-mono text-[10px] font-semibold text-slate-500 shrink-0">
                                        #{{ booking.booking_code }}
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">
                                    {{ booking.scheduled_date }} • {{ booking.start_time }} - {{ booking.end_time }} WIB
                                    <template v-if="booking.learning_address || booking.district_name">
                                        <span class="text-slate-300"> • </span>{{ booking.learning_address || ('Kec. ' + booking.district_name) }}
                                    </template>
                                    <a
                                        v-if="booking.gmaps_link"
                                        :href="booking.gmaps_link"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="text-[#355982] hover:text-[#284464] font-bold underline ml-1"
                                    >
                                        Maps
                                    </a>
                                </div>
                            </div>

                            <!-- Right: Status & Detail -->
                            <span :class="['px-2 py-0.5 rounded-full text-[10px] font-bold border shrink-0', getBookingStatusBadge(booking.status)]">
                                {{ getBookingStatusLabel(booking.status) }}
                            </span>
                            <Link
                                :href="route('student.booking.show', booking.id)"
                                class="px-2.5 py-1 rounded-lg bg-[#355982] hover:bg-[#284464] text-white font-bold text-[10px] transition shrink-0"
                            >
                                Detail
                            </Link>
                        </div>

                        <!-- Other sessions -->
                        <div v-if="activeOtherSessions.length > 0" class="flex items-center gap-1.5 pt-1.5 mt-1.5 border-t border-slate-100 overflow-x-auto no-scrollbar">
                            <span class="text-[10px] font-bold text-slate-400 shrink-0">Sesi lain:</span>
                            <Link
                                v-for="s in activeOtherSessions"
                                :key="s.id"
                                :href="route('chat.show', s.id)"
                                class="px-2 py-0.5 rounded-md text-[10px] font-bold whitespace-nowrap transition border bg-slate-50 border-slate-200 text-slate-600 hover:bg-slate-100"
                                :title="s.subject_name"
                            >
                                #{{ s.booking_code }} ({{ getBookingStatusLabel(s.status) }})
                            </Link>
                        </div>
                    </div>
                </transition>

                <!-- Messages Scroll Area (Only This Area Scrolls) -->
                <div
                    ref="chatContainer"
                    class="flex-1 min-h-0 overflow-y-auto overscroll-contain p-4 sm:p-5 space-y-3.5 bg-slate-50/70"
                >
                    <!-- Empty Messages State -->
                    <div
                        v-if="localMessages.length === 0"
                        class="h-full flex flex-col items-center justify-center text-center p-6"
                    >
                        <div class="w-14 h-14 rounded-2xl bg-blue-50 text-[#355982] flex items-center justify-center mb-3">
                            <svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                            </svg>
                        </div>
                        <h4 class="text-sm font-bold text-slate-800">Mulai Percakapan</h4>
                        <p class="text-xs text-slate-500 max-w-xs mt-1">
                            Kirim pesan pertama untuk menyapa {{ partnerName }} dan mengoordinasikan jadwal bimbingan tatap muka.
                        </p>
                    </div>

                    <!-- Message Bubbles with Date Dividers -->
                    <template v-for="(msg, index) in localMessages" :key="msg.id || index">
                        <!-- Date Separator Divider -->
                        <div
                            v-if="shouldShowDateDivider(index)"
                            class="flex items-center justify-center my-3 select-none"
                        >
                            <span class="px-3 py-1 rounded-lg text-[10px] font-semibold bg-white text-slate-500 shadow-2xs border border-slate-200/80 tracking-wide">
                                {{ getDateDividerLabel(msg.created_at) }}
                            </span>
                        </div>

                        <!-- Message Bubble -->
                        <div
                            :class="[
                                'flex w-full',
                                msg.sender_id === currentUserId ? 'justify-end' : 'justify-start'
                            ]"
                        >
                            <div
                                :class="[
                                    'max-w-[82%] sm:max-w-[70%] rounded-2xl px-4 py-2.5 text-xs sm:text-sm shadow-xs transition duration-150',
                                    msg.sender_id === currentUserId
                                        ? 'bg-[#355982] text-white rounded-br-xs'
                                        : 'bg-white border border-slate-200/90 text-slate-900 rounded-bl-xs'
                                ]"
                            >
                                <!-- Attachment Image if present -->
                                <div v-if="msg.attachment_url" class="my-1">
                                    <img
                                        :src="msg.attachment_url"
                                        alt="Foto Soal / Catatan"
                                        class="rounded-xl max-h-64 sm:max-h-80 w-auto object-cover cursor-pointer hover:opacity-95 transition"
                                        @click="openLightbox(msg.attachment_url)"
                                        loading="lazy"
                                    />
                                </div>

                                <!-- Text message underneath if msg.message -->
                                <p v-if="msg.message" v-html="formatMessage(msg.message)" class="whitespace-pre-wrap break-words leading-relaxed"></p>

                                <div
                                    :class="[
                                        'mt-1 flex items-center justify-end gap-1 text-[10px]',
                                        msg.sender_id === currentUserId ? 'text-blue-100' : 'text-slate-400'
                                    ]"
                                >
                                    <span>{{ msg.formatted_time || '' }}</span>
                                    <span v-if="msg.sender_id === currentUserId" class="font-bold text-[11px]">
                                        {{ msg.is_read ? '✓✓' : '✓' }}
                                    </span>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Live Attachment Preview Bar -->
                <div
                    v-if="selectedFile && filePreviewUrl"
                    class="px-4 py-2.5 bg-slate-50 border-t border-slate-200/80 flex items-center justify-between gap-3 shrink-0"
                >
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="relative shrink-0 w-12 h-12 rounded-xl overflow-hidden border border-slate-200 bg-white">
                            <img
                                :src="filePreviewUrl"
                                alt="Preview lampiran"
                                class="w-full h-full object-cover cursor-pointer"
                                @click="openLightbox(filePreviewUrl)"
                            />
                        </div>
                        <div class="min-w-0">
                            <div class="flex items-center gap-1.5">
                                <svg class="w-4 h-4 text-[#355982] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <p class="text-xs font-bold text-slate-800 truncate max-w-[180px] sm:max-w-xs">
                                    {{ selectedFile.name }}
                                </p>
                            </div>
                            <p class="text-[11px] text-slate-500 font-medium">
                                {{ formatFileSize(selectedFile.size) }}
                                <span v-if="isUploading" class="text-[#355982] ml-1 font-semibold">• Mengunggah...</span>
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="clearSelectedFile"
                        :disabled="isSending"
                        class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-bold transition flex items-center gap-1 shrink-0 cursor-pointer disabled:opacity-50"
                        title="Batalkan lampiran gambar"
                    >
                        <span>✕</span>
                        <span>Batalkan</span>
                    </button>
                </div>

                <!-- Message Input Bar (Figma ATM) -->
                <div class="p-3 sm:p-4 bg-white border-t border-slate-100 shrink-0">
                    <!-- Hidden file input for image attachment -->
                    <input
                        type="file"
                        ref="fileInput"
                        accept="image/*"
                        @change="handleFileSelect"
                        class="hidden"
                    />

                    <!-- Backdrop for attachment popover -->
                    <div
                        v-if="showAttachMenu"
                        class="fixed inset-0 z-30"
                        @click="showAttachMenu = false"
                    ></div>

                    <form @submit.prevent="sendMessage()" class="flex items-center gap-2 relative">
                        <!-- Popover Menu Anchor & Attachment Button -->
                        <div class="relative shrink-0">
                            <!-- Popover Menu Options -->
                            <div
                                v-if="showAttachMenu"
                                class="absolute bottom-14 left-0 z-40 bg-white rounded-2xl shadow-xl border border-slate-200/90 p-1.5 min-w-[210px] flex flex-col gap-1"
                            >
                                <!-- Option 1: Foto Soal -->
                                <button
                                    type="button"
                                    @click="selectAttachPhoto"
                                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-50 transition text-left cursor-pointer group"
                                >
                                    <div class="w-8 h-8 rounded-lg bg-blue-50 text-[#355982] flex items-center justify-center shrink-0 group-hover:bg-[#355982] group-hover:text-white transition">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 leading-tight">Foto Soal</p>
                                        <p class="text-[10px] text-slate-500">Kamera atau galeri</p>
                                    </div>
                                </button>

                                <!-- Option 2: Alamat Belajar -->
                                <button
                                    v-if="!isTutor && booking.learning_address"
                                    type="button"
                                    @click="selectAttachAddress"
                                    class="w-full flex items-center gap-2.5 px-3 py-2 rounded-xl hover:bg-slate-50 transition text-left cursor-pointer group"
                                >
                                    <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 group-hover:bg-emerald-600 group-hover:text-white transition">
                                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                    </div>
                                    <div class="min-w-0">
                                        <p class="text-xs font-bold text-slate-900 leading-tight">Alamat Belajar</p>
                                        <p class="text-[10px] text-slate-500">Lokasi & link Maps</p>
                                    </div>
                                </button>
                            </div>

                            <!-- Single Combined Attachment Button -->
                            <button
                                type="button"
                                @click="toggleAttachMenu"
                                :disabled="isSending"
                                :class="[
                                    'w-11 h-11 rounded-2xl flex items-center justify-center transition shadow-xs cursor-pointer shrink-0 disabled:opacity-40 disabled:cursor-not-allowed',
                                    showAttachMenu
                                        ? 'bg-[#355982] text-white shadow-md'
                                        : 'bg-slate-100 hover:bg-slate-200 text-slate-600 hover:text-[#355982]'
                                ]"
                                title="Lampiran / Pilihan"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                            </button>
                        </div>

                        <input
                            type="text"
                            v-model="inputMessage"
                            @keydown="handleKeydown"
                            @paste="handlePaste"
                            placeholder="Ketik pesan atau tempel foto soal..."
                            autocomplete="off"
                            :disabled="isSending"
                            class="flex-1 py-3 px-4 rounded-2xl border-slate-200 bg-slate-50 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#355982] focus:ring focus:ring-[#355982]/20 transition"
                        />

                        <button
                            type="submit"
                            :disabled="(!inputMessage.trim() && !selectedFile) || isSending"
                            class="w-11 h-11 rounded-2xl bg-[#355982] text-white flex items-center justify-center hover:bg-[#284464] disabled:opacity-40 disabled:cursor-not-allowed transition shadow-xs cursor-pointer shrink-0"
                            :title="isSending ? 'Mengirim...' : 'Kirim Pesan'"
                        >
                            <svg v-if="!isSending" class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" />
                            </svg>
                            <svg v-else class="animate-spin w-5 h-5 text-white" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8H4z"></path>
                            </svg>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Fullscreen Lightbox Modal (Teleport to body) -->
        <Teleport to="body">
            <transition
                enter-active-class="transition duration-200 ease-out"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition duration-150 ease-in"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="lightboxImage"
                    class="fixed inset-0 z-[100] bg-black/90 backdrop-blur-xs flex flex-col items-center justify-between p-4 sm:p-6"
                    @click.self="closeLightbox"
                >
                    <!-- Top Action Bar -->
                    <div class="w-full max-w-5xl flex items-center justify-between z-10 shrink-0">
                        <span class="text-xs sm:text-sm font-medium text-white/80 flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-white/70" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                            <span>Pratinjau Foto Soal / Catatan</span>
                        </span>

                        <div class="flex items-center gap-3">
                            <a
                                :href="lightboxImage"
                                download="lampiran-chat-tegoh"
                                target="_blank"
                                class="px-3.5 py-1.5 rounded-xl bg-white/20 hover:bg-white/30 text-white text-xs font-bold transition flex items-center gap-1.5 cursor-pointer backdrop-blur-xs"
                                title="Unduh Foto"
                                @click.stop
                            >
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                </svg>
                                <span>Unduh Foto</span>
                            </a>

                            <button
                                type="button"
                                @click="closeLightbox"
                                class="w-9 h-9 rounded-full bg-white/20 hover:bg-white/30 text-white flex items-center justify-center text-sm font-bold transition cursor-pointer backdrop-blur-xs"
                                title="Tutup (Esc)"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Center Image Preview -->
                    <div
                        class="flex-1 w-full max-w-5xl flex items-center justify-center p-2 sm:p-4 min-h-0 cursor-zoom-out"
                        @click.self="closeLightbox"
                    >
                        <img
                            :src="lightboxImage"
                            alt="Pratinjau Foto"
                            class="max-w-full max-h-[80vh] sm:max-h-[85vh] object-contain rounded-2xl shadow-2xl transition cursor-default"
                            @click.stop
                        />
                    </div>

                    <!-- Bottom Subtext / Helper Hint -->
                    <div class="text-[11px] text-white/50 text-center shrink-0">
                        Klik area luar atau tekan <kbd class="px-1.5 py-0.5 rounded bg-white/20 text-white text-[10px] font-mono">Esc</kbd> untuk menutup
                    </div>
                </div>
            </transition>
        </Teleport>
</template>