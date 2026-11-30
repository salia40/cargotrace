<?php

namespace App\Http\Controllers;

use App\Models\Carrier;
use App\Models\Shipment;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        return view('reports.index', $this->build($request) + [
            'carriers' => Carrier::orderBy('name')->get(),
        ]);
    }

    public function print(Request $request)
    {
        return view('reports.print', $this->build($request) + ['generatedBy' => $request->user()->name]);
    }

    public function export(Request $request): StreamedResponse
    {
        $data = $this->build($request);
        $filename = 'laporan-cargotrace-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($data) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"."sep=,\n"); // BOM + hint agar Excel membaca kolom dengan benar

            fputcsv($out, [
                'No. Pengiriman', 'Pelanggan', 'Carrier', 'Asal', 'Tujuan', 'Kargo', 'Berat (kg)', 'Volume (m3)',
                'Jadwal Berangkat', 'Jadwal Tiba', 'ETA Terkini', 'Status', 'Terlambat', 'Keterlambatan (jam)',
                'Tingkat Delay', 'Jumlah Exception',
            ]);

            foreach ($data['shipments'] as $s) {
                fputcsv($out, [
                    $s->shipment_number, $s->customer?->name, $s->carrier?->name, $s->origin?->name, $s->destination?->name,
                    $s->cargo_type, $s->weight, $s->volume,
                    $s->expected_departure?->format('Y-m-d H:i'), $s->expected_arrival?->format('Y-m-d H:i'),
                    $s->current_eta?->format('Y-m-d H:i'), $s->current_status,
                    $s->is_delayed ? 'Ya' : 'Tidak', $this->delayHours($s), $s->delay_severity, $s->exceptions->count(),
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function delayHours(Shipment $s): float
    {
        if (! $s->current_eta || ! $s->expected_arrival) {
            return 0.0;
        }

        return max(0, round(($s->current_eta->getTimestamp() - $s->expected_arrival->getTimestamp()) / 3600, 1));
    }

    private function build(Request $request): array
    {
        $filters = $request->validate([
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from',
            'status' => 'nullable|in:'.implode(',', config('cargotrace.statuses')),
            'carrier_id' => 'nullable|integer',
            'delayed' => 'nullable|in:0,1',
        ]);

        $shipments = Shipment::query()
            ->visibleTo($request->user())
            ->with(['customer', 'carrier', 'origin', 'destination', 'exceptions'])
            ->filter($filters + ['sort' => 'expected_departure', 'dir' => 'desc'])
            ->get();

        $total = $shipments->count();
        $delivered = $shipments->where('current_status', 'DELIVERED');
        $delayed = $shipments->where('is_delayed', true);

        $onTimeRate = $delivered->count() > 0
            ? round($delivered->where('is_delayed', false)->count() / $delivered->count() * 100, 1)
            : null;

        $avgDelay = $delayed->count() > 0
            ? round($delayed->avg(fn ($s) => $this->delayHours($s)), 1)
            : 0;

        $exceptions = $shipments->flatMap->exceptions;

        // KPI: average exception resolution time (hours) for resolved exceptions
        $resolved = $exceptions->filter(fn ($e) => $e->status === 'RESOLVED' && $e->resolved_at && $e->detected_at);
        $avgResolution = $resolved->count() > 0
            ? round($resolved->avg(fn ($e) => ($e->resolved_at->getTimestamp() - $e->detected_at->getTimestamp()) / 3600), 1)
            : null;

        $carrierStats = $shipments->groupBy(fn ($s) => $s->carrier->name ?? 'Unknown')->map(function ($group) {
            $late = $group->where('is_delayed', true);

            return [
                'total' => $group->count(),
                'delayed' => $late->count(),
                'rate' => $group->count() ? round($late->count() / $group->count() * 100, 1) : 0,
                'avg_delay' => $late->count() ? round($late->avg(fn ($s) => $this->delayHours($s)), 1) : 0,
            ];
        })->sortByDesc('total');

        return [
            'filters' => $filters,
            'shipments' => $shipments,
            'summary' => [
                'total' => $total,
                'delivered' => $delivered->count(),
                'in_transit' => $shipments->where('current_status', 'IN_TRANSIT')->count(),
                'delayed' => $delayed->count(),
                'delay_rate' => $total ? round($delayed->count() / $total * 100, 1) : 0,
                'on_time_rate' => $onTimeRate,
                'avg_delay_hours' => $avgDelay,
                'exceptions_total' => $exceptions->count(),
                'exceptions_open' => $exceptions->whereIn('status', ['OPEN', 'INVESTIGATING'])->count(),
                'exceptions_resolved' => $resolved->count(),
                'avg_resolution_hours' => $avgResolution,
            ],
            'statusCounts' => $shipments->countBy('current_status'),
            'exceptionCounts' => $exceptions->countBy('exception_type'),
            'carrierStats' => $carrierStats,
        ];
    }
}
