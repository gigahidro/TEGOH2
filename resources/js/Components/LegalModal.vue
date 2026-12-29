<script setup>
import { computed } from 'vue';
import Modal from '@/Components/Modal.vue';
import { TEGOH_CONTACT } from '@/constants/contact';

const props = defineProps({
    show: {
        type: Boolean,
        default: false,
    },
    type: {
        type: String,
        default: 'privacy',
    },
});

const emit = defineEmits(['close']);

const LEGAL_DOCUMENTS = {
    privacy: {
        title: 'Kebijakan Privasi TEGOH',
        intro: 'Privasi Anda adalah prioritas utama TEGOH (tegoh.id). Kami berkomitmen untuk melindungi data pribadi seluruh murid, wali murid, dan tentor.',
        sections: [
            {
                heading: '1. Pengumpulan Data',
                body: 'Kami hanya mengumpulkan data yang diperlukan untuk verifikasi identitas, akurasi pencarian bimbingan berdasarkan zonasi, nomor kontak darurat, dan pemrosesan transaksi.',
            },
            {
                heading: '2. Perlindungan Alamat & Zonasi',
                body: 'Alamat lengkap rumah murid hanya dibagikan kepada tentor yang telah terkonfirmasi pesanannya dan lolos verifikasi akun.',
            },
            {
                heading: '3. Keamanan Rekening & Transaksi',
                body: 'Dana transaksi bimbingan disimpan secara aman di rekening penampung (Escrow) hingga sesi selesai disetujui kedua belah pihak.',
            },
        ],
    },
    terms: {
        title: 'Ketentuan Layanan TEGOH',
        intro: 'Dengan menggunakan platform TEGOH, Anda menyetujui seluruh ketentuan layanan berikut:',
        sections: [
            {
                heading: '1. Integritas Sesi Belajar',
                body: 'Bimbingan tatap muka wajib dilakukan secara profesional, aman, dan tepat waktu sesuai jadwal yang telah disepakati.',
            },
            {
                heading: '2. Sistem Check-In & Konfirmasi PIN',
                body: 'Tentor wajib melakukan check-in saat tiba di lokasi dan memasukkan 6 digit PIN dari murid setelah sesi selesai. Dana escrow dirilis setelah murid ikut mengonfirmasi, atau otomatis 24 jam setelah sesi berakhir jika tidak ada sengketa.',
            },
            {
                heading: '3. Kebijakan Pembatalan',
                body: 'Pembatalan oleh murid minimal 24 jam sebelum sesi mengembalikan honor tentor secara penuh ke dompet murid. Pada H-24 s.d. H-2 jam, honor dibagi 50% untuk murid dan 50% untuk tentor. Biaya layanan Rp 10.000/jam tidak dikembalikan. Jika tentor yang membatalkan, 100% pembayaran kembali ke dompet murid.',
            },
        ],
    },
};

const activeDocument = computed(() => LEGAL_DOCUMENTS[props.type] ?? LEGAL_DOCUMENTS.privacy);
</script>

<template>
    <Modal :show="show" max-width="lg" @close="emit('close')">
        <div class="p-6 max-h-[85vh] flex flex-col">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100 shrink-0">
                <h3 class="text-base font-bold text-slate-900">{{ activeDocument.title }}</h3>
                <button
                    type="button"
                    @click="emit('close')"
                    aria-label="Tutup modal"
                    class="w-8 h-8 rounded-lg flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-100 font-bold text-sm transition cursor-pointer"
                >
                    ✕
                </button>
            </div>

            <div class="overflow-y-auto space-y-3 pr-1 flex-1 text-left text-xs leading-relaxed text-slate-700">
                <p>{{ activeDocument.intro }}</p>
                <div v-for="section in activeDocument.sections" :key="section.heading">
                    <h4 class="font-bold text-slate-800 mb-1">{{ section.heading }}</h4>
                    <p class="text-slate-600">{{ section.body }}</p>
                </div>
                <p class="pt-2 text-[11px] text-slate-500 border-t border-slate-100">
                    Pertanyaan terkait privasi atau layanan dapat dikirim ke
                    <a :href="`mailto:${TEGOH_CONTACT.email}`" class="text-[#355982] hover:underline font-medium">
                        {{ TEGOH_CONTACT.email }}
                    </a>
                    atau WhatsApp {{ TEGOH_CONTACT.phoneDisplay }}.
                </p>
            </div>

            <div class="pt-4 mt-3 border-t border-slate-100 shrink-0 text-right">
                <button
                    type="button"
                    @click="emit('close')"
                    class="px-5 py-2.5 rounded-lg bg-[#355982] text-white text-xs font-semibold hover:bg-[#264263] shadow-xs transition cursor-pointer"
                >
                    Mengerti &amp; Tutup
                </button>
            </div>
        </div>
    </Modal>
</template>
