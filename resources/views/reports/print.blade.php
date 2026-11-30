<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan CargoTrace</title>
    @vite(['resources/css/app.css'])
    <style>@media print { .no-print { display: none } body { background: #fff } }</style>
</head>
<body class="bg-white p-6 font-sans text-gray-900">
    <div class="no-print mb-4"><button onclick="window.print()" class="px-4 py-2 rounded-lg bg-[#0b4635] text-white text-sm font-semibold">🖨️ Cetak / Simpan sebagai PDF</button></div>
    <h1 class="text-2xl font-extrabold">Laporan Pengiriman CargoTrace</h1>
    <p class="text-xs text-gray-500 mb-4">
        Dibuat {{ now()->format('d M Y, H:i') }} oleh {{ $generatedBy }}
        @if(!empty($filters)) • Filter: {{ collect($filters)->filter()->map(fn($v,$k)=>"$k=$v")->implode(', ') ?: 'semua data' }} @endif
    </p>
    @include('reports._summary')
</body>
</html>
