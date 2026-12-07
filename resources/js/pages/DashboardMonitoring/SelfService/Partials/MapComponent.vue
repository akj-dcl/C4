<template>
  <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border overflow-hidden mt-6 relative">
    <div class="px-6 py-5 border-b border-border flex items-center justify-between z-10 relative bg-card text-card-foreground">
      <div class="flex items-center gap-3">
        <h3 class="text-base font-bold text-foreground">Map Indonesia</h3>
        <span class="text-sm text-muted-foreground font-normal">
          {{ isKanwilDetail ? `Monitoring UPT di ${currentKanwilName}` : 'status berdasarkam wilayah' }}
        </span>
      </div>
      <div class="flex items-center gap-2 text-sm text-emerald-500 font-medium">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
        H-1 snapshot
      </div>
    </div>
    
    <!-- Map Container -->
    <div class="relative h-[520px] w-full bg-muted/20 pattern-grid">
      <div id="indonesia-map" class="w-full h-full z-0"></div>
      
      <!-- Breadcrumb Navigation when in Kanwil Detail Mode -->
      <div v-if="isKanwilDetail" class="absolute top-4 left-4 z-[400] flex items-center gap-2 bg-card/95 backdrop-blur-md border border-border shadow-md rounded-lg px-3 py-2">
        <button 
          @click="resetToNational" 
          class="inline-flex items-center gap-1.5 text-xs font-semibold text-muted-foreground hover:text-foreground transition-colors cursor-pointer"
          title="Kembali ke Peta Indonesia"
        >
          <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
          <span>Peta Indonesia</span>
        </button>
        <span class="text-muted-foreground/60">/</span>
        <span class="text-xs font-bold text-foreground">{{ currentKanwilName }}</span>
        <span class="ml-1 bg-primary/10 text-primary text-[10px] font-bold px-2 py-0.5 rounded-full border border-primary/20">
          {{ currentKanwilUpts.length }} UPT
        </span>
      </div>

      <!-- Reset / National Button -->
      <button 
        @click="resetToNational" 
        class="absolute top-4 right-4 z-[400] bg-card/95 backdrop-blur-md border border-border shadow-xs rounded-md px-3.5 py-2 text-xs font-bold text-foreground flex items-center gap-2 hover:bg-secondary transition-colors cursor-pointer"
        :title="isKanwilDetail ? 'Kembali ke Peta Indonesia' : 'Pusatkan Peta Indonesia'"
      >
        <svg class="w-4 h-4 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9" />
        </svg>
        <span>{{ isKanwilDetail ? 'SEMUA KANWIL' : 'INDONESIA' }}</span>
      </button>
      
      <!-- Dynamic Legend -->
      <div class="absolute bottom-4 left-4 z-[400] bg-card/90 backdrop-blur-xs border border-border shadow-md rounded-lg p-3.5 max-w-[92%] md:max-w-none">
        <div class="text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-2.5">
          {{ isKanwilDetail ? `Status ${deviceLabel} UPT` : 'Status Kanwil' }}
        </div>
        
        <!-- Legend for Kanwil (National View) -->
        <div v-if="!isKanwilDetail" class="flex flex-wrap items-center gap-3.5">
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="w-3 h-3 rounded-full bg-emerald-500 border-[3px] border-emerald-500/20"></span> Healthy (≥90%)
          </div>
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="w-3 h-3 rounded-full bg-amber-500 border-[3px] border-amber-500/20"></span> Warning (70-89%)
          </div>
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="w-3 h-3 rounded-full bg-rose-500 border-[3px] border-rose-500/20"></span> Critical (&lt;70%)
          </div>
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="w-3 h-3 rounded-full bg-slate-500 border-[3px] border-slate-500/20"></span> No Data
          </div>
        </div>

        <!-- Legend for UPT (Kanwil Detail View) -->
        <div v-else class="flex flex-wrap items-center gap-3.5">
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="w-3.5 h-3.5 rounded-full bg-emerald-500 flex items-center justify-center text-[8px] text-white font-bold">✓</span> {{ deviceLabel }} Berjalan
          </div>
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="w-3.5 h-3.5 rounded-full bg-amber-500 flex items-center justify-center text-[8px] text-white font-bold">!</span> {{ deviceLabel }} Tidak Berjalan
          </div>
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="w-3.5 h-3.5 rounded-full bg-slate-500 flex items-center justify-center text-[8px] text-white font-bold">✕</span> Tidak Ada {{ deviceLabel }}
          </div>
          <div class="flex items-center gap-1.5 text-xs text-foreground">
            <span class="text-xs"></span> Kantor Wilayah
          </div>
        </div>
      </div>
    </div>
    
    <!-- Footer -->
    <div class="px-6 py-3 border-t border-border bg-card flex flex-col sm:flex-row justify-between items-center gap-2 text-xs text-muted-foreground">
      <span>
        {{ isKanwilDetail 
          ? `Klik pada salah satu titik UPT di peta untuk melihat rincian kinerjanya.` 
          : `Klik pada titik Kanwil di peta untuk zoom dan menampilkan seluruh UPT di wilayah tersebut.` }}
      </span>
      <span>Source: {{ sourceLabel }}</span>
    </div>
  </div>
</template>

<script setup>
import { onMounted, onBeforeUnmount, ref, computed, watch } from 'vue';
import 'leaflet/dist/leaflet.css';
import L from 'leaflet';

const props = defineProps({
  kanwils: {
    type: Array,
    required: true,
    default: () => []
  },
  upts: {
    type: Array,
    default: () => []
  },
  allUpts: {
    type: Array,
    default: () => []
  },
  selectedKanwilId: {
    type: [Number, String],
    default: ''
  },
  selectedUptId: {
    type: [Number, String],
    default: ''
  },
  deviceLabel: {
    type: String,
    default: 'KIOSK'
  },
  sourceLabel: {
    type: String,
    default: 'Self Service SDP · H-1'
  }
});

const emit = defineEmits(['select-kanwil', 'select-upt', 'reset-kanwil']);

let map = null;
let markers = [];

const currentKanwilId = ref(props.selectedKanwilId || '');

const isKanwilDetail = computed(() => {
  return Boolean(currentKanwilId.value);
});

const currentKanwil = computed(() => {
  if (!currentKanwilId.value) return null;
  return props.kanwils.find(k => k.id == currentKanwilId.value) || null;
});

const currentKanwilName = computed(() => {
  if (!currentKanwil.value) return '';
  return currentKanwil.value.name.replace('Kanwil Kemenkumham ', '').replace('Kanwil ', '');
});

const currentKanwilUpts = computed(() => {
  if (!currentKanwilId.value) return [];
  // Prioritize props.upts (has full metrics)
  let list = props.upts.filter(u => u.kanwil_id == currentKanwilId.value);
  if (list.length === 0 && props.allUpts.length > 0) {
    list = props.allUpts.filter(u => u.kanwil_id == currentKanwilId.value);
  }
  return list;
});

// Static fallback coordinates for Kanwils if DB coords are missing
const kanwilCoordinates = {
  'Aceh': [4.6951, 96.7494],
  'Sumatera Utara': [2.1154, 99.5451],
  'Sumatera Barat': [-0.7399, 100.8000],
  'Riau': [0.2933, 101.7068],
  'Jambi': [-1.6101, 103.6131],
  'Sumatera Selatan': [-3.3194, 104.9147],
  'Bengkulu': [-3.7928, 102.2608],
  'Lampung': [-4.5586, 105.4068],
  'Kepulauan Bangka Belitung': [-2.7411, 106.4406],
  'Kepulauan Riau': [3.9456, 108.1429],
  'DKI Jakarta': [-6.2088, 106.8456],
  'Jawa Barat': [-6.9204, 107.6046],
  'Jawa Tengah': [-7.1509, 110.1403],
  'DI Yogyakarta': [-7.7956, 110.3695],
  'Jawa Timur': [-7.5360, 112.2384],
  'Banten': [-6.4058, 106.0640],
  'Bali': [-8.4095, 115.1889],
  'Nusa Tenggara Barat': [-8.6529, 117.3616],
  'Nusa Tenggara Timur': [-8.6574, 121.0794],
  'Kalimantan Barat': [-0.2788, 111.4753],
  'Kalimantan Tengah': [-1.6815, 113.3824],
  'Kalimantan Selatan': [-3.0926, 115.2838],
  'Kalimantan Timur': [0.5387, 116.4194],
  'Kalimantan Utara': [3.0731, 116.0414],
  'Sulawesi Utara': [0.6247, 123.9750],
  'Sulawesi Tengah': [-1.4300, 121.4456],
  'Sulawesi Selatan': [-4.1449, 119.9041],
  'Sulawesi Tenggara': [-4.1449, 122.1746],
  'Gorontalo': [0.6999, 122.4467],
  'Sulawesi Barat': [-2.8441, 119.2321],
  'Maluku': [-3.2385, 130.1453],
  'Maluku Utara': [1.5709, 127.8088],
  'Papua': [-4.2699, 138.0804],
  'Papua Barat': [-1.3361, 133.1747],
};

const getStatusColor = (kanwil) => {
  const total = kanwil?.total_login ?? 0;
  const rate = kanwil?.success_rate ?? 0;
  if (total === 0) return { main: '#64748b', bg: 'rgba(100, 116, 139, 0.25)' }; // Slate / No Data
  if (rate >= 90) return { main: '#10b981', bg: 'rgba(16, 185, 129, 0.25)' }; // Emerald
  if (rate >= 70) return { main: '#f59e0b', bg: 'rgba(245, 158, 11, 0.25)' }; // Amber
  return { main: '#f43f5e', bg: 'rgba(244, 63, 94, 0.25)' }; // Rose
};

const initMap = () => {
  if (map) return;
  
  map = L.map('indonesia-map', {
    zoomControl: false,
    attributionControl: false
  }).setView([-2.5, 118.0], 5);

  // Add zoom control at bottom right
  L.control.zoom({ position: 'bottomright' }).addTo(map);

  // OpenStreetMap layer
  L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
    maxZoom: 19,
    attribution: '© OpenStreetMap contributors'
  }).addTo(map);

  renderMarkers(true);
};

const clearMarkers = () => {
  if (!map) return;
  markers.forEach(m => map.removeLayer(m));
  markers = [];
};

// Create National Kanwil Icon
const createKanwilIcon = (kanwil) => {
  const colors = getStatusColor(kanwil);
  
  const html = `
    <div class="kanwil-marker-wrapper" style="
      width: 24px; 
      height: 24px; 
      background-color: white; 
      border-radius: 50%; 
      display: flex; 
      align-items: center; 
      justify-content: center;
      box-shadow: 0 2px 6px rgba(0,0,0,0.25), 0 0 0 3px ${colors.bg};
      cursor: pointer;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
    ">
      <div style="
        width: 12px; 
        height: 12px; 
        background-color: ${colors.main}; 
        border-radius: 50%;
      "></div>
    </div>
  `;

  return L.divIcon({
    html,
    className: 'custom-leaflet-kanwil-marker',
    iconSize: [24, 24],
    iconAnchor: [12, 12],
    popupAnchor: [0, -12]
  });
};

// Create Kanwil HQ Hub Marker
const createKanwilHubIcon = (kanwil) => {
  const cleanName = kanwil.name.replace('Kanwil Kemenkumham ', '').replace('Kanwil ', '');
  const html = `
    <div class="kanwil-hq-badge" style="
      display: inline-flex;
      align-items: center;
      gap: 6px;
      background: #0f172a;
      color: #ffffff;
      padding: 5px 10px;
      border-radius: 9999px;
      box-shadow: 0 4px 14px rgba(0,0,0,0.35);
      border: 2px solid #3b82f6;
      white-space: nowrap;
      font-size: 11px;
      font-weight: 700;
      font-family: inherit;
      cursor: pointer;
    ">
      <span style="font-size: 13px;"></span>
      <span>Kanwil ${cleanName}</span>
    </div>
  `;
  return L.divIcon({
    html,
    className: 'custom-leaflet-kanwil-hq',
    iconSize: [140, 32],
    iconAnchor: [70, 16],
    popupAnchor: [0, -16]
  });
};

// Create UPT Marker Icon
const createUptIcon = (upt) => {
  let color = '#64748b'; // default slate (no kiosk)
  let ring = 'rgba(100, 116, 139, 0.3)';
  let symbol = '✕';
  
  if (upt.kiosk_status === 'active' || upt.is_active) {
    color = '#10b981'; // emerald
    ring = 'rgba(16, 185, 129, 0.4)';
    symbol = '✓';
  } else if (upt.kiosk_status === 'inactive') {
    color = '#f59e0b'; // amber
    ring = 'rgba(245, 158, 11, 0.4)';
    symbol = '!';
  }

  const html = `
    <div class="upt-marker-pin" style="
      width: 24px; 
      height: 24px; 
      background-color: white; 
      border-radius: 50%; 
      display: flex; 
      align-items: center; 
      justify-content: center;
      box-shadow: 0 2px 6px rgba(0,0,0,0.25), 0 0 0 3px ${ring};
      transition: transform 0.2s ease;
      cursor: pointer;
    ">
      <div style="
        width: 14px; 
        height: 14px; 
        background-color: ${color}; 
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 9px;
        font-weight: 900;
      ">
        ${symbol}
      </div>
    </div>
  `;

  return L.divIcon({
    html,
    className: 'custom-leaflet-upt-marker',
    iconSize: [24, 24],
    iconAnchor: [12, 12],
    popupAnchor: [0, -12]
  });
};

// Generate UPT Info Popup HTML
const getUptPopupContent = (upt) => {
  const label = props.deviceLabel || 'KIOSK';
  let statusBadge = '';
  if (upt.kiosk_status === 'active' || upt.is_active) {
    statusBadge = `
      <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/30">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
        ${label} Berjalan
      </span>
    `;
  } else if (upt.kiosk_status === 'inactive') {
    statusBadge = `
      <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold bg-amber-500/15 text-amber-600 dark:text-amber-400 border border-amber-500/30">
        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
        ${label} Tidak Berjalan
      </span>
    `;
  } else {
    statusBadge = `
      <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold bg-slate-500/15 text-slate-600 dark:text-slate-400 border border-slate-500/30">
        <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
        Tidak Memiliki ${label}
      </span>
    `;
  }

  const successRate = upt.success_rate ?? 0;
  let rateColor = 'text-slate-600 dark:text-slate-400';
  if (successRate >= 90) rateColor = 'text-emerald-600 dark:text-emerald-400';
  else if (successRate >= 70) rateColor = 'text-amber-600 dark:text-amber-400';
  else if (successRate > 0) rateColor = 'text-rose-600 dark:text-rose-400';

  const totalLogin = new Intl.NumberFormat('en-US').format(upt.total_login || 0);
  const dataFound = new Intl.NumberFormat('en-US').format(upt.data_found || 0);
  const notFound = new Intl.NumberFormat('en-US').format(upt.not_found || 0);
  const doubleLogin = new Intl.NumberFormat('en-US').format(upt.double_login || 0);
  const latFormatted = upt.latitude ? Number(upt.latitude).toFixed(5) : '-';
  const lngFormatted = upt.longitude ? Number(upt.longitude).toFixed(5) : '-';
  const addressText = upt.address 
    ? `<div class="text-[11px] text-muted-foreground mb-2 line-clamp-2">${upt.address}</div>` 
    : '';

  return `
    <div class="upt-info-card font-sans min-w-[240px] max-w-[280px]">
      <div class="border-b border-border/70 pb-2 mb-2">
        <div class="text-[10px] uppercase font-bold tracking-wider text-muted-foreground">${upt.kanwil_name || 'Kanwil'}</div>
        <h4 class="font-bold text-sm text-foreground leading-tight mt-0.5">${upt.name}</h4>
      </div>
      
      <div class="mb-2.5">
        ${statusBadge}
      </div>

      ${addressText}

      <div class="grid grid-cols-2 gap-2 text-xs bg-muted/40 p-2.5 rounded-lg border border-border/50 mb-3">
        <div>
          <div class="text-[10px] text-muted-foreground">Total Login</div>
          <div class="font-bold text-foreground text-sm">${totalLogin}</div>
        </div>
        <div>
          <div class="text-[10px] text-muted-foreground">Success Rate</div>
          <div class="font-bold text-sm ${rateColor}">${successRate}%</div>
        </div>
        <div>
          <div class="text-[10px] text-muted-foreground">Data Ditemukan</div>
          <div class="font-semibold text-emerald-600 dark:text-emerald-400">${dataFound}</div>
        </div>
        <div>
          <div class="text-[10px] text-muted-foreground">Tidak Ditemukan</div>
          <div class="font-semibold text-rose-500">${notFound}</div>
        </div>
      </div>

      <div class="flex items-center gap-1.5 text-[11px] font-mono text-muted-foreground mb-3 px-0.5">
        <svg class="w-3.5 h-3.5 text-primary shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
        </svg>
        <span>${latFormatted}, ${lngFormatted}</span>
      </div>

      <button id="btn-filter-upt-${upt.id}" class="w-full bg-primary hover:bg-primary/90 text-primary-foreground text-xs font-semibold py-1.5 px-3 rounded-md shadow-xs transition-colors cursor-pointer text-center flex items-center justify-center gap-1.5">
        <span>Filter UPT Ini</span>
        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
        </svg>
      </button>
    </div>
  `;
};

// Render markers depending on whether a Kanwil is selected
const renderMarkers = (shouldZoom = false) => {
  if (!map) return;

  if (isKanwilDetail.value) {
    renderUptMarkers(shouldZoom);
  } else {
    renderKanwilMarkers(shouldZoom);
  }
};

// Render National View (Kanwil Markers)
const renderKanwilMarkers = (shouldZoom = false) => {
  clearMarkers();

  props.kanwils.forEach(kanwil => {
    let lat = kanwil.latitude ? Number(kanwil.latitude) : null;
    let lng = kanwil.longitude ? Number(kanwil.longitude) : null;

    if (!lat || !lng) {
      const rawName = kanwil.name.replace('Kanwil Kemenkumham ', '').replace('Kanwil ', '');
      const coords = kanwilCoordinates[rawName];
      if (coords) {
        lat = coords[0];
        lng = coords[1];
      }
    }

    if (lat && lng) {
      const icon = createKanwilIcon(kanwil);
      const marker = L.marker([lat, lng], { icon }).addTo(map);

      // Tooltip on hover
      marker.bindTooltip(`
        <div class="font-sans py-0.5 text-center">
          <div class="font-bold text-xs text-slate-900">${kanwil.name}</div>
          <div class="text-[10px] text-slate-500 font-medium mt-0.5">
            Success Rate: ${kanwil.success_rate}% · ${kanwil.total_upt} UPT
          </div>
          <div class="text-[9px] text-blue-600 font-semibold mt-1">
            Klik untuk zoom & lihat UPT
          </div>
        </div>
      `, { direction: 'top', offset: [0, -12], opacity: 0.95 });

      // Click to zoom into Kanwil and display its UPTs
      marker.on('click', () => {
        zoomToKanwil(kanwil);
      });

      markers.push(marker);
    }
  });

  if (shouldZoom) {
    map.flyTo([-2.5, 118.0], 5, { duration: 1.2 });
  }
};

// Render Kanwil Detail View (UPT Markers)
const renderUptMarkers = (shouldZoom = true) => {
  clearMarkers();

  const uptsList = currentKanwilUpts.value;
  const uptMarkersList = [];

  uptsList.forEach(upt => {
    if (upt.latitude && upt.longitude) {
      const lat = Number(upt.latitude);
      const lng = Number(upt.longitude);
      
      const icon = createUptIcon(upt);
      const marker = L.marker([lat, lng], { icon }).addTo(map);

      // Tooltip on hover
      const devLabel = props.deviceLabel || 'KIOSK';
      marker.bindTooltip(`
        <div class="font-sans text-xs">
          <div class="font-bold text-slate-900">${upt.name}</div>
          <div class="text-[10px] text-slate-500">${upt.kiosk_status === 'active' ? `● ${devLabel} Berjalan` : upt.kiosk_status === 'inactive' ? `▲ ${devLabel} Tidak Berjalan` : `✕ Tidak Memiliki ${devLabel}`}</div>
        </div>
      `, { direction: 'top', offset: [0, -12] });

      // Rich popup on click
      const popupContent = getUptPopupContent(upt);
      marker.bindPopup(popupContent, {
        className: 'custom-popup upt-custom-popup',
        maxWidth: 320
      });

      marker.on('popupopen', () => {
        const btn = document.getElementById(`btn-filter-upt-${upt.id}`);
        if (btn) {
          btn.onclick = () => {
            emit('select-upt', upt);
            map.closePopup();
          };
        }
      });

      markers.push(marker);
      uptMarkersList.push(marker);
    }
  });

  // Also render Kanwil HQ Hub marker if coordinates exist
  const kanwil = currentKanwil.value;
  let kLat = kanwil?.latitude ? Number(kanwil.latitude) : null;
  let kLng = kanwil?.longitude ? Number(kanwil.longitude) : null;

  if ((!kLat || !kLng) && kanwil) {
    const rawName = kanwil.name.replace('Kanwil Kemenkumham ', '').replace('Kanwil ', '');
    const coords = kanwilCoordinates[rawName];
    if (coords) {
      kLat = coords[0];
      kLng = coords[1];
    }
  }

  if (kLat && kLng && kanwil) {
    const hqIcon = createKanwilHubIcon(kanwil);
    const hqMarker = L.marker([kLat, kLng], { icon: hqIcon, zIndexOffset: 1000 }).addTo(map);
    
    hqMarker.bindTooltip(`
      <div class="font-sans text-xs font-bold text-slate-900">
        Kantor Wilayah ${currentKanwilName.value}
      </div>
    `, { direction: 'top', offset: [0, -16] });

    markers.push(hqMarker);
    uptMarkersList.push(hqMarker);
  }

  // Zoom logic
  if (shouldZoom) {
    if (uptMarkersList.length > 1) {
      const group = L.featureGroup(uptMarkersList);
      map.fitBounds(group.getBounds(), { padding: [60, 60], maxZoom: 12 });
    } else if (kLat && kLng) {
      map.flyTo([kLat, kLng], 9, { duration: 1.2 });
    }
  }
};

// Zoom into a Kanwil
const zoomToKanwil = (kanwil) => {
  currentKanwilId.value = kanwil.id;
  emit('select-kanwil', kanwil.id);
  renderUptMarkers(true);
};

// Reset back to Indonesia view
const resetToNational = () => {
  currentKanwilId.value = '';
  emit('select-kanwil', '');
  emit('reset-kanwil');
  renderKanwilMarkers(true);
};

// Watchers
watch(() => props.selectedKanwilId, (newId) => {
  if (newId != currentKanwilId.value) {
    currentKanwilId.value = newId || '';
    renderMarkers(true);
  }
});

watch(() => props.kanwils, () => {
  if (!isKanwilDetail.value) {
    renderKanwilMarkers(false);
  }
}, { deep: true });

watch(() => props.upts, () => {
  if (isKanwilDetail.value) {
    renderUptMarkers(false);
  }
}, { deep: true });

onMounted(() => {
  initMap();
});

onBeforeUnmount(() => {
  if (map) {
    map.remove();
    map = null;
  }
});
</script>

<style>
.pattern-grid {
  background-image: linear-gradient(to right, #e2e8f0 1px, transparent 1px),
                    linear-gradient(to bottom, #e2e8f0 1px, transparent 1px);
  background-size: 40px 40px;
}

.dark .pattern-grid {
  background-image: linear-gradient(to right, rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                    linear-gradient(to bottom, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
}

.dark .leaflet-tile {
  filter: invert(100%) hue-rotate(180deg) brightness(95%) contrast(90%);
}

.dark .leaflet-container {
  background-color: hsl(240 10% 12%) !important;
}

/* Custom Leaflet Markers */
.custom-leaflet-kanwil-marker:hover .kanwil-marker-wrapper,
.custom-leaflet-upt-marker:hover .upt-marker-pin {
  transform: scale(1.25);
}

.custom-popup .leaflet-popup-content-wrapper {
  border-radius: 0.75rem;
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.2), 0 8px 10px -6px rgba(0, 0, 0, 0.1);
  padding: 4px;
  background-color: #ffffff;
  color: #0f172a;
  border: 1px solid #e2e8f0;
}

.custom-popup .leaflet-popup-content {
  margin: 12px 14px;
  line-height: 1.4;
}

.dark .custom-popup .leaflet-popup-content-wrapper {
  background-color: hsl(240 10% 15%) !important;
  color: #f8fafc !important;
  border: 1px solid hsl(240 10% 25%) !important;
}

.dark .custom-popup .leaflet-popup-tip {
  background-color: hsl(240 10% 15%) !important;
}

.custom-popup .leaflet-popup-tip {
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
}

.custom-popup a.leaflet-popup-close-button {
  top: 8px;
  right: 8px;
  color: #94a3b8;
  padding: 4px;
}

.dark .custom-popup a.leaflet-popup-close-button {
  color: #94a3b8;
}

.dark .custom-popup a.leaflet-popup-close-button:hover {
  color: #ffffff;
}

.custom-popup a.leaflet-popup-close-button:hover {
  color: #0f172a;
}
</style>
