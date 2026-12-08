<x-app-layout title="Saved Routes & Hotspots">
<div x-data="{
        showCreateModal: false,
        lat: -6.2210,
        lon: 106.8320,
        map: null,
        marker: null,
        locating: false,
        initMap() {
            if (this.map) {
                setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 100);
                return;
            }
            if (typeof L === 'undefined') {
                setTimeout(() => this.initMap(), 150);
                return;
            }
            const container = document.getElementById('corridor-map-picker');
            if (!container) return;

            this.map = L.map('corridor-map-picker', {
                scrollWheelZoom: false
            }).setView([this.lat, this.lon], 13);

            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap'
            }).addTo(this.map);

            const icon = L.divIcon({
                className: 'custom-corridor-pin',
                html: '<div style=\'width: 26px; height: 26px; border-radius: 50%; background: #064e3b; border: 2.5px solid #ffffff; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.3); display: flex; align-items: center; justify-content: center; color: white; font-size: 11px; font-weight: bold;\'>★</div>',
                iconSize: [26, 26],
                iconAnchor: [13, 13]
            });

            this.marker = L.marker([this.lat, this.lon], { draggable: true, icon: icon }).addTo(this.map);

            this.marker.on('dragend', (e) => {
                const pos = e.target.getLatLng();
                this.lat = parseFloat(pos.lat.toFixed(4));
                this.lon = parseFloat(pos.lng.toFixed(4));
            });

            this.map.on('click', (e) => {
                this.lat = parseFloat(e.latlng.lat.toFixed(4));
                this.lon = parseFloat(e.latlng.lng.toFixed(4));
                this.marker.setLatLng(e.latlng);
            });

            setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 250);
        },
        useBrowserGps() {
            if (!navigator.geolocation) return;
            this.locating = true;
            navigator.geolocation.getCurrentPosition((pos) => {
                this.lat = parseFloat(pos.coords.latitude.toFixed(4));
                this.lon = parseFloat(pos.coords.longitude.toFixed(4));
                this.locating = false;
                if (this.map && this.marker) {
                    this.map.setView([this.lat, this.lon], 15);
                    this.marker.setLatLng([this.lat, this.lon]);
                }
            }, () => {
                this.locating = false;
            });
        },
        updateMarkerFromInput() {
            if (this.map && this.marker && !isNaN(this.lat) && !isNaN(this.lon)) {
                const newPos = [this.lat, this.lon];
                this.marker.setLatLng(newPos);
                this.map.panTo(newPos);
            }
        }
    }"
    x-init="$watch('showCreateModal', value => {
        if (value) {
            $nextTick(() => {
                initMap();
                setTimeout(() => { if (this.map) this.map.invalidateSize(); }, 300);
            });
        }
    })"
    class="space-y-6">

    <!-- Header Banner -->
    <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-2xs">
        <div>
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">
                Athletic Corridors & Monitored Loops
            </h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                Inspect cached air quality across Greater Jakarta training loops and launch one-click window evaluations.
            </p>
        </div>

        <button type="button"
                @click="showCreateModal = !showCreateModal"
                class="btn bg-forest-900 hover:bg-forest-800 text-white border-0 rounded-xl font-semibold text-sm h-11 px-5 shadow-xs inline-flex items-center gap-2 shrink-0">
            <x-icon name="plus" class="w-4 h-4" />
            <span>Save Custom Corridor</span>
        </button>
    </div>

    <!-- Collapsible Add Corridor Form Card -->
    <div x-show="showCreateModal"
         x-cloak
         class="bg-white dark:bg-slate-900 border border-forest-300 dark:border-forest-800 rounded-2xl p-5 sm:p-6 shadow-sm space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 dark:border-slate-800">
            <div>
                <h3 class="text-base font-bold text-slate-900 dark:text-white">
                    Add Custom Training Corridor
                </h3>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    Click anywhere on the map or drag the pin to set corridor coordinates.
                </p>
            </div>
            <button type="button" @click="showCreateModal = false" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 p-1">
                Cancel
            </button>
        </div>

        <form method="POST" action="{{ route('routes.store') }}" class="space-y-5">
            @csrf

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
                <!-- Left: Interactive Map Container (5 cols on lg) -->
                <div class="lg:col-span-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">
                            Map Coordinate Pin
                        </span>
                        <button type="button"
                                @click="useBrowserGps()"
                                class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-300 hover:border-forest-700 inline-flex items-center gap-1 transition">
                            <x-icon name="map-pin" class="w-3.5 h-3.5 text-forest-700 shrink-0" />
                            <span x-text="locating ? 'Locating...' : 'GPS'">GPS</span>
                        </button>
                    </div>

                    <!-- Map Box -->
                    <div id="corridor-map-picker"
                         class="h-60 sm:h-64 lg:h-72 w-full rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-inner z-0">
                    </div>

                    <div class="flex items-center justify-between text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                        <span>Click map or drag pin</span>
                        <span class="font-semibold text-slate-700 dark:text-slate-300" x-text="lat + ', ' + lon"></span>
                    </div>
                </div>

                <!-- Right: Form Fields (7 cols on lg) -->
                <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Corridor Name</label>
                        <input type="text" name="name" required placeholder="e.g. Epicentrum Walk Loop"
                               class="input input-bordered w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm rounded-xl h-10" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Region / District</label>
                        <input type="text" name="region" required placeholder="e.g. Kuningan, South Jakarta"
                               class="input input-bordered w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm rounded-xl h-10" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Surface Type</label>
                        <input type="text" name="surface_type" required value="Protected Road Loop"
                               class="input input-bordered w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm rounded-xl h-10" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Latitude</label>
                        <input type="number" step="0.0001" name="latitude" required x-model.number="lat" @input="updateMarkerFromInput()"
                               class="input input-bordered w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm rounded-xl h-10 tabular-nums" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Longitude</label>
                        <input type="number" step="0.0001" name="longitude" required x-model.number="lon" @input="updateMarkerFromInput()"
                               class="input input-bordered w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm rounded-xl h-10 tabular-nums" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Loop Distance (km)</label>
                        <input type="number" step="0.1" name="distance_km" required value="5.0"
                               class="input input-bordered w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm rounded-xl h-10 tabular-nums" />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Primary Sport</label>
                        <select name="preferred_activity" class="select select-bordered w-full bg-slate-50 dark:bg-slate-800 border-slate-200 dark:border-slate-700 text-sm rounded-xl h-10 min-h-0">
                            <option value="running" @selected($defaultActivity === 'running')>Running</option>
                            <option value="cycling" @selected($defaultActivity === 'cycling')>Cycling</option>
                            <option value="walking" @selected($defaultActivity === 'walking')>Walking</option>
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-2 sm:gap-3 pt-3 border-t border-slate-100 dark:border-slate-800">
                <button type="button" @click="showCreateModal = false" class="hidden sm:inline-flex btn btn-ghost text-xs rounded-xl h-10 min-h-0 px-4">
                    Cancel
                </button>
                <button type="submit"
                        class="btn w-full sm:w-auto bg-forest-900 hover:bg-forest-800 text-white border-0 rounded-xl font-semibold text-sm h-11 sm:h-10 px-6">
                    Save Corridor to Database
                </button>
                <button type="button" @click="showCreateModal = false" class="sm:hidden text-center text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 py-1.5">
                    Cancel
                </button>
            </div>
        </form>
    </div>

    <!-- Corridors Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
        @foreach ($enrichedRoutes as $item)
            @php
                /** @var \App\Models\SavedRoute $route */
                $route = $item['model'];
                $eval = $item['eval'];
                $cur = $eval['current_conditions'];
                $rec = $eval['recommendation'];
                $isGo = $eval['status'] === 'GO';
                $windVal = $unitSystem === 'imperial' ? $cur['wind_speed_mph'] : $cur['wind_speed_kmh'];
                $windUnit = $unitSystem === 'imperial' ? 'mph' : 'km/h';
                $distVal = $unitSystem === 'imperial' ? round($route->distance_km * 0.621371, 1) : $route->distance_km;
                $distUnit = $unitSystem === 'imperial' ? 'mi' : 'km';
            @endphp
            <div class="bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800 rounded-2xl p-6 shadow-2xs flex flex-col justify-between space-y-5">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="px-2.5 py-0.5 rounded-md text-[11px] font-semibold uppercase tracking-wider bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300">
                                    {{ ucfirst($route->preferred_activity) }} • {{ $distVal }} {{ $distUnit }}
                                </span>
                                @if ($route->is_preset)
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-forest-50 dark:bg-forest-950 text-forest-800 dark:text-forest-300">
                                        Verified Hotspot
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-2 text-base font-bold text-slate-900 dark:text-white">
                                {{ $route->name }}
                            </h3>
                            <p class="text-xs text-slate-500 dark:text-slate-400">
                                {{ $route->region }} • {{ $route->surface_type }}
                            </p>
                        </div>

                        @if (! $route->is_preset)
                            <form method="POST" action="{{ route('routes.destroy', $route) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit"
                                        title="Remove Corridor"
                                        class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 dark:hover:bg-red-950/50 transition">
                                    <x-icon name="trash-2" class="w-4 h-4" />
                                </button>
                            </form>
                        @endif
                    </div>

                    <!-- Cached Environmental Metrics Grid -->
                    <div class="grid grid-cols-2 gap-3 p-3.5 rounded-xl bg-slate-50/90 dark:bg-slate-800/60 border border-slate-200/60 dark:border-slate-700/60 tabular-nums">
                        <div>
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Current PM2.5</p>
                            <p class="text-lg font-bold text-slate-900 dark:text-white">
                                {{ $cur['pm2_5'] }} <span class="text-xs font-normal text-slate-500">µg/m³</span>
                            </p>
                            <p class="text-[11px] text-slate-500">
                                AQI {{ $cur['us_aqi'] }} • DEFRA {{ $cur['gb_defra_index'] }}/10
                            </p>
                        </div>

                        <div>
                            <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Optimal Window</p>
                            <p class="text-lg font-bold text-forest-800 dark:text-forest-300">
                                {{ $rec['short_window'] }}
                            </p>
                            <p class="text-[11px] font-semibold text-forest-700 dark:text-forest-400">
                                {{ $rec['projected_pm2_5'] }} µg/m³ (-{{ round($rec['improvement_pct']) }}%)
                            </p>
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                        <span>Wind: <strong class="text-slate-700 dark:text-slate-200">{{ $windVal }} {{ $windUnit }} {{ $cur['wind_dir'] }}</strong></span>
                        <span>Coords: {{ number_format($route->latitude, 3) }}, {{ number_format($route->longitude, 3) }}</span>
                    </div>
                </div>

                <!-- Actions -->
                <div class="pt-3 border-t border-slate-100 dark:border-slate-800 flex items-center gap-2.5">
                    <a href="{{ route('finder', ['route_id' => $route->id]) }}"
                       class="btn flex-1 bg-forest-900 hover:bg-forest-800 text-white border-0 rounded-xl font-semibold text-xs h-10 min-h-0 inline-flex items-center justify-center gap-1.5 whitespace-nowrap">
                        <x-icon name="compass" class="hidden sm:inline-block w-3.5 h-3.5 shrink-0" />
                        <span>Evaluate Window</span>
                    </a>

                    <a href="{{ route('dosimetry.index', ['route_id' => $route->id]) }}"
                       class="btn bg-transparent border border-slate-200 dark:border-slate-700 hover:bg-slate-100 dark:hover:bg-slate-800 hover:border-slate-300 dark:hover:border-slate-600 text-slate-700 dark:text-slate-200 hover:text-slate-900 dark:hover:text-white rounded-xl font-semibold text-xs h-10 min-h-0 px-3.5 whitespace-nowrap">
                        Dosimetry
                    </a>
                </div>
            </div>
        @endforeach
    </div>

</div>
</x-app-layout>

