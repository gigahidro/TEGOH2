<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';

const props = defineProps({
    profile: Object,
    initialSlots: Array,
});

const form = useForm({
    slots: JSON.parse(JSON.stringify(props.initialSlots)),
});

const applyPreset = (type) => {
    form.slots.forEach(slot => {
        if (type === 'ALL') {
            slot.is_active = true;
            slot.start_time = '15:00';
            slot.end_time = '20:00';
        } else if (type === 'WEEKDAYS') {
            slot.is_active = slot.day_of_week >= 1 && slot.day_of_week <= 5;
            slot.start_time = '16:00';
            slot.end_time = '21:00';
        } else if (type === 'WEEKEND') {
            slot.is_active = slot.day_of_week === 0 || slot.day_of_week === 6;
            slot.start_time = '09:00';
            slot.end_time = '17:00';
        }
    });
};

const submit = () => {
    form.post(route('tutor.schedule.update'), {
        preserveScroll: true,
    });
};
</script>

<template>
    <Head title="Atur Jadwal Mengajar" />

    <AuthenticatedLayout>
        <div class="bg-[#6981A4] pt-8 pb-20">
            <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link :href="route('dashboard')" class="text-white/80 hover:text-white flex items-center gap-2 text-sm font-semibold mb-4 transition">
                    &larr; Kembali ke Dashboard
                </Link>
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h1 class="text-2xl sm:text-3xl font-black text-white">Jadwal Ketersediaan Mengajar</h1>
                        <p class="text-white/80 text-sm mt-1">Tentukan hari dan jam luang Anda agar murid dapat memesan sesi belajar tatap muka.</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16 space-y-6">
            <!-- Preset Buttons Card -->
            <div class="bg-white rounded-3xl p-6 border border-slate-100 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h3 class="font-black text-slate-800 text-sm">Template Jam Mengajar Cepat</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Terapkan jadwal standar dalam satu klik, lalu sesuaikan manual.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button
                        type="button"
                        @click="applyPreset('WEEKDAYS')"
                        class="px-3 py-1.5 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-200 transition"
                    >
                        Hari Kerja (Senin - Jumat)
                    </button>
                    <button
                        type="button"
                        @click="applyPreset('WEEKEND')"
                        class="px-3 py-1.5 bg-slate-100 text-slate-700 font-bold text-xs rounded-xl hover:bg-slate-200 transition"
                    >
                        Akhir Pekan (Sabtu - Minggu)
                    </button>
                    <button
                        type="button"
                        @click="applyPreset('ALL')"
                        class="px-3 py-1.5 bg-[#E5DB91]/40 text-[#7a6e17] font-bold text-xs rounded-xl hover:bg-[#E5DB91]/60 transition"
                    >
                        Setiap Hari
                    </button>
                </div>
            </div>

            <!-- Schedule Form Card -->
            <form @submit.prevent="submit" class="bg-white rounded-3xl shadow-sm border border-slate-100 overflow-hidden divide-y divide-slate-100">
                <div
                    v-for="(slot, idx) in form.slots"
                    :key="slot.day_of_week"
                    class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 transition hover:bg-slate-50/50"
                >
                    <!-- Day Info & Toggle -->
                    <div class="flex items-center gap-4 sm:w-1/3">
                        <input
                            type="checkbox"
                            v-model="slot.is_active"
                            :id="`day-${slot.day_of_week}`"
                            class="w-5 h-5 rounded-lg border-slate-300 text-[#6981A4] focus:ring-[#6981A4] cursor-pointer"
                        />
                        <label :for="`day-${slot.day_of_week}`" class="cursor-pointer">
                            <span :class="['font-black text-base', slot.is_active ? 'text-slate-800' : 'text-slate-400']">
                                {{ slot.day_name }}
                            </span>
                            <span :class="['block text-xs font-semibold', slot.is_active ? 'text-green-600' : 'text-slate-400']">
                                {{ slot.is_active ? '● Tersedia Mengajar' : '○ Libur / Tutup' }}
                            </span>
                        </label>
                    </div>

                    <!-- Time Inputs -->
                    <div class="flex items-center gap-3 sm:w-2/3 justify-start sm:justify-end">
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-500 font-bold">Mulai:</span>
                            <input
                                type="time"
                                v-model="slot.start_time"
                                :disabled="!slot.is_active"
                                class="text-xs font-bold rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] disabled:bg-slate-100 disabled:text-slate-400 py-1.5 px-3"
                            />
                        </div>
                        <span class="text-slate-400 font-bold">-</span>
                        <div class="flex items-center gap-2">
                            <span class="text-xs text-slate-500 font-bold">Selesai:</span>
                            <input
                                type="time"
                                v-model="slot.end_time"
                                :disabled="!slot.is_active"
                                class="text-xs font-bold rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] disabled:bg-slate-100 disabled:text-slate-400 py-1.5 px-3"
                            />
                        </div>
                    </div>
                </div>

                <!-- Footer Save Button -->
                <div class="p-6 bg-slate-50 flex flex-col sm:flex-row justify-between items-center gap-4">
                    <p class="text-xs text-slate-500">
                        💡 Murid hanya dapat memilih jam di rentang waktu ketersediaan yang Anda aktifkan di atas.
                    </p>
                    <button
                        type="submit"
                        :disabled="form.processing"
                        class="w-full sm:w-auto px-8 py-3 bg-[#6981A4] text-white font-black text-xs rounded-xl shadow-md shadow-[#6981A4]/20 hover:bg-[#586e8d] transition disabled:opacity-50 whitespace-nowrap cursor-pointer"
                    >
                        <span v-if="form.processing">Menyimpan Jadwal...</span>
                        <span v-else>💾 Simpan Perubahan Jadwal</span>
                    </button>
                </div>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
