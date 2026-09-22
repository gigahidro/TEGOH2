<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';

defineProps({
    upcomingBookings: Array,
    recommendedTutors: Array,
    materials: Array
});

const searchQuery = ref('');
</script>

<template>
    <Head title="Dashboard Murid" />

    <AuthenticatedLayout>
        <template #header>
            <h2 class="text-xl font-bold leading-tight text-slate-800">
                Halo, {{ $page.props.auth.user.name }}! Mau belajar apa hari ini?
            </h2>
        </template>

        <div class="py-12 bg-slate-50 min-h-screen">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8 space-y-8">
                
                <!-- Search Bar Home -->
                <form @submit.prevent="() => $inertia.get(route('student.search'), { q: searchQuery })" class="relative w-full max-w-2xl mx-auto md:mx-0">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input 
                        type="text" 
                        v-model="searchQuery"
                        placeholder="Cari tentor Matematika, Fisika, atau lokasi Anda..." 
                        class="w-full pl-12 pr-4 py-4 rounded-2xl border-gray-200 bg-white focus:border-[#6981A4] focus:ring focus:ring-[#6981A4] focus:ring-opacity-20 shadow-sm transition text-slate-800"
                    >
                    <button type="submit" class="absolute inset-y-2 right-2 px-4 bg-[#6981A4] text-white rounded-xl text-sm font-bold hover:bg-[#5b7294] transition shadow-md">
                        Cari
                    </button>
                </form>

                <!-- Quick Stats / Actions -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <Link :href="route('student.search')" class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-slate-100 flex items-center gap-4 hover:shadow-md transition group">
                        <div class="w-12 h-12 rounded-full bg-[#6981A4]/10 flex items-center justify-center text-[#6981A4] group-hover:scale-105 transition">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-800 group-hover:text-[#6981A4] transition">Cari Tentor Baru &rarr;</h3>
                            <p class="text-sm text-slate-500">Temukan pengajar terbaik di sekitarmu</p>
                        </div>
                    </Link>
                    
                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-slate-100 flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-[#E5DB91]/20 flex items-center justify-center text-[#9c8e23]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-800">Sesi Bimbingan</h3>
                            <p class="text-sm text-slate-500">{{ upcomingBookings.length }} jadwal terdaftar</p>
                        </div>
                    </div>

                    <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl p-6 border border-slate-100 flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-[#6981A4]/10 flex items-center justify-center text-[#6981A4]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-800">Materi &amp; Bank Soal</h3>
                            <p class="text-sm text-slate-500">Modul &amp; Latihan Soal SMA</p>
                        </div>
                    </div>
                </div>

                <!-- Main Content Grid -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Left Column: Upcoming Sessions -->
                    <div class="lg:col-span-2 space-y-6">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-100">
                            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                                <h3 class="text-lg font-bold text-slate-800">Jadwal Sesi Mendatang</h3>
                            </div>
                            <div class="p-6">
                                <div v-if="upcomingBookings.length === 0" class="text-slate-500 text-sm italic py-4 text-center">
                                    Belum ada sesi bimbingan aktif. <Link :href="route('student.search')" class="text-[#6981A4] font-bold underline ml-1">Cari tentor sekarang</Link>
                                </div>
                                <div v-for="booking in upcomingBookings" :key="booking.id" class="flex flex-col sm:flex-row gap-4 items-start sm:items-center p-4 bg-slate-50 rounded-xl border border-slate-100 mb-4">
                                    <UserAvatar :src="booking.tutor_avatar_full_url" :name="booking.tutor_name" size="lg" />
                                    <div class="flex-1">
                                        <h4 class="font-bold text-slate-800">{{ booking.tutor_name }} ({{ booking.subject_name }})</h4>
                                        <p class="text-sm text-slate-500 mt-1">{{ booking.scheduled_date }} • {{ booking.start_time.substring(0, 5) }} - {{ booking.end_time.substring(0, 5) }}</p>
                                        <div class="inline-block mt-2 px-3 py-1 bg-green-100 text-green-700 text-xs font-bold rounded-full">{{ booking.status }}</div>
                                    </div>
                                    <Link :href="route('student.booking.show', booking.id)" class="w-full sm:w-auto px-4 py-2 bg-[#6981A4] text-white rounded-lg text-sm font-semibold hover:bg-[#5b7294] transition text-center shadow-sm">
                                        Check-in / Kelola Sesi
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-100">
                            <div class="p-6 border-b border-slate-100 flex justify-between items-center">
                                <h3 class="text-lg font-bold text-slate-800">Rekomendasi Tentor</h3>
                                <Link :href="route('student.search')" class="text-xs font-bold text-[#6981A4] hover:underline">Lihat Semua &rarr;</Link>
                            </div>
                            <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div v-if="recommendedTutors.length === 0" class="text-slate-500 text-sm italic col-span-2">Tidak ada rekomendasi tentor.</div>
                                <div v-for="tutor in recommendedTutors" :key="tutor.id" class="border border-slate-100 p-4 rounded-xl hover:shadow-md transition bg-white">
                                    <div class="flex items-center gap-3 mb-3">
                                        <UserAvatar :src="tutor.avatar_full_url" :name="tutor.name" size="md" />
                                        <div>
                                            <h4 class="font-bold text-sm text-slate-800">{{ tutor.name }}</h4>
                                            <p class="text-xs text-slate-500">{{ tutor.university }} - {{ tutor.major }}</p>
                                        </div>
                                    </div>
                                    <div class="flex justify-between items-end">
                                        <div>
                                            <div class="text-xs text-slate-500 mb-1">★ {{ tutor.rating_avg }} ({{ tutor.total_reviews }} ulasan)</div>
                                            <div class="font-bold text-[#6981A4]">Rp {{ parseInt(tutor.hourly_rate).toLocaleString('id-ID') }}<span class="text-xs text-slate-500 font-normal">/jam</span></div>
                                        </div>
                                        <Link :href="route('student.tutor_profile', tutor.id)" class="px-3 py-1.5 bg-[#6981A4] text-white rounded-lg text-xs font-bold hover:bg-[#5b7294] transition shadow-sm">
                                            Lihat Profil
                                        </Link>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Materials -->
                    <div class="space-y-6">
                        <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-100">
                            <div class="p-6 border-b border-slate-100">
                                <h3 class="text-lg font-bold text-slate-800">Materi Terbaru</h3>
                            </div>
                            <div class="p-0">
                                <ul class="divide-y divide-slate-100">
                                    <li v-if="materials.length === 0" class="p-4 text-slate-500 text-sm italic">Belum ada materi tersedia.</li>
                                    <li v-for="material in materials" :key="material.id" class="p-4 hover:bg-slate-50 transition flex items-start gap-3">
                                        <div class="w-10 h-10 rounded bg-red-100 text-red-500 flex items-center justify-center flex-shrink-0 font-bold text-xs">{{ material.file_type }}</div>
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-800 line-clamp-2">{{ material.title }}</h4>
                                            <p class="text-xs text-slate-500 mt-1">{{ material.category === 'BANK_SOAL' ? 'Bank Soal' : 'Materi' }} • {{ material.subject_name }}</p>
                                        </div>
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
