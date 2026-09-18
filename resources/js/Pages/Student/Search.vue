<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { ref } from 'vue';

const props = defineProps({
    tutors: Array,
    query: String
});

const searchQuery = ref(props.query || '');

const submitSearch = () => {
    router.get(route('student.search'), { q: searchQuery.value });
};
</script>

<template>
    <Head title="Hasil Pencarian" />

    <AuthenticatedLayout>
        <div class="py-6 bg-slate-50 min-h-screen">
            <div class="mx-auto max-w-5xl sm:px-6 lg:px-8 space-y-6">
                
                <!-- Search Bar -->
                <form @submit.prevent="submitSearch" class="relative w-full">
                    <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg>
                    </div>
                    <input 
                        type="text" 
                        v-model="searchQuery"
                        placeholder="Cari tentor..." 
                        class="w-full pl-12 pr-4 py-4 rounded-2xl border-gray-200 bg-white focus:border-[#6981A4] focus:ring focus:ring-[#6981A4] focus:ring-opacity-20 shadow-sm transition text-slate-800"
                    >
                    <button type="submit" class="absolute inset-y-2 right-2 px-6 bg-[#6981A4] text-white rounded-xl text-sm font-bold hover:bg-[#5b7294] transition shadow-md">
                        Cari
                    </button>
                </form>

                <h3 class="text-xl font-bold text-slate-800 px-4 sm:px-0">
                    Hasil pencarian untuk "<span class="text-[#6981A4]">{{ query }}</span>"
                </h3>

                <!-- Results -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 px-4 sm:px-0">
                    <div v-if="tutors.length === 0" class="col-span-1 md:col-span-2 text-center py-12 bg-white rounded-2xl border border-slate-100 shadow-sm">
                        <p class="text-slate-500 font-medium">Tidak ada tentor yang cocok dengan pencarian Anda.</p>
                    </div>

                    <Link 
                        v-for="tutor in tutors" 
                        :key="tutor.id" 
                        :href="route('student.tutor_profile', tutor.id)"
                        class="bg-white border border-slate-100 p-5 rounded-2xl hover:shadow-lg transition cursor-pointer flex flex-col justify-between"
                    >
                        <div class="flex gap-4">
                            <img :src="'https://ui-avatars.com/api/?name='+tutor.name+'&background=E5DB91&color=000'" class="w-16 h-16 rounded-full object-cover" />
                            <div>
                                <h4 class="font-bold text-lg text-slate-800">{{ tutor.name }}</h4>
                                <p class="text-sm text-slate-500">{{ tutor.university }} - {{ tutor.major }}</p>
                                <div class="mt-2 flex flex-wrap gap-2">
                                    <span class="px-2 py-1 bg-slate-100 text-slate-600 text-xs font-bold rounded-md">Matematika</span>
                                    <span class="px-2 py-1 bg-slate-100 text-slate-600 text-xs font-bold rounded-md">Fisika</span>
                                </div>
                            </div>
                        </div>
                        <div class="mt-4 pt-4 border-t border-slate-100 flex justify-between items-center">
                            <div>
                                <div class="font-bold text-[#6981A4] text-lg">Rp {{ parseInt(tutor.hourly_rate).toLocaleString('id-ID') }}<span class="text-xs text-slate-500 font-normal">/jam</span></div>
                            </div>
                            <span class="text-xs font-bold text-[#6981A4] hover:underline">Lihat Profil &rarr;</span>
                        </div>
                    </Link>
                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
