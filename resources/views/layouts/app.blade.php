<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'CargoTrace') }} — Global Logistics Visibility</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="font-sans antialiased bg-stone-100 text-gray-800" x-data="{ sidebarOpen: false }">
    <div class="min-h-screen flex">

        <!-- Sidebar Hijau Tua (Deep Forest Green) -->
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'"
            class="fixed inset-y-0 left-0 z-40 w-68 bg-[#062c22] text-emerald-50 flex flex-col justify-between transition-transform duration-200 lg:translate-x-0 lg:static lg:inset-0 shadow-xl">

            <div>
                <!-- Logo Header -->
                <div class="p-5 border-b border-emerald-800/60 flex items-center justify-between">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/20 border border-emerald-400/30 flex items-center justify-center text-xl">
                            🚢
                        </div>
                        <div>
                            <div class="font-extrabold text-lg tracking-tight text-white">CargoTrace</div>
                            <div class="text-[10px] uppercase tracking-widest text-emerald-300/80">Logistics Visibility</div>
                        </div>
                    </a>
                    <button @click="sidebarOpen = false" class="lg:hidden text-emerald-200 hover:text-white">✕</button>
                </div>

                <!-- Navigation Menu -->
                <nav class="p-3.5 space-y-1 text-sm overflow-y-auto max-h-[calc(100vh-190px)]">
                    <div class="px-3 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-400/70">Operasional Utama</div>

                    <a href="{{ route('dashboard') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('dashboard') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>📊</span>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('shipments.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('shipments.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>📦</span>
                        <span>Pengiriman</span>
                    </a>

                    <a href="{{ route('tracking.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('tracking.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>📍</span>
                        <span>Pelacakan & Cuaca</span>
                    </a>

                    <a href="{{ route('exceptions.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('exceptions.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>⚠️</span>
                        <span>Pengecualian</span>
                    </a>

                    @unless(Auth::user()->isCustomer())
                    <a href="{{ route('reports.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('reports.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>📑</span>
                        <span>Laporan</span>
                    </a>
                    @endunless

                    <div class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-emerald-400/70">Master Data & Sistem</div>

                    @unless(Auth::user()->isCustomer())
                    <a href="{{ route('carriers.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('carriers.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>🚢</span>
                        <span>Perusahaan Pengiriman</span>
                    </a>

                    <a href="{{ route('locations.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('locations.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>🗺️</span>
                        <span>Lokasi & Fasilitas</span>
                    </a>
                    @endunless

                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('users.index') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('users.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                            <span>👥</span>
                            <span>Pengguna & Hak Akses</span>
                        </a>
                    @endif

                    <a href="{{ route('notifications.index') }}"
                        class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('notifications.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                        <span>🔔</span>
                        <span>Notifikasi</span>
                        @php $unreadCount = Auth::user()->unreadNotifications()->count(); @endphp
                        @if($unreadCount > 0)
                            <span class="ml-auto text-[11px] font-bold px-2 py-0.5 rounded-full bg-rose-500 text-white">{{ $unreadCount > 99 ? '99+' : $unreadCount }}</span>
                        @endif
                    </a>

                    @if(Auth::user()->isAdmin())
                        <a href="{{ route('audit-logs.index') }}"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl font-medium transition {{ request()->routeIs('audit-logs.*') ? 'bg-emerald-600 text-white shadow-md shadow-emerald-950/50' : 'text-emerald-100/80 hover:bg-emerald-900/60 hover:text-white' }}">
                            <span>📜</span>
                            <span>Audit Log</span>
                        </a>
                    @endif
                </nav>
            </div>

            <!-- Bottom User Profile & Logout -->
            <div class="p-4 border-t border-emerald-800/60 bg-[#042119]">
                <div class="flex items-center gap-3 mb-3">
                    <div class="w-9 h-9 rounded-full bg-emerald-600 text-white font-bold flex items-center justify-center text-sm uppercase">
                        {{ substr(Auth::user()->name, 0, 1) }}
                    </div>
                    <div class="overflow-hidden">
                        <div class="text-sm font-semibold text-white truncate">{{ Auth::user()->name }}</div>
                        <div class="text-xs text-emerald-300 uppercase font-medium">{{ Auth::user()->role }}</div>
                    </div>
                </div>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full py-2 px-3 rounded-lg bg-emerald-900/80 hover:bg-rose-700 text-xs font-semibold text-emerald-100 hover:text-white transition flex items-center justify-center gap-2">
                        <span>🚪</span>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Main Content Area -->
        <div class="flex-1 flex flex-col min-w-0">
            <!-- Top Mobile Bar -->
            <header class="bg-white border-b border-gray-200 px-6 py-3.5 flex items-center justify-between lg:hidden">
                <button @click="sidebarOpen = true" class="p-2 rounded-lg text-gray-600 hover:bg-gray-100">☰ Menu</button>
                <span class="font-bold text-emerald-900">🚢 CargoTrace</span>
                <span class="text-xs px-2 py-1 rounded bg-emerald-100 text-emerald-800 uppercase font-bold">{{ Auth::user()->role }}</span>
            </header>

            <main class="flex-1 p-6 md:p-8 max-w-7xl w-full mx-auto">
                @if(session('success'))
                    <div class="mb-6 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-900 text-sm flex items-center justify-between">
                        <span>✅ {{ session('success') }}</span>
                    </div>
                @endif

                @if($errors->any())
                    <div class="mb-6 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
                        <ul class="list-disc list-inside">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>