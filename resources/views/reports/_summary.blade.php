<div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
    @php
        $cards = [
            ['Total Pengiriman', $summary['total'], 'text-gray-900'],
            ['Terkirim', $summary['delivered'], 'text-emerald-700'],
            ['Dalam Perjalanan', $summary['in_transit'], 'text-teal-700'],
            ['Terlambat', $summary['delayed'].' ('.$summary['delay_rate'].'%)', 'text-amber-600'],
            ['Tepat Waktu (terkirim)', $summary['on_time_rate'] === null ? '-' : $summary['on_time_rate'].'%', 'text-emerald-700'],
            ['Rata-rata Delay', $summary['avg_delay_hours'].' jam', 'text-amber-600'],
            ['Total Exception', $summary['exceptions_total'], 'text-rose-600'],
            ['Exception Aktif', $summary['exceptions_open'], 'text-rose-600'],
            ['Exception Selesai', $summary['exceptions_resolved'], 'text-emerald-700'],
            ['Rata-rata Penyelesaian Exception', $summary['avg_resolution_hours'] === null ? '-' : $summary['avg_resolution_hours'].' jam', 'text-teal-700'],
        ];
    @endphp
    @foreach($cards as $c)
        <div class="bg-white p-4 rounded-2xl border border-stone-200/80">
            <div class="text-[11px] font-bold uppercase tracking-wider text-gray-400">{{ $c[0] }}</div>
            <div class="mt-1 text-2xl font-extrabold {{ $c[2] }}">{{ $c[1] }}</div>
        </div>
    @endforeach
</div>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mt-4">
    <div class="bg-white p-5 rounded-2xl border border-stone-200/80">
        <h3 class="font-bold text-gray-900 mb-3 text-sm">Pengiriman per Status</h3>
        @forelse($statusCounts as $st => $n)
            <div class="flex justify-between text-sm py-1 border-b border-stone-100"><span>{{ $st }}</span><b>{{ $n }}</b></div>
        @empty <p class="text-sm text-gray-500">Tidak ada data.</p> @endforelse
    </div>
    <div class="bg-white p-5 rounded-2xl border border-stone-200/80">
        <h3 class="font-bold text-gray-900 mb-3 text-sm">Exception per Jenis</h3>
        @forelse($exceptionCounts as $t => $n)
            <div class="flex justify-between text-sm py-1 border-b border-stone-100"><span>{{ str_replace('_', ' ', $t) }}</span><b>{{ $n }}</b></div>
        @empty <p class="text-sm text-gray-500">Tidak ada exception.</p> @endforelse
    </div>
    <div class="bg-white p-5 rounded-2xl border border-stone-200/80 overflow-x-auto">
        <h3 class="font-bold text-gray-900 mb-3 text-sm">Kinerja Carrier</h3>
        <table class="w-full text-xs">
            <thead><tr class="text-left text-gray-400"><th class="py-1">Carrier</th><th>Total</th><th>Delay</th><th>%</th><th>Rata2 (jam)</th></tr></thead>
            <tbody>
                @forelse($carrierStats as $name => $c)
                    <tr class="border-t border-stone-100"><td class="py-1">{{ $name }}</td><td>{{ $c['total'] }}</td><td>{{ $c['delayed'] }}</td><td>{{ $c['rate'] }}%</td><td>{{ $c['avg_delay'] }}</td></tr>
                @empty <tr><td colspan="5" class="py-2 text-gray-500">Tidak ada data.</td></tr> @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="bg-white rounded-2xl border border-stone-200/80 overflow-x-auto mt-4">
    <table class="w-full text-xs">
        <thead class="bg-stone-50 text-gray-500 uppercase">
            <tr class="text-left">
                <th class="p-3">No.</th><th>Pelanggan</th><th>Carrier</th><th>Rute</th><th>Berangkat</th><th>Jadwal Tiba</th><th>ETA</th><th>Status</th><th>Delay</th>
            </tr>
        </thead>
        <tbody>
            @forelse($shipments as $s)
                <tr class="border-t border-stone-100">
                    <td class="p-3 font-semibold">{{ $s->shipment_number }}</td>
                    <td>{{ $s->customer?->name }}</td>
                    <td>{{ $s->carrier?->name }}</td>
                    <td>{{ $s->origin?->name }} → {{ $s->destination?->name }}</td>
                    <td>{{ $s->expected_departure?->format('d M Y') }}</td>
                    <td>{{ $s->expected_arrival?->format('d M Y') }}</td>
                    <td>{{ $s->current_eta?->format('d M Y H:i') }}</td>
                    <td>{{ $s->current_status }}</td>
                    <td>{{ $s->is_delayed ? $s->delay_severity : '—' }}</td>
                </tr>
            @empty
                <tr><td colspan="9" class="p-4 text-gray-500">Tidak ada pengiriman pada filter ini.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
