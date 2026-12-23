<script setup>
import { computed, ref } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';
import LegalModal from '@/Components/LegalModal.vue';
import { TEGOH_CONTACT, getTegohWhatsappUrl } from '@/constants/contact';

const props = defineProps({
    variant: {
        type: String,
        default: 'unified',
    },
});

const page = usePage();
const portalUrls = computed(() => page.props.portal?.urls || {
    main: 'https://tegoh.id',
    student: 'https://murid.tegoh.id',
    tutor: 'https://tentor.tegoh.id',
});

const bankSoalHref = computed(() => {
    if (typeof route === 'function') {
        try {
            return route('bank_soal.index');
        } catch {
            return '/bank-soal';
        }
    }
    return '/bank-soal';
});

const navLinks = computed(() => {
    const urls = portalUrls.value;
    const linksByVariant = {
        gateway: [
            { label: 'Portal Murid', href: urls.student },
            { label: 'Portal Tentor', href: urls.tutor },
            { label: 'Keamanan Escrow', href: '#standar-keamanan' },
            { label: 'Cara Kerja', href: '#cara-kerja' },
            { label: 'FAQ', href: '#faq' },
        ],
        student: [
            { label: 'Cari Tentor', href: '#search-section' },
            { label: 'Cara Kerja', href: '#how-it-works' },
            { label: 'Garansi Escrow', href: '#keunggulan' },
            { label: 'Bank Soal SMA', href: bankSoalHref.value, inertia: true },
            { label: 'Portal Tentor', href: urls.tutor },
        ],
        tutor: [
            { label: 'Keunggulan Tentor', href: '#keunggulan-tentor' },
            { label: 'Alur Bergabung', href: '#alur-gabung' },
            { label: 'FAQ Tentor', href: '#faq-tentor' },
            { label: 'Portal Murid', href: urls.student },
            { label: 'Halaman Utama', href: urls.main },
        ],
        unified: [
            { label: 'Cari Tentor', href: '#search-section' },
            { label: 'Cara Kerja', href: '#how-it-works' },
            { label: 'Garansi Escrow', href: '#keunggulan' },
            { label: 'Bank Soal SMA', href: bankSoalHref.value, inertia: true },
            { label: 'FAQ & Bantuan', href: '#faq' },
        ],
    };

    return linksByVariant[props.variant] ?? linksByVariant.unified;
});

const brandTagline = computed(() => {
    const taglines = {
        gateway: 'Ekosistem bimbingan belajar tatap muka SMA di Soloraya dengan sistem Escrow 100% dan validasi kehadiran PIN Zero-Trust.',
        student: 'Platform pencarian guru privat tatap muka SMA ke rumah dengan jaminan keamanan dana Escrow 100% dan verifikasi PIN.',
        tutor: 'Portal mitra pengajar tatap muka SMA di Soloraya dengan sistem honor transparan, zonasi fleksibel, dan pencairan aman.',
        unified: 'Platform bimbingan belajar tatap muka SMA di rumah pertama dengan jaminan escrow 100% dan pencarian tentor berbasis zonasi GPS di Soloraya.',
    };
    return taglines[props.variant] ?? taglines.unified;
});

const whatsappHref = getTegohWhatsappUrl();

const showLegalModal = ref(false);
const legalType = ref('privacy');

const openLegal = (type) => {
    legalType.value = type;
    showLegalModal.value = true;
};
</script>

<template>
    <footer class="mt-auto bg-slate-900 text-slate-300 pt-12 pb-8 border-t border-slate-800 relative z-10">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-1 md:grid-cols-12 gap-8 lg:gap-10 pb-10">
                <!-- Col 1: Brand & Sosial Media -->
                <div class="md:col-span-5 space-y-4">
                    <a :href="portalUrls.main" class="inline-flex items-center gap-3 group">
                        <img
                            src="/images/logo-color.png"
                            alt="TEGOH Logo"
                            class="w-10 h-10 rounded-xl shadow-md object-contain"
                        />
                        <div>
                            <span class="font-sans font-extrabold text-xl text-white tracking-wider block leading-none">TEGOH</span>
                            <span class="text-[11px] text-slate-400">Bimbingan Tatap Muka SMA Soloraya</span>
                        </div>
                    </a>

                    <p class="text-sm text-slate-400 max-w-md leading-relaxed">
                        {{ brandTagline }}
                    </p>

                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <a
                            :href="TEGOH_CONTACT.instagramUrl"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="Instagram resmi TEGOH"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg bg-slate-800/90 hover:bg-slate-800 border border-slate-700/80 text-xs font-medium text-slate-200 hover:text-white transition"
                        >
                            <svg class="w-4 h-4 text-pink-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
                                <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                <line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
                            </svg>
                            <span>{{ TEGOH_CONTACT.instagramHandle }}</span>
                        </a>

                        <a
                            :href="TEGOH_CONTACT.websiteUrl"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-800/90 hover:bg-slate-800 border border-slate-700/80 text-xs font-medium text-slate-300 hover:text-white transition"
                        >
                            <svg class="w-3.5 h-3.5 text-sky-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18Zm0 0c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m-8.485 6h16.97M3.515 15h16.97" />
                            </svg>
                            <span>{{ TEGOH_CONTACT.websiteDomain }}</span>
                        </a>
                    </div>
                </div>

                <!-- Col 2: Navigasi Cepat -->
                <div class="md:col-span-3">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-300 mb-3.5">
                        Navigasi Cepat
                    </h4>
                    <ul class="space-y-2.5 text-sm text-slate-400">
                        <li v-for="item in navLinks" :key="item.label">
                            <Link
                                v-if="item.inertia"
                                :href="item.href"
                                class="hover:text-white transition"
                            >
                                {{ item.label }}
                            </Link>
                            <a
                                v-else
                                :href="item.href"
                                class="hover:text-white transition"
                            >
                                {{ item.label }}
                            </a>
                        </li>
                    </ul>
                </div>

                <!-- Col 3: Hubungi Kami & Lokasi -->
                <div class="md:col-span-4">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-300 mb-3.5">
                        Hubungi Kami
                    </h4>
                    <ul class="space-y-3 text-sm text-slate-400">
                        <li>
                            <a
                                :href="whatsappHref"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2.5 hover:text-white transition group"
                            >
                                <svg class="w-4 h-4 text-emerald-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a.75.75 0 0 1-1.154-.683c.094-.78.43-1.637.95-2.39C3.805 16.386 3 14.302 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z" />
                                </svg>
                                <span>WhatsApp CS: <strong class="font-semibold text-slate-200 group-hover:text-white">{{ TEGOH_CONTACT.phoneDisplay }}</strong></span>
                            </a>
                        </li>

                        <li>
                            <a
                                :href="`mailto:${TEGOH_CONTACT.email}`"
                                class="inline-flex items-center gap-2.5 hover:text-white transition"
                            >
                                <svg class="w-4 h-4 text-sky-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 0 1-2.25 2.25h-15a2.25 2.25 0 0 1-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25m19.5 0v.243a2.25 2.25 0 0 1-1.07 1.916l-7.5 4.615a2.25 2.25 0 0 1-2.36 0L3.32 8.91a2.25 2.25 0 0 1-1.07-1.916V6.75" />
                                </svg>
                                <span>{{ TEGOH_CONTACT.email }}</span>
                            </a>
                        </li>

                        <li>
                            <a
                                :href="TEGOH_CONTACT.instagramUrl"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center gap-2.5 hover:text-white transition"
                            >
                                <svg class="w-4 h-4 text-pink-400 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="2" y="2" width="20" height="20" rx="5" ry="5" />
                                    <path d="M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" />
                                    <line x1="17.5" y1="6.5" x2="17.51" y2="6.5" />
                                </svg>
                                <span>Instagram: {{ TEGOH_CONTACT.instagramHandle }}</span>
                            </a>
                        </li>

                        <li class="inline-flex items-center gap-2.5 text-slate-400">
                            <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 10.5a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 10.5c0 7.142-7.5 11.25-7.5 11.25S4.5 17.642 4.5 10.5a7.5 7.5 0 1 1 15 0Z" />
                            </svg>
                            <span>{{ TEGOH_CONTACT.location }}</span>
                        </li>
                    </ul>
                </div>
            </div>

            <!-- Bottom Legal & Copyright Bar -->
            <div class="pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-400">
                <p>
                    © 2026 <strong class="text-white">TEGOH</strong> ({{ TEGOH_CONTACT.websiteDomain }}) — Hak Cipta Dilindungi.
                </p>

                <div class="flex items-center gap-4">
                    <button
                        type="button"
                        @click="openLegal('privacy')"
                        class="hover:text-white hover:underline transition cursor-pointer"
                    >
                        Kebijakan Privasi
                    </button>
                    <span class="text-slate-600">•</span>
                    <button
                        type="button"
                        @click="openLegal('terms')"
                        class="hover:text-white hover:underline transition cursor-pointer"
                    >
                        Syarat &amp; Ketentuan
                    </button>
                </div>
            </div>
        </div>

        <LegalModal
            :show="showLegalModal"
            :type="legalType"
            @close="showLegalModal = false"
        />
    </footer>
</template>
