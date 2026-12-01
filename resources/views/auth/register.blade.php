<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Daftar — CargoTrace Logistics & Shipment Tracking</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 min-h-screen flex items-center justify-center p-4 font-sans antialiased">
    <div class="max-w-5xl w-full bg-white rounded-3xl shadow-2xl overflow-hidden grid grid-cols-1 lg:grid-cols-12 border border-emerald-900/10">
        
        <!-- Panel Kiri: Tema Hijau Tua (Deep Forest Green) -->
        <div class="lg:col-span-6 bg-gradient-to-br from-[#062c22] via-[#0b4635] to-[#115e48] text-white p-8 md:p-12 flex flex-col justify-between relative overflow-hidden">
            <div class="absolute -right-16 -top-16 w-64 h-64 rounded-full bg-emerald-400/10 blur-2xl"></div>
            <div class="absolute -left-16 -bottom-16 w-64 h-64 rounded-full bg-teal-300/10 blur-2xl"></div>

            <div class="relative z-10">
                <!-- Brand Header -->
                <div class="flex items-center gap-3 mb-8">
                    <div class="w-11 h-11 rounded-xl bg-emerald-400/20 border border-emerald-300/30 flex items-center justify-center text-2xl">
                        🚢
                    </div>
                    <div>
                        <div class="font-bold text-xl tracking-tight text-white">CargoTrace</div>
                        <div class="text-[10px] uppercase tracking-widest text-emerald-200">Logistics & Shipment Tracking</div>
                    </div>
                </div>

                <!-- Pill Badge -->
                <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-emerald-950/60 border border-emerald-400/30 text-xs text-emerald-200 mb-5">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Pemantauan pengiriman langsung
                </div>

                <h1 class="text-3xl md:text-4xl font-extrabold leading-tight mb-4">
                    Kelola Pengiriman <span class="text-emerald-300">Dengan Lebih Mudah</span>
                </h1>
                <!-- Bola dunia + pesawat bergerak -->
                <div class="ct-globe-wrap" aria-hidden="true">
                    <div class="ct-orbit"><span class="ct-plane">✈️</span></div>
                    <svg class="ct-globe" viewBox="0 0 200 200" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <radialGradient id="ctSea" cx="35%" cy="30%" r="80%">
                                <stop offset="0%" stop-color="#34d399"/>
                                <stop offset="55%" stop-color="#0f766e"/>
                                <stop offset="100%" stop-color="#064e3b"/>
                            </radialGradient>
                            <clipPath id="ctClip"><circle cx="100" cy="100" r="80"/></clipPath>
                        </defs>
                        <circle cx="100" cy="100" r="80" fill="url(#ctSea)"/>
                        <g clip-path="url(#ctClip)" fill="none" stroke="rgba(209,250,229,.45)" stroke-width="1">
                            <ellipse cx="100" cy="100" rx="80" ry="22"/>
                            <ellipse cx="100" cy="100" rx="80" ry="52"/>
                            <line x1="20" y1="100" x2="180" y2="100"/>
                            <ellipse cx="100" cy="100" rx="10" ry="80"><animate attributeName="rx" values="0;80;0" dur="8s" repeatCount="indefinite"/></ellipse>
                            <ellipse cx="100" cy="100" rx="40" ry="80"><animate attributeName="rx" values="40;80;0;40" dur="8s" repeatCount="indefinite"/></ellipse>
                            <ellipse cx="100" cy="100" rx="70" ry="80"><animate attributeName="rx" values="70;0;80;70" dur="8s" repeatCount="indefinite"/></ellipse>
                            <circle cx="70" cy="80" r="3" fill="#fde68a" stroke="none"><animate attributeName="opacity" values="1;.2;1" dur="2s" repeatCount="indefinite"/></circle>
                            <circle cx="125" cy="115" r="3" fill="#fde68a" stroke="none"><animate attributeName="opacity" values=".2;1;.2" dur="2.5s" repeatCount="indefinite"/></circle>
                            <circle cx="110" cy="65" r="2.5" fill="#fde68a" stroke="none"><animate attributeName="opacity" values="1;.3;1" dur="3s" repeatCount="indefinite"/></circle>
                        </g>
                        <circle cx="100" cy="100" r="80" fill="none" stroke="rgba(167,243,208,.6)" stroke-width="1.5"/>
                    </svg>
                </div>
                <style>
                    .ct-globe-wrap{position:relative;width:240px;height:240px;margin:8px auto 28px}
                    .ct-globe{position:absolute;inset:20px;width:200px;height:200px;filter:drop-shadow(0 10px 25px rgba(0,0,0,.35));animation:ctFloat 5s ease-in-out infinite}
                    .ct-orbit{position:absolute;inset:0;border:1px dashed rgba(167,243,208,.35);border-radius:50%;animation:ctSpin 10s linear infinite}
                    .ct-plane{position:absolute;top:-14px;left:50%;margin-left:-14px;font-size:26px;display:inline-block;transform:rotate(45deg);filter:drop-shadow(0 3px 4px rgba(0,0,0,.4))}
                    @keyframes ctSpin{to{transform:rotate(360deg)}}
                    @keyframes ctFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
                    @media (prefers-reduced-motion:reduce){.ct-orbit,.ct-globe{animation:none}}
                </style>

                <!-- 3 Feature Cards -->
                <div class="space-y-3">
                    <div class="flex items-center gap-3.5 p-3.5 rounded-xl bg-white/10 border border-white/10 backdrop-blur-sm">
                        <div class="w-9 h-9 rounded-lg bg-emerald-400/20 flex items-center justify-center text-lg">📍</div>
                        <div>
                            <div class="text-sm font-semibold text-white">Pelacakan real-time</div>
                            <div class="text-xs text-emerald-200/80">Posisi terakhir barang dan riwayat perjalanan.</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3.5 p-3.5 rounded-xl bg-white/10 border border-white/10 backdrop-blur-sm">
                        <div class="w-9 h-9 rounded-lg bg-emerald-400/20 flex items-center justify-center text-lg">🗺️</div>
                        <div>
                            <div class="text-sm font-semibold text-white">Peta persebaran</div>
                            <div class="text-xs text-emerald-200/80">Rute, armada, pelabuhan, bandara, dan depo.</div>
                        </div>
                    </div>
                    <div class="flex items-center gap-3.5 p-3.5 rounded-xl bg-white/10 border border-white/10 backdrop-blur-sm">
                        <div class="w-9 h-9 rounded-lg bg-emerald-400/20 flex items-center justify-center text-lg">⚠️</div>
                        <div>
                            <div class="text-sm font-semibold text-white">Pantau pengecualian</div>
                            <div class="text-xs text-emerald-200/80">Tangani keterlambatan dan kendala pengiriman.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="relative z-10 mt-8 pt-4 border-t border-white/10 text-xs text-emerald-200/70">
                Sistem Visibilitas Rantai Pasok Terpadu • Hijau & Berkelanjutan
            </div>
        </div>

        <!-- Panel Kanan: Form Daftar -->
        <div class="lg:col-span-6 p-8 md:p-12 flex flex-col justify-center bg-white">
            <div class="max-w-md w-full mx-auto">
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-semibold mb-4">
                    🛡️ Akses aman
                </div>

                <h2 class="text-2xl font-bold text-gray-900">Daftar Akun Customer</h2>
                <p class="text-sm text-gray-500 mt-1 mb-6">Buat akun untuk memantau status dan posisi pengiriman Anda di CargoTrace.</p>

                @if ($errors->any())
                    <div class="mb-4 p-3 rounded-xl bg-rose-50 border border-rose-200 text-xs text-rose-700">
                        <ul class="list-disc pl-4 space-y-0.5">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Nama lengkap / perusahaan</label>
                        <input type="text" name="name" value="{{ old('name') }}" required autofocus autocomplete="name"
                            class="w-full px-4 py-3 rounded-xl border border-gray-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Email</label>
                        <input type="email" name="email" value="{{ old('email') }}" required autocomplete="username"
                            class="w-full px-4 py-3 rounded-xl border border-gray-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Password (minimal 8 karakter)</label>
                        <input type="password" name="password" required autocomplete="new-password"
                            class="w-full px-4 py-3 rounded-xl border border-gray-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-gray-600 mb-1.5">Ulangi password</label>
                        <input type="password" name="password_confirmation" required autocomplete="new-password"
                            class="w-full px-4 py-3 rounded-xl border border-gray-300 text-sm focus:border-emerald-700 focus:ring-emerald-700">
                    </div>

                    <button type="submit"
                        class="w-full py-3.5 px-6 rounded-xl bg-[#0b4635] hover:bg-[#062c22] text-white font-semibold text-sm shadow-lg shadow-emerald-900/20 transition flex items-center justify-center gap-2">
                        <span>Daftar Sekarang</span>
                        <span>→</span>
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-gray-600">
                    Sudah punya akun?
                    <a href="{{ route('login') }}" class="font-bold text-emerald-800 hover:underline">Masuk</a>
                </p>

                <div class="mt-8 text-center text-xs text-gray-400">
                    © {{ date('Y') }} CargoTrace. Sistem Manajemen Pengiriman.
                </div>
            </div>
        </div>
    </div>
</body>
</html>