<template>
  <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border overflow-hidden">
    <div class="px-6 py-5 border-b border-border flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <h3 class="text-base font-bold text-foreground">Status Berdasarkan Kanwil</h3>
        <span class="text-sm text-muted-foreground font-normal">Perbandingan Data Kanwil</span>
        <span class="text-xs text-primary bg-primary/10 px-2 py-0.5 rounded-full font-medium">Klik baris untuk filter</span>
      </div>
      
      <!-- Search Input -->
      <div class="flex items-center gap-3">
        <div class="relative">
          <input 
            v-model="searchQuery" 
            type="text" 
            placeholder="Cari Kanwil..." 
            class="text-xs border border-input rounded-lg pl-8 pr-3 py-1.5 w-48 focus:ring-1 focus:ring-primary focus:border-primary bg-background text-foreground placeholder:text-muted-foreground"
          >
          <svg class="w-3.5 h-3.5 text-muted-foreground absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
        <div class="text-sm text-muted-foreground">{{ filteredKanwils.length }} wilayah</div>
      </div>
    </div>
    
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead class="text-xs text-muted-foreground uppercase bg-muted/40 font-semibold">
          <tr>
            <th class="px-6 py-4">Kanwil</th>
            <th class="px-6 py-4">Total UPT</th>
            <th class="px-6 py-4">UPT AKTIF</th>
            <th class="px-6 py-4">Total Login</th>
            <th class="px-6 py-4">Data Ditemukan</th>
            <th class="px-6 py-4">Data Tidak Ditemukan</th>
            <th class="px-6 py-4">Double Login</th>
            <th class="px-6 py-4">Success Rate</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr 
            v-for="k in paginatedKanwils" 
            :key="k.id" 
            @click="$emit('select-kanwil', k.id)"
            :class="[
              'cursor-pointer transition-colors group',
              selectedKanwilId == k.id ? 'bg-primary/10 font-medium' : 'hover:bg-muted/40'
            ]"
          >
            <td class="px-6 py-4 font-semibold text-foreground flex items-center justify-between">
              <span class="group-hover:text-primary transition-colors">{{ k.name }}</span>
              <span v-if="selectedKanwilId == k.id" class="px-2 py-0.5 rounded text-[10px] bg-primary text-primary-foreground font-bold ml-2 shrink-0">Terpilih</span>
            </td>
            <td class="px-6 py-4 text-muted-foreground">{{ k.total_upt }}</td>
            <td class="px-6 py-4 text-muted-foreground">{{ k.active_upt }}</td>
            <td class="px-6 py-4 font-semibold text-foreground">{{ formatNumber(k.total_login) }}</td>
            <td class="px-6 py-4 text-muted-foreground">{{ formatNumber(k.data_found) }}</td>
            <td class="px-6 py-4 text-muted-foreground">{{ formatNumber(k.not_found) }}</td>
            <td class="px-6 py-4 text-muted-foreground">{{ formatNumber(k.double_login) }}</td>
            <td class="px-6 py-4 font-bold text-foreground">{{ k.success_rate }}%</td>
          </tr>
          
          <tr v-if="filteredKanwils.length === 0">
            <td colspan="9" class="px-6 py-8 text-center text-muted-foreground">
              Tidak ada data kanwil yang sesuai pencarian
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    
    <!-- Pagination -->
    <div v-if="totalPages > 1" class="px-6 py-4 border-t border-border flex items-center justify-between">
      <span class="text-sm text-muted-foreground">
        Showing {{ (currentPage - 1) * itemsPerPage + 1 }}–{{ Math.min(currentPage * itemsPerPage, filteredKanwils.length) }} of {{ filteredKanwils.length }} Kanwil
      </span>
      <div class="flex items-center gap-2">
        <button 
          @click="currentPage--" 
          :disabled="currentPage === 1"
          class="p-1.5 rounded-md text-muted-foreground hover:text-foreground hover:bg-muted disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
        </button>
        <span class="text-sm font-medium text-foreground mx-2">{{ currentPage }} / {{ totalPages }}</span>
        <button 
          @click="currentPage++" 
          :disabled="currentPage === totalPages"
          class="p-1.5 rounded-md text-muted-foreground hover:text-foreground hover:bg-muted disabled:opacity-50 disabled:cursor-not-allowed transition-colors cursor-pointer"
        >
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
  kanwils: {
    type: Array,
    required: true,
    default: () => []
  },
  selectedKanwilId: {
    type: [Number, String],
    default: ''
  }
});

defineEmits(['select-kanwil']);

const searchQuery = ref('');
const currentPage = ref(1);
const itemsPerPage = 5;

watch(searchQuery, () => {
  currentPage.value = 1;
});

const filteredKanwils = computed(() => {
  if (!searchQuery.value) return props.kanwils;
  const q = searchQuery.value.toLowerCase().trim();
  return props.kanwils.filter(k => k.name && k.name.toLowerCase().includes(q));
});

const totalPages = computed(() => Math.ceil(filteredKanwils.value.length / itemsPerPage));

const paginatedKanwils = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return filteredKanwils.value.slice(start, end);
});

const formatNumber = (num) => {
  return new Intl.NumberFormat('en-US').format(num || 0);
};
</script>
