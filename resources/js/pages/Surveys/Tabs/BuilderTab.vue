<script setup lang="ts">
import { ref, watch } from 'vue';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import draggable from 'vuedraggable';
import QuestionCard from './QuestionCard.vue';
import { Button } from '@/components/ui/button';
import { PlusCircle, Heading, Image as ImageIcon, Video, Plus } from 'lucide-vue-next';
import { useForm } from '@inertiajs/vue3';

const props = defineProps<{
    form: any;
}>();

// Helper to generate a new question
const addQuestion = () => {
    props.form.questions.push({
        id: 'new-' + Date.now(),
        type: 'multiple_choice',
        label: 'Pertanyaan Tanpa Judul',
        is_required: false,
        options: [
            { id: 'opt1', label: 'Opsi 1', value: 'Opsi 1' }
        ]
    });
};

const addSectionBreak = () => {
    props.form.questions.push({
        id: 'new-' + Date.now(),
        type: 'section_break',
        label: 'Judul Seksi Tanpa Nama',
        description: '',
        is_required: false,
    });
};

const addImageBlock = () => {
    props.form.questions.push({
        id: 'new-' + Date.now(),
        type: 'image_block',
        label: 'Gambar',
        config: { url: '' },
        is_required: false,
    });
};

const addVideoBlock = () => {
    props.form.questions.push({
        id: 'new-' + Date.now(),
        type: 'video_block',
        label: 'Video',
        config: { url: '' },
        is_required: false,
    });
};

const removeQuestion = (index: number) => {
    props.form.questions.splice(index, 1);
};

const duplicateQuestion = (index: number) => {
    const questionToDuplicate = props.form.questions[index];
    const duplicatedQuestion = JSON.parse(JSON.stringify(questionToDuplicate));
    duplicatedQuestion.id = 'new-' + Date.now();
    if (duplicatedQuestion.options) {
        duplicatedQuestion.options = duplicatedQuestion.options.map((opt: any) => ({
            ...opt,
            id: 'opt-' + Math.random().toString(36).substr(2, 9)
        }));
    }
    props.form.questions.splice(index + 1, 0, duplicatedQuestion);
};
</script>

<template>
    <div class="relative max-w-3xl mx-auto w-full py-8 px-4 space-y-6">
        
        <!-- Right Floating Toolbar (Desktop only) -->
        <div class="absolute -right-12 sm:-right-16 top-8 bottom-0 hidden lg:block w-[52px] pointer-events-none">
            <div class="sticky top-24 flex flex-col gap-2 bg-card border rounded-lg shadow-md p-2 z-10 pointer-events-auto">
                <Button variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground hover:text-primary rounded-full hover:bg-primary/10" title="Tambahkan pertanyaan" @click="addQuestion">
                    <Plus class="w-5 h-5" />
                </Button>
                <Button variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground hover:text-primary rounded-full hover:bg-primary/10" title="Tambahkan judul dan deskripsi" @click="addSectionBreak">
                    <Heading class="w-5 h-5" />
                </Button>
                <Button variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground hover:text-primary rounded-full hover:bg-primary/10" title="Tambahkan gambar" @click="addImageBlock">
                    <ImageIcon class="w-5 h-5" />
                </Button>
                <Button variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground hover:text-primary rounded-full hover:bg-primary/10" title="Tambahkan video" @click="addVideoBlock">
                    <Video class="w-5 h-5" />
                </Button>
            </div>
        </div>

        <!-- Survey Header Card -->
        <Card class="border-t-8 border-t-primary rounded-lg overflow-hidden shadow-sm hover:shadow transition-shadow">
            <div class="p-6 space-y-4">
                <Input 
                    v-model="form.title" 
                    class="text-3xl font-semibold border-none shadow-none px-0 py-2 h-auto focus-visible:ring-0 rounded-none border-b focus-visible:border-primary focus-visible:border-b-2 bg-transparent"
                    placeholder="Judul Formulir"
                />
                
                <Textarea 
                    v-model="form.description"
                    class="border-none shadow-none px-0 py-2 focus-visible:ring-0 rounded-none border-b focus-visible:border-primary focus-visible:border-b-2 bg-transparent resize-none"
                    placeholder="Deskripsi formulir (opsional)"
                    rows="2"
                />
            </div>
        </Card>

        <!-- Question List (Draggable) -->
        <draggable 
            v-model="form.questions" 
            item-key="id" 
            handle=".drag-handle"
            class="space-y-4"
            ghost-class="opacity-50"
        >
            <template #item="{ element, index }">
                <QuestionCard 
                    :question="element" 
                    :index="index"
                    @remove="removeQuestion(index)"
                    @duplicate="duplicateQuestion(index)"
                />
            </template>
        </draggable>

        <!-- Add Question Button (Mobile fallback) -->
        <div class="flex lg:hidden justify-center pt-4">
            <Button variant="outline" @click="addQuestion" class="rounded-full shadow-md bg-card hover:bg-muted border-border">
                <PlusCircle class="mr-2 h-5 w-5 text-primary" />
                Tambah Pertanyaan
            </Button>
        </div>

    </div>
</template>
