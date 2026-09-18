<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    chats: Array,
});

const searchQuery = ref('');

const filteredChats = computed(() => {
    if (!searchQuery.value) return props.chats;
    const lowerQuery = searchQuery.value.toLowerCase();
    return props.chats.filter(chat => 
        chat.partner_name.toLowerCase().includes(lowerQuery) || 
        chat.subject_name.toLowerCase().includes(lowerQuery)
    );
});
</script>

<template>
    <Head title="Pesan" />

    <AuthenticatedLayout>
        <div class="max-w-3xl mx-auto px-4 py-6 sm:px-6 lg:px-8 min-h-screen bg-slate-50">
            <h2 class="text-2xl font-bold text-[#6981A4] mb-4">Pesan</h2>

            <!-- Search Bar Chat -->
            <div class="relative mb-6">
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                    <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                </div>
                <input 
                    type="text" 
                    v-model="searchQuery"
                    placeholder="Cari percakapan atau nama sesi..." 
                    class="w-full pl-10 pr-4 py-3 rounded-xl border-gray-200 bg-white focus:border-[#6981A4] focus:ring focus:ring-[#6981A4] focus:ring-opacity-20 shadow-sm transition"
                >
            </div>

            <div v-if="filteredChats.length === 0 && chats.length > 0" class="text-center py-10 bg-white rounded-xl shadow-sm border border-gray-100">
                <p class="text-slate-500 font-medium">Pencarian "{{ searchQuery }}" tidak ditemukan.</p>
            </div>

            <div v-else-if="chats.length === 0" class="text-center py-10 bg-white rounded-xl shadow-sm border border-gray-100">
                <svg class="w-16 h-16 mx-auto text-gray-300 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"></path></svg>
                <p class="text-slate-500 font-medium">Belum ada percakapan</p>
                <p class="text-slate-400 text-sm mt-1">Pesan akan muncul setelah Anda memiliki pesanan kelas.</p>
            </div>

            <div v-else class="space-y-3">
                <Link v-for="chat in filteredChats" :key="chat.booking_id" :href="route('chat.show', chat.booking_id)" 
                      class="flex items-center gap-4 bg-white p-4 rounded-xl shadow-sm border border-gray-100 hover:shadow-md transition group">
                    <div class="w-12 h-12 rounded-full bg-[#E5DB91] text-[#9c8e23] flex-shrink-0 flex items-center justify-center font-bold text-lg">
                        {{ chat.partner_name.charAt(0).toUpperCase() }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <h3 class="text-slate-800 font-bold truncate group-hover:text-[#6981A4] transition">{{ chat.partner_name }}</h3>
                        <p class="text-sm text-slate-500 truncate">Sesi: {{ chat.subject_name }}</p>
                    </div>
                    <div class="text-gray-300 group-hover:text-[#6981A4] transition">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path></svg>
                    </div>
                </Link>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
