<x-app-layout>
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

    <x-slot name="header">
        <div class="flex justify-between items-center">
            <div>
                <a href="{{ route('shipments.index') }}" class="text-xs text-indigo-600 hover:underline">← Back to Shipments</a>
                <h2 class="font-semibold text-xl text-gray-800 leading-tight mt-1">
                    Shipment {{ $shipment->shipment_number }}
                </h2>
            </div>
            <div class="flex items-center gap-2">
                <span class="px-3 py-1 text-xs font-bold rounded-full bg-blue-100 text-blue-800">
                    {{ $shipment->current_status }}
                </span>
                @if($shipment->is_delayed)
                    <span class="px-3 py-1 text-xs font-bold rounded-full bg-rose-100 text-rose-800">
                        DELAYED • {{ $shipment->delay_severity }} ({{ $etaEvaluation['delay_hours'] }}h)
                    </span>
                @else
                    <span class="px-3 py-1 text-xs font-bold rounded-full bg-emerald-100 text-emerald-800">
                        ON SCHEDULE
                    </span>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">

            @if(session('success'))
                <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-lg text-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if($errors->any())
                <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-lg text-sm">
                    <ul class="list-disc list-inside">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <!-- Top Info & Destination Weather API Card -->
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <div class="lg:col-span-2 bg-white p-6 rounded-lg shadow-sm border border-gray-100 grid grid-cols-2 md:grid-cols-3 gap-4 text-sm">
                    <div>
                        <div class="text-xs text-gray-500">Customer</div>
                        <div class="font-semibold text-gray-800">{{ $shipment->customer->name }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Carrier</div>
                        <div class="font-semibold text-gray-800">{{ $shipment->carrier->name }} ({{ $shipment->carrier->code }})</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Cargo & Weight</div>
                        <div class="font-semibold text-gray-800">{{ $shipment->cargo_type }} ({{ number_format($shipment->weight) }} kg)</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Origin</div>
                        <div class="font-semibold text-gray-800">{{ $shipment->origin->name }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Destination</div>
                        <div class="font-semibold text-gray-800">{{ $shipment->destination->name }}</div>
                    </div>
                    <div>
                        <div class="text-xs text-gray-500">Planned vs Current ETA</div>
                        <div class="text-xs text-gray-500">Plan: {{ $shipment->expected_arrival->format('d M Y H:i') }}</div>
                        <div class="font-semibold {{ $shipment->is_delayed ? 'text-rose-600' : 'text-emerald-600' }}">
                            ETA: {{ $shipment->current_eta?->format('d M Y H:i') }}
                        </div>
                    </div>
                </div>

                <!-- External Weather API Widget -->
                <div class="bg-gradient-to-br from-slate-800 to-slate-900 text-white p-6 rounded-lg shadow-sm">
                    <div class="text-xs uppercase tracking-wider text-slate-400">Destination Port Weather (Live API)</div>
                    <div class="font-semibold text-base mt-1">{{ $shipment->destination->name }}</div>
                    @if($destinationWeather['available'])
                        <div class="mt-4 flex items-baseline gap-4">
                            <span class="text-3xl font-bold">{{ $destinationWeather['temperature_c'] }}°C</span>
                            <span class="text-sm text-slate-300">Wind: {{ $destinationWeather['windspeed_kmh'] }} km/h</span>
                        </div>
                        <p class="text-xs text-slate-400 mt-3">{{ $destinationWeather['note'] }}</p>
                    @else
                        <p class="text-sm text-amber-300 mt-4">{{ $destinationWeather['message'] }}</p>
                    @endif
                </div>
            </div>

            <!-- Interactive Map (Leaflet.js) -->
            <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100">
                <h3 class="text-base font-semibold text-gray-800 mb-3">Live Route & Checkpoint Map</h3>
                @include('partials.route-map', ['mapId' => 'shipmentMap', 'shipment' => $shipment])
            </div>

            <!-- Timeline & Exceptions -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Tracking Events Timeline -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100 space-y-6">
                    <h3 class="text-base font-semibold text-gray-800">Tracking Event History</h3>

                    <div class="border-l-2 border-indigo-200 ml-3 space-y-5">
                        @forelse($shipment->trackingEvents as $event)
                            <div class="relative pl-6">
                                <span class="absolute -left-2 top-1.5 w-3.5 h-3.5 rounded-full bg-indigo-600 border-2 border-white"></span>
                                <div class="flex justify-between text-xs text-gray-500">
                                    <span class="font-bold text-indigo-700">{{ $event->status }}</span>
                                    <span>{{ $event->event_time->format('d M Y, H:i') }}</span>
                                </div>
                                <p class="text-sm text-gray-800 mt-1">{{ $event->description }}</p>
                                @if($event->location)
                                    <div class="text-xs text-gray-500 mt-0.5">📍 {{ $event->location->name }}</div>
                                @endif
                            </div>
                        @empty
                            <p class="pl-6 text-sm text-gray-500">No tracking events logged yet.</p>
                        @endforelse
                    </div>

                    @if(in_array(Auth::user()->role, ['admin', 'operator']))
                        <form method="POST" action="{{ route('shipments.tracking.store', $shipment) }}" class="border-t pt-4 space-y-3">
                            @csrf
                            <h4 class="text-sm font-semibold text-gray-700">Record New Tracking Checkpoint</h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-gray-600">Next Status</label>
                                    <select name="status" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        @foreach(['CREATED', 'BOOKED', 'PICKED_UP', 'IN_TRANSIT', 'DELIVERED'] as $st)
                                            <option value="{{ $st }}" {{ $shipment->current_status === $st ? 'selected' : '' }}>{{ $st }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-600">Event Timestamp</label>
                                    <input type="datetime-local" name="event_time" value="{{ now()->format('Y-m-d\TH:i') }}" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600">Checkpoint Hub/Port</label>
                                <select name="location_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                    <option value="">-- Select Location --</option>
                                    @foreach($locations as $loc)
                                        <option value="{{ $loc->id }}">{{ $loc->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600">Milestone Description</label>
                                <input type="text" name="description" placeholder="e.g., Container loaded onto vessel" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            </div>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white text-sm font-medium rounded-md hover:bg-indigo-700">
                                Add Tracking Event
                            </button>
                        </form>
                    @endif
                </div>

                <!-- Exceptions & Delay Management -->
                <div class="bg-white p-6 rounded-lg shadow-sm border border-gray-100 space-y-6">
                    <h3 class="text-base font-semibold text-gray-800">Shipment Exceptions & Delay Alerts</h3>

                    <div class="space-y-3">
                        @forelse($shipment->exceptions as $ex)
                            <div class="p-4 rounded-lg border {{ $ex->status === 'RESOLVED' ? 'bg-gray-50 border-gray-200' : 'bg-rose-50/50 border-rose-200' }}">
                                <div class="flex justify-between items-center">
                                    <span class="text-xs font-bold text-rose-700">{{ str_replace('_', ' ', $ex->exception_type) }} ({{ $ex->severity }})</span>
                                    <span class="px-2 py-0.5 text-xs font-semibold rounded {{ $ex->status === 'RESOLVED' ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800' }}">
                                        {{ $ex->status }}
                                    </span>
                                </div>
                                <p class="text-sm text-gray-700 mt-1">{{ $ex->description }}</p>

                                @if(in_array(Auth::user()->role, ['admin', 'operator']) && $ex->status !== 'RESOLVED')
                                    <form method="POST" action="{{ route('exceptions.update', $ex) }}" class="mt-3 flex gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <select name="status" class="rounded-md border-gray-300 text-xs">
                                            <option value="INVESTIGATING" {{ $ex->status === 'INVESTIGATING' ? 'selected' : '' }}>INVESTIGATING</option>
                                            <option value="RESOLVED">RESOLVED</option>
                                        </select>
                                        <button type="submit" class="px-3 py-1 bg-gray-800 text-white text-xs rounded hover:bg-gray-900">Update</button>
                                    </form>
                                @endif
                            </div>
                        @empty
                            <p class="text-sm text-gray-500">No operational exceptions reported for this shipment.</p>
                        @endforelse
                    </div>

                    @if(in_array(Auth::user()->role, ['admin', 'operator']))
                        <form method="POST" action="{{ route('shipments.exceptions.store', $shipment) }}" class="border-t pt-4 space-y-3">
                            @csrf
                            <h4 class="text-sm font-semibold text-gray-700">Report Operational Exception</h4>
                            <div class="grid grid-cols-2 gap-3">
                                <div>
                                    <label class="block text-xs text-gray-600">Exception Category</label>
                                    <select name="exception_type" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        @foreach(['CUSTOMS_HOLD', 'WEATHER_DELAY', 'PORT_CONGESTION', 'DAMAGED', 'MISROUTED', 'DOCUMENTATION_ISSUE'] as $type)
                                            <option value="{{ $type }}">{{ str_replace('_', ' ', $type) }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs text-gray-600">Severity</label>
                                    <select name="severity" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                                        <option value="LOW">LOW</option>
                                        <option value="MEDIUM" selected>MEDIUM</option>
                                        <option value="HIGH">HIGH</option>
                                    </select>
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600">Revised ETA (Optional — auto-calculates delay)</label>
                                <input type="datetime-local" name="new_eta" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            </div>
                            <div>
                                <label class="block text-xs text-gray-600">Incident Description</label>
                                <input type="text" name="description" placeholder="Explain delay or customs issue..." required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            </div>
                            <button type="submit" class="px-4 py-2 bg-rose-600 text-white text-sm font-medium rounded-md hover:bg-rose-700">
                                Report Exception
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>