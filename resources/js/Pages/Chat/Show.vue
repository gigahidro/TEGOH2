<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, nextTick, computed } from 'vue';
import axios from 'axios';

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
});

const inputMessage = ref('');
const isSending = ref(false);
const showSessionBanner = ref(true);
const chatContainer = ref(null);
const localMessages = ref([...props.messages]);

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
};

const quickPhrases = [
    '👋 Halo, saya sudah di titik lokasi.',
    '📍 Patokan rumah di sebelah mana ya?',
    '📚 Materi yang akan dipelajari bab apa?',
    '⏰ Apakah sesi bisa kita mulai sekarang?',
];

const pickPhrase = (phrase) => {
    inputMessage.value = phrase;
};

const sendMessage = () => {
    const text = inputMessage.value.trim();
    if (!text || isSending.value) return;

    isSending.value = true;

    // Optimistic message
    const now = new Date();
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const tempId = 'temp-' + Date.now();

    const tempMsg = {
        id: tempId,
        booking_id: props.bookingId,
        sender_id: props.currentUserId,
        message: text,
        formatted_time: `${hours}:${minutes}`,
        created_at: now.toISOString(),
        is_read: false,
    };

    localMessages.value.push(tempMsg);
    inputMessage.value = '';
    scrollToBottom();

    axios.post(route('chat.store', props.bookingId), { message: text })
        .then(response => {
            if (response.data && response.data.message) {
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
            alert('Gagal mengirim pesan. Silakan coba kembali.');
        })
        .finally(() => {
            isSending.value = false;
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

onMounted(() => {
    scrollToBottom();

    if (window.Echo) {
        window.Echo.private(`chat.${props.bookingId}`)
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
    if (window.Echo) {
        window.Echo.leave(`chat.${props.bookingId}`);
    }
});
</script>

<template>
    <Head :title="`Obrolan - ${partnerName}`" />

    <AuthenticatedLayout>
        <div class="min-h-screen bg-[#F4F7FB] pb-16 flex flex-col">
            <div class="max-w-3xl w-full mx-auto flex-1 flex flex-col h-[calc(100vh-140px)] sm:h-[calc(100vh-80px)] px-3 sm:px-6 pt-4">
                <!-- Chat Window Container -->
                <div class="flex-1 flex flex-col bg-white rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden relative">
                    <!-- Top Navigation Bar -->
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
                                <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-white block"></span>
                            </div>

                            <div class="min-w-0">
                                <h2 class="text-sm font-black text-slate-900 truncate">
                                    {{ partnerName }}
                                </h2>
                                <p class="text-[11px] text-slate-500 truncate flex items-center gap-1">
                                    <span class="text-emerald-600 font-bold">● Online</span>
                                    <span v-if="partnerSubtext">• {{ partnerSubtext }}</span>
                                </p>
                            </div>
                        </div>

                        <!-- Header Right Actions -->
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                type="button"
                                @click="showSessionBanner = !showSessionBanner"
                                :class="[
                                    'px-3 py-1.5 rounded-xl text-xs font-bold transition flex items-center gap-1 cursor-pointer',
                                    showSessionBanner
                                        ? 'bg-blue-50 text-[#355982] border border-blue-200/60'
                                        : 'bg-slate-100 text-slate-600 hover:bg-slate-200'
                                ]"
                                title="Tampilkan Info Sesi"
                            >
                                <span>📋</span>
                                <span class="hidden sm:inline">Info Sesi</span>
                            </button>

                            <Link
                                :href="route('chats.index')"
                                class="w-8 h-8 rounded-full bg-slate-50 border border-slate-200 flex items-center justify-center text-slate-500 hover:text-slate-900 transition text-xs font-bold"
                                title="Tutup"
                            >
                                ✕
                            </Link>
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
                            class="bg-[#F8FAFC] border-b border-slate-200/80 p-3 sm:px-5 shrink-0 text-xs"
                        >
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="space-y-0.5">
                                    <div class="flex items-center gap-2">
                                        <span class="font-extrabold text-slate-900 text-xs">
                                            📖 {{ booking.subject_name }}
                                        </span>
                                        <span class="font-mono text-[10px] px-1.5 py-0.5 rounded bg-slate-200 text-slate-700">
                                            #{{ booking.booking_code }}
                                        </span>
                                        <span class="px-2 py-0.2 rounded-full text-[10px] font-black bg-blue-100 text-[#355982]">
                                            {{ booking.status }}
                                        </span>
                                    </div>
                                    <div class="text-slate-500 text-[11px] flex flex-wrap items-center gap-2">
                                        <span>📅 {{ booking.scheduled_date }} ({{ booking.start_time }} - {{ booking.end_time }} WIB)</span>
                                        <span v-if="booking.district_name">📍 Kec. {{ booking.district_name }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 self-start sm:self-center shrink-0">
                                    <Link
                                        :href="route('student.booking.show', booking.id)"
                                        class="px-3 py-1 rounded-lg bg-[#355982] text-white font-bold text-[11px] hover:bg-[#284464] transition"
                                    >
                                        Detail Pesanan →
                                    </Link>
                                </div>
                            </div>
                        </div>
                    </transition>

                    <!-- Messages Scroll Area -->
                    <div
                        ref="chatContainer"
                        class="flex-1 overflow-y-auto p-4 sm:p-5 space-y-3.5 bg-slate-50/70"
                    >
                        <!-- Empty Messages State -->
                        <div
                            v-if="localMessages.length === 0"
                            class="h-full flex flex-col items-center justify-center text-center p-6"
                        >
                            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-[#355982] flex items-center justify-center text-2xl mb-3">
                                💬
                            </div>
                            <h4 class="text-sm font-bold text-slate-800">Mulai Percakapan</h4>
                            <p class="text-xs text-slate-500 max-w-xs mt-1">
                                Kirim pesan pertama untuk menyapa {{ partnerName }} dan mengoordinasikan jadwal bimbingan tatap muka.
                            </p>
                        </div>

                        <!-- Message Bubbles -->
                        <div
                            v-for="msg in localMessages"
                            :key="msg.id"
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
                                <p class="whitespace-pre-wrap break-words leading-relaxed">
                                    {{ msg.message }}
                                </p>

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
                    </div>

                    <!-- Quick Action Chips (Tutoring Context) -->
                    <div class="px-4 py-2 bg-white border-t border-slate-100 overflow-x-auto whitespace-nowrap scrollbar-none flex items-center gap-1.5 shrink-0">
                        <span class="text-[10px] font-extrabold text-slate-400 uppercase tracking-wider shrink-0 mr-1">
                            Pesan Cepat:
                        </span>
                        <button
                            v-for="(phrase, idx) in quickPhrases"
                            :key="idx"
                            type="button"
                            @click="pickPhrase(phrase)"
                            class="px-2.5 py-1 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-[11px] font-medium transition cursor-pointer shrink-0"
                        >
                            {{ phrase }}
                        </button>
                    </div>

                    <!-- Message Input Bar (Figma ATM) -->
                    <div class="p-3 sm:p-4 bg-white border-t border-slate-100 shrink-0">
                        <form @submit.prevent="sendMessage" class="flex items-center gap-2">
                            <input
                                type="text"
                                v-model="inputMessage"
                                @keydown="handleKeydown"
                                placeholder="Ketik pesan koordinasi bimbingan..."
                                autocomplete="off"
                                :disabled="isSending"
                                class="flex-1 py-3 px-4 rounded-2xl border-slate-200 bg-slate-50 text-xs sm:text-sm text-slate-900 placeholder:text-slate-400 focus:bg-white focus:border-[#355982] focus:ring focus:ring-[#355982]/20 transition"
                            />
                            <button
                                type="submit"
                                :disabled="!inputMessage.trim() || isSending"
                                class="w-11 h-11 rounded-2xl bg-[#355982] text-white flex items-center justify-center hover:bg-[#284464] disabled:opacity-40 disabled:cursor-not-allowed transition shadow-xs cursor-pointer shrink-0"
                                title="Kirim Pesan"
                            >
                                <svg class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z" />
                                </svg>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
