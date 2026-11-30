<x-app-layout>
    <div class="space-y-6">
        <div>
            <h1 class="text-2xl font-extrabold text-gray-900">📜 Audit Log Sistem</h1>
            <p class="text-sm text-gray-500">Rekam jejak seluruh aktivitas perubahan data pengiriman, status, dan pengecualian.</p>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-stone-200/80 overflow-hidden">
            <table class="min-w-full divide-y divide-gray-200 text-sm">
                <thead class="bg-stone-50">
                    <tr>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Waktu</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Aktor</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Aksi</th>
                        <th class="px-6 py-3.5 text-left text-xs font-bold text-gray-500 uppercase">Objek Target</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200">
                    @forelse($logs as $log)
                        <tr>
                            <td class="px-6 py-4 text-xs text-gray-500">{{ $log->created_at->format('d M Y, H:i:s') }}</td>
                            <td class="px-6 py-4 font-semibold text-gray-900">{{ $log->user->name ?? 'System' }}</td>
                            <td class="px-6 py-4"><span class="px-2.5 py-0.5 rounded bg-emerald-100 text-emerald-900 font-mono text-xs font-bold">{{ $log->action }}</span></td>
                            <td class="px-6 py-4 text-xs text-gray-600">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-gray-500">Belum ada catatan audit log.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="p-4 border-t">{{ $logs->links() }}</div>
        </div>
    </div>
</x-app-layout>