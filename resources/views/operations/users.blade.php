<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">👥 Pengguna & Hak Akses (RBAC)</h1>
            <p class="text-sm text-gray-500">Atur pembagian peran Admin, Operator Logistik, dan Customer.</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-stone-200/80 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-stone-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Nama Pengguna</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Email</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Peran Aktif</th>
                        <th class="px-6 py-3.5 text-right text-xs font-bold text-gray-500 uppercase">Ubah Hak Akses</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @foreach($users as $u)
                        <tr>
                            <td class="px-6 py-4 font-bold text-gray-900">{{ $u->name }}</td>
                            <td class="px-6 py-4 text-gray-600">{{ $u->email }}</td>
                            <td class="px-6 py-4">
                                <span class="px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 text-xs font-bold uppercase">{{ $u->role }}</span>
                            </td>
                            <td class="px-6 py-4 text-right">
                                <form method="POST" action="{{ route('users.role', $u) }}" class="inline-flex gap-2">
                                    @csrf
                                    @method('PATCH')
                                    <select name="role" class="rounded-lg border-gray-300 text-xs">
                                        <option value="admin" {{ $u->role === 'admin' ? 'selected' : '' }}>Admin</option>
                                        <option value="operator" {{ $u->role === 'operator' ? 'selected' : '' }}>Operator</option>
                                        <option value="customer" {{ $u->role === 'customer' ? 'selected' : '' }}>Customer</option>
                                    </select>
                                    <button type="submit" class="px-3 py-1.5 bg-[#0b4635] text-white text-xs font-semibold rounded-lg">Simpan</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-app-layout>