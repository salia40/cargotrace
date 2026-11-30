<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Services\ExternalApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, ExternalApiService $externalApiService)
    {
        $user = $request->user();

        $shipmentQuery = Shipment::with(['origin', 'destination', 'carrier', 'trackingEvents']);
        if ($user->isCustomer()) {
            $shipmentQuery->where('customer_id', $user->id);
        }

        $allShipments = (clone $shipmentQuery)->get();
        $totalShipments = $allShipments->count();
        $inTransitCount = $allShipments->where('current_status', 'IN_TRANSIT')->count();
        $deliveredCount = $allShipments->where('current_status', 'DELIVERED')->count();
        $delayedCount = $allShipments->where('is_delayed', true)->count();

        $exceptionQuery = ShipmentException::whereIn('status', ['OPEN', 'INVESTIGATING']);
        if ($user->isCustomer()) {
            $exceptionQuery->whereHas('shipment', fn($q) => $q->where('customer_id', $user->id));
        }
        $openExceptionsCount = $exceptionQuery->count();

        $statusBreakdown = (clone $shipmentQuery)
            ->select('current_status', DB::raw('count(*) as total'))
            ->groupBy('current_status')
            ->pluck('total', 'current_status');

        $exceptionBreakdown = ShipmentException::select('exception_type', DB::raw('count(*) as total'))
            ->when($user->isCustomer(), fn($q) => $q->whereHas('shipment', fn($sq) => $sq->where('customer_id', $user->id)))
            ->groupBy('exception_type')
            ->pluck('total', 'exception_type');

        $recentExceptions = ShipmentException::with('shipment')
            ->when($user->isCustomer(), fn($q) => $q->whereHas('shipment', fn($sq) => $sq->where('customer_id', $user->id)))
            ->latest('detected_at')
            ->take(5)
            ->get();

        $carrierBreakdown = (clone $shipmentQuery)
            ->get()
            ->groupBy(fn ($sh) => $sh->carrier->name ?? 'Unknown')
            ->map->count();

        $delayRate = $totalShipments > 0 ? round($delayedCount / $totalShipments * 100, 1) : 0;
        $exceptionRate = $totalShipments > 0
            ? round($allShipments->filter(fn ($sh) => $sh->exceptions()->exists())->count() / $totalShipments * 100, 1)
            : 0;

        $locations = Location::all();
        $news = $externalApiService->getLogisticsNews();
        $exchangeRates = $externalApiService->getExchangeRates();

        $recentLogs = $user->isAdmin()
            ? AuditLog::with('user')->latest()->take(5)->get()
            : collect();

        return view('dashboard', compact(
            'allShipments',
            'locations',
            'news',
            'exchangeRates',
            'totalShipments',
            'inTransitCount',
            'deliveredCount',
            'delayedCount',
            'openExceptionsCount',
            'statusBreakdown',
            'exceptionBreakdown',
            'carrierBreakdown',
            'delayRate',
            'exceptionRate',
            'recentExceptions',
            'recentLogs'
        ));
    }
}