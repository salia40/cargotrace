<x-app-layout>
    <div class="space-y-6">
        <div class="bg-gradient-to-r from-[#062c22] via-[#0b4635] to-[#115e48] rounded-2xl p-6 text-white shadow-lg flex flex-col md:flex-row md:items-center md:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold tracking-tight">📑 Laporan Pengiriman</h1>
                <p class="text-sm text-emerald-100/80 mt-1">Ringkasan kinerja pengiriman, keterlambatan, dan pengecualian. Bisa dicetak atau diunduh sebagai CSV.</p>
            </div>
            <div class="flex flex-wrap gap-3">
                <a href="{{ route('reports.print', request()->query()) }}" target="_blank" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 border border-white/20 text-sm font-semibold">🖨️ Cetak / Simpan PDF</a>
                <a href="{{ route('reports.export', request()->query()) }}" class="px-4 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-emerald-950 font-bold text-sm">⬇️ Unduh CSV</a>
            </div>
        </div>

        <form method="GET" class="bg-white p-4 rounded-2xl border border-stone-200/80 grid grid-cols-2 lg:grid-cols-6 gap-3 text-sm">
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="rounded-xl border-gray-300" title="Berangkat dari">
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="rounded-xl border-gray-300" title="Berangkat sampai">
            <select name="status" class="rounded-xl border-gray-300">
                <option value="">Semua Status</option>
                @foreach(config('cargotrace.statuses') as $st)
                    <option value="{{ $st }}" {{ request('status') === $st ? 'selected' : '' }}>{{ $st }}</option>
                @endforeach
            </select>
            <select name="carrier_id" class="rounded-xl border-gray-300">
                <option value="">Semua Carrier</option>
                @foreach($carriers as $c)
                    <option value="{{ $c->id }}" {{ request('carrier_id') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                @endforeach
            </select>
            <select name="delayed" class="rounded-xl border-gray-300">
                <option value="">Semua Delay</option>
                <option value="1" {{ request('delayed') === '1' ? 'selected' : '' }}>Terlambat</option>
                <option value="0" {{ request('delayed') === '0' ? 'selected' : '' }}>Tepat waktu</option>
            </select>
            <div class="flex gap-2">
                <button class="flex-1 rounded-xl bg-[#0b4635] text-white font-semibold px-3 py-2">Terapkan</button>
                <a href="{{ route('reports.index') }}" class="rounded-xl bg-stone-100 text-gray-700 font-semibold px-3 py-2">Reset</a>
            </div>
        </form>

        @include('reports._summary')
    </div>
</x-app-layout>
