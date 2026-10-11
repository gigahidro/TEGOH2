<script setup>
import { ref, onMounted, onUnmounted, watch } from 'vue';
import L from 'leaflet';
import 'leaflet/dist/leaflet.css';

// Fix Leaflet default icon issue in bundlers
delete L.Icon.Default.prototype._getIconUrl;
L.Icon.Default.mergeOptions({
    iconRetinaUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
    iconUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
    shadowUrl: 'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
});

const props = defineProps({
    modelLatitude: {
        type: [Number, String],
        default: null,
    },
    modelLongitude: {
        type: [Number, String],
        default: null,
    },
    modelAddress: {
        type: String,
        default: '',
    },
    districts: {
        type: Array,
        default: () => [],
    },
    selectedDistrictId: {
        type: [Number, String],
        default: null,
    },
});

const emit = defineEmits([
    'update:latitude',
    'update:longitude',
    'update:address',
    'update:gmapsLink',
    'districtSelected',
]);

const mapContainer = ref(null);
let map = null;
let marker = null;

const searchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);
const isDetecting = ref(false);

const lat = ref(props.modelLatitude ? Number(props.modelLatitude) : -7.5561);
const lng = ref(props.modelLongitude ? Number(props.modelLongitude) : 110.8316);
const displayAddress = ref(props.modelAddress || '');

onMounted(() => {
    if (!mapContainer.value) return;

    // Default to Surakarta (-7.5561, 110.8316) or prop values
    const initialLat = props.modelLatitude ? Number(props.modelLatitude) : -7.5561;
    const initialLng = props.modelLongitude ? Number(props.modelLongitude) : 110.8316;

    lat.value = initialLat;
    lng.value = initialLng;

    map = L.map(mapContainer.value, {
        zoomControl: true,
        attributionControl: false,
    }).setView([initialLat, initialLng], 15);

    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
    }).addTo(map);

    marker = L.marker([initialLat, initialLng], {
        draggable: true,
    }).addTo(map);

    // Marker drag event
    marker.on('dragend', async (e) => {
        const position = marker.getLatLng();
        await updateLocationData(position.lat, position.lng);
    });

    // Map click event
    map.on('click', async (e) => {
        const { lat: clickedLat, lng: clickedLng } = e.latlng;
        marker.setLatLng([clickedLat, clickedLng]);
        await updateLocationData(clickedLat, clickedLng);
    });
});

onUnmounted(() => {
    if (map) {
        map.remove();
        map = null;
    }
});

// Update location state and reverse geocode
const updateLocationData = async (latitude, longitude, customAddress = null) => {
    lat.value = Number(latitude.toFixed(6));
    lng.value = Number(longitude.toFixed(6));

    emit('update:latitude', lat.value);
    emit('update:longitude', lng.value);
    const gmapsLink = `https://www.google.com/maps?q=${lat.value},${lng.value}`;
    emit('update:gmapsLink', gmapsLink);

    let address = customAddress;
    if (!address) {
        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat.value}&lon=${lng.value}`);
            const data = await res.json();
            if (data && data.display_name) {
                address = data.display_name;
                // Try matching district
                matchDistrictFromNominatim(data);
            }
        } catch (err) {
            console.error('Reverse geocode error:', err);
        }
    }

    if (address) {
        displayAddress.value = address;
        emit('update:address', address);
    }
};

// Match district from Nominatim reverse data
const matchDistrictFromNominatim = (nominatimData) => {
    if (!props.districts || props.districts.length === 0) return;
    const addressObj = nominatimData.address || {};
    const fullText = (nominatimData.display_name || '').toLowerCase();

    for (const dist of props.districts) {
        const distName = (dist.district_name || '').toLowerCase();
        const cityName = (dist.city || '').toLowerCase();

        if (
            (addressObj.suburb && addressObj.suburb.toLowerCase().includes(distName)) ||
            (addressObj.city_district && addressObj.city_district.toLowerCase().includes(distName)) ||
            (addressObj.village && addressObj.village.toLowerCase().includes(distName)) ||
            (addressObj.town && addressObj.town.toLowerCase().includes(distName)) ||
            fullText.includes(distName)
        ) {
            emit('districtSelected', dist.id);
            break;
        }
    }
};

// Detect current user geolocation
const detectLocation = () => {
    if (!navigator.geolocation) {
        alert('Geolocation tidak didukung oleh browser Anda.');
        return;
    }

    isDetecting.value = true;
    navigator.geolocation.getCurrentPosition(
        async (position) => {
            const currentLat = position.coords.latitude;
            const currentLng = position.coords.longitude;

            if (map && marker) {
                map.setView([currentLat, currentLng], 16);
                marker.setLatLng([currentLat, currentLng]);
            }

            await updateLocationData(currentLat, currentLng);
            isDetecting.value = false;
        },
        (error) => {
            console.error('Geolocation error:', error);
            alert('Gagal mendeteksi lokasi. Pastikan izin lokasi diaktifkan pada browser.');
            isDetecting.value = false;
        },
        { timeout: 10000, enableHighAccuracy: true }
    );
};

// Search location by keyword
const searchLocation = async () => {
    if (!searchQuery.value || searchQuery.value.trim().length < 2) {
        searchResults.value = [];
        return;
    }

    isSearching.value = true;
    try {
        const query = encodeURIComponent(searchQuery.value + ' Surakarta Indonesia');
        const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${query}&limit=5`);
        const data = await res.json();
        searchResults.value = data || [];
    } catch (err) {
        console.error('Search error:', err);
        searchResults.value = [];
    } finally {
        isSearching.value = false;
    }
};

// Select search result item
const selectResult = async (item) => {
    const selectedLat = Number(item.lat);
    const selectedLng = Number(item.lon);

    if (map && marker) {
        map.setView([selectedLat, selectedLng], 16);
        marker.setLatLng([selectedLat, selectedLng]);
    }

    searchQuery.value = item.display_name;
    searchResults.value = [];
    await updateLocationData(selectedLat, selectedLng, item.display_name);
};
</script>

<template>
    <div class="space-y-3">
        <!-- Search & Detect Controls -->
        <div class="flex flex-col sm:flex-row gap-2 relative">
            <div class="relative flex-1">
                <input
                    type="text"
                    v-model="searchQuery"
                    @input="searchLocation"
                    placeholder="Cari lokasi, jalan, atau landmark (cth: Kentingan, UNS)..."
                    class="w-full text-xs rounded-xl border-slate-200 focus:border-[#6981A4] focus:ring-[#6981A4] bg-slate-50 font-medium pl-9 pr-3 py-2.5"
                />
                <span class="absolute left-3 top-3 text-slate-400 text-sm">🔍</span>

                <!-- Search Results Dropdown -->
                <div v-if="searchResults.length > 0" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-48 overflow-y-auto divide-y divide-slate-100">
                    <button
                        type="button"
                        v-for="item in searchResults"
                        :key="item.place_id"
                        @click="selectResult(item)"
                        class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 transition flex items-start gap-2 cursor-pointer"
                    >
                        <span class="text-sm mt-0.5">📍</span>
                        <span class="line-clamp-2 leading-relaxed">{{ item.display_name }}</span>
                    </button>
                </div>
            </div>

            <button
                type="button"
                @click="detectLocation"
                :disabled="isDetecting"
                class="px-4 py-2.5 bg-[#6981A4]/10 hover:bg-[#6981A4]/20 text-[#6981A4] font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer disabled:opacity-50"
            >
                <span :class="{'animate-spin': isDetecting}">📍</span>
                <span>{{ isDetecting ? 'Mendeteksi...' : 'Deteksi Lokasi Saya' }}</span>
            </button>
        </div>

        <!-- Map Container -->
        <div class="relative w-full h-[300px] sm:h-[340px] rounded-2xl border border-slate-200 overflow-hidden shadow-xs">
            <div ref="mapContainer" class="w-full h-full z-10"></div>

            <!-- Coordinate Badge Pill at bottom corner -->
            <div class="absolute bottom-3 left-3 z-20 bg-slate-900/80 backdrop-blur-md text-white px-3 py-1.5 rounded-xl text-[11px] font-mono shadow-md flex items-center gap-2 pointer-events-none">
                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                <span>Lat: {{ lat }}, Lng: {{ lng }}</span>
            </div>
        </div>
        <p class="text-[11px] text-slate-400">💡 Tip: Anda dapat menggeser (drag) pin merah di peta atau klik pada peta untuk menyesuaikan titik rumah secara presisi.</p>
    </div>
</template>
