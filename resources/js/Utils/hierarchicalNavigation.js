import { router } from '@inertiajs/vue3';

/**
 * Mendapatkan URL induk hirarkis (parent route) dari sebuah path halaman.
 * Digunakan untuk tombol back HP / gesture back agar kembali ke hirarki atas/dasar,
 * bukan kembali ke urutan kronologis browser yang membingungkan.
 */
export function getHierarchicalParent(pathname) {
    if (!pathname) return null;

    // Bersihkan trailing slash, query param, dan hash
    const path = pathname.split('?')[0].split('#')[0].replace(/\/$/, '') || '/';

    // -------------------------------------------------------------
    // LEVEL 2: Sub-halaman / Detail
    // -------------------------------------------------------------
    // Ruang chat 1-on-1 -> Induk: Daftar Pesan (/chats)
    if (/^\/chat\/[^\/]+$/.test(path)) {
        return '/chats';
    }

    // Form booking tentor -> Induk: Profil Tentor (/tutor/{id})
    if (/^\/tutor\/[^\/]+\/book$/.test(path)) {
        const match = path.match(/^\/tutor\/([^\/]+)\/book$/);
        return `/tutor/${match[1]}`;
    }

    // Profil publik tentor -> Induk: Beranda (/dashboard)
    if (/^\/tutor\/[^\/]+$/.test(path)) {
        return '/dashboard';
    }

    // Detail pesanan / booking -> Induk: Beranda (/dashboard)
    if (/^\/booking\/[^\/]+$/.test(path)) {
        return '/dashboard';
    }

    // Edit profil -> Induk: Hub Profil (/profile)
    if (/^\/profile\/edit$/.test(path)) {
        return '/profile';
    }

    // Unduh bank soal -> Induk: Bank Soal (/bank-soal)
    if (/^\/bank-soal\/[^\/]+$/.test(path)) {
        return '/bank-soal';
    }

    // -------------------------------------------------------------
    // LEVEL 1: Tab Utama & Hub -> Induk: Beranda (/dashboard)
    // -------------------------------------------------------------
    const level1Routes = [
        '/chats',
        '/schedule',
        '/tutor/schedule',
        '/bank-soal',
        '/profile',
        '/tutor/settings',
        '/tutor/payouts',
        '/history',
        '/notifications',
        '/search',
    ];

    if (level1Routes.includes(path)) {
        return '/dashboard';
    }

    // LEVEL 0: Beranda (/dashboard) atau halaman publik (tanpa parent guard)
    return null;
}

/**
 * Inisialisasi guard navigasi hirarkis untuk menangkap event popstate (tombol back HP / swipe gesture).
 */
export function setupHierarchicalNavigation() {
    if (typeof window === 'undefined') return;

    let currentPath = window.location.pathname;

    // Update tracking setiap kali navigasi Inertia berhasil
    router.on('navigate', () => {
        currentPath = window.location.pathname;
    });

    // Tangkap popstate pada capturing phase (sebelum browser/Inertia mengeksekusi visit acak)
    window.addEventListener(
        'popstate',
        (event) => {
            const fromPath = currentPath;
            const targetPath = window.location.pathname;

            // Perbarui currentPath ke lokasi browser saat ini
            currentPath = targetPath;

            const parent = getHierarchicalParent(fromPath);
            if (!parent) return;

            const normTarget = targetPath.split('?')[0].replace(/\/$/, '') || '/';
            const normParent = parent.split('?')[0].replace(/\/$/, '') || '/';

            // Jika browser kebetulan sudah mundur ke parent yang tepat, biarkan natural
            if (normTarget === normParent) {
                return;
            }

            // Jika mundur ke halaman yang tidak sesuai hirarki (misal dari /chat/{id} loncat ke /dashboard),
            // hentikan eksekusi popstate liar dan arahkan secara tegas ke induk hirarkisnya.
            event.stopImmediatePropagation();

            router.visit(parent, {
                replace: true,
                preserveScroll: false,
            });
        },
        true, // Capturing phase
    );
}
