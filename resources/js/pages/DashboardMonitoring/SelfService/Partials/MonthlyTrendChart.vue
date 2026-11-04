<script setup lang="ts">
import { computed } from 'vue';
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

interface Props {
  monthlyData: number[]; // Array of 12 integers
}

const props = defineProps<Props>();

const chartData = computed(() => ({
  labels: ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agt', 'Sep', 'Okt', 'Nov', 'Des'],
  datasets: [
    {
      label: 'Volume Pencarian KIOSK',
      backgroundColor: 'rgba(59, 130, 246, 0.2)', // blue-500 with opacity
      borderColor: '#3b82f6', // blue-500
      pointBackgroundColor: '#2563eb',
      pointBorderColor: '#ffffff',
      pointHoverBackgroundColor: '#ffffff',
      pointHoverBorderColor: '#2563eb',
      data: props.monthlyData,
      fill: true,
      tension: 0.4 // curve
    }
  ]
}));

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      display: false
    },
    tooltip: {
      mode: 'index' as const,
      intersect: false,
    }
  },
  scales: {
    y: {
      beginAtZero: true,
      grid: {
        color: '#f3f4f6', // gray-100
      },
      ticks: {
        callback: function(value: any) {
          return value.toLocaleString('id-ID');
        }
      }
    },
    x: {
      grid: {
        display: false
      }
    }
  },
  interaction: {
    mode: 'nearest' as const,
    axis: 'x' as const,
    intersect: false
  }
};
</script>

<template>
  <div class="relative w-full h-[300px]">
    <Line :data="chartData" :options="chartOptions" />
  </div>
</template>
