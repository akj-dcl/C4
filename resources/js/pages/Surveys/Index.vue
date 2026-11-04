<script setup lang="ts">
import { ref, computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardHeader, CardTitle, CardDescription, CardContent, CardFooter } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { PlusCircle, Edit, ExternalLink, FileText, CheckCircle2, PlayCircle, Search, Trash2 } from 'lucide-vue-next';

interface Survey {
    id: number;
    title: string;
    description: string;
    status: string;
    responses_count: number;
    created_at: string;
    slug: string;
    has_responded?: boolean;
    allow_edit_response?: boolean;
    starts_at?: string;
    ends_at?: string;
}

const props = defineProps<{
    mySurveys: {
        data: Survey[];
        links: any[];
    };
    forMeSurveys: {
        data: Survey[];
        links: any[];
    };
    canCreate: boolean;
}>();

const activeTab = ref<'my' | 'for_me'>('for_me');
const searchQuery = ref('');

const filteredForMeSurveys = computed(() => {
    if (!searchQuery.value) return props.forMeSurveys.data;
    const lower = searchQuery.value.toLowerCase();
    return props.forMeSurveys.data.filter(s => s.title.toLowerCase().includes(lower) || (s.description && s.description.toLowerCase().includes(lower)));
});

const filteredMySurveys = computed(() => {
    if (!searchQuery.value) return props.mySurveys.data;
    const lower = searchQuery.value.toLowerCase();
    return props.mySurveys.data.filter(s => s.title.toLowerCase().includes(lower) || (s.description && s.description.toLowerCase().includes(lower)));
});

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
    });
};

const getStatusColor = (status: string) => {
    switch(status) {
        case 'published': return 'bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300';
        case 'draft': return 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300';
        case 'closed': return 'bg-red-100 text-red-800 dark:bg-red-900/30 dark:text-red-300';
        default: return 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-300';
    }
};

const deleteSurvey = (id: number) => {
    if (confirm('Apakah Anda yakin ingin menghapus formulir ini? Semua pertanyaan dan tanggapan juga akan terhapus secara permanen.')) {
        router.delete(`/surveys/${id}`, {
            preserveScroll: true
        });
    }
};
</script>

<template>
    <AppLayout>
        <Head title="Formulir & Survei" />

        <div class="p-6 max-w-7xl mx-auto w-full space-y-6">
            <div class="flex justify-between items-center">
                <div>
                    <h1 class="text-2xl font-bold tracking-tight text-foreground flex items-center gap-2">
                        <FileText class="w-6 h-6 text-primary" /> Formulir & Survei
                    </h1>
                    <p class="text-sm text-muted-foreground mt-1">Buat, kelola, dan analisis survei atau kuesioner untuk pegawai.</p>
                </div>
                
                <Link v-if="canCreate" href="/surveys/create">
                    <Button>
                        <PlusCircle class="mr-2 h-4 w-4" />
                        Buat Baru
                    </Button>
                </Link>
            </div>

            <!-- Custom Tabs Navigation -->
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center space-y-4 sm:space-y-0 border-b border-border pb-2 sm:pb-0">
                <div class="flex space-x-1">
                    <button
                        @click="activeTab = 'for_me'"
                        :class="[
                            'px-4 py-2 text-sm font-medium border-b-2 transition-colors',
                            activeTab === 'for_me' 
                                ? 'border-primary text-primary' 
                                : 'border-transparent text-muted-foreground hover:text-foreground hover:border-border'
                        ]"
                    >
                        Untuk Saya Isi
                    </button>
                    <button
                        v-if="canCreate"
                        @click="activeTab = 'my'"
                        :class="[
                            'px-4 py-2 text-sm font-medium border-b-2 transition-colors',
                            activeTab === 'my' 
                                ? 'border-primary text-primary' 
                                : 'border-transparent text-muted-foreground hover:text-foreground hover:border-border'
                        ]"
                    >
                        Formulir Saya
                    </button>
                </div>
                <div class="relative w-full sm:w-64 sm:pb-2">
                    <Search class="absolute left-3 top-2.5 sm:top-1.5 h-4 w-4 text-muted-foreground" />
                    <input 
                        v-model="searchQuery" 
                        type="text" 
                        placeholder="Cari survei..." 
                        class="w-full pl-9 pr-4 py-2 text-sm border border-border bg-background text-foreground rounded-md focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent" 
                    />
                </div>
            </div>

            <!-- Tab: Untuk Saya Isi -->
            <div v-if="activeTab === 'for_me'" class="space-y-4">
                <div v-if="filteredForMeSurveys.length === 0" class="text-center py-12 bg-card rounded-lg border border-border border-dashed">
                    <CheckCircle2 class="mx-auto h-12 w-12 text-muted" />
                    <h3 class="mt-2 text-sm font-medium text-foreground">Semua Beres!</h3>
                    <p class="mt-1 text-sm text-muted-foreground">Tidak ada survei aktif yang perlu Anda isi saat ini.</p>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <Card v-for="survey in filteredForMeSurveys" :key="survey.id" class="flex flex-col hover:border-primary transition-colors cursor-pointer" @click="(!survey.has_responded || survey.allow_edit_response) ? $inertia.visit(`/surveys/${survey.id}`) : null" :class="{ 'opacity-75 cursor-not-allowed': survey.has_responded && !survey.allow_edit_response }">
                        <CardHeader class="pb-2">
                            <div class="flex justify-between items-start mb-2">
                                <Badge v-if="!survey.has_responded" class="bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-300 font-normal">Baru</Badge>
                                <Badge v-else class="bg-green-100 text-green-800 dark:bg-green-900/30 dark:text-green-300 font-normal">Sudah Diisi</Badge>
                                <span class="text-xs text-muted-foreground">{{ formatDate(survey.created_at) }}</span>
                            </div>
                            <CardTitle class="text-lg">{{ survey.title }}</CardTitle>
                            <CardDescription class="line-clamp-2 mt-1 h-10">{{ survey.description || 'Tidak ada deskripsi' }}</CardDescription>
                            
                            <div v-if="survey.starts_at || survey.ends_at" class="mt-3 text-xs text-muted-foreground bg-muted p-2 rounded">
                                <div v-if="survey.starts_at">Mulai: {{ formatDate(survey.starts_at) }}</div>
                                <div v-if="survey.ends_at">Batas: {{ formatDate(survey.ends_at) }}</div>
                            </div>
                        </CardHeader>
                        <CardFooter class="mt-auto pt-4 border-t">
                            <Button v-if="!survey.has_responded" class="w-full" variant="default">
                                <PlayCircle class="w-4 h-4 mr-2" /> Isi Formulir
                            </Button>
                            <Button v-else-if="survey.allow_edit_response" class="w-full" variant="outline">
                                <Edit class="w-4 h-4 mr-2" /> Edit Jawaban
                            </Button>
                            <Button v-else class="w-full" variant="secondary" disabled>
                                <CheckCircle2 class="w-4 h-4 mr-2" /> Selesai
                            </Button>
                        </CardFooter>
                    </Card>
                </div>
            </div>

            <!-- Tab: Formulir Saya -->
            <div v-if="activeTab === 'my' && canCreate" class="space-y-4">
                <div v-if="filteredMySurveys.length === 0" class="text-center py-12 bg-card rounded-lg border border-border border-dashed">
                    <FileText class="mx-auto h-12 w-12 text-muted" />
                    <h3 class="mt-2 text-sm font-medium text-foreground">Belum Ada Formulir</h3>
                    <p class="mt-1 text-sm text-muted-foreground">Mulai buat survei atau kuesioner baru.</p>
                    <div class="mt-6">
                        <Link href="/surveys/create">
                            <Button>
                                <PlusCircle class="mr-2 h-4 w-4" />
                                Buat Baru
                            </Button>
                        </Link>
                    </div>
                </div>

                <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                    <Card v-for="survey in filteredMySurveys" :key="survey.id" class="flex flex-col">
                        <CardHeader class="pb-2">
                            <div class="flex justify-between items-start mb-2">
                                <Badge :class="getStatusColor(survey.status)" variant="outline">
                                    {{ survey.status.charAt(0).toUpperCase() + survey.status.slice(1) }}
                                </Badge>
                                <div class="flex items-center space-x-2">
                                    <span class="text-xs text-muted-foreground">{{ formatDate(survey.created_at) }}</span>
                                    <button @click.prevent="deleteSurvey(survey.id)" class="text-muted-foreground hover:text-destructive transition-colors cursor-pointer" title="Hapus Formulir">
                                        <Trash2 class="w-4 h-4" />
                                    </button>
                                </div>
                            </div>
                            <CardTitle class="text-lg leading-tight">{{ survey.title }}</CardTitle>
                            <CardDescription class="line-clamp-2 mt-1 h-10">{{ survey.description || 'Tidak ada deskripsi' }}</CardDescription>
                        </CardHeader>
                        <CardContent class="py-2">
                            <div class="flex items-center text-sm text-muted-foreground">
                                <span class="font-semibold text-foreground mr-1">{{ survey.responses_count || 0 }}</span> respons
                            </div>
                        </CardContent>
                        <CardFooter class="mt-auto pt-4 border-t flex justify-between space-x-2">
                            <Link :href="`/surveys/${survey.id}/edit`" class="w-full">
                                <Button variant="outline" size="sm" class="w-full">
                                    <Edit class="h-4 w-4 mr-2" /> Edit
                                </Button>
                            </Link>
                            <Link :href="`/surveys/${survey.id}`" class="w-full" v-if="survey.status === 'published'">
                                <Button variant="secondary" size="sm" class="w-full">
                                    <ExternalLink class="h-4 w-4 mr-2" /> Lihat
                                </Button>
                            </Link>
                        </CardFooter>
                    </Card>
                </div>
            </div>

        </div>
    </AppLayout>
</template>
