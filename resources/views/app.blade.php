<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title inertia>{{ config('app.name', 'Laravel') }}</title>

        <!-- Favicon & Search Engine Icons -->
        <link rel="icon" type="image/x-icon" href="/favicon.ico">
        <link rel="icon" type="image/png" sizes="16x16" href="/favicon-16x16.png">
        <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png">
        <link rel="icon" type="image/png" sizes="48x48" href="/favicon-48x48.png">
        <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">
        <meta name="theme-color" content="#355982">

        @php
            $reqHost = strtolower(request()->getHost());
            $baseDomain = strtolower((string) config('app.base_domain', 'tegoh.id'));
            $studentHost = strtolower((string) config('app.student_subdomain', 'murid')) . '.' . $baseDomain;
            $tutorHost = strtolower((string) config('app.tutor_subdomain', 'tentor')) . '.' . $baseDomain;

            $canonicalHost = match (true) {
                $reqHost === $studentHost || str_starts_with($reqHost, 'murid.') => $studentHost,
                $reqHost === $tutorHost || str_starts_with($reqHost, 'tentor.') => $tutorHost,
                default => $baseDomain,
            };

            $reqPath = request()->getPathInfo();
            $canonicalPath = ($reqPath === '' || $reqPath === '/') ? '/' : rtrim($reqPath, '/');
            $canonicalUrl = 'https://' . $canonicalHost . $canonicalPath;

            $isIndexable = request()->isMethod('GET')
                && request()->is('/')
                && in_array($reqHost, [$baseDomain, $studentHost, $tutorHost], true);

            $seoTitle = match ($canonicalHost) {
                $studentHost => 'TEGOH Murid - Cari Guru Privat Tatap Muka SMA Terbaik',
                $tutorHost => 'TEGOH Tentor - Portal Mitra Pengajar Tatap Muka',
                default => 'TEGOH - Bimbingan Tatap Muka SMA Terbaik di Rumahmu',
            };

            $seoDesc = match ($canonicalHost) {
                $studentHost => 'Portal Murid TEGOH untuk mencari guru privat tatap muka SMA terpercaya di Soloraya dengan sistem jadwal dan escrow aman.',
                $tutorHost => 'Portal Mitra Tentor TEGOH untuk mengelola jadwal mengajar, profil pengajar, dan penarikan dana secara transparan.',
                default => 'Platform Bimbel Tatap Muka SMA Bergaransi Escrow Pertama di Soloraya. Temukan guru privat terpercaya datang langsung ke rumahmu.',
            };
        @endphp

        <meta name="robots" content="{{ $isIndexable ? 'index, follow' : 'noindex, nofollow' }}">
        <link rel="canonical" href="{{ $canonicalUrl }}">

        <!-- SEO & Social Search Preview (OpenGraph / Twitter) -->
        <meta name="description" content="{{ $seoDesc }}">
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:title" content="{{ $seoTitle }}">
        <meta property="og:description" content="{{ $seoDesc }}">
        <meta property="og:image" content="https://tegoh.id/images/og-preview.png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="{{ $seoTitle }}">
        <meta name="twitter:description" content="{{ $seoDesc }}">
        <meta name="twitter:image" content="https://tegoh.id/images/og-preview.png">

        <!-- Google Search Structured Data (Logo & Organization) -->
        <script type="application/ld+json">
        {
            "@@context": "https://schema.org",
            "@@type": "EducationalOrganization",
            "name": "TEGOH",
            "url": "https://{{ $canonicalHost }}/",
            "logo": "https://tegoh.id/images/logo-color.png",
            "description": @json($seoDesc),
            "sameAs": [
                "https://tegoh.id/",
                "https://murid.tegoh.id/",
                "https://tentor.tegoh.id/",
                "https://lab.tegoh.id/"
            ]
        }
        </script>

        <!-- Fonts: TEGOH Standard (Lora & Source Sans 3) + LogicLab Game Fonts (Fredoka, Nunito, JetBrains Mono) -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=JetBrains+Mono:wght@600;700;800&family=Lora:ital,wght@0,500;0,600;0,700;1,500;1,600&family=Nunito:wght@500;600;700;800;900&family=Source+Sans+3:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

        <!-- Midtrans Snap SDK -->
        <script
            src="{{ config('services.midtrans.is_production') ? 'https://app.midtrans.com/snap/snap.js' : 'https://app.sandbox.midtrans.com/snap/snap.js' }}"
            data-client-key="{{ config('services.midtrans.client_key') }}"
        ></script>

        <!-- Scripts -->
        @routes
        @vite(['resources/js/app.js', "resources/js/Pages/{$page['component']}.vue"])
        @inertiaHead
    </head>
    <body class="font-sans antialiased">
        @inertia
    </body>
</html>
