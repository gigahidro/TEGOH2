<script setup>
import { ref, onMounted, onUnmounted } from 'vue';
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
    'coverageStatus',
]);

const mapContainer = ref(null);
let map = null;
let marker = null;

const searchQuery = ref('');
const searchResults = ref([]);
const isSearching = ref(false);
const isDetecting = ref(false);

const isOutOfCoverage = ref(false);
const coverageWarning = ref('');
const detectedLocationName = ref('');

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
    marker.on('dragend', async () => {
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
    try {
        const res = await fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat.value}&lon=${lng.value}`);
        const data = await res.json();
        if (data && data.display_name) {
            if (!address) {
                address = data.display_name;
            }
            // Strict zonasi matching
            matchDistrictFromNominatim(data);
        }
    } catch (err) {
        console.error('Reverse geocode error:', err);
    }

    if (address) {
        displayAddress.value = address;
        emit('update:address', address);
    }
};

// Match district from Nominatim reverse data with strict coverage enforcement
const matchDistrictFromNominatim = (nominatimData) => {
    if (!props.districts || props.districts.length === 0) {
        isOutOfCoverage.value = false;
        coverageWarning.value = '';
        emit('coverageStatus', { isOutOfCoverage: false, message: '' });
        return;
    }

    const addressObj = nominatimData.address || {};
    const fullText = (nominatimData.display_name || '').toLowerCase();

    let matchedDistrict = null;
    for (const dist of props.districts) {
        const rawName = (dist.district_name || '').toLowerCase();
        // Bersihkan nama kecamatan jika ada tanda kurung (cth: "Grogol (Solo Baru)" -> "grogol")
        const cleanName = rawName.split('(')[0].trim();

        if (
            (addressObj.suburb && addressObj.suburb.toLowerCase().includes(cleanName)) ||
            (addressObj.city_district && addressObj.city_district.toLowerCase().includes(cleanName)) ||
            (addressObj.village && addressObj.village.toLowerCase().includes(cleanName)) ||
            (addressObj.town && addressObj.town.toLowerCase().includes(cleanName)) ||
            fullText.includes(cleanName)
        ) {
            matchedDistrict = dist;
            break;
        }
    }

    if (matchedDistrict) {
        isOutOfCoverage.value = false;
        coverageWarning.value = '';
        detectedLocationName.value = matchedDistrict.district_name;
        emit('districtSelected', matchedDistrict.id);
        emit('coverageStatus', {
            isOutOfCoverage: false,
            message: '',
            districtId: matchedDistrict.id,
            districtName: matchedDistrict.district_name,
        });
    } else {
        isOutOfCoverage.value = true;
        const detectedLoc = addressObj.suburb || addressObj.city_district || addressObj.town || addressObj.village || addressObj.city || 'Wilayah Terdeteksi';
        detectedLocationName.value = detectedLoc;
        const allowedList = props.districts.map(d => d.district_name).join(', ');
        coverageWarning.value = `Titik peta yang Anda pilih (${detectedLoc}) berada di luar wilayah jangkauan tentor ini. Tentor hanya melayani wilayah: ${allowedList}.`;
        emit('coverageStatus', {
            isOutOfCoverage: true,
            message: coverageWarning.value,
            detectedLocation: detectedLoc,
            allowedDistricts: allowedList,
        });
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
                    class="w-full text-xs rounded-xl border-slate-200 focus:border-[#355982] focus:ring-[#355982] bg-slate-50 font-medium pl-9 pr-3 py-2.5"
                />
                <svg class="w-4 h-4 absolute left-3 top-3 text-slate-400 pointer-events-none" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                </svg>

                <!-- Search Results Dropdown -->
                <div v-if="searchResults.length > 0" class="absolute z-50 left-0 right-0 mt-1 bg-white border border-slate-200 rounded-xl shadow-lg max-h-48 overflow-y-auto divide-y divide-slate-100">
                    <button
                        type="button"
                        v-for="item in searchResults"
                        :key="item.place_id"
                        @click="selectResult(item)"
                        class="w-full text-left p-2.5 text-xs text-slate-700 hover:bg-slate-50 transition flex items-start gap-2 cursor-pointer"
                    >
                        <svg class="w-4 h-4 text-slate-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.242-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="line-clamp-2 leading-relaxed">{{ item.display_name }}</span>
                    </button>
                </div>
            </div>

            <button
                type="button"
                @click="detectLocation"
                :disabled="isDetecting"
                class="px-4 py-2.5 bg-blue-50 hover:bg-blue-100 text-[#355982] font-bold text-xs rounded-xl transition flex items-center justify-center gap-1.5 shrink-0 cursor-pointer disabled:opacity-50 border border-blue-200/50"
            >
                <svg :class="['w-4 h-4 shrink-0', {'animate-spin': isDetecting}]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.242-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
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

        <!-- Strict Zonasi Out-of-Coverage Warning Banner -->
        <div v-if="isOutOfCoverage" class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-xs flex items-start gap-2.5">
            <svg class="w-4 h-4 text-amber-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div class="space-y-1">
                <p class="font-bold text-amber-950">Titik Peta di Luar Zonasi Tentor</p>
                <p class="text-amber-800 leading-relaxed">{{ coverageWarning }}</p>
                <p class="text-[11px] text-amber-700 font-medium">Mohon geser titik pin merah pada peta ke dalam wilayah yang dilayani tentor untuk dapat melanjutkan.</p>
            </div>
        </div>

        <p class="text-[11px] text-slate-400 flex items-center gap-1.5">
            <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <span>Tip: Anda dapat menggeser (drag) pin merah di peta atau klik pada peta untuk menyesuaikan titik rumah secara presisi.</span>
        </p>
    </div>
</template>
