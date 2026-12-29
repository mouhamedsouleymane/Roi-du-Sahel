<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ config('app.name', 'Les Rois du Sahel') }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo_roi.jpeg') }}">

    {{-- PWA : manifest, icônes, service worker + proposition d’installation --}}
    @include('layouts.partials.pwa')

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net" crossorigin>
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" media="print" onload="this.media='all'" />
    <noscript><link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap" rel="stylesheet" /></noscript>

    <!-- Scripts -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- Alpine.js Cloak to prevent flash of modals/elements on load -->
    <style>
        [x-cloak] { display: none !important; }
    </style>
</head>

<body class="font-sans antialiased bg-slate-50 text-slate-900 min-h-screen" x-data="{
    sidebarOpen: false,
    sidebarCollapsed: localStorage.getItem('sidebar_collapsed') === 'true',
    toggleCollapse() {
        this.sidebarCollapsed = !this.sidebarCollapsed;
        localStorage.setItem('sidebar_collapsed', this.sidebarCollapsed);
    }
}">

    <!-- Fixed Desktop Sidebar (desktop only) -->
    @include('layouts.sidebar')

    <!-- Mobile Drawer Overlay -->
    <div x-show="sidebarOpen"
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        @click="sidebarOpen = false"
        class="fixed inset-0 bg-slate-950/60 backdrop-blur-sm z-40 md:hidden"
        style="display: none;">
    </div>

    <!-- Mobile Sidebar Drawer (mobile only, visible when sidebarOpen = true) -->
    <div x-show="sidebarOpen"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="-translate-x-full"
        x-transition:enter-end="translate-x-0"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed inset-y-0 left-0 w-72 max-w-[85vw] bg-gradient-to-b from-purple-950 via-purple-900 to-slate-950 z-50 md:hidden overflow-y-auto flex flex-col shadow-2xl"
        style="display: none;">
        @include('layouts.sidebar-mobile')
    </div>

    <!-- Main Content Area: Offset by margin-left dynamically (md:ml-64 when expanded, md:ml-16 when collapsed mini-bar) -->
    <div :class="sidebarCollapsed ? 'md:ml-16!' : 'md:ml-64!'"
        class="md:ml-64 transition-all duration-300 ease-in-out flex-1 flex flex-col min-w-0 min-h-screen">

        <!-- Top Sticky Navbar -->
        <header class="bg-yellow-500 border-b border-slate-200/80 sticky top-0 z-20 shadow-xs flex-shrink-0">
            <div class="px-4 sm:px-6 lg:px-8 py-3 flex items-center justify-between">
                <!-- Mobile Hamburger Button & Brand Logo -->
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen"
                        class="p-2 rounded-lg text-purple-950 hover:bg-purple-50 md:hidden focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 6h16M4 12h16M4 18h16"></path>
                        </svg>
                    </button>

                    <div class="flex items-center gap-2">
                        <img src="{{ asset('images/logo_roi.jpeg') }}" alt="Logo"
                            class="w-7 h-7 rounded-full object-cover ring-2 ring-amber-400">
                        <span class="font-extrabold text-sm text-purple-950 tracking-wide hidden sm:inline">CSP Les Rois
                            du Sahel</span>
                    </div>
                </div>

                <!-- User Profile Top Dropdown & Brand Tag -->
                <div class="flex items-center gap-3">
                    @php
                        $navAcademicYears = \App\Models\AcademicYear::orderByDesc('start_date')->get();
                        $navCurrentYear = \App\Models\AcademicYear::getActive();
                        $navRealActiveYear = \App\Models\AcademicYear::getRealActive();
                        $navIsArchiveMode = \App\Models\AcademicYear::isViewingArchive();
                    @endphp
                    @if ($navAcademicYears->count() > 1)
                        <form method="POST" action="{{ route('academic-years.switch-view') }}" class="flex items-center">
                            @csrf
                            <select name="academic_year_id" onchange="this.form.submit()" data-no-searchable="true"
                                title="Changer l'année scolaire consultée (votre session uniquement)"
                                class="text-xs font-black rounded-xl py-1.5 pl-2.5 pr-7 border shadow-xs cursor-pointer transition {{ $navIsArchiveMode ? 'bg-indigo-950 text-amber-300 border-indigo-800' : 'bg-white/90 text-purple-950 border-purple-900/20 hover:bg-white' }}">
                                @foreach ($navAcademicYears as $ay)
                                    <option value="{{ $ay->id }}" {{ $navCurrentYear?->id === $ay->id ? 'selected' : '' }} class="text-slate-900 bg-white">
                                        {{ $ay->is_active ? '📅 ' : '📂 ' }}{{ $ay->name }}{{ $ay->is_active ? ' (Active)' : ($ay->is_closed ? ' (Clôturée)' : ' (Archive)') }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    @endif

                    <a href="{{ route('messages.index') }}"
                        class="px-2.5 py-1 bg-white/80 hover:bg-white text-purple-950 border border-purple-900/20 rounded-xl text-xs font-black shadow-xs transition flex items-center gap-1.5"
                        title="Messagerie & Annonces">
                        <span>💬</span>
                        <span class="hidden md:inline">Messagerie</span>
                    </a>

                    <a href="{{ route('home') }}" target="_blank"
                        class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1 bg-amber-50 text-amber-950 border border-amber-300/60 rounded-full text-xs font-black hover:bg-amber-100 transition">
                        🌐 Site Web / Vitrine
                    </a>

                    <x-dropdown align="right" width="48">
                        <x-slot name="trigger">
                            <button
                                class="flex items-center gap-2 px-3 py-1.5 rounded-xl border border-slate-200 hover:bg-slate-50 transition text-xs font-bold text-slate-700">
                                <div
                                    class="w-7 h-7 rounded-full bg-gradient-to-tr from-amber-400 to-purple-800 text-white font-bold flex items-center justify-center text-xs">
                                    {{ mb_substr(Auth::user()->name ?? 'U', 0, 1) }}
                                </div>
                                <span class="hidden sm:inline">{{ Auth::user()->name }}</span>
                                <svg class="w-4 h-4 text-slate-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 9l-7 7-7-7"></path>
                                </svg>
                            </button>
                        </x-slot>

                        <x-slot name="content">
                            <x-dropdown-link :href="route('profile.edit')">
                                👤 {{ __('Profil') }}
                            </x-dropdown-link>

                            <!-- Authentication -->
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                    🚪 {{ __('Se déconnecter') }}
                                </x-dropdown-link>
                            </form>
                        </x-slot>
                    </x-dropdown>
                </div>
            </div>
        </header>

        @if ($navIsArchiveMode && $navCurrentYear)
            <div class="bg-gradient-to-r from-indigo-950 via-purple-950 to-indigo-950 text-white px-4 sm:px-6 lg:px-8 py-2.5 border-b border-amber-400/40 flex flex-wrap items-center justify-between gap-3 text-xs shadow-sm">
                <div class="flex items-center gap-2 font-bold">
                    <span class="text-base">📂</span>
                    <span>
                        Mode Consultation Historique : vous consultez l'année scolaire
                        <strong class="text-amber-300 font-black">{{ $navCurrentYear->name }}</strong>
                        @if ($navCurrentYear->is_closed)
                            <span class="ml-1 px-2 py-0.5 rounded-full bg-rose-500/20 text-rose-200 border border-rose-400/30 text-[10px] font-black uppercase">Clôturée · Lecture seule</span>
                        @endif
                        @if ($navRealActiveYear)
                            <span class="text-purple-200 hidden sm:inline"> — Année active : {{ $navRealActiveYear->name }}</span>
                        @endif
                    </span>
                </div>
                <form method="POST" action="{{ route('academic-years.reset-view') }}">
                    @csrf
                    <button type="submit"
                        class="px-3 py-1 rounded-xl bg-amber-400 hover:bg-amber-300 text-purple-950 font-black text-[11px] shadow-xs transition cursor-pointer">
                        ↩️ Revenir à l'année active{{ $navRealActiveYear ? ' ('.$navRealActiveYear->name.')' : '' }}
                    </button>
                </form>
            </div>
        @endif

        <!-- Main Page Slot -->
        <main class="flex-1 flex flex-col {{ request()->routeIs('messages.*') ? 'bg-[#0B101B] md:bg-slate-100 overflow-hidden' : 'bg-slate-50' }}">
            @isset($header)
                <header class="bg-white border-b border-slate-200/80 shadow-xs">
                    <div class="w-full px-4 sm:px-6 lg:px-8 py-5">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            {{ $slot }}
        </main>

    </div>

    <!-- Global Confirmation Modal -->
    <x-confirm-modal />

    <!-- Global Toast Notifications (Succès, Erreur, Avertissement, Info) -->
    <x-toast-notification />

    {{-- PWA : bannière de proposition d’installation --}}
    @include('layouts.partials.pwa-install-banner')

    @stack('scripts')
</body>

</html>
