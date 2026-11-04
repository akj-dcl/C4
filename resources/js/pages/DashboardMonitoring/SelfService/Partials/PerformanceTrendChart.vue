<template>
  <div class="bg-card text-card-foreground rounded-xl shadow-xs border border-border overflow-hidden mt-6">
    <div class="px-6 py-5 border-b border-border flex flex-wrap items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <h3 class="text-base font-bold text-foreground">Grafik Performa</h3>
        <span class="text-sm text-muted-foreground font-normal">Sebaran Aktivitas Data per Periode</span>
      </div>
      
      <!-- Dataset Toggles -->
      <div class="flex items-center gap-4 text-sm">
        <label class="flex items-center gap-2 cursor-pointer text-muted-foreground hover:text-foreground transition-colors">
          <input type="checkbox" v-model="showDataFound" class="w-4 h-4 text-[#0ea5e9] rounded border-input bg-background focus:ring-[#0ea5e9]">
          <span class="w-2 h-2 rounded-full bg-[#0ea5e9]"></span>
          Data Ditemukan
        </label>
        <label class="flex items-center gap-2 cursor-pointer text-muted-foreground hover:text-foreground transition-colors">
          <input type="checkbox" v-model="showNotFound" class="w-4 h-4 text-[#f59e0b] rounded border-input bg-background focus:ring-[#f59e0b]">
          <span class="w-2 h-2 rounded-full bg-[#f59e0b]"></span>
          Data Tidak Ditemukan
        </label>
        <label class="flex items-center gap-2 cursor-pointer text-muted-foreground hover:text-foreground transition-colors">
          <input type="checkbox" v-model="showDouble" class="w-4 h-4 text-[#ef4444] rounded border-input bg-background focus:ring-[#ef4444]">
          <span class="w-2 h-2 rounded-full bg-[#ef4444]"></span>
          Double Login
        </label>
      </div>
    </div>
    
    <div class="p-6 h-[400px]">
      <Line v-if="chartData.labels.length" :data="chartData" :options="chartOptions" :key="isDark ? 'dark' : 'light'" />
      <div v-else class="h-full flex items-center justify-center text-muted-foreground">
        No trend data available
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useAppearance } from '@/composables/useAppearance';
import { Line } from 'vue-chartjs';
import {
  Chart as ChartJS,
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend,
  Filler
} from 'chart.js';

ChartJS.register(
  CategoryScale,
  LinearScale,
  PointElement,
  LineElement,
  Title,
  Tooltip,
  Legend,
  Filler
);

const props = defineProps({
  data: {
    type: Array,
    required: true,
    default: () => []
  },
  periode: {
    type: String,
    default: 'monthly'
  }
});

const showDataFound = ref(true);
const showNotFound = ref(true);
const showDouble = ref(true);

const formatLabel = (label) => {
  if (!label) return '';
  const str = String(label);
  if (str.length === 10) {
    // Ex: "2026-09-01" -> "01 Sep"
    const date = new Date(str);
    return date.toLocaleString('en-US', { day: '2-digit', month: 'short' });
  }
  if (str.length === 7) {
    // Ex: "2026-09" -> "Sep 2026"
    const [year, month] = str.split('-');
    const date = new Date(year, month - 1);
    return date.toLocaleString('en-US', { month: 'short', year: 'numeric' });
  }
  if (str.length === 6) {
    // Ex: "202638" (Weekly) -> "Week 38"
    return `Week ${str.slice(4)}`;
  }
  return str;
};

const chartData = computed(() => {
  return {
    labels: props.data.map(d => formatLabel(d.label)),
    datasets: [
      {
        label: 'Data Ditemukan',
        data: props.data.map(d => d.data_found),
        borderColor: '#0ea5e9',
        backgroundColor: 'rgba(14, 165, 233, 0.1)',
        borderWidth: 2,
        tension: 0.4,
        pointRadius: 0,
        pointHoverRadius: 6,
        fill: true,
        hidden: !showDataFound.value
      },
      {
        label: 'Data Tidak Ditemukan',
        data: props.data.map(d => d.not_found),
        borderColor: '#f59e0b',
        backgroundColor: 'transparent',
        borderWidth: 2,
        tension: 0.4,
        pointRadius: 0,
        pointHoverRadius: 6,
        hidden: !showNotFound.value
      },
      {
        label: 'Double Login',
        data: props.data.map(d => d.double_login),
        borderColor: '#ef4444',
        backgroundColor: 'transparent',
        borderWidth: 2,
        tension: 0.4,
        pointRadius: 0,
        pointHoverRadius: 6,
        hidden: !showDouble.value
      }
    ]
  };
});

const formatNumber = (num) => {
  if (num >= 1000) return (num / 1000).toFixed(1) + 'k';
  return num;
};

const { resolvedAppearance } = useAppearance();
const isDark = computed(() => resolvedAppearance.value === 'dark');

const chartOptions = computed(() => {
  const dark = isDark.value;
  
  return {
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
      mode: 'index',
      intersect: false,
    },
    plugins: {
      legend: {
        display: false // We use custom HTML legend
      },
      tooltip: {
        backgroundColor: dark ? '#1e293b' : 'rgba(255, 255, 255, 0.95)',
        titleColor: dark ? '#f8fafc' : '#1e293b',
        bodyColor: dark ? '#cbd5e1' : '#475569',
        borderColor: dark ? '#334155' : '#e2e8f0',
        borderWidth: 1,
        padding: 12,
        boxPadding: 6,
        usePointStyle: true,
        titleFont: { size: 13, weight: 'bold' },
        callbacks: {
          label: function(context) {
            let label = context.dataset.label || '';
            if (label) label += ': ';
            if (context.parsed.y !== null) {
              label += new Intl.NumberFormat('en-US').format(context.parsed.y);
            }
            return label;
          }
        }
      }
    },
    scales: {
      y: {
        beginAtZero: true,
        grid: {
          color: dark ? '#334155' : '#f1f5f9',
          drawBorder: false,
          borderDash: [5, 5]
        },
        ticks: {
          color: dark ? '#64748b' : '#94a3b8',
          font: { size: 11 },
          maxTicksLimit: 5,
          callback: function(value) {
            return formatNumber(value);
          }
        }
      },
      x: {
        grid: {
          display: false,
          drawBorder: false
        },
        ticks: {
          color: dark ? '#64748b' : '#94a3b8',
          font: { size: 11 },
          maxRotation: 0
        }
      }
    }
  };
});
</script>
