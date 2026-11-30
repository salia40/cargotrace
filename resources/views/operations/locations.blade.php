<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">🗺️ Lokasi & Fasilitas Logistik</h1>
            <p class="text-sm text-gray-500">Pelabuhan, bandara, dan gudang hub beserta koordinat geospasialnya.</p>
        </div>

        @if(in_array(Auth::user()->role, ['admin', 'operator']))
            <form method="POST" action="{{ route('locations.store') }}" class="bg-white p-5 rounded-2xl shadow-sm border border-stone-200/80 grid grid-cols-1 md:grid-cols-6 gap-3">
                @csrf
                <input type="text" name="name" placeholder="Nama Pelabuhan/Bandara" required class="md:col-span-2 rounded-xl border-gray-300 text-sm">
                <select name="type" class="rounded-xl border-gray-300 text-sm">
                    <option value="PORT">PORT</option>
                    <option value="AIRPORT">AIRPORT</option>
                    <option value="WAREHOUSE">WAREHOUSE</option>
                </select>
                <input type="number" step="any" name="latitude" placeholder="Latitude (cth: -6.10)" required class="rounded-xl border-gray-300 text-sm">
                <input type="number" step="any" name="longitude" placeholder="Longitude (cth: 106.88)" required class="rounded-xl border-gray-300 text-sm">
                <button type="submit" class="px-4 py-2 bg-[#0b4635] hover:bg-[#062c22] text-white text-sm font-bold rounded-xl">+ Tambah Lokasi</button>
            </form>
        @endif

        <div class="bg-white rounded-2xl shadow-sm border border-stone-200/80 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-stone-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Nama Lokasi</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Tipe Fasilitas</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Alamat</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Koordinat</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($locations as $loc)
                        <tr>
                            <td class="px-6 py-4 font-bold text-gray-900">{{ $loc->name }}</td>
                            <td class="px-6 py-4"><span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold">{{ $loc->type }}</span></td>
                            <td class="px-6 py-4 text-gray-600">{{ $loc->address ?? '-' }}</td>
                            <td class="px-6 py-4 font-mono text-xs text-gray-500">{{ $loc->latitude }}, {{ $loc->longitude }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>