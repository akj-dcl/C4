<script setup lang="ts">
import { computed } from 'vue';
import { Doughnut } from 'vue-chartjs';
import { Chart as ChartJS, ArcElement, Tooltip, Legend } from 'chart.js';

ChartJS.register(ArcElement, Tooltip, Legend);

interface Props {
  active: number;
  inactive: number;
  noKiosk: number;
}

const props = defineProps<Props>();

const chartData = computed(() => ({
  labels: ['Berjalan', 'Tidak Berjalan', 'Tidak Ada KIOSK'],
  datasets: [
    {
      backgroundColor: ['#22c55e', '#eab308', '#ef4444'],
      data: [props.active, props.inactive, props.noKiosk],
      borderWidth: 0,
      hoverOffset: 4,
    }
  ]
}));

const chartOptions = {
  responsive: true,
  maintainAspectRatio: false,
  plugins: {
    legend: {
      position: 'bottom' as const,
      labels: {
        usePointStyle: true,
        padding: 20
      }
    }
  },
  cutout: '65%'
};
</script>

<template>
  <div class="relative w-full h-[300px]">
    <Doughnut :data="chartData" :options="chartOptions" />
  </div>
</template>
