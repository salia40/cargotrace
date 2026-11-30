<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">🚢 Perusahaan Pengiriman (Carriers)</h1>
            <p class="text-sm text-gray-500">Daftar mitra pelayaran, maskapai kargo, dan ekspedisi logistik terdaftar.</p>
        </div>

        @if(in_array(Auth::user()->role, ['admin', 'operator']))
            <form method="POST" action="{{ route('carriers.store') }}" class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80 grid grid-cols-1 md:grid-cols-4 gap-3">
                @csrf
                <input type="text" name="name" placeholder="Nama Perusahaan (Contoh: MSC)" required class="rounded-xl border-gray-300 text-sm">
                <input type="text" name="code" placeholder="Kode SCAC/IATA (Contoh: MSCU)" required class="rounded-xl border-gray-300 text-sm">
                <input type="text" name="contact_info" placeholder="Kontak / Email Operasional" class="rounded-xl border-gray-300 text-sm">
                <button type="submit" class="px-4 py-2 bg-[#0b4635] hover:bg-[#062c22] text-white text-sm font-bold rounded-xl">+ Tambah Carrier</button>
            </form>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            @foreach($carriers as $carrier)
                <div class="bg-white p-6 rounded-2xl shadow-sm border border-stone-200/80">
                    <div class="flex justify-between items-start">
                        <div>
                            <span class="px-2.5 py-1 rounded-lg bg-emerald-100 text-emerald-900 font-mono font-bold text-xs">{{ $carrier->code }}</span>
                            <h3 class="text-lg font-bold text-gray-900 mt-2">{{ $carrier->name }}</h3>
                            <p class="text-xs text-gray-500 mt-1">{{ $carrier->contact_info ?? 'Kontak belum diatur' }}</p>
                        </div>
                        <div class="text-right">
                            <div class="text-2xl font-extrabold text-emerald-800">{{ $carrier->shipments_count }}</div>
                            <div class="text-[11px] text-gray-400">Pengiriman</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>