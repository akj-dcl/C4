<template>
  <Teleport to="body">
    <div v-if="show" class="fixed inset-0 z-[9999] flex items-center justify-center p-4 sm:p-0">
      <div class="fixed inset-0 transition-opacity bg-black/60 backdrop-blur-xs" @click="$emit('close')"></div>
    
    <div class="relative bg-card text-card-foreground rounded-xl shadow-2xl border border-border w-full max-w-3xl overflow-hidden transform transition-all flex flex-col max-h-[85vh]">
      <!-- Header -->
      <div class="px-6 py-4 border-b border-border flex items-center justify-between bg-muted/40">
        <div class="flex items-center gap-3">
          <!-- Back button when in Level 2 (UPT level) -->
          <button 
            v-if="currentLevel === 'upt'" 
            @click="backToKanwils" 
            class="p-1.5 -ml-1.5 rounded-lg hover:bg-muted text-muted-foreground hover:text-foreground transition-colors cursor-pointer flex items-center gap-1 text-xs font-semibold"
            title="Kembali ke Daftar Kanwil"
          >
            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
            </svg>
            <span class="hidden sm:inline">Kembali</span>
          </button>

          <div :class="[
            'w-8 h-8 rounded-full flex items-center justify-center shrink-0',
            type === 'active' ? 'bg-emerald-500/10 text-emerald-500' :
            (type === 'inactive' ? 'bg-amber-500/10 text-amber-500' : 'bg-rose-500/10 text-rose-500')
          ]">
            <svg v-if="type === 'active'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
            <svg v-else-if="type === 'inactive'" class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <svg v-else class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </div>

          <div>
            <div class="flex items-center gap-2">
              <h3 class="text-base sm:text-lg font-bold text-foreground">
                {{ modalTitle }}
              </h3>
              <span class="text-xs px-2.5 py-0.5 rounded-full font-bold bg-primary/10 text-primary border border-primary/20">
                {{ currentLevel === 'kanwil' ? `${totalUptCount} / ${totalEligible} UPT` : `${selectedKanwil?.count || 0} UPT` }}
              </span>
            </div>
            <p v-if="currentLevel === 'kanwil'" class="text-xs text-muted-foreground mt-0.5">
              Pilih Kantor Wilayah untuk melihat daftar UPT secara detail
            </p>
            <p v-else class="text-xs text-muted-foreground mt-0.5">
              Daftar UPT di wilayah {{ selectedKanwil?.kanwil_name }}
            </p>
          </div>
        </div>

        <button @click="$emit('close')" class="text-muted-foreground hover:text-foreground hover:bg-muted p-1.5 rounded-md transition-colors cursor-pointer shrink-0">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
          </svg>
        </button>
      </div>
      
      <!-- Search Bar -->
      <div class="px-6 py-3.5 border-b border-border bg-card">
        <div class="relative">
          <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
            <svg class="h-4 w-4 text-muted-foreground" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
          </div>
          <input 
            v-if="currentLevel === 'kanwil'"
            v-model="kanwilSearch" 
            type="text" 
            class="block w-full pl-9 pr-3 py-2 border border-input rounded-lg leading-5 bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary text-sm transition-colors"
            placeholder="Cari nama Kantor Wilayah..." 
          />
          <input 
            v-else
            v-model="uptSearch" 
            type="text" 
            class="block w-full pl-9 pr-3 py-2 border border-input rounded-lg leading-5 bg-background text-foreground placeholder:text-muted-foreground focus:outline-none focus:ring-1 focus:ring-primary focus:border-primary text-sm transition-colors"
            :placeholder="`Cari nama UPT di ${selectedKanwil?.kanwil_name || ''}...`" 
          />
        </div>
      </div>
      
      <!-- LEVEL 1: Table Kanwil -->
      <div v-if="currentLevel === 'kanwil'" class="overflow-y-auto flex-1 bg-card">
        <table class="w-full text-sm text-left">
          <thead class="text-xs text-muted-foreground uppercase bg-muted/40 sticky top-0 z-10">
            <tr>
              <th class="px-6 py-3 font-semibold w-12 text-center">No</th>
              <th class="px-6 py-3 font-semibold">Kantor Wilayah</th>
              <th class="px-6 py-3 font-semibold text-center">Jumlah UPT</th>
              <th class="px-6 py-3 font-semibold text-right">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border">
            <tr v-for="(kw, idx) in paginatedKanwils" :key="kw.kanwil_id || idx" class="hover:bg-muted/40 transition-colors">
              <td class="px-6 py-3.5 text-xs text-muted-foreground font-mono text-center">
                {{ (kanwilPage - 1) * itemsPerPage + idx + 1 }}
              </td>
              <td class="px-6 py-3.5 text-foreground font-semibold">
                {{ kw.kanwil_name }}
              </td>
              <td class="px-6 py-3.5 text-center">
                <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-muted text-foreground border border-border">
                  {{ kw.count }} UPT
                </span>
              </td>
              <td class="px-6 py-3.5 text-right">
                <button 
                  @click="openKanwilDetail(kw)" 
                  class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold bg-primary text-primary-foreground hover:bg-primary/90 transition-all shadow-xs cursor-pointer"
                >
                  <span>Detail UPT</span>
                  <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                  </svg>
                </button>
              </td>
            </tr>
            <tr v-if="filteredKanwils.length === 0">
              <td colspan="4" class="px-6 py-12 text-center text-muted-foreground">
                <div class="flex flex-col items-center justify-center gap-2">
                  <svg class="w-8 h-8 text-muted-foreground/40" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <span>Data Kantor Wilayah tidak ditemukan</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- LEVEL 2: Table UPT -->
      <div v-else class="overflow-y-auto flex-1 bg-card">
        <table class="w-full text-sm text-left">
          <thead class="text-xs text-muted-foreground uppercase bg-muted/40 sticky top-0 z-10">
            <tr>
              <th class="px-6 py-3 font-semibold w-12 text-center">No</th>
              <th class="px-6 py-3 font-semibold">Nama UPT</th>
              <th class="px-6 py-3 font-semibold text-right">Total Login</th>
              <th class="px-6 py-3 font-semibold text-right">Status</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-border">
            <tr v-for="(upt, idx) in paginatedUpts" :key="upt.id || idx" class="hover:bg-muted/40 transition-colors">
              <td class="px-6 py-3.5 text-xs text-muted-foreground font-mono text-center">
                {{ (uptPage - 1) * itemsPerPage + idx + 1 }}
              </td>
              <td class="px-6 py-3.5 text-foreground font-medium">
                {{ upt.name }}
              </td>
              <td class="px-6 py-3.5 text-right font-mono text-xs">
                <span v-if="upt.total_login > 0" class="font-bold text-foreground">
                  {{ Number(upt.total_login).toLocaleString('id-ID') }}
                </span>
                <span v-else class="text-muted-foreground italic">
                  0
                </span>
              </td>
              <td class="px-6 py-3.5 text-right">
                <span :class="[
                  'px-2.5 py-1 rounded-full text-xs font-semibold inline-flex items-center gap-1.5',
                  type === 'active' ? 'bg-emerald-500/10 text-emerald-500 border border-emerald-500/20' :
                  (type === 'inactive' ? 'bg-amber-500/10 text-amber-500 border border-amber-500/20' : 'bg-rose-500/10 text-rose-500 border border-rose-500/20')
                ]">
                  <span class="w-1.5 h-1.5 rounded-full" :class="type === 'active' ? 'bg-emerald-500' : (type === 'inactive' ? 'bg-amber-500' : 'bg-rose-500')"></span>
                  {{ upt.status }}
                </span>
              </td>
            </tr>
            <tr v-if="filteredUpts.length === 0">
              <td colspan="4" class="px-6 py-12 text-center text-muted-foreground">
                <div class="flex flex-col items-center justify-center gap-2">
                  <svg class="w-8 h-8 text-muted-foreground/40" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <span>Data UPT tidak ditemukan</span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <!-- Footer / Pagination -->
      <div v-if="currentLevel === 'kanwil' && totalKanwilPages > 1" class="px-6 py-3.5 border-t border-border bg-muted/40 flex items-center justify-between">
        <span class="text-xs text-muted-foreground">
          Menampilkan {{ (kanwilPage - 1) * itemsPerPage + 1 }}–{{ Math.min(kanwilPage * itemsPerPage, filteredKanwils.length) }} dari {{ filteredKanwils.length }} Kanwil
        </span>
        <div class="flex items-center gap-2">
          <button @click="kanwilPage--" :disabled="kanwilPage === 1" class="p-1 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground disabled:opacity-40 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
          </button>
          <span class="text-xs font-semibold text-foreground px-2 py-0.5">{{ kanwilPage }} / {{ totalKanwilPages }}</span>
          <button @click="kanwilPage++" :disabled="kanwilPage === totalKanwilPages" class="p-1 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground disabled:opacity-40 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
          </button>
        </div>
      </div>

      <div v-else-if="currentLevel === 'upt' && totalUptPages > 1" class="px-6 py-3.5 border-t border-border bg-muted/40 flex items-center justify-between">
        <span class="text-xs text-muted-foreground">
          Menampilkan {{ (uptPage - 1) * itemsPerPage + 1 }}–{{ Math.min(uptPage * itemsPerPage, filteredUpts.length) }} dari {{ filteredUpts.length }} UPT
        </span>
        <div class="flex items-center gap-2">
          <button @click="uptPage--" :disabled="uptPage === 1" class="p-1 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground disabled:opacity-40 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" /></svg>
          </button>
          <span class="text-xs font-semibold text-foreground px-2 py-0.5">{{ uptPage }} / {{ totalUptPages }}</span>
          <button @click="uptPage++" :disabled="uptPage === totalUptPages" class="p-1 rounded-md hover:bg-muted text-muted-foreground hover:text-foreground disabled:opacity-40 transition-colors cursor-pointer">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" /></svg>
          </button>
        </div>
      </div>

    </div>
  </div>
  </Teleport>
</template>

<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  show: Boolean,
  type: String, // 'active', 'inactive', 'no_kiosk'
  kanwilGroups: {
    type: Array,
    default: () => []
  },
  totalUptCount: {
    type: Number,
    default: 0
  },
  totalEligible: {
    type: Number,
    default: 0
  },
  deviceLabel: {
    type: String,
    default: 'KIOSK'
  }
});

defineEmits(['close']);

const currentLevel = ref('kanwil'); // 'kanwil' | 'upt'
const selectedKanwil = ref(null);
const kanwilSearch = ref('');
const uptSearch = ref('');
const kanwilPage = ref(1);
const uptPage = ref(1);
const itemsPerPage = 8;

// Reset saat modal dibuka
watch(() => props.show, (newVal) => {
  if (newVal) {
    currentLevel.value = 'kanwil';
    selectedKanwil.value = null;
    kanwilSearch.value = '';
    uptSearch.value = '';
    kanwilPage.value = 1;
    uptPage.value = 1;
  }
});

const modalTitle = computed(() => {
  if (currentLevel.value === 'upt' && selectedKanwil.value) {
    return selectedKanwil.value.kanwil_name;
  }
  const label = props.deviceLabel || 'KIOSK';
  if (props.type === 'active') return `Kanwil dengan ${label} Berjalan`;
  if (props.type === 'inactive') return `Kanwil dengan ${label} Tidak Berjalan`;
  return `Kanwil dengan UPT Tanpa ${label}`;
});

// --- Level 1: Kanwil Filter & Pagination ---
const filteredKanwils = computed(() => {
  if (!props.kanwilGroups) return [];
  if (!kanwilSearch.value.trim()) return props.kanwilGroups;
  
  const q = kanwilSearch.value.toLowerCase().trim();
  return props.kanwilGroups.filter(kw => 
    kw.kanwil_name && kw.kanwil_name.toLowerCase().includes(q)
  );
});

const totalKanwilPages = computed(() => Math.ceil(filteredKanwils.value.length / itemsPerPage) || 1);

const paginatedKanwils = computed(() => {
  const start = (kanwilPage.value - 1) * itemsPerPage;
  return filteredKanwils.value.slice(start, start + itemsPerPage);
});

watch(kanwilSearch, () => {
  kanwilPage.value = 1;
});

// --- Level 2 Navigation ---
const openKanwilDetail = (kw) => {
  selectedKanwil.value = kw;
  currentLevel.value = 'upt';
  uptSearch.value = '';
  uptPage.value = 1;
};

const backToKanwils = () => {
  currentLevel.value = 'kanwil';
  selectedKanwil.value = null;
  uptSearch.value = '';
  uptPage.value = 1;
};

// --- Level 2: UPT Filter & Pagination ---
const filteredUpts = computed(() => {
  if (!selectedKanwil.value || !selectedKanwil.value.upts) return [];
  if (!uptSearch.value.trim()) return selectedKanwil.value.upts;
  
  const q = uptSearch.value.toLowerCase().trim();
  return selectedKanwil.value.upts.filter(upt => 
    upt.name && upt.name.toLowerCase().includes(q)
  );
});

const totalUptPages = computed(() => Math.ceil(filteredUpts.value.length / itemsPerPage) || 1);

const paginatedUpts = computed(() => {
  const start = (uptPage.value - 1) * itemsPerPage;
  return filteredUpts.value.slice(start, start + itemsPerPage);
});

watch(uptSearch, () => {
  uptPage.value = 1;
});
</script>
