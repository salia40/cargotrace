<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Carrier;
use App\Models\Location;
use App\Models\Shipment;
use App\Models\ShipmentException;
use App\Models\User;
use App\Services\ExternalApiService;
use App\Services\ShipmentService;
use Illuminate\Http\Request;

class OperationsController extends Controller
{
    public function tracking(Request $request, ExternalApiService $externalApiService)
    {
        $user = $request->user();
        $query = Shipment::with(['carrier', 'origin', 'destination', 'trackingEvents.location']);

        if ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $shipments = $query->latest()->get();
        $selectedShipment = $request->filled('shipment_id')
            ? $shipments->firstWhere('id', (int) $request->shipment_id)
            : $shipments->first();

        $originWeather = null;
        $destinationWeather = null;

        if ($selectedShipment) {
            $originWeather = $externalApiService->getLocationWeather(
                (float) $selectedShipment->origin->latitude,
                (float) $selectedShipment->origin->longitude
            );
            $destinationWeather = $externalApiService->getLocationWeather(
                (float) $selectedShipment->destination->latitude,
                (float) $selectedShipment->destination->longitude
            );
        }

        return view('operations.tracking', compact('shipments', 'selectedShipment', 'originWeather', 'destinationWeather'));
    }

    public function exceptions(Request $request)
    {
        $user = $request->user();
        $query = ShipmentException::with(['shipment.carrier', 'shipment.origin', 'shipment.destination']);

        if ($user->isCustomer()) {
            $query->whereHas('shipment', fn($q) => $q->where('customer_id', $user->id));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $exceptions = $query->latest('detected_at')->paginate(10)->withQueryString();
        $shipments = Shipment::when($user->isCustomer(), fn($q) => $q->where('customer_id', $user->id))->get();

        return view('operations.exceptions', compact('exceptions', 'shipments'));
    }

    public function carriers()
    {
        $carriers = Carrier::withCount('shipments')->get();
        return view('operations.carriers', compact('carriers'));
    }

    public function storeCarrier(Request $request, ShipmentService $audit)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:carriers,code',
            'contact_info' => 'nullable|string|max:255',
        ]);

        $carrier = Carrier::create($validated);
        $audit->logAudit($request->user(), 'CREATE_CARRIER', $carrier, null, $carrier->toArray());
        return back()->with('success', 'Perusahaan pengiriman berhasil ditambahkan.');
    }

    public function locations()
    {
        $locations = Location::all();
        return view('operations.locations', compact('locations'));
    }

    public function storeLocation(Request $request, ShipmentService $audit)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|in:PORT,AIRPORT,WAREHOUSE',
            'address' => 'nullable|string',
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);

        $location = Location::create($validated);
        $audit->logAudit($request->user(), 'CREATE_LOCATION', $location, null, $location->toArray());
        return back()->with('success', 'Lokasi & fasilitas baru berhasil disimpan.');
    }

    public function users()
    {
        $users = User::withCount('shipments')->get();
        return view('operations.users', compact('users'));
    }

    public function updateUserRole(Request $request, User $user, ShipmentService $audit)
    {
        $validated = $request->validate([
            'role' => 'required|in:admin,operator,customer',
        ]);

        $oldRole = $user->role;
        $user->update(['role' => $validated['role']]);
        $audit->logAudit($request->user(), 'UPDATE_USER_ROLE', $user, ['role' => $oldRole], ['role' => $validated['role']]);
        return back()->with('success', "Hak akses {$user->name} berhasil diperbarui menjadi {$validated['role']}.");
    }

    public function notifications(Request $request)
    {
        $notifications = $request->user()->notifications()->paginate(15);

        return view('operations.notifications', compact('notifications'));
    }

    public function markNotificationsRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function auditLogs()
    {
        $logs = AuditLog::with('user')->latest()->paginate(15);
        return view('operations.audit-logs', compact('logs'));
    }
}