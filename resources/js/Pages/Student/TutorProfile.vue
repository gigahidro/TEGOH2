<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    tutor: Object,
    reviews: Array
});
</script>

<template>
    <Head :title="`Profil ${tutor.name}`" />

    <AuthenticatedLayout>
        <div class="bg-[#6981A4] pt-12 pb-24">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('student.search')" class="text-white/80 hover:text-white flex items-center gap-2 text-sm font-semibold mb-6 transition">
                    &larr; Kembali ke Pencarian
                </Link>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-16 pb-12">
            <div class="bg-white rounded-3xl shadow-xl overflow-hidden border border-slate-100">
                <div class="p-8 sm:p-12 flex flex-col sm:flex-row gap-8">
                    <!-- Avatar & Quick Info -->
                    <div class="flex-shrink-0 flex flex-col items-center sm:items-start text-center sm:text-left">
                        <UserAvatar
                            :src="tutor.avatar_full_url"
                            :name="tutor.name"
                            size="2xl"
                            class="sm:w-40 sm:h-40 shadow-md border-4 border-white"
                        />
                        <div class="mt-6 w-full">
                            <h2 class="text-2xl font-bold text-slate-800">{{ tutor.name }}</h2>
                            <p class="text-slate-500 font-medium">{{ tutor.university }}</p>
                            <p class="text-slate-500 text-sm mb-4">{{ tutor.major }}</p>
                            
                            <div class="p-4 bg-slate-50 rounded-xl border border-slate-100 text-center">
                                <div class="text-xs text-slate-500 font-bold mb-1">Tarif per Jam</div>
                                <div class="text-xl font-black text-[#6981A4]">Rp {{ parseInt(tutor.hourly_rate).toLocaleString('id-ID') }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Details & Booking Action -->
                    <div class="flex-1 flex flex-col justify-between">
                        <div>
                            <h3 class="text-lg font-bold text-slate-800 mb-3">Tentang Tentor</h3>
                            <p class="text-slate-600 leading-relaxed mb-6">
                                {{ tutor.bio || 'Tentor ini belum menuliskan deskripsi tentang dirinya. Namun, berdasarkan verifikasi kami, tentor ini sangat kompeten di bidangnya.' }}
                            </p>

                            <h3 class="text-lg font-bold text-slate-800 mb-3">Mata Pelajaran</h3>
                            <div class="flex flex-wrap gap-2 mb-8">
                                <span class="px-3 py-1 bg-blue-50 text-blue-700 font-bold rounded-lg text-sm">Matematika</span>
                                <span class="px-3 py-1 bg-blue-50 text-blue-700 font-bold rounded-lg text-sm">Fisika</span>
                                <span class="px-3 py-1 bg-blue-50 text-blue-700 font-bold rounded-lg text-sm">Kimia</span>
                            </div>
                        </div>

                        <div class="border-t border-slate-100 pt-6 mt-4 flex flex-col sm:flex-row gap-4 justify-end">
                            <Link :href="route('student.search')" class="px-6 py-3 bg-white text-slate-700 border border-slate-200 font-bold rounded-xl hover:bg-slate-50 transition text-center">
                                Cari Tentor Lain
                            </Link>
                            <Link :href="route('student.booking.create', tutor.id)" class="px-8 py-3 bg-[#E5DB91] text-[#9c8e23] font-black rounded-xl hover:bg-[#d6cc79] shadow-lg shadow-[#E5DB91]/40 transition text-center text-lg inline-block">
                                Pesan Sesi Sekarang
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
