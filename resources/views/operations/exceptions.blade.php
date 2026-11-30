<x-app-layout>
    <div class="space-y-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-2xl font-extrabold text-gray-900">⚠️ Manajemen Pengecualian & Kendala</h1>
                <p class="text-sm text-gray-500">Pantau dan selesaikan hambatan pengiriman (bea cukai, cuaca ekstrem, kongesti pelabuhan).</p>
            </div>
            <form method="GET" class="flex gap-2">
                <select name="status" onchange="this.form.submit()" class="rounded-xl border-gray-300 text-sm">
                    <option value="">Semua Status</option>
                    <option value="OPEN" {{ request('status') === 'OPEN' ? 'selected' : '' }}>OPEN</option>
                    <option value="INVESTIGATING" {{ request('status') === 'INVESTIGATING' ? 'selected' : '' }}>INVESTIGATING</option>
                    <option value="RESOLVED" {{ request('status') === 'RESOLVED' ? 'selected' : '' }}>RESOLVED</option>
                </select>
            </form>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-stone-200/80 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-stone-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">No. Pengiriman</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Kategori & Keparahan</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Deskripsi Kendala</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Status</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 uppercase">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($exceptions as $ex)
                        <tr class="hover:bg-stone-50">
                            <td class="px-6 py-4 font-bold text-emerald-800">
                                <a href="{{ route('shipments.show', $ex->shipment) }}" class="hover:underline">{{ $ex->shipment->shipment_number }}</a>
                            </td>
                            <td class="px-6 py-4">
                                <div class="font-semibold text-gray-900">{{ str_replace('_', ' ', $ex->exception_type) }}</div>
                                <span class="px-2 py-0.5 text-xs font-bold rounded bg-rose-100 text-rose-800">{{ $ex->severity }}</span>
                            </td>
                            <td class="px-6 py-4 text-gray-600">{{ $ex->description }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 text-xs font-bold rounded-full {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                    {{ $ex->status }}
                                </span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                @if(in_array(Auth::user()->role, ['admin', 'operator']) && $ex->status !== 'RESOLVED')
                                    <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="inline-flex gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="rounded-lg border-gray-300 text-xs">
                                            <option value="INVESTIGATING" {{ $ex->status === 'INVESTIGATING' ? 'selected' : '' }}>INVESTIGATING</option>
                                            <option value="RESOLVED">RESOLVED</option>
                                        </select>
                                        <button type="submit" class="px-3 py-1.5 bg-[#0b4635] text-white text-xs font-semibold rounded-lg">Simpan</button>
                                    </form>
                                @else
                                    <span class="text-xs text-gray-400">Selesai</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-6 py-8 text-center text-gray-500">Tidak ada data pengecualian.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t">{{ $exceptions->links() }}</div>
        </div>
    </div>
</x-app-layout>