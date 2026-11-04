<script setup>
import { Head, router, usePage } from '@inertiajs/vue3';
import { ref, computed, watch, onMounted } from 'vue';
import AppLayout from '@/Layouts/AppLayout.vue';
import MapComponent from './Partials/MapComponent.vue';
import PerformanceTrendChart from './Partials/PerformanceTrendChart.vue';
import KanwilPerformanceTable from './Partials/KanwilPerformanceTable.vue';
import UptPerformanceTable from './Partials/UptPerformanceTable.vue';
import KioskDetailModal from './Partials/KioskDetailModal.vue';

const props = defineProps({
    cards: {
        type: Object,
        required: true,
    },
    kiosk_stats: {
        type: Object,
        default: () => ({}),
    },
    kanwil_performance: {
        type: Array,
        default: () => [],
    },
    upt_performance: {
        type: Array,
        default: () => [],
    },
    trend_data: {
        type: Array,
        default: () => [],
    },
    all_kanwils: {
        type: Array,
        default: () => [],
    },
    all_upts: {
        type: Array,
        default: () => [],
    },
    latest_data_date: {
        type: String,
        default: '2026-11-04',
    },
    last_sync: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({}),
    }
});

// Form state
const filterForm = ref({
    kanwil_id: props.filters.kanwil_id || '',
    upt_id: props.filters.upt_id || '',
    start_date: props.filters.start_date || '2026-01-01',
    end_date: props.filters.end_date || props.latest_data_date || '2026-11-04',
});

// Period Preset State
const selectedPeriodPreset = ref('ytd-2026');

const syncPeriodPresetFromDates = () => {
    const s = filterForm.value.start_date;
    const e = filterForm.value.end_date;
    const latest = props.filters.end_date || props.latest_data_date || '2026-11-04';
    if (s === '2026-01-01' && (e === latest || e === '2026-09-30' || e === '2026-11-04')) selectedPeriodPreset.value = 'ytd-2026';
    else if (s === '2026-08-01' || (s === '2026-07-01' && e === '2026-09-30')) selectedPeriodPreset.value = 'last-3m';
    else if (s === '2026-05-01' || (s === '2026-04-01' && e === '2026-09-30')) selectedPeriodPreset.value = 'last-6m';
    else if (s === '2025-01-01' && e === '2025-12-31') selectedPeriodPreset.value = 'year-2025';
    else if (s === '2019-01-01') selectedPeriodPreset.value = 'all-time';
    else if (s && e && s.slice(0, 7) === e.slice(0, 7)) {
        selectedPeriodPreset.value = s.slice(0, 7);
    } else {
        selectedPeriodPreset.value = 'custom';
    }
};

const onPeriodPresetChange = () => {
    if (selectedPeriodPreset.value === 'custom') return;
    const latest = props.filters.end_date || props.latest_data_date || '2026-11-04';
    
    if (selectedPeriodPreset.value === 'ytd-2026') {
        filterForm.value.start_date = '2026-01-01';
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value === 'last-3m') {
        filterForm.value.start_date = '2026-08-01';
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value === 'last-6m') {
        filterForm.value.start_date = '2026-05-01';
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value === 'year-2025') {
        filterForm.value.start_date = '2025-01-01';
        filterForm.value.end_date = '2025-12-31';
    } else if (selectedPeriodPreset.value === 'all-time') {
        filterForm.value.start_date = '2019-01-01';
        filterForm.value.end_date = latest;
    } else if (selectedPeriodPreset.value.match(/^\d{4}-\d{2}$/)) {
        const [year, month] = selectedPeriodPreset.value.split('-').map(Number);
        const lastDay = new Date(year, month, 0).getDate();
        filterForm.value.start_date = `${year}-${String(month).padStart(2, '0')}-01`;
        filterForm.value.end_date = `${year}-${String(month).padStart(2, '0')}-${String(lastDay).padStart(2, '0')}`;
    }
    applyFilter();
};

const onDateChange = () => {
    syncPeriodPresetFromDates();
    applyFilter();
};

// Available UPTs based on selected Kanwil
const availableUpts = ref([...props.all_upts]);

watch(() => filterForm.value.kanwil_id, (newKanwilId) => {
    if (newKanwilId) {
        availableUpts.value = props.all_upts.filter(u => u.kanwil_id == newKanwilId);
        // Reset UPT if not in new Kanwil
        if (filterForm.value.upt_id && !availableUpts.value.find(u => u.id == filterForm.value.upt_id)) {
            filterForm.value.upt_id = '';
        }
    } else {
        availableUpts.value = [...props.all_upts];
    }
});

watch(() => props.filters, (newFilters) => {
    if (newFilters) {
        if (newFilters.kanwil_id !== undefined) filterForm.value.kanwil_id = newFilters.kanwil_id || '';
        if (newFilters.upt_id !== undefined) filterForm.value.upt_id = newFilters.upt_id || '';
        if (newFilters.start_date !== undefined) filterForm.value.start_date = newFilters.start_date || '';
        if (newFilters.end_date !== undefined) filterForm.value.end_date = newFilters.end_date || '';
        syncPeriodPresetFromDates();
    }
}, { deep: true });

const applyFilter = () => {
    router.get('/dashboard-monitoring/self-service', filterForm.value, {
        preserveState: true,
        preserveScroll: true,
        only: ['cards', 'kiosk_stats', 'kanwil_performance', 'upt_performance', 'trend_data', 'filters']
    });
};

const resetFilter = () => {
    selectedPeriodPreset.value = 'ytd-2026';
    const latest = props.filters.end_date || props.latest_data_date || '2026-11-04';
    filterForm.value = {
        kanwil_id: '',
        upt_id: '',
        start_date: '2026-01-01',
        end_date: latest,
    };
    applyFilter();
};

// Selection Handlers (Interactive table/map clicks)
const handleSelectKanwil = (kanwilId) => {
    if (filterForm.value.kanwil_id == kanwilId) {
        filterForm.value.kanwil_id = '';
    } else {
        filterForm.value.kanwil_id = kanwilId;
    }
    filterForm.value.upt_id = '';
    applyFilter();
};

const handleSelectUpt = (upt) => {
    if (filterForm.value.upt_id == upt.id) {
        filterForm.value.upt_id = '';
    } else {
        filterForm.value.kanwil_id = upt.kanwil_id;
        filterForm.value.upt_id = upt.id;
    }
    applyFilter();
};

const selectedKanwilName = computed(() => {
    if (!filterForm.value.kanwil_id) return '';
    const k = props.all_kanwils.find(item => item.id == filterForm.value.kanwil_id);
    return k ? k.name : '';
});

const selectedUptName = computed(() => {
    if (!filterForm.value.upt_id) return '';
    const u = props.all_upts.find(item => item.id == filterForm.value.upt_id);
    return u ? u.name : '';
});

const clearKanwil = () => {
    filterForm.value.kanwil_id = '';
    filterForm.value.upt_id = '';
    applyFilter();
};

const clearUpt = () => {
    filterForm.value.upt_id = '';
    applyFilter();
};

const clearLocationFilter = () => {
    filterForm.value.kanwil_id = '';
    filterForm.value.upt_id = '';
    applyFilter();
};

const formatNumber = (num) => {
    return new Intl.NumberFormat('en-US').format(num || 0);
};

onMounted(() => {
    // Trigger cascade logic on load if kanwil is selected
    if (filterForm.value.kanwil_id) {
        availableUpts.value = props.all_upts.filter(u => u.kanwil_id == filterForm.value.kanwil_id);
    }
    syncPeriodPresetFromDates();
});

// Modal state
const showModal = ref(false);
const modalType = ref(''); // 'active', 'inactive', 'no_kiosk'

const currentKanwilGroups = computed(() => {
    if (!props.kiosk_stats?.kanwil_groups) return [];
    return props.kiosk_stats.kanwil_groups[modalType.value] || [];
});

const currentTotalUptCount = computed(() => {
    if (!props.kiosk_stats) return 0;
    return props.kiosk_stats[modalType.value] || 0;
});

const openModal = (type) => {
    modalType.value = type;
    showModal.value = true;
};

// User & Permission
const page = usePage();
const isAdmin = computed(() => {
    const user = page.props.auth?.user;
    if (!user) return true;
    if (user.id === 1) return true;
    const roles = user.role || [];
    return roles.length === 0 || roles.some(r => /admin|supervisor|super/i.test(r));
});

// API Sync state
const isSyncing = ref(false);

const handleSyncNow = () => {
    if (isSyncing.value) return;
    isSyncing.value = true;
    router.post('/dashboard-monitoring/self-service/sync', {
        days: 1,
    }, {
        preserveScroll: true,
        onFinish: () => {
            isSyncing.value = false;
        }
    });
};
</script>

<template>
    <Head title="Self Service Dashboard" />

    <AppLayout>
        <template #header>
            <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div>
                    <h2 class="text-xl font-bold leading-tight text-foreground flex items-center gap-2">
                        Monitoring Self Service
                    </h2>
                    <p class="text-xs text-muted-foreground mt-0.5">Pemantauan mesin Kiosk Biometrik & matcher nasional</p>
                </div>

                <!-- Indikator UI: Status API, Timestamp, & Tombol Sinkronkan Sekarang -->
                <div class="flex flex-wrap items-center gap-2.5">
                    <!-- 1. Status API: Online / Terhubung -->
                    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-lg border border-emerald-500/30 bg-emerald-500/10 text-emerald-700 dark:text-emerald-400 text-xs font-semibold shadow-2xs">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                        </span>
                        <span>Status API: Terhubung</span>
                    </div>

                    <!-- 2. Timestamp Terakhir Disinkronkan -->
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-border bg-card text-xs text-foreground shadow-2xs">
                        <svg class="w-3.5 h-3.5 text-muted-foreground shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>
                            <span class="text-muted-foreground">Terakhir Disinkronkan:</span>
                            <strong class="font-semibold text-foreground ml-1">
                                {{ last_sync ? last_sync.synced_at_human : (latest_data_date + ' WIB') }}
                            </strong>
                            <span v-if="last_sync && last_sync.records_upserted" class="text-[10px] text-muted-foreground ml-1">
                                ({{ formatNumber(last_sync.records_upserted) }} data)
                            </span>
                        </span>
                    </div>

                    <!-- 3. Tombol Sinkronkan Sekarang (Untuk Admin) -->
                    <button 
                        v-if="isAdmin"
                        @click="handleSyncNow" 
                        :disabled="isSyncing"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 text-xs font-bold rounded-lg bg-primary text-primary-foreground hover:bg-primary/90 transition-all shadow-xs disabled:opacity-60 cursor-pointer disabled:cursor-not-allowed">
                        <svg class="w-3.5 h-3.5" :class="{ 'animate-spin': isSyncing }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <span>{{ isSyncing ? 'Menyinkronkan...' : 'Sinkronkan Sekarang' }}</span>
                    </button>
                </div>
            </div>
        </template>

        <div class="py-6">
            <div class="mx-auto max-w-7xl sm:px-6 lg:px-8">
                
                <!-- Flash Notification Banner -->
                <div v-if="$page.props.flash?.success" class="mb-4 flex items-center justify-between rounded-xl border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-700 dark:text-emerald-400">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-emerald-500 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="font-medium">{{ $page.props.flash.success }}</span>
                    </div>
                </div>

                <div v-if="$page.props.flash?.error" class="mb-4 flex items-center justify-between rounded-xl border border-destructive/20 bg-destructive/10 px-4 py-3 text-sm text-destructive">
                    <div class="flex items-center gap-2.5">
                        <svg class="w-5 h-5 text-destructive shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="font-medium">{{ $page.props.flash.error }}</span>
                    </div>
                </div>
                
                <!-- Active Filter Indicator (if Kanwil or UPT is filtered) -->
                <div v-if="filterForm.kanwil_id || filterForm.upt_id" class="flex flex-wrap items-center gap-2 mb-4 bg-primary/10 border border-primary/20 text-foreground px-4 py-2.5 rounded-xl text-xs relative">
                    <span class="font-bold flex items-center gap-1.5 text-primary">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                        </svg>
                        Filter Wilayah Aktif:
                    </span>
                    
                    <span v-if="selectedKanwilName" class="inline-flex items-center gap-1.5 bg-background border border-primary/30 text-primary px-2.5 py-1 rounded-lg font-semibold shadow-xs">
                        Kanwil: {{ selectedKanwilName }}
                        <button @click="clearKanwil" title="Hapus filter Kanwil" class="w-4 h-4 rounded-full hover:bg-destructive/20 hover:text-destructive flex items-center justify-center transition-colors">✕</button>
                    </span>

                    <span v-if="selectedUptName" class="inline-flex items-center gap-1.5 bg-background border border-primary/30 text-primary px-2.5 py-1 rounded-lg font-semibold shadow-xs">
                        UPT: {{ selectedUptName }}
                        <button @click="clearUpt" title="Hapus filter UPT" class="w-4 h-4 rounded-full hover:bg-destructive/20 hover:text-destructive flex items-center justify-center transition-colors">✕</button>
                    </span>

                    <button @click="clearLocationFilter" class="ml-auto text-xs text-primary hover:text-destructive font-semibold hover:underline">
                        Hapus Filter Wilayah
                    </button>
                </div>

                <!-- Section Search / Filter Bar (Placed Above 3 KIOSK Cards) -->
                <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-4 mb-6 flex flex-wrap items-end gap-4 relative">
                    <div class="w-48">
                        <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Kanwil</label>
                        <select v-model="filterForm.kanwil_id" @change="applyFilter" class="w-full text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary py-2 px-3">
                            <option value="">Semua Kanwil</option>
                            <option v-for="k in all_kanwils" :key="k.id" :value="k.id">{{ k.name }}</option>
                        </select>
                    </div>

                    <div class="w-56">
                        <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">UPT</label>
                        <select v-model="filterForm.upt_id" @change="applyFilter" class="w-full text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary py-2 px-3">
                            <option value="">Semua UPT</option>
                            <option v-for="u in availableUpts" :key="u.id" :value="u.id">{{ u.name }}</option>
                        </select>
                    </div>

                    <!-- Periode / Bulan Cepat -->
                    <div class="w-48">
                        <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Periode / Bulan</label>
                        <select v-model="selectedPeriodPreset" @change="onPeriodPresetChange" class="w-full text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary py-2 px-3">
                            <option value="custom">Kustom Tanggal</option>
                            <optgroup label="Pilihan Bulan">
                                <option value="2026-11">November 2026 (Terbaru)</option>
                                <option value="2026-10">Oktober 2026</option>
                                <option value="2026-09">September 2026</option>
                                <option value="2026-08">Agustus 2026</option>
                                <option value="2026-07">Juli 2026</option>
                                <option value="2026-06">Juni 2026</option>
                                <option value="2026-05">Mei 2026</option>
                                <option value="2026-04">April 2026</option>
                                <option value="2026-03">Maret 2026</option>
                                <option value="2026-02">Februari 2026</option>
                                <option value="2026-01">Januari 2026</option>
                            </optgroup>
                            <optgroup label="Rentang Waktu">
                                <option value="ytd-2026">Tahun 2026 (Januari s/d Sekarang)</option>
                                <option value="last-3m">3 Bulan Terakhir</option>
                                <option value="last-6m">6 Bulan Terakhir</option>
                                <option value="year-2025">Tahun 2025 Penuh</option>
                                <option value="all-time">Semua Data (2019 - Sekarang)</option>
                            </optgroup>
                        </select>
                    </div>

                    <!-- Dari Tanggal -->
                    <div class="w-40">
                        <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Dari Tanggal</label>
                        <input 
                            v-model="filterForm.start_date" 
                            type="date" 
                            @change="onDateChange" 
                            class="w-full text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary py-1.5 px-3"
                        >
                    </div>

                    <!-- Sampai Tanggal -->
                    <div class="w-40">
                        <label class="block text-[10px] font-bold text-muted-foreground uppercase tracking-wider mb-1.5">Sampai Tanggal</label>
                        <input 
                            v-model="filterForm.end_date" 
                            type="date" 
                            @change="onDateChange" 
                            class="w-full text-sm border border-input bg-background text-foreground rounded-lg focus:ring-1 focus:ring-primary focus:border-primary py-1.5 px-3"
                        >
                    </div>

                    <div class="flex items-center gap-2 ml-auto">
                        <button @click="resetFilter" class="flex items-center gap-1.5 px-3 py-2 text-sm font-medium text-muted-foreground hover:text-foreground transition-colors cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 15l-6 6m0-6l6 6" />
                            </svg>
                            Reset
                        </button>
                        
                        <button class="flex items-center gap-1.5 px-4 py-2 text-sm font-medium text-foreground bg-secondary/60 hover:bg-secondary border border-border rounded-lg transition-colors shadow-xs cursor-pointer">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                            </svg>
                            Export
                        </button>
                    </div>
                </div>

                <!-- 3 KIOSK Status Cards (Placed Below Search Bar) -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6 relative">
                    <!-- KIOSK Aktif -->
                    <div id="card-kiosk-active" @click="openModal('active')" class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 cursor-pointer hover:border-emerald-500/50 hover:shadow-md transition-all group flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-emerald-500/10 flex items-center justify-center text-emerald-500 group-hover:scale-110 transition-transform shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" /></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">Memiliki KIOSK Berjalan</div>
                            <div class="text-2xl font-black text-foreground">
                                {{ kiosk_stats.active || 0 }} <span class="text-sm font-medium text-muted-foreground">/ {{ kiosk_stats.total_eligible || cards.total_upt || 0 }} UPT</span>
                            </div>
                        </div>
                    </div>
                    
                    <!-- KIOSK Inaktif -->
                    <div id="card-kiosk-inactive" @click="openModal('inactive')" class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 cursor-pointer hover:border-amber-500/50 hover:shadow-md transition-all group flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-amber-500/10 flex items-center justify-center text-amber-500 group-hover:scale-110 transition-transform shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">KIOSK Tidak Berjalan</div>
                            <div class="text-2xl font-black text-foreground">
                                {{ kiosk_stats.inactive || 0 }} <span class="text-sm font-medium text-muted-foreground">/ {{ kiosk_stats.total_eligible || cards.total_upt || 0 }} UPT</span>
                            </div>
                        </div>
                    </div>

                    <!-- No KIOSK -->
                    <div id="card-kiosk-no-kiosk" @click="openModal('no_kiosk')" class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 cursor-pointer hover:border-rose-500/50 hover:shadow-md transition-all group flex items-center gap-4">
                        <div class="w-12 h-12 rounded-full bg-rose-500/10 flex items-center justify-center text-rose-500 group-hover:scale-110 transition-transform shrink-0">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                        </div>
                        <div>
                            <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-1">Tidak Memiliki KIOSK</div>
                            <div class="text-2xl font-black text-foreground">
                                {{ kiosk_stats.no_kiosk || 0 }} <span class="text-sm font-medium text-muted-foreground">/ {{ kiosk_stats.total_eligible || cards.total_upt || 0 }} UPT</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6 Summary Cards Phase 1 -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mb-6 relative">
                    <!-- Total Login -->
                    <!-- <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 relative overflow-hidden group">
                        <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Total Login</div>
                        <div class="text-3xl font-black text-foreground mb-2">{{ formatNumber(cards.total_login) }}</div>
                        <div class="text-xs font-medium text-emerald-500 flex items-center gap-1">
                            <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 11l5-5m0 0l5 5m-5-5v12" />
                            </svg>
                            Total keseluruhan
                        </div>
                        <div class="absolute top-5 right-5 text-muted-foreground/30 group-hover:text-primary transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                    </div> -->

                    <!-- Data Ditemukan -->
                    <!-- <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 relative overflow-hidden group">
                        <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Data Ditemukan</div>
                        <div class="text-3xl font-black text-foreground mb-2">{{ formatNumber(cards.data_found) }}</div>
                        <div class="text-xs font-medium text-emerald-500">
                            {{ cards.total_login > 0 ? ((cards.data_found / cards.total_login) * 100).toFixed(1) : 0 }}% of total login
                        </div>
                        <div class="absolute top-5 right-5 text-muted-foreground/30 group-hover:text-emerald-500 transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div> -->

                    <!-- Data Tidak Ditemukan -->
                    <!-- <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 relative overflow-hidden group">
                        <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Data Tidak Ditemukan</div>
                        <div class="text-3xl font-black text-foreground mb-2">{{ formatNumber(cards.not_found) }}</div>
                        <div class="text-xs font-medium text-muted-foreground">
                            {{ cards.total_login > 0 ? ((cards.not_found / cards.total_login) * 100).toFixed(1) : 0 }}% of total login
                        </div>
                        <div class="absolute top-5 right-5 text-muted-foreground/30 group-hover:text-amber-500 transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                            </svg>
                        </div>
                    </div> -->

                    <!-- Double Login -->
                    <!-- <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 relative overflow-hidden group">
                        <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Double Login</div>
                        <div class="text-3xl font-black text-foreground mb-2">{{ formatNumber(cards.double_login) }}</div>
                        <div class="text-xs font-medium text-muted-foreground">
                            {{ cards.total_login > 0 ? ((cards.double_login / cards.total_login) * 100).toFixed(2) : 0 }}% of total login
                        </div>
                        <div class="absolute top-5 right-5 text-muted-foreground/30 group-hover:text-rose-500 transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                            </svg>
                        </div>
                    </div> -->

                    <!-- Active UPT -->
                    <!-- <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 relative overflow-hidden group">
                        <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">UPT AKTIF</div>
                        <div class="flex items-end gap-2 mb-2">
                            <div class="text-3xl font-black text-foreground">{{ cards.active_upt }}</div>
                            <div class="text-xl font-bold text-muted-foreground mb-0.5">/ {{ cards.total_upt }}</div>
                        </div>
                        <div class="text-xs font-medium text-emerald-500">
                            {{ cards.active_upt_percentage }}% operational
                        </div>
                        <div class="absolute top-5 right-5 text-muted-foreground/30 group-hover:text-primary transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" />
                            </svg>
                        </div>
                    </div> -->

                    <!-- Success Rate -->
                    <!-- <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border p-5 relative overflow-hidden group">
                        <div class="text-xs font-bold text-muted-foreground uppercase tracking-wider mb-2">Success Rate</div>
                        <div class="text-3xl font-black text-foreground mb-2">{{ cards.success_rate }}%</div>
                        <div class="text-xs font-medium text-emerald-500">
                            National average
                        </div>
                        <div class="absolute top-5 right-5 text-muted-foreground/30 group-hover:text-emerald-500 transition-colors">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" />
                            </svg>
                        </div>
                    </div> -->
                </div>

                <!-- Phase 5: Map Monitoring -->
                <MapComponent 
                    v-if="!filterForm.upt_id" 
                    :kanwils="kanwil_performance" 
                    :upts="upt_performance"
                    :all-upts="all_upts"
                    :selected-kanwil-id="filterForm.kanwil_id"
                    :selected-upt-id="filterForm.upt_id"
                    @select-kanwil="handleSelectKanwil"
                    @select-upt="handleSelectUpt"
                    @reset-kanwil="clearKanwil"
                    class="relative" 
                />

                <!-- Phase 3: Performance Tables -->
                <KanwilPerformanceTable 
                    v-if="!filterForm.upt_id" 
                    :kanwils="kanwil_performance" 
                    :selected-kanwil-id="filterForm.kanwil_id"
                    @select-kanwil="handleSelectKanwil"
                    class="mt-6 relative" 
                />
                
                <UptPerformanceTable 
                    :upts="upt_performance" 
                    :selected-upt-id="filterForm.upt_id"
                    @select-upt="handleSelectUpt"
                    class="mt-6 relative" 
                />
                
                <!-- Phase 4: Trend Chart -->
                <PerformanceTrendChart :data="trend_data" class="relative" />

            </div>
        </div>
        
        <!-- Kiosk Detail Modal -->
        <KioskDetailModal 
            :show="showModal" 
            :type="modalType" 
            :kanwil-groups="currentKanwilGroups" 
            :total-upt-count="currentTotalUptCount"
            :total-eligible="kiosk_stats.total_eligible || cards.total_upt || 0"
            @close="showModal = false" 
        />
    </AppLayout>
</template>
