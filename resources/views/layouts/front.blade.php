<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    @head

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Fonts (Inter) -->
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap" rel="stylesheet" />

    <!-- Shared styles -->
    <link rel="stylesheet" href="{{ asset('css/style.css') }}" />
    @livewireStyles
</head>
@php
    $ownerWa = preg_replace('/\D+/', '', (string) \App\Models\AppSettingModel::getVal('whatsapp_number', '6289652764880'));
@endphp
<body class="bg-[var(--canvas-night)] text-[var(--on-primary)]" data-lenis="true">

    <!-- Nav Dark (canvas-night) -->
    <header class="sticky top-0 z-40 bg-black/85 ring-1 ring-white/10 backdrop-blur">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="flex h-16 items-center justify-between">
                <a href="/" class="font-semibold tracking-wide text-lg">Bli Catra Transport</a>

                <nav class="hidden md:flex items-center gap-6 text-sm text-[rgba(255,255,255,0.9)]">
                    <a class="hover:text-white {{ request()->is('/') ? 'text-white font-semibold' : '' }}" href="/">{{ __('Beranda') }}</a>
                    <a class="hover:text-white {{ request()->is('armada*') ? 'text-white font-semibold' : '' }}" href="/armada">{{ __('Armada') }}</a>
                    <a class="hover:text-white {{ request()->is('cek-booking') ? 'text-white font-semibold' : '' }}" href="/cek-booking">{{ __('Cek Booking') }}</a>
                    <a class="hover:text-white {{ request()->is('faq') ? 'text-white font-semibold' : '' }}" href="/faq">{{ __('FAQ') }}</a>
                    <a class="hover:text-white" href="/#contact">{{ __('Kontak') }}</a>
                </nav>

                <div class="flex items-center gap-3 relative z-10">
                    <div class="hidden sm:inline-flex items-center rounded-full border border-white/25 bg-white/10 p-0.5 text-xs font-semibold">
                        <a href="/lang/id" class="rounded-full px-2.5 py-1 transition {{ app()->getLocale() === 'id' ? 'bg-white text-black' : 'text-white/80 hover:text-white' }}">ID</a>
                        <a href="/lang/en" class="rounded-full px-2.5 py-1 transition {{ app()->getLocale() === 'en' ? 'bg-white text-black' : 'text-white/80 hover:text-white' }}">EN</a>
                    </div>
                    <a class="btn-pill btn-outline-on-dark" href="https://wa.me/{{ $ownerWa }}" target="_blank" rel="noreferrer">{{ __('Chat 24/7') }}</a>
                    <button
                        id="mobileMenuButton"
                        class="md:hidden text-white/90"
                        aria-label="menu"
                        aria-controls="mobileMenu"
                        aria-expanded="false"
                    >
                        ☰
                    </button>
                </div>
            </div>
        </div>
    </header>

    <!-- Mobile menu -->
    <div id="mobileMenu" class="fixed inset-0 z-40 md:hidden pointer-events-none" aria-hidden="true">
        <div id="mobileMenuOverlay" class="absolute inset-0 bg-black/60 opacity-0 transition-opacity"></div>
        <div class="absolute right-0 top-0 h-full w-[85%] max-w-xs bg-[var(--canvas-night)] text-[var(--on-primary)] shadow-2xl transform translate-x-full transition-transform" role="dialog" aria-modal="true" aria-label="Menu navigasi">
            <div class="flex items-center justify-between px-5 py-4">
                <div class="font-semibold tracking-wide">Bli Catra Transport</div>
                <button id="mobileMenuClose" class="text-white/90" aria-label="Tutup menu">✕</button>
            </div>
            <nav class="flex flex-col gap-1 px-5 pb-6">
                <a class="rounded-lg px-3 py-3 text-sm hover:bg-white/10 {{ request()->is('/') ? 'bg-white/10 font-semibold' : '' }}" href="/" data-mobile-nav-link>Beranda</a>
                <a class="rounded-lg px-3 py-3 text-sm hover:bg-white/10 {{ request()->is('armada*') ? 'bg-white/10 font-semibold' : '' }}" href="/armada" data-mobile-nav-link>Armada</a>
                <a class="rounded-lg px-3 py-3 text-sm hover:bg-white/10" href="/#services" data-mobile-nav-link>Layanan</a>
                <a class="rounded-lg px-3 py-3 text-sm hover:bg-white/10" href="/#about" data-mobile-nav-link>Tentang Kami</a>
                <a class="rounded-lg px-3 py-3 text-sm hover:bg-white/10" href="/#contact" data-mobile-nav-link>Kontak</a>
                <div class="mt-3 h-px bg-white/10"></div>
                <a class="btn-pill btn-outline-on-dark mt-4 w-full justify-center" href="/#contact" data-mobile-nav-link>Hubungi</a>
                <a class="btn-pill btn-outline-on-dark mt-3 w-full justify-center" href="https://wa.me/{{ $ownerWa }}" target="_blank" rel="noreferrer" data-mobile-nav-link>Chat 24/7</a>
            </nav>
        </div>
    </div>

    <!-- Main Content -->
    {{ $slot }}

    <!-- Footer -->
    <footer class="bg-[var(--canvas-night)] text-[var(--on-primary)]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-14">
            <div class="grid gap-8 md:grid-cols-4">
                <div class="md:col-span-1">
                    <div class="text-lg font-semibold">Bli Catra Transport</div>
                    <p class="mt-3 text-sm text-white/70">{{ __('Perjalanan nyaman dan elegan di Pulau Dewata.') }}</p>
                </div>
                <div>
                    <div class="text-sm font-semibold">{{ __('Menu') }}</div>
                    <ul class="mt-3 space-y-2 text-sm text-white/70">
                        <li><a class="hover:text-white" href="/armada">{{ __('Armada') }}</a></li>
                        <li><a class="hover:text-white" href="/#services">{{ __('Layanan') }}</a></li>
                        <li><a class="hover:text-white" href="/faq">{{ __('FAQ') }}</a></li>
                        <li><a class="hover:text-white" href="/syarat-ketentuan">{{ __('Syarat & Ketentuan') }}</a></li>
                        <li><a class="hover:text-white" href="/#contact">{{ __('Kontak') }}</a></li>
                    </ul>
                </div>
                <div>
                    <div class="text-sm font-semibold">Keunggulan</div>
                    <ul class="mt-3 space-y-2 text-sm text-white/70">
                        <li>Chat 24/7</li>
                        <li>Armada Prima</li>
                        <li>Sopir Profesional</li>
                    </ul>
                </div>
                <div>
                    <div class="text-sm font-semibold">CTA</div>
                    <a class="btn-pill btn-outline-on-dark mt-3" href="https://wa.me/{{ $ownerWa }}" target="_blank" rel="noreferrer">Chat via WhatsApp</a>
                    <div class="mt-3 text-xs text-white/50">© <span id="year"></span> Bli Catra Transport. All rights reserved.</div>
                </div>
            </div>
        </div>
    </footer>

    <!-- Floating WhatsApp (mobile only to avoid overlapping desktop controls) -->
    <div class="wa-float md:hidden">
        <a class="btn-pill btn-aloe border border-black/15 shadow-lg" href="https://wa.me/{{ $ownerWa }}" target="_blank" rel="noreferrer" aria-label="Chat WhatsApp 24/7">
            <span class="mr-2">💬</span> WhatsApp 24/7
        </a>
    </div>

    <script>
        document.getElementById('year').textContent = new Date().getFullYear();

        (function () {
            const button = document.getElementById('mobileMenuButton');
            const menu = document.getElementById('mobileMenu');
            const overlay = document.getElementById('mobileMenuOverlay');
            const closeBtn = document.getElementById('mobileMenuClose');
            const navLinks = menu ? menu.querySelectorAll('[data-mobile-nav-link]') : [];

            if (!button || !menu || !overlay || !closeBtn) return;

            function isOpen() { return menu.getAttribute('data-open') === 'true'; }
            function setOpen(open) {
                menu.setAttribute('data-open', open ? 'true' : 'false');
                if (open) {
                    menu.classList.remove('pointer-events-none', 'opacity-0');
                    overlay.classList.remove('opacity-0');
                    overlay.classList.add('opacity-100');
                    menu.setAttribute('aria-hidden', 'false');
                    button.setAttribute('aria-expanded', 'true');
                    const drawer = menu.querySelector('div.absolute.right-0');
                    if (drawer) drawer.classList.remove('translate-x-full');
                    if (window.lenis) window.lenis.stop();
                } else {
                    overlay.classList.add('opacity-0');
                    overlay.classList.remove('opacity-100');
                    menu.setAttribute('aria-hidden', 'true');
                    button.setAttribute('aria-expanded', 'false');
                    const drawer = menu.querySelector('div.absolute.right-0');
                    if (drawer) drawer.classList.add('translate-x-full');
                    menu.classList.add('pointer-events-none');
                    if (window.lenis) window.lenis.start();
                }
            }

            setOpen(false);
            button.addEventListener('click', function () { setOpen(!isOpen()); });
            closeBtn.addEventListener('click', function () { setOpen(false); });
            overlay.addEventListener('click', function () { setOpen(false); });
            navLinks.forEach(function (link) { link.addEventListener('click', function () { setOpen(false); }); });
            window.addEventListener('resize', function () { if (window.innerWidth >= 768) setOpen(false); });
        })();
    </script>
    @livewireScripts
</body>
</html>
