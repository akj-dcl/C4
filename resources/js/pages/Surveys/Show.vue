<script setup lang="ts">
import { computed } from 'vue';
import { Head, useForm, Link } from '@inertiajs/vue3';
import { Card } from '@/components/ui/card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { ArrowLeft, Star, Upload } from 'lucide-vue-next';

const props = defineProps<{
    survey: any;
    isPreview?: boolean;
    hasResponded?: boolean;
    existingResponse?: any;
    allowEdit?: boolean;
    isWithinPeriod?: boolean;
    periodMessage?: string;
}>();

// Build initial form state
const initialAnswers: Record<number, { type: string, value: any }> = {};

if (props.survey.sections?.[0]?.questions) {
    props.survey.sections[0].questions.forEach((q: any) => {
        let existingValue: any = '';
        if (q.type === 'checkbox') existingValue = [];
        if (q.type === 'grid') existingValue = {};
        
        if (props.existingResponse && props.existingResponse.answers) {
            const answer = props.existingResponse.answers.find((a: any) => a.survey_question_id === q.id);
            if (answer) {
                if (q.type === 'checkbox') {
                    let parsed = answer.answer_json;
                    if (typeof parsed === 'string') {
                        try {
                            parsed = JSON.parse(parsed);
                            if (typeof parsed === 'string') parsed = JSON.parse(parsed);
                        } catch (e) {
                            parsed = [];
                        }
                    }
                    existingValue = Array.isArray(parsed) ? parsed : [];
                } else if (q.type === 'grid') {
                    let parsed = answer.answer_json;
                    if (typeof parsed === 'string') {
                        try {
                            parsed = JSON.parse(parsed);
                            if (typeof parsed === 'string') parsed = JSON.parse(parsed);
                        } catch (e) {
                            parsed = {};
                        }
                    }
                    existingValue = typeof parsed === 'object' && parsed !== null ? parsed : {};
                } else if (q.type === 'file_upload') {
                    existingValue = answer.file_path || '';
                } else {
                    existingValue = answer.answer_text || '';
                }
            }
        }

        initialAnswers[q.id] = {
            type: q.type,
            value: existingValue
        };
    });
}

const form = useForm({
    answers: initialAnswers
});

const submit = () => {
    if (props.isPreview) {
        alert('Mode Pratinjau: Tanggapan tidak akan disimpan.');
        return;
    }
    if (props.hasResponded && !props.allowEdit) {
        alert('Anda sudah pernah mengisi survei ini.');
        return;
    }
    if (props.isWithinPeriod === false) {
        alert(props.periodMessage || 'Survei ini tidak dalam periode pengisian.');
        return;
    }
    
    form.post(`/surveys/${props.survey.id}/submit`, {
        preserveScroll: true,
        onSuccess: () => {
            // Success handled by backend redirect/flash message
        }
    });
};

const totalQuestionsToCount = computed(() => {
    const questions = props.survey.sections?.[0]?.questions || [];
    const required = questions.filter((q: any) => q.is_required);
    return required.length > 0 ? required.length : questions.length;
});

const answeredCount = computed(() => {
    const questions = props.survey.sections?.[0]?.questions || [];
    const hasRequired = questions.some((q: any) => q.is_required);
    
    return questions.filter((q: any) => {
        if (hasRequired && !q.is_required) return false;
        
        const answer = form.answers[q.id]?.value;
        if (q.type === 'checkbox') return answer && answer.length > 0;
        if (q.type === 'grid') return answer && Object.keys(answer).length > 0;
        if (q.type === 'section_break') return true; // section break doesn't need answering
        if (q.type === 'file_upload' && answer instanceof File) return true;
        return answer !== null && answer !== undefined && answer !== '';
    }).length;
});

const progress = computed(() => {
    if (totalQuestionsToCount.value === 0) return 100;
    return Math.round((answeredCount.value / totalQuestionsToCount.value) * 100);
});
</script>

<template>
    <Head :title="survey.title" />

    <div class="min-h-screen bg-muted/50 py-8 px-4">
        <div class="max-w-3xl mx-auto w-full space-y-6">
            
            <div v-if="isPreview" class="bg-amber-100 border-l-4 border-amber-500 text-amber-700 p-4 rounded mb-4 flex items-center justify-between dark:bg-amber-900/30 dark:border-amber-400 dark:text-amber-300">
                <div>
                    <p class="font-bold">Mode Pratinjau</p>
                    <p class="text-sm">Ini adalah tampilan form yang akan dilihat oleh responden. Tanggapan tidak disimpan.</p>
                </div>
                <Link :href="`/surveys/${survey.id}/edit`">
                    <Button variant="outline" size="sm" class="bg-card hover:bg-muted">
                        <ArrowLeft class="w-4 h-4 mr-1" /> Kembali ke Editor
                    </Button>
                </Link>
            </div>

            <div v-if="hasResponded && !allowEdit" class="bg-blue-100 border-l-4 border-blue-500 text-blue-700 p-4 rounded mb-4 flex items-center justify-between dark:bg-blue-900/30 dark:border-blue-400 dark:text-blue-300">
                <div>
                    <p class="font-bold">Sudah Diisi</p>
                    <p class="text-sm">Anda telah menyelesaikan survei ini sebelumnya. Tanggapan Anda telah direkam.</p>
                </div>
            </div>

            <div v-if="hasResponded && allowEdit" class="bg-green-100 border-l-4 border-green-500 text-green-700 p-4 rounded mb-4 flex items-center justify-between dark:bg-green-900/30 dark:border-green-400 dark:text-green-300">
                <div>
                    <p class="font-bold">Mode Edit</p>
                    <p class="text-sm">Anda telah menyelesaikan survei ini, tetapi Anda dapat mengedit jawaban Anda dan mengirim ulang.</p>
                </div>
            </div>

            <div v-if="isWithinPeriod === false" class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 rounded mb-4 flex items-center justify-between dark:bg-red-900/30 dark:border-red-400 dark:text-red-300">
                <div>
                    <p class="font-bold">Periode Pengisian Tidak Valid</p>
                    <p class="text-sm">{{ periodMessage }}</p>
                </div>
            </div>

            <!-- Survey Header -->
            <Card class="border-t-8 border-t-primary rounded-lg overflow-hidden shadow-sm">
                <div class="p-8 space-y-4">
                    <h1 class="text-3xl font-semibold text-foreground">{{ survey.title }}</h1>
                    <p class="text-muted-foreground whitespace-pre-wrap">{{ survey.description }}</p>
                    <div class="pt-4 border-t border-border text-sm text-destructive flex items-center">
                        <span>* Menunjukkan pertanyaan yang wajib diisi</span>
                    </div>
                    
                    <div v-if="form.errors.duplicate" class="mt-4 p-3 bg-destructive/10 text-destructive text-sm rounded">
                        {{ form.errors.duplicate }}
                    </div>
                </div>
            </Card>

            <form @submit.prevent="submit" class="space-y-6" v-if="( !hasResponded || allowEdit ) && (isWithinPeriod !== false)">
                <!-- Questions -->
                <Card v-for="question in survey.sections?.[0]?.questions" :key="question.id" 
                    :class="[
                        'p-8 rounded-lg shadow-sm border border-border',
                        question.type === 'section_break' ? 'bg-primary/5 border-t-4 border-t-primary' : ''
                    ]">
                    
                    <!-- Section Break Header -->
                    <div v-if="question.type === 'section_break'" class="space-y-2">
                        <h2 class="text-2xl font-semibold text-foreground">{{ question.label }}</h2>
                        <p v-if="question.description" class="text-muted-foreground">{{ question.description }}</p>
                    </div>

                    <!-- Image Block -->
                    <div v-else-if="question.type === 'image_block'" class="space-y-4">
                        <h3 class="text-lg font-medium text-foreground">{{ question.label }}</h3>
                        <div v-if="question.config?.url" class="flex justify-center border rounded-lg overflow-hidden bg-muted/10 p-2">
                            <img :src="question.config.url" alt="Image" class="max-w-full max-h-[500px] object-contain" />
                        </div>
                    </div>

                    <!-- Video Block -->
                    <div v-else-if="question.type === 'video_block'" class="space-y-4">
                        <h3 class="text-lg font-medium text-foreground">{{ question.label }}</h3>
                        <div v-if="question.config?.url" class="aspect-video border rounded-lg overflow-hidden bg-black flex justify-center">
                            <iframe :src="question.config.url.replace('watch?v=', 'embed/')" class="w-full h-full" frameborder="0" allowfullscreen></iframe>
                        </div>
                    </div>

                    <!-- Normal Question Header -->
                    <div v-else class="mb-4 text-base font-medium text-foreground">
                        {{ question.label }} 
                        <span v-if="question.is_required" class="text-destructive ml-1">*</span>
                    </div>

                    <div v-if="question.type === 'short_text'">
                        <Input 
                            v-model="form.answers[question.id].value" 
                            class="border-0 border-b rounded-none px-0 shadow-none focus-visible:ring-0 focus-visible:border-primary w-1/2"
                            placeholder="Jawaban Anda"
                            :required="question.is_required"
                        />
                    </div>
                    
                    <div v-else-if="question.type === 'long_text'">
                        <Textarea 
                            v-model="form.answers[question.id].value" 
                            class="border-0 border-b rounded-none px-0 shadow-none focus-visible:ring-0 focus-visible:border-primary resize-y"
                            placeholder="Jawaban Anda"
                            rows="1"
                            :required="question.is_required"
                            @input="e => { e.target.style.height = 'auto'; e.target.style.height = e.target.scrollHeight + 'px' }"
                        />
                    </div>

                    <div v-else-if="question.type === 'multiple_choice'" class="space-y-3">
                        <div v-for="option in question.options" :key="option.id" class="flex items-center space-x-3">
                            <input 
                                type="radio" 
                                :id="`q-${question.id}-opt-${option.id}`"
                                :value="option.label"
                                v-model="form.answers[question.id].value"
                                :required="question.is_required && !form.answers[question.id].value"
                                class="w-4 h-4 text-primary border-gray-300 focus:ring-primary"
                            />
                            <Label :for="`q-${question.id}-opt-${option.id}`" class="text-sm font-normal cursor-pointer">{{ option.label }}</Label>
                        </div>
                    </div>

                    <div v-else-if="question.type === 'checkbox'" class="space-y-3">
                        <div v-for="option in question.options" :key="option.id" class="flex items-center space-x-3">
                            <input 
                                type="checkbox"
                                :id="`q-${question.id}-opt-${option.id}`"
                                :value="option.label"
                                v-model="form.answers[question.id].value"
                                class="w-4 h-4 text-primary border-gray-300 rounded focus:ring-primary"
                            />
                            <Label :for="`q-${question.id}-opt-${option.id}`" class="text-sm font-normal cursor-pointer">{{ option.label }}</Label>
                        </div>
                        <!-- Basic HTML5 validation trick for checkboxes if required -->
                        <input 
                            v-if="question.is_required && form.answers[question.id].value.length === 0"
                            type="checkbox" 
                            required 
                            class="opacity-0 absolute w-0 h-0" 
                        />
                    </div>
                    
                    <div v-else-if="question.type === 'dropdown'" class="w-full md:w-1/2">
                        <Select 
                            :model-value="form.answers[question.id].value" 
                            @update:model-value="(val) => form.answers[question.id].value = val"
                            :required="question.is_required"
                        >
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih jawaban..." />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem 
                                        v-for="option in question.options" 
                                        :key="option.id" 
                                        :value="option.label"
                                    >
                                        {{ option.label }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                        <!-- Basic HTML5 validation trick for custom select if required -->
                        <input 
                            v-if="question.is_required && !form.answers[question.id].value"
                            type="text" 
                            required 
                            class="opacity-0 absolute w-0 h-0" 
                        />
                    </div>
                    
                    <div v-else-if="question.type === 'number'">
                        <Input 
                            type="number"
                            v-model="form.answers[question.id].value" 
                            class="border-0 border-b rounded-none px-0 shadow-none focus-visible:ring-0 focus-visible:border-primary w-1/4"
                            placeholder="Angka"
                            :required="question.is_required"
                        />
                    </div>
                    
                    <div v-else-if="question.type === 'date'">
                        <Input 
                            type="date"
                            v-model="form.answers[question.id].value" 
                            class="border-0 border-b rounded-none px-0 shadow-none focus-visible:ring-0 focus-visible:border-primary w-1/3"
                            :required="question.is_required"
                        />
                    </div>

                    <div v-else-if="question.type === 'linear_scale'" class="overflow-x-auto py-2">
                        <div class="flex items-end justify-center min-w-max space-x-6 px-4">
                            <span v-if="question.config?.label_min" class="text-sm font-medium text-muted-foreground pb-1">
                                {{ question.config.label_min }}
                            </span>
                            
                            <div v-for="n in (parseInt(question.config?.max || '5') - parseInt(question.config?.min || '1') + 1)" :key="n" class="flex flex-col items-center space-y-2">
                                <span class="text-sm font-medium text-muted-foreground">
                                    {{ parseInt(question.config?.min || '1') + n - 1 }}
                                </span>
                                <input 
                                    type="radio" 
                                    :name="`q-${question.id}`"
                                    :value="(parseInt(question.config?.min || '1') + n - 1).toString()"
                                    v-model="form.answers[question.id].value"
                                    :required="question.is_required && !form.answers[question.id].value"
                                    class="w-5 h-5 text-primary border-gray-300 focus:ring-primary cursor-pointer"
                                />
                            </div>

                            <span v-if="question.config?.label_max" class="text-sm font-medium text-muted-foreground pb-1">
                                {{ question.config.label_max }}
                            </span>
                        </div>
                    </div>
                    
                    <div v-else-if="question.type === 'rating'" class="flex items-center space-x-2">
                        <button 
                            v-for="i in 5" 
                            :key="i"
                            type="button"
                            @click="form.answers[question.id].value = i"
                            class="focus:outline-none transition-transform hover:scale-110"
                        >
                            <Star 
                                class="w-8 h-8 transition-colors duration-200" 
                                :class="(form.answers[question.id].value >= i) ? 'text-yellow-400 fill-yellow-400' : 'text-gray-300 hover:text-yellow-200'" 
                            />
                        </button>
                        <input 
                            v-if="question.is_required && !form.answers[question.id].value"
                            type="number" 
                            required 
                            class="opacity-0 absolute w-0 h-0" 
                        />
                    </div>
                    
                    <div v-else-if="question.type === 'file_upload'" class="space-y-2">
                        <div v-if="typeof form.answers[question.id].value === 'string' && form.answers[question.id].value !== ''" class="text-sm bg-muted/30 p-3 rounded">
                            File saat ini: <a :href="`/storage/${form.answers[question.id].value}`" target="_blank" class="text-primary hover:underline">Lihat File</a>
                            <div class="mt-2 text-xs text-muted-foreground">Upload file baru untuk menggantinya.</div>
                        </div>
                        <Input 
                            type="file"
                            @change="(e) => form.answers[question.id].value = (e.target as HTMLInputElement).files?.[0] || null"
                            class="w-full md:w-1/2 cursor-pointer"
                            :required="question.is_required && (typeof form.answers[question.id].value !== 'string' || form.answers[question.id].value === '')"
                        />
                    </div>
                    
                    <div v-else-if="question.type === 'grid'" class="overflow-x-auto">
                        <table class="w-full text-sm text-left border-collapse">
                            <thead>
                                <tr>
                                    <th class="p-2 border-b"></th>
                                    <th class="p-2 border-b text-center" v-for="col in (question.config?.columns || ['Ya', 'Tidak'])" :key="col">
                                        {{ col }}
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="(row, rIdx) in (question.config?.rows || [])" :key="rIdx" class="border-b hover:bg-muted/30">
                                    <td class="p-2 font-medium">{{ row }}</td>
                                    <td class="p-2 text-center" v-for="col in (question.config?.columns || ['Ya', 'Tidak'])" :key="col">
                                        <input 
                                            type="radio" 
                                            :name="`q-${question.id}-row-${rIdx}`"
                                            :value="col"
                                            v-model="form.answers[question.id].value[row]"
                                            :required="question.is_required && !form.answers[question.id].value[row]"
                                            class="w-4 h-4 text-primary focus:ring-primary cursor-pointer"
                                        />
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </Card>

                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-center gap-4 pt-4">
                    <Button type="submit" :disabled="form.processing || (hasResponded && !allowEdit)" size="lg" class="px-8 w-full sm:w-auto">
                        {{ hasResponded && allowEdit ? 'Edit Jawaban' : 'Kirim' }}
                    </Button>
                    <div class="flex items-center justify-between sm:justify-end gap-4 w-full sm:w-auto">
                        <div v-if="totalQuestionsToCount > 0" class="flex flex-col gap-1 items-end">
                            <div class="w-32 h-1.5 bg-muted rounded-full overflow-hidden border border-border">
                                <div class="h-full bg-primary transition-all duration-300" :style="{ width: `${progress}%` }"></div>
                            </div>
                        </div>
                        <div class="text-[10px] sm:text-xs text-muted-foreground font-medium whitespace-nowrap">
                            Forum SDP Survei
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </div>
</template>
