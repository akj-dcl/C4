<script setup lang="ts">
import { computed, ref } from 'vue';
import { Card, CardHeader, CardTitle, CardContent } from '@/components/ui/card';
import { Badge } from '@/components/ui/badge';
import { Users, Clock, AlignLeft, CheckSquare, List, Download, ChevronDown } from 'lucide-vue-next';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Button } from '@/components/ui/button';

const props = defineProps<{
    survey: any;
    filterOptions?: {
        kanwils: any[];
        upts: any[];
        roles: any[];
        respondents: any[];
    };
}>();

const selectedKanwil = ref<string>('all');
const selectedUpt = ref<string>('all');
const selectedRole = ref<string>('all');
const selectedRespondent = ref<string>('all');

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleDateString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    });
};

const responses = props.survey.responses || [];

const filteredResponses = computed(() => {
    return responses.filter((r: any) => {
        if (selectedKanwil.value !== 'all' && r.user?.kanwil?.id?.toString() !== selectedKanwil.value) return false;
        if (selectedUpt.value !== 'all' && r.user?.upt?.id?.toString() !== selectedUpt.value) return false;
        if (selectedRole.value !== 'all') {
            const hasRole = r.user?.roles?.some((role: any) => role.id.toString() === selectedRole.value);
            if (!hasRole) return false;
        }
        if (selectedRespondent.value !== 'all' && r.user_id?.toString() !== selectedRespondent.value) return false;
        return true;
    });
});

const totalResponses = computed(() => filteredResponses.value.length);

const averageTime = computed(() => {
    if (filteredResponses.value.length === 0) return '0 dtk';
    let totalSeconds = 0;
    filteredResponses.value.forEach((r: any) => {
        const start = new Date(r.created_at).getTime();
        const end = new Date(r.submitted_at || r.created_at).getTime();
        totalSeconds += (end - start) / 1000;
    });
    const avg = totalSeconds / filteredResponses.value.length;
    if (avg < 60) return `${Math.round(avg)} dtk`;
    const mins = Math.floor(avg / 60);
    const secs = Math.round(avg % 60);
    return `${mins} mnt ${secs} dtk`;
});

// Analytics per question
const questionAnalytics = computed(() => {
    const questions = props.survey.sections?.[0]?.questions || [];
    const stats: any[] = [];

    questions.forEach((q: any) => {
        if (q.type === 'multiple_choice' || q.type === 'checkbox' || q.type === 'dropdown') {
            // Count occurrences of each option
            const counts: Record<string, number> = {};
            q.options?.forEach((opt: any) => {
                // Initialize based on label since that's what we store as the answer
                counts[opt.label] = 0;
            });

            let totalAnswers = 0;
            
            filteredResponses.value.forEach((r: any) => {
                const answer = r.answers?.find((a: any) => a.survey_question_id === q.id);
                if (answer && answer.answer_json) {
                    let vals = answer.answer_json;
                    if (typeof vals === 'string') {
                        try { vals = JSON.parse(vals); } catch(e) { vals = []; }
                    }
                    if (Array.isArray(vals) && vals.length > 0) {
                        vals.forEach((val: string) => {
                            if (counts[val] !== undefined) {
                                counts[val]++;
                            } else {
                                counts[val] = 1;
                            }
                            totalAnswers++;
                        });
                    }
                } else if (answer && answer.answer_text) {
                     if (counts[answer.answer_text] !== undefined) {
                        counts[answer.answer_text]++;
                     } else {
                        counts[answer.answer_text] = 1;
                     }
                     totalAnswers++;
                }
            });

            // Convert to array for sorting and rendering
            const items = Object.keys(counts).map(key => ({
                label: key,
                count: counts[key],
                percentage: totalAnswers > 0 ? Math.round((counts[key] / totalAnswers) * 100) : 0
            })).sort((a, b) => b.count - a.count);

            stats.push({
                question: q,
                items,
                totalAnswers
            });
        }
    });
    return stats;
});

const formatAnswer = (answer: any) => {
    if (answer.file_path) {
        return `[File Uploaded]`; // Better as a link if possible, but keeping it text for now
    }
    
    if (answer.answer_json) {
        let json = answer.answer_json;
        if (typeof json === 'string') {
            try { json = JSON.parse(json); } catch (e) { return json; }
        }
        
        if (Array.isArray(json)) {
            return json.join(', ');
        } else if (typeof json === 'object' && json !== null) {
            // It's a grid
            return Object.entries(json).map(([key, value]) => `${key}: ${value}`).join(' | ');
        }
    }
    
    if (answer.question?.type === 'rating') {
        return `${answer.answer_text} Bintang`;
    }
    
    return answer.answer_text || '-';
};
</script>

<template>
    <div class="max-w-4xl mx-auto w-full space-y-6">
        <div class="flex justify-between items-end">
            <div>
                <h2 class="text-3xl font-semibold text-foreground">Ringkasan Analitik</h2>
            </div>
            <div class="flex gap-2">
                <a :href="`/surveys/${survey.id}/export/xlsx`" class="inline-flex items-center justify-center rounded-md text-sm font-medium border border-input bg-background hover:bg-muted h-9 px-3">
                    <Download class="w-4 h-4 mr-2" /> Excel
                </a>
                <a :href="`/surveys/${survey.id}/export/pdf`" class="inline-flex items-center justify-center rounded-md text-sm font-medium border border-input bg-background hover:bg-muted h-9 px-3">
                    <Download class="w-4 h-4 mr-2" /> PDF
                </a>
                <a :href="`/surveys/${survey.id}/export/docx`" class="inline-flex items-center justify-center rounded-md text-sm font-medium border border-input bg-background hover:bg-muted h-9 px-3">
                    <Download class="w-4 h-4 mr-2" /> DOCX
                </a>
            </div>
        </div>

        <!-- Filters Section -->
        <Card v-if="filterOptions">
            <CardContent class="p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-sm font-semibold flex items-center gap-2"><List class="w-4 h-4"/> Filter Tanggapan</h3>
                    <Button variant="ghost" size="sm" @click="selectedKanwil='all'; selectedUpt='all'; selectedRole='all'; selectedRespondent='all';">Reset Filter</Button>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="space-y-2">
                        <label class="text-xs font-medium text-muted-foreground">Kanwil</label>
                        <Select v-model="selectedKanwil">
                            <SelectTrigger>
                                <SelectValue placeholder="Semua Kanwil" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="all">Semua Kanwil</SelectItem>
                                    <SelectItem v-for="k in filterOptions.kanwils" :key="k.id" :value="k.id.toString()">{{ k.name }}</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-medium text-muted-foreground">UPT</label>
                        <Select v-model="selectedUpt">
                            <SelectTrigger>
                                <SelectValue placeholder="Semua UPT" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="all">Semua UPT</SelectItem>
                                    <SelectItem v-for="u in filterOptions.upts" :key="u.id" :value="u.id.toString()">{{ u.name }}</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-medium text-muted-foreground">Role</label>
                        <Select v-model="selectedRole">
                            <SelectTrigger>
                                <SelectValue placeholder="Semua Role" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="all">Semua Role</SelectItem>
                                    <SelectItem v-for="r in filterOptions.roles" :key="r.id" :value="r.id.toString()">{{ r.name }}</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                    <div class="space-y-2">
                        <label class="text-xs font-medium text-muted-foreground">Responden</label>
                        <Select v-model="selectedRespondent">
                            <SelectTrigger>
                                <SelectValue placeholder="Semua Responden" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="all">Semua Responden</SelectItem>
                                    <SelectItem v-for="r in filterOptions.respondents" :key="r.id" :value="r.id.toString()">{{ r.name }}</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>
            </CardContent>
        </Card>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-8">
            <Card>
                <CardContent class="p-6 flex items-center gap-4">
                    <div class="bg-primary/10 p-4 rounded-full">
                        <Users class="size-6 text-primary" />
                    </div>
                    <div>
                        <p class="text-sm text-muted-foreground font-medium">Total Respons</p>
                        <p class="text-3xl font-bold">{{ totalResponses }}</p>
                    </div>
                </CardContent>
            </Card>
            <Card>
                <CardContent class="p-6 flex items-center gap-4">
                    <div class="bg-blue-50 dark:bg-blue-900/20 p-4 rounded-full">
                        <Clock class="size-6 text-blue-600 dark:text-blue-400" />
                    </div>
                    <div>
                        <p class="text-sm text-muted-foreground font-medium">Rata-rata Waktu Pengisian</p>
                        <p class="text-3xl font-bold">{{ averageTime }}</p>
                    </div>
                </CardContent>
            </Card>
        </div>

        <!-- Charts Section -->
        <div class="space-y-6 mb-8" v-if="questionAnalytics.length > 0">
            <h3 class="text-xl font-semibold text-foreground">Distribusi Jawaban</h3>
            <Card v-for="stat in questionAnalytics" :key="stat.question.id">
                <CardHeader>
                    <CardTitle class="text-lg flex items-center gap-2">
                        <CheckSquare v-if="stat.question.type === 'checkbox'" class="size-5 text-muted-foreground" />
                        <ChevronDown v-else-if="stat.question.type === 'dropdown'" class="size-5 text-muted-foreground" />
                        <List v-else class="size-5 text-muted-foreground" />
                        <span>{{ stat.question.label }}</span>
                    </CardTitle>
                </CardHeader>
                <CardContent class="space-y-4">
                    <div v-for="item in stat.items" :key="item.label" class="space-y-1">
                        <div class="flex justify-between text-sm">
                            <span class="font-medium text-foreground">{{ item.label }}</span>
                            <span class="text-muted-foreground font-medium">{{ item.count }} <span class="text-xs font-normal">({{ item.percentage }}%)</span></span>
                        </div>
                        <div class="h-2 w-full bg-muted rounded-full overflow-hidden">
                            <div class="h-full bg-primary rounded-full transition-all duration-500" :style="{ width: item.percentage + '%' }"></div>
                        </div>
                    </div>
                    <p class="text-xs text-muted-foreground mt-2 text-right">{{ stat.totalAnswers }} total pilihan yang dipilih</p>
                </CardContent>
            </Card>
        </div>

        <h3 class="text-xl font-semibold text-foreground mt-12 mb-4">Daftar Tanggapan</h3>
        <Card v-if="!survey.responses || survey.responses.length === 0">
            <CardContent class="flex flex-col items-center justify-center h-48">
                <p class="text-muted-foreground mt-2">Menunggu respons untuk survei ini.</p>
            </CardContent>
        </Card>

        <Card v-else class="overflow-hidden">
            <Table>
                <TableHeader>
                    <TableRow>
                        <TableHead class="w-12">#</TableHead>
                        <TableHead>Waktu Tanggapan</TableHead>
                        <TableHead>Responden</TableHead>
                        <TableHead>Status</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <template v-for="(response, idx) in filteredResponses" :key="response.id">
                        <TableRow class="group">
                            <TableCell class="font-medium">{{ idx + 1 }}</TableCell>
                            <TableCell>{{ formatDate(response.submitted_at || response.created_at) }}</TableCell>
                            <TableCell class="text-muted-foreground">
                                {{ response.user?.name || 'Anonim' }}
                            </TableCell>
                            <TableCell>
                                <Badge variant="outline" class="bg-green-50 text-green-700">
                                    {{ response.status }}
                                </Badge>
                            </TableCell>
                        </TableRow>
                        <!-- Answers Breakdown for this response (Inline for simplicity) -->
                        <TableRow>
                            <TableCell colspan="4" class="bg-muted/20 p-4">
                                <div class="space-y-4 max-w-2xl">
                                    <div v-for="answer in response.answers" :key="answer.id" class="border-l-2 border-primary pl-3">
                                        <p class="text-xs font-semibold text-muted-foreground mb-1">
                                            {{ answer.question?.label || 'Pertanyaan tidak ditemukan' }}
                                        </p>
                                        <p class="text-sm text-foreground">
                                            {{ formatAnswer(answer) }}
                                        </p>
                                    </div>
                                </div>
                            </TableCell>
                        </TableRow>
                    </template>
                </TableBody>
            </Table>
        </Card>
    </div>
</template>
