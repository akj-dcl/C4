<template>
  <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border overflow-hidden mt-6">
    <div class="px-6 py-5 border-b border-border flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <h3 class="text-base font-bold text-foreground">Status per UPT</h3>
        <span class="text-sm text-muted-foreground font-normal">Sebaran Data Aktif per UPT</span>
        <span class="text-xs text-primary bg-primary/10 px-2 py-0.5 rounded-full font-medium">Klik baris untuk filter</span>
      </div>
      
      <!-- Search Input -->
      <div class="flex items-center gap-3">
        <div class="relative">
          <input 
            v-model="searchQuery" 
            type="text" 
            placeholder="Cari UPT atau Kanwil..." 
            class="text-xs border border-input rounded-lg pl-8 pr-3 py-1.5 w-60 focus:ring-1 focus:ring-primary focus:border-primary bg-background text-foreground placeholder:text-muted-foreground"
          >
          <svg class="w-3.5 h-3.5 text-muted-foreground absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
          </svg>
        </div>
        <div class="text-sm text-muted-foreground">{{ filteredUpts.length }} UPT</div>
      </div>
    </div>
    
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead class="text-xs text-muted-foreground uppercase bg-muted/40 font-semibold">
          <tr>
            <th class="px-6 py-4">UPT</th>
            <th class="px-6 py-4">Kanwil</th>
            <th class="px-6 py-4">Total Login</th>
            <th class="px-6 py-4">Data Ditemukan</th>
            <th class="px-6 py-4">Data tidak ditemukan</th>
            <th class="px-6 py-4">Double Login</th>
            <th class="px-6 py-4">Success Rate</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-border">
          <tr 
            v-for="u in paginatedUpts" 
            :key="u.id" 
            @click="$emit('select-upt', u)"
            :class="[
              'cursor-pointer transition-colors group',
              selectedUptId == u.id ? 'bg-primary/10 font-medium' : 'hover:bg-muted/40'
            ]"
          >
            <td class="px-6 py-4 font-semibold text-foreground max-w-[200px] truncate" :title="u.name">
              <div class="flex items-center gap-2">
                <span class="group-hover:text-primary transition-colors">{{ u.name }}</span>
                <span v-if="selectedUptId == u.id" class="px-2 py-0.5 rounded text-[10px] bg-primary text-primary-foreground font-bold shrink-0">Terpilih</span>
              </div>
            </td>
            <td class="px-6 py-4 text-muted-foreground max-w-[150px] truncate" :title="u.kanwil_name">{{ u.kanwil_name }}</td>
            <td class="px-6 py-4 font-semibold text-foreground">{{ formatNumber(u.total_login) }}</td>
            <td class="px-6 py-4 text-muted-foreground">{{ formatNumber(u.data_found) }}</td>
            <td class="px-6 py-4 text-muted-foreground">{{ formatNumber(u.not_found) }}</td>
            <td class="px-6 py-4 text-muted-foreground">{{ formatNumber(u.double_login) }}</td>
            <td class="px-6 py-4 font-bold text-foreground">{{ u.success_rate }}%</td>
          </tr>
          
          <tr v-if="filteredUpts.length === 0">
            <td colspan="8" class="px-6 py-8 text-center text-muted-foreground">
              Tidak ada data UPT yang sesuai pencarian
            </td>
          </tr>
        </tbody>
      </table>
    </div>
    
    <!-- Pagination -->
    <div v-if="totalPages > 1" class="px-6 py-4 border-t border-border flex items-center justify-between">
      <span class="text-sm text-muted-foreground">
        Showing {{ (currentPage - 1) * itemsPerPage + 1 }}–{{ Math.min(currentPage * itemsPerPage, filteredUpts.length) }} of {{ filteredUpts.length }} UPT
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
  upts: {
    type: Array,
    required: true,
    default: () => []
  },
  selectedUptId: {
    type: [Number, String],
    default: ''
  }
});

defineEmits(['select-upt']);

const searchQuery = ref('');
const currentPage = ref(1);
const itemsPerPage = 10;

watch(searchQuery, () => {
  currentPage.value = 1;
});

// Internal filter and sort, highest login first
const filteredUpts = computed(() => {
  let list = [...props.upts];
  if (searchQuery.value) {
    const q = searchQuery.value.toLowerCase().trim();
    list = list.filter(u => 
      (u.name && u.name.toLowerCase().includes(q)) || 
      (u.kanwil_name && u.kanwil_name.toLowerCase().includes(q))
    );
  }
  return list.sort((a, b) => b.total_login - a.total_login);
});

const totalPages = computed(() => Math.ceil(filteredUpts.value.length / itemsPerPage));

const paginatedUpts = computed(() => {
  const start = (currentPage.value - 1) * itemsPerPage;
  const end = start + itemsPerPage;
  return filteredUpts.value.slice(start, end);
});

const formatNumber = (num) => {
  return new Intl.NumberFormat('en-US').format(num || 0);
};
</script>
