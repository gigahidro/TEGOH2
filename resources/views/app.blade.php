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

        <!-- SEO & Social Search Preview (OpenGraph / Twitter) -->
        <meta name="description" content="Platform Bimbel Tatap Muka SMA Bergaransi Escrow Pertama di Soloraya. Temukan guru privat terpercaya datang langsung ke rumahmu.">
        <meta property="og:type" content="website">
        <meta property="og:url" content="https://tegoh.id/">
        <meta property="og:title" content="TEGOH - Bimbingan Tatap Muka SMA Terbaik di Rumahmu">
        <meta property="og:description" content="Platform Bimbel Tatap Muka SMA Bergaransi Escrow Pertama di Soloraya. Temukan guru privat terpercaya datang langsung ke rumahmu.">
        <meta property="og:image" content="https://tegoh.id/images/og-preview.png">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:title" content="TEGOH - Bimbingan Tatap Muka SMA Terbaik di Rumahmu">
        <meta name="twitter:description" content="Platform Bimbel Tatap Muka SMA Bergaransi Escrow Pertama di Soloraya.">
        <meta name="twitter:image" content="https://tegoh.id/images/og-preview.png">

        <!-- Google Search Structured Data (Logo & Organization) -->
        @verbatim
        <script type="application/ld+json">
        {
            "@context": "https://schema.org",
            "@type": "EducationalOrganization",
            "name": "TEGOH",
            "url": "https://tegoh.id",
            "logo": "https://tegoh.id/images/logo-color.png",
            "description": "Platform Bimbel Tatap Muka SMA Bergaransi Escrow Pertama di Soloraya"
        }
        </script>
        @endverbatim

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
