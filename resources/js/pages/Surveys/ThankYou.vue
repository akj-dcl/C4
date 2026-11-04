<script setup lang="ts">
import { Head, Link } from '@inertiajs/vue3';
import { CheckCircle2, Home, Edit } from 'lucide-vue-next';

defineProps<{
    survey: {
        id: number;
        title: string;
        allow_edit_response?: boolean;
    };
}>();
</script>

<template>
    <Head :title="`Tanggapan Direkam - ${survey.title}`" />

    <div class="min-h-screen bg-background flex flex-col items-center justify-center p-4">
        <div class="max-w-md w-full bg-card text-card-foreground shadow-lg rounded-2xl p-8 text-center border border-border">
            <div class="flex justify-center mb-6">
                <div class="rounded-full bg-green-100 dark:bg-green-900/30 p-3">
                    <CheckCircle2 class="w-12 h-12 text-green-600 dark:text-green-500" />
                </div>
            </div>
            
            <h1 class="text-2xl font-bold mb-2">Terima Kasih!</h1>
            <p class="text-muted-foreground mb-8">
                Tanggapan Anda untuk survei "<span class="font-semibold text-foreground">{{ survey.title }}</span>" telah berhasil direkam.
            </p>
            
            <div class="flex flex-col gap-3">
                <Link
                    v-if="survey.allow_edit_response"
                    :href="`/surveys/${survey.id}`"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-primary text-primary-foreground hover:bg-primary/90 font-medium rounded-lg transition-colors border-none no-underline"
                >
                    <Edit class="w-4 h-4" />
                    Edit Jawaban Saya
                </Link>
                <Link
                    href="/dashboard"
                    class="inline-flex items-center justify-center gap-2 px-6 py-2.5 bg-secondary text-secondary-foreground hover:bg-secondary/80 font-medium rounded-lg transition-colors border-none no-underline"
                >
                    <Home class="w-4 h-4" />
                    Kembali ke Beranda
                </Link>
            </div>
        </div>
    </div>
</template>
