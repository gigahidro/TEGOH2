<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, useForm, router } from '@inertiajs/vue3';
import { ref, onMounted, onUnmounted, nextTick } from 'vue';

const props = defineProps({
    bookingId: String,
    messages: Array,
    partnerName: String,
    currentUserId: String
});

const form = useForm({
    message: ''
});

const chatContainer = ref(null);
const localMessages = ref([...props.messages]);

const scrollToBottom = () => {
    nextTick(() => {
        if (chatContainer.value) {
            chatContainer.value.scrollTop = chatContainer.value.scrollHeight;
        }
    });
};

const sendMessage = () => {
    if (!form.message.trim()) return;

    // Optimistic UI update
    const tempMessage = {
        id: 'temp-' + Date.now(),
        sender_id: props.currentUserId,
        message: form.message,
        created_at: new Date().toISOString()
    };
    localMessages.value.push(tempMessage);
    const sentMessage = form.message;
    form.message = '';
    scrollToBottom();

    axios.post(route('chat.store', props.bookingId), { message: sentMessage })
        .then(response => {
            // Replace temp message with actual if needed
        })
        .catch(error => {
            console.error(error);
        });
};

onMounted(() => {
    scrollToBottom();
    
    if (window.Echo) {
        window.Echo.private(`chat.${props.bookingId}`)
            .listen('MessageSent', (e) => {
                if (e.chatMessage.sender_id !== props.currentUserId) {
                    localMessages.value.push(e.chatMessage);
                    scrollToBottom();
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
    <Head :title="`Chat dengan ${partnerName}`" />

    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto h-[calc(100vh-140px)] sm:h-[calc(100vh-64px)] flex flex-col bg-white sm:border-x border-gray-200">
            <!-- Header -->
            <div class="px-4 py-3 border-b border-gray-200 bg-white flex items-center gap-3 sticky top-0 z-10">
                <button @click="() => router.visit(route('dashboard'))" class="p-2 -ml-2 rounded-full hover:bg-gray-100 text-gray-500">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                </button>
                <div class="w-10 h-10 rounded-full bg-slate-200 flex-shrink-0 flex items-center justify-center font-bold text-slate-500">
                    {{ partnerName.charAt(0).toUpperCase() }}
                </div>
                <div>
                    <h2 class="font-bold text-slate-800">{{ partnerName }}</h2>
                    <p class="text-xs text-green-500 flex items-center gap-1">
                        <span class="w-2 h-2 rounded-full bg-green-500 inline-block"></span> Online
                    </p>
                </div>
            </div>

            <!-- Messages Area -->
            <div ref="chatContainer" class="flex-1 overflow-y-auto p-4 space-y-4 bg-slate-50">
                <div v-if="localMessages.length === 0" class="h-full flex flex-col items-center justify-center text-slate-400">
                    <svg class="w-12 h-12 mb-2 opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                    <p class="text-sm">Kirim pesan pertama untuk memulai obrolan.</p>
                </div>

                <div v-for="msg in localMessages" :key="msg.id" 
                     class="flex w-full"
                     :class="msg.sender_id === currentUserId ? 'justify-end' : 'justify-start'">
                    
                    <div class="max-w-[75%] rounded-2xl px-4 py-2 shadow-sm text-sm"
                         :class="msg.sender_id === currentUserId ? 'bg-[#6981A4] text-white rounded-br-none' : 'bg-white border border-gray-100 text-slate-800 rounded-bl-none'">
                        {{ msg.message }}
                    </div>
                </div>
            </div>

            <!-- Input Area -->
            <div class="p-3 bg-white border-t border-gray-200 sticky bottom-0">
                <form @submit.prevent="sendMessage" class="flex items-center gap-2">
                    <button type="button" class="p-2 text-gray-400 hover:text-[#6981A4] rounded-full hover:bg-slate-50 transition">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"></path></svg>
                    </button>
                    <input 
                        type="text" 
                        v-model="form.message" 
                        placeholder="Ketik pesan..." 
                        class="flex-1 rounded-full border-gray-300 focus:border-[#6981A4] focus:ring focus:ring-[#6981A4] focus:ring-opacity-20 shadow-sm px-4"
                        autocomplete="off"
                    >
                    <button 
                        type="submit" 
                        :disabled="!form.message.trim()"
                        class="p-2 rounded-full bg-[#E5DB91] text-[#9c8e23] hover:bg-[#d6cc79] disabled:opacity-50 disabled:cursor-not-allowed transition"
                    >
                        <svg class="w-5 h-5 transform rotate-90" fill="currentColor" viewBox="0 0 20 20"><path d="M10.894 2.553a1 1 0 00-1.788 0l-7 14a1 1 0 001.169 1.409l5-1.429A1 1 0 009 15.571V11a1 1 0 112 0v4.571a1 1 0 00.725.962l5 1.428a1 1 0 001.17-1.408l-7-14z"></path></svg>
                    </button>
                </form>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
