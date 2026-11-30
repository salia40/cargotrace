<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">🔔 Pusat Notifikasi</h1>
                <p class="text-sm text-gray-500">Pemberitahuan otomatis: pengiriman baru, perubahan status, keterlambatan, dan exception.</p>
            </div>
            @if(Auth::user()->unreadNotifications()->count() > 0)
                <form method="POST" action="{{ route('notifications.read') }}">
                    @csrf
                    <button class="px-4 py-2 rounded-xl bg-[#0b4635] text-white text-sm font-semibold hover:bg-[#062c22]">Tandai semua dibaca</button>
                </form>
            @endif
        </div>

        @php
            $badge = [
                'HIGH' => 'bg-rose-100 text-rose-800',
                'MEDIUM' => 'bg-amber-100 text-amber-800',
                'LOW' => 'bg-yellow-100 text-yellow-800',
                'INFO' => 'bg-emerald-100 text-emerald-800',
            ];
        @endphp

        <div class="space-y-3">
            @forelse($notifications as $n)
                @php $d = $n->data; @endphp
                <div class="bg-white p-5 rounded-2xl shadow-sm border {{ $n->read_at ? 'border-stone-200/80' : 'border-emerald-300 ring-1 ring-emerald-100' }} flex items-start justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $badge[$d['severity'] ?? 'INFO'] ?? $badge['INFO'] }}">{{ $d['severity'] ?? 'INFO' }}</span>
                            <span class="font-bold text-gray-900">{{ $d['title'] ?? 'Notifikasi' }}</span>
                            @unless($n->read_at)
                                <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            @endunless
                        </div>
                        <p class="text-sm text-gray-700 mt-1.5">{{ $d['message'] ?? '' }}</p>
                        <div class="text-xs text-gray-400 mt-1.5">
                            {{ $n->created_at->diffForHumans() }}
                            @if(!empty($d['shipment_id']))
                                • <a href="{{ route('shipments.show', $d['shipment_id']) }}" class="font-semibold text-emerald-800 hover:underline">{{ $d['shipment_number'] ?? 'Lihat pengiriman' }}</a>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white p-8 rounded-2xl text-center text-gray-500">Belum ada notifikasi.</div>
            @endforelse
        </div>

        {{ $notifications->links() }}
    </div>
</x-app-layout>
