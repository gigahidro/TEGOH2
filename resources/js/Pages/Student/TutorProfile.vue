<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import UserAvatar from '@/Components/UserAvatar.vue';
import { Head, Link } from '@inertiajs/vue3';

const props = defineProps({
    tutor: Object,
    availabilitySlots: {
        type: Array,
        default: () => [],
    },
    reviews: {
        type: Array,
        default: () => [],
    },
});

const dayLabels = {
    0: 'Minggu',
    1: 'Senin',
    2: 'Selasa',
    3: 'Rabu',
    4: 'Kamis',
    5: 'Jumat',
    6: 'Sabtu',
};
</script>

<template>
    <Head :title="`Profil Tentor ${tutor.name} - TEGOH`" />

    <AuthenticatedLayout>
        <!-- Blue Top Banner -->
        <div class="bg-gradient-to-r from-[#355982] to-[#284464] pt-8 pb-20 text-white">
            <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
                <Link
                    :href="route('student.search')"
                    class="inline-flex items-center gap-2 text-xs font-semibold text-blue-100 hover:text-white transition bg-white/10 px-3 py-1.5 rounded-xl backdrop-blur-xs"
                >
                    <span>←</span> Kembali ke Pencarian Tentor
                </Link>
            </div>
        </div>

        <!-- Main Profile Container Overlapping Header -->
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 -mt-12 pb-16">
            <div class="bg-white rounded-3xl shadow-xl shadow-blue-900/5 border border-slate-200/80 overflow-hidden">
                <!-- Top Header: Avatar & Main Identifiers -->
                <div class="p-6 sm:p-10 border-b border-slate-100 flex flex-col sm:flex-row items-center sm:items-start gap-6 text-center sm:text-left">
                    <UserAvatar
                        :src="tutor.avatar_full_url"
                        :name="tutor.name"
                        size="2xl"
                        class="w-28 h-28 sm:w-36 sm:h-36 shadow-lg border-4 border-white rounded-3xl"
                    />

                    <div class="flex-1 space-y-2">
                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                            <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900">
                                {{ tutor.name }}
                            </h1>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                <span>✓</span> Tentor Terverifikasi
                            </span>
                        </div>

                        <p class="text-sm font-bold text-[#355982]">
                            {{ tutor.university }} — <span class="text-slate-600 font-medium">{{ tutor.major }} (Semester {{ tutor.semester }})</span>
                        </p>

                        <div class="flex flex-wrap items-center justify-center sm:justify-start gap-4 pt-1">
                            <div class="flex items-center gap-1.5 bg-amber-50 px-3 py-1 rounded-xl border border-amber-200/60 text-xs">
                                <span class="text-amber-500 font-bold text-sm">★</span>
                                <span class="font-extrabold text-amber-900">{{ Number(tutor.rating_avg).toFixed(1) }}</span>
                                <span class="text-slate-500">({{ tutor.total_reviews }} ulasan)</span>
                            </div>

                            <div class="bg-blue-50 px-3 py-1 rounded-xl border border-blue-200/60 text-xs">
                                <span class="text-slate-500">Tarif:</span>
                                <span class="font-extrabold text-[#355982] ml-1">
                                    Rp {{ parseInt(tutor.hourly_rate).toLocaleString('id-ID') }}
                                </span>
                                <span class="text-slate-400">/ jam</span>
                            </div>
                        </div>
                    </div>

                    <!-- Primary Booking Button -->
                    <div class="flex flex-col gap-2 w-full sm:w-auto">
                        <Link
                            :href="route('student.booking.create', tutor.id)"
                            class="py-3.5 px-6 rounded-2xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-sm shadow-md transition text-center whitespace-nowrap"
                        >
                            Pesan Sesi Bimbingan →
                        </Link>
                    </div>
                </div>

                <!-- Body Details Grid -->
                <div class="p-6 sm:p-10 grid grid-cols-1 lg:grid-cols-3 gap-8">
                    <!-- Left: Bio, Subjects, and Coverage -->
                    <div class="lg:col-span-2 space-y-6">
                        <!-- Tentang Tentor -->
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Tentang Tentor
                            </h2>
                            <p class="text-slate-700 leading-relaxed text-sm">
                                {{ tutor.bio || 'Tentor ini belum menuliskan bio tambahan. Berkas CV dan rekam jejak akademik telah diverifikasi oleh tim kurikulum TEGOH.' }}
                            </p>
                        </div>

                        <!-- Mata Pelajaran Yang Diajar -->
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Mata Pelajaran yang Diajar
                            </h2>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="s in (tutor.subjects_list || [])"
                                    :key="s"
                                    class="px-3 py-1.5 rounded-xl bg-blue-50 border border-blue-200/70 text-[#355982] text-xs font-bold shadow-xs"
                                >
                                    📚 {{ s }}
                                </span>
                            </div>
                        </div>

                        <!-- Wilayah Jangkauan Ajar (Zonasi) -->
                        <div>
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-2">
                                Wilayah Jangkauan Ajar (Zonasi)
                            </h2>
                            <p class="text-xs text-slate-500 mb-2">
                                Tentor ini bersedia melakukan bimbingan tatap muka di kecamatan berikut:
                            </p>
                            <div class="flex flex-wrap gap-2">
                                <span
                                    v-for="area in (tutor.coverage_districts || [])"
                                    :key="area.id"
                                    class="px-3 py-1.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold"
                                >
                                    📍 {{ area.city }} - {{ area.district_name }}
                                </span>
                            </div>
                        </div>

                        <!-- MATRIKS JADWAL KETERSEDIAAN JAM MENGAJAR TENTOR -->
                        <div class="pt-6 border-t border-slate-100 space-y-3">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div>
                                    <div class="flex items-center gap-2">
                                        <span class="text-base text-[#355982]">📅</span>
                                        <h2 class="text-sm font-extrabold uppercase tracking-wider text-slate-800">
                                            Matriks Ketersediaan Jam Mengajar
                                        </h2>
                                    </div>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        Jadwal ketersediaan tatap muka {{ tutor.name }} sepanjang minggu.
                                    </p>
                                </div>

                                <div class="flex items-center gap-3 text-xs font-semibold shrink-0">
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-3 h-3 rounded-full bg-[#95E589]"></span>
                                        <span class="text-slate-600">Tersedia</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <span class="w-3 h-3 rounded-full bg-slate-300"></span>
                                        <span class="text-slate-400">Libur / Tutup</span>
                                    </div>
                                </div>
                            </div>

                            <div v-if="availabilitySlots.length === 0" class="p-6 rounded-2xl bg-slate-50 border border-slate-200 text-center text-xs text-slate-500">
                                Tentor ini belum mengatur rincian matriks jam luang rutin. Anda tetap dapat mengajukan reservasi melalui tombol di atas.
                            </div>

                            <div v-else class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-3 pt-1">
                                <div
                                    v-for="slot in availabilitySlots"
                                    :key="slot.id"
                                    class="p-3.5 rounded-2xl border transition duration-150 flex flex-col justify-between"
                                    :class="slot.is_active ? 'bg-emerald-50/80 border-emerald-300 shadow-2xs' : 'bg-slate-50 border-slate-200/80 opacity-60'"
                                >
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-black text-slate-800">
                                            {{ dayLabels[slot.day_of_week] }}
                                        </span>
                                        <span
                                            class="text-[10px] font-bold px-2 py-0.5 rounded-full"
                                            :class="slot.is_active ? 'bg-emerald-200 text-emerald-900' : 'bg-slate-200 text-slate-600'"
                                        >
                                            {{ slot.is_active ? 'Buka' : 'Tutup' }}
                                        </span>
                                    </div>

                                    <div class="my-2.5">
                                        <div v-if="slot.is_active" class="text-xs font-bold text-emerald-900 flex items-center gap-1">
                                            <span>⏰</span>
                                            <span>{{ slot.start_time.substring(0, 5) }} - {{ slot.end_time.substring(0, 5) }} WIB</span>
                                        </div>
                                        <div v-else class="text-[11px] text-slate-400 italic">
                                            Tidak membuka sesi
                                        </div>
                                    </div>

                                    <Link
                                        v-if="slot.is_active"
                                        :href="route('student.booking.create', tutor.id)"
                                        class="mt-1 text-[11px] font-bold text-[#355982] hover:text-[#284464] hover:underline flex items-center justify-between pt-1 border-t border-emerald-200/60"
                                    >
                                        <span>Pesan sesi</span>
                                        <span>→</span>
                                    </Link>
                                </div>
                            </div>
                        </div>

                        <!-- Riwayat Review Siswa -->
                        <div class="pt-4 border-t border-slate-100">
                            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-400 mb-3">
                                Ulasan Siswa ({{ reviews.length }})
                            </h2>
                            <div v-if="reviews.length === 0" class="text-xs text-slate-500 italic py-2">
                                Belum ada ulasan untuk tentor ini. Jadilah yang pertama memberikan review!
                            </div>
                            <div v-else class="space-y-3">
                                <div
                                    v-for="rev in reviews"
                                    :key="rev.id"
                                    class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1.5"
                                >
                                    <div class="flex items-center justify-between">
                                        <div class="flex items-center gap-2">
                                            <UserAvatar :src="rev.student_avatar_full_url" :name="rev.student_name" size="xs" />
                                            <span class="text-xs font-bold text-slate-800">{{ rev.student_name }}</span>
                                        </div>
                                        <div class="flex text-amber-500 text-xs">
                                            <span v-for="star in 5" :key="star">
                                                {{ star <= rev.rating ? '★' : '☆' }}
                                            </span>
                                        </div>
                                    </div>
                                    <p class="text-xs text-slate-600 leading-relaxed">
                                        {{ rev.comment }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Quick Booking Escrow Guarantee Card -->
                    <div class="space-y-6">
                        <div class="bg-gradient-to-br from-slate-50 to-blue-50/50 rounded-3xl p-6 border border-blue-200/60 shadow-xs space-y-4">
                            <h3 class="text-base font-extrabold text-slate-900">
                                Jaminan Keamanan Escrow
                            </h3>

                            <p class="text-xs text-slate-600 leading-relaxed">
                                Di <strong>TEGOH</strong>, pembayaran Anda disimpan aman dalam sistem Rekening Bersama.
                            </p>

                            <div class="space-y-2 text-xs text-slate-700">
                                <div class="flex items-start gap-2">
                                    <span class="text-[#00D615] font-bold">✓</span>
                                    <span>Dana baru cair ke tentor setelah sesi tatap muka selesai.</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <span class="text-[#00D615] font-bold">✓</span>
                                    <span>Verifikasi kehadiran fisik tatap muka via PIN / Check-in.</span>
                                </div>
                                <div class="flex items-start gap-2">
                                    <span class="text-[#00D615] font-bold">✓</span>
                                    <span>Garansi refund jika tentor berhalangan hadir.</span>
                                </div>
                            </div>

                            <Link
                                :href="route('student.booking.create', tutor.id)"
                                class="w-full block py-3.5 px-4 rounded-xl bg-[#355982] hover:bg-[#284464] text-white font-bold text-xs text-center shadow-md transition"
                            >
                                Pesan Bimbingan Sekarang →
                            </Link>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
