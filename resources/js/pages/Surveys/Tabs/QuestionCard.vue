<script setup lang="ts">
import { ref, watch } from 'vue';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { Switch } from '@/components/ui/switch';
import { Label } from '@/components/ui/label';
import { 
    Select, 
    SelectContent, 
    SelectGroup, 
    SelectItem, 
    SelectTrigger, 
    SelectValue 
} from '@/components/ui/select';
import { 
    GripHorizontal, Trash2, Copy, Image as ImageIcon, Circle, Square, 
    Type, AlignLeft, ChevronDown, Star, Calendar, Upload, Hash, Grid3X3, Heading, SlidersHorizontal 
} from 'lucide-vue-next';
import draggable from 'vuedraggable';

const props = defineProps<{
    question: any;
    index: number;
}>();

const emit = defineEmits(['remove', 'duplicate']);

// Helper to get icon for question type
const getTypeIcon = (type: string) => {
    switch (type) {
        case 'short_text': return Type;
        case 'long_text': return AlignLeft;
        case 'multiple_choice': return Circle;
        case 'checkbox': return Square;
        case 'dropdown': return ChevronDown;
        case 'rating': return Star;
        case 'date': return Calendar;
        case 'file_upload': return Upload;
        case 'number': return Hash;
        case 'grid': return Grid3X3;
        case 'section_break': return Heading;
        default: return Circle;
    }
};

const addOption = () => {
    if (!props.question.options) {
        props.question.options = [];
    }
    const nextIndex = props.question.options.length + 1;
    props.question.options.push({
        id: 'opt-' + Date.now(),
        label: 'Opsi ' + nextIndex,
        value: 'Opsi ' + nextIndex
    });
};

const removeOption = (idx: number) => {
    props.question.options.splice(idx, 1);
};

watch(() => props.question.type, (newType) => {
    if (newType === 'linear_scale') {
        if (!props.question.config) {
            props.question.config = {
                min: '1',
                max: '5',
                label_min: '',
                label_max: ''
            };
        }
    }
});

// Grid helpers
const initGridConfig = () => {
    if (!props.question.config) {
        props.question.config = {
            rows: ['Baris 1'],
            columns: ['Kolom 1', 'Kolom 2']
        };
    } else {
        if (!props.question.config.rows) props.question.config.rows = ['Baris 1'];
        if (!props.question.config.columns) props.question.config.columns = ['Kolom 1', 'Kolom 2'];
    }
};

const addGridRow = () => {
    initGridConfig();
    const nextIndex = props.question.config.rows.length + 1;
    props.question.config.rows.push('Baris ' + nextIndex);
};

const removeGridRow = (idx: number) => {
    props.question.config.rows.splice(idx, 1);
};

const addGridCol = () => {
    initGridConfig();
    const nextIndex = props.question.config.columns.length + 1;
    props.question.config.columns.push('Kolom ' + nextIndex);
};

const removeGridCol = (idx: number) => {
    props.question.config.columns.splice(idx, 1);
};
</script>

<template>
    <Card class="bg-card border rounded-lg shadow-sm hover:shadow transition-shadow group relative overflow-visible">
        <!-- Drag Handle -->
        <div class="drag-handle absolute top-0 left-1/2 -translate-x-1/2 w-8 h-6 flex items-center justify-center cursor-grab opacity-0 group-hover:opacity-100 transition-opacity">
            <GripHorizontal class="w-4 h-4 text-muted-foreground" />
        </div>

        <div class="p-6">
            <div class="flex items-start gap-4 mb-4">
                <div class="flex-1">
                    <Input 
                        v-model="question.label" 
                        class="text-base font-medium border-none shadow-none px-0 py-2 h-auto focus-visible:ring-0 rounded-none border-b focus-visible:border-border bg-muted/20 focus-visible:bg-muted/30"
                        placeholder="Pertanyaan"
                    />
                </div>
                
                <!-- Type Selector -->
                <div class="w-56 shrink-0" v-if="!['section_break', 'image_block', 'video_block'].includes(question.type)">
                    <Select v-model="question.type">
                        <SelectTrigger>
                            <SelectValue placeholder="Tipe Pertanyaan" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectGroup>
                                <SelectItem value="short_text">
                                    <div class="flex items-center"><Type class="w-4 h-4 mr-2 text-muted-foreground" /> Jawaban Singkat</div>
                                </SelectItem>
                                <SelectItem value="long_text">
                                    <div class="flex items-center"><AlignLeft class="w-4 h-4 mr-2 text-muted-foreground" /> Paragraf</div>
                                </SelectItem>
                                <SelectItem value="multiple_choice">
                                    <div class="flex items-center"><Circle class="w-4 h-4 mr-2 text-muted-foreground" /> Pilihan Ganda</div>
                                </SelectItem>
                                <SelectItem value="checkbox">
                                    <div class="flex items-center"><Square class="w-4 h-4 mr-2 text-muted-foreground" /> Kotak Centang</div>
                                </SelectItem>
                                <SelectItem value="dropdown">
                                    <div class="flex items-center"><ChevronDown class="w-4 h-4 mr-2 text-muted-foreground" /> Dropdown</div>
                                </SelectItem>
                                <SelectItem value="rating">
                                    <div class="flex items-center"><Star class="w-4 h-4 mr-2 text-muted-foreground" /> Skala / Rating</div>
                                </SelectItem>
                                <SelectItem value="linear_scale">
                                    <div class="flex items-center"><SlidersHorizontal class="w-4 h-4 mr-2 text-muted-foreground" /> Skala Linier</div>
                                </SelectItem>
                                <SelectItem value="date">
                                    <div class="flex items-center"><Calendar class="w-4 h-4 mr-2 text-muted-foreground" /> Tanggal</div>
                                </SelectItem>
                                <SelectItem value="number">
                                    <div class="flex items-center"><Hash class="w-4 h-4 mr-2 text-muted-foreground" /> Angka</div>
                                </SelectItem>
                                <SelectItem value="file_upload">
                                    <div class="flex items-center"><Upload class="w-4 h-4 mr-2 text-muted-foreground" /> Upload File</div>
                                </SelectItem>
                                <SelectItem value="grid">
                                    <div class="flex items-center"><Grid3X3 class="w-4 h-4 mr-2 text-muted-foreground" /> Grid / Matriks</div>
                                </SelectItem>
                            </SelectGroup>
                        </SelectContent>
                    </Select>
                </div>
            </div>

            <!-- Options Area (For choice based types) -->
            <div v-if="question.type === 'multiple_choice' || question.type === 'checkbox' || question.type === 'dropdown'" class="space-y-2 ml-1">
                <draggable 
                    v-model="question.options" 
                    item-key="id"
                    handle=".option-drag"
                    class="space-y-2"
                >
                    <template #item="{ element, index: optIdx }">
                        <div class="flex items-center gap-2 group/option">
                            <div class="option-drag cursor-grab opacity-0 group-hover/option:opacity-100 p-1 -ml-6">
                                <GripHorizontal class="w-3.5 h-3.5 text-muted-foreground" />
                            </div>
                            
                            <Circle v-if="question.type === 'multiple_choice'" class="w-4 h-4 text-muted-foreground shrink-0" />
                            <Square v-else-if="question.type === 'checkbox'" class="w-4 h-4 text-muted-foreground shrink-0" />
                            <ChevronDown v-else class="w-4 h-4 text-muted-foreground shrink-0" />
                            
                            <Input 
                                v-model="element.label" 
                                class="border-none shadow-none h-8 px-2 focus-visible:ring-0 rounded-none border-b focus-visible:border-border bg-transparent hover:border-b-border"
                            />
                            
                            <Button 
                                variant="ghost" 
                                size="icon" 
                                class="h-8 w-8 opacity-0 group-hover/option:opacity-100"
                                @click="removeOption(optIdx)"
                                v-if="question.options.length > 1"
                            >
                                <Trash2 class="w-4 h-4 text-muted-foreground" />
                            </Button>
                        </div>
                    </template>
                </draggable>

                <div class="flex items-center gap-2 ml-6 pt-1">
                    <Circle v-if="question.type === 'multiple_choice'" class="w-4 h-4 text-muted-foreground shrink-0" />
                    <Square v-else-if="question.type === 'checkbox'" class="w-4 h-4 text-muted-foreground shrink-0" />
                    <ChevronDown v-else class="w-4 h-4 text-muted-foreground shrink-0" />
                    <Button variant="link" class="px-2 h-8 text-muted-foreground hover:text-foreground" @click="addOption">
                        Tambahkan opsi
                    </Button>
                </div>
            </div>

            <!-- Text Area (Read Only representation) -->
            <div v-else-if="question.type === 'short_text'" class="ml-1 mt-4">
                <div class="border-b border-border w-1/2 pb-1 text-sm text-muted-foreground">Teks jawaban singkat</div>
            </div>
            <div v-else-if="question.type === 'long_text'" class="ml-1 mt-4">
                <div class="border-b border-border w-3/4 pb-1 text-sm text-muted-foreground">Teks jawaban panjang</div>
            </div>
            <div v-else-if="question.type === 'linear_scale'" class="ml-1 mt-4 space-y-4">
                <div class="flex items-center space-x-4">
                    <Select v-model="question.config.min" @update:modelValue="(val) => { if(!question.config) question.config = {}; question.config.min = val }">
                        <SelectTrigger class="w-24">
                            <SelectValue placeholder="Min" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="0">0</SelectItem>
                            <SelectItem value="1">1</SelectItem>
                        </SelectContent>
                    </Select>
                    <span>sampai</span>
                    <Select v-model="question.config.max" @update:modelValue="(val) => { if(!question.config) question.config = {}; question.config.max = val }">
                        <SelectTrigger class="w-24">
                            <SelectValue placeholder="Max" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem v-for="n in 9" :key="n" :value="(n+1).toString()">{{ n+1 }}</SelectItem>
                        </SelectContent>
                    </Select>
                </div>
                
                <div class="space-y-2 max-w-md">
                    <div class="flex items-center space-x-2">
                        <span class="w-8 text-center text-sm font-medium">{{ question.config?.min || '1' }}</span>
                        <Input v-model="question.config.label_min" placeholder="Label (opsional)" class="h-8 border-none bg-muted/20 focus-visible:ring-0 focus-visible:bg-muted/30 border-b focus-visible:border-border rounded-none" />
                    </div>
                    <div class="flex items-center space-x-2">
                        <span class="w-8 text-center text-sm font-medium">{{ question.config?.max || '5' }}</span>
                        <Input v-model="question.config.label_max" placeholder="Label (opsional)" class="h-8 border-none bg-muted/20 focus-visible:ring-0 focus-visible:bg-muted/30 border-b focus-visible:border-border rounded-none" />
                    </div>
                </div>
            </div>
            <div v-else-if="question.type === 'number'" class="ml-1 mt-4">
                <div class="border-b border-border w-1/4 pb-1 text-sm text-muted-foreground">Angka</div>
            </div>
            <div v-else-if="question.type === 'date'" class="ml-1 mt-4 flex items-center">
                <Calendar class="w-5 h-5 mr-2 text-muted-foreground" />
                <div class="border-b border-border w-1/3 pb-1 text-sm text-muted-foreground">Hari, Bulan, Tahun</div>
            </div>
            <div v-else-if="question.type === 'file_upload'" class="ml-1 mt-4 flex items-center p-4 border border-dashed rounded bg-muted/20">
                <Upload class="w-5 h-5 mr-2 text-muted-foreground" />
                <div class="text-sm text-muted-foreground">Responden akan dapat mengunggah file.</div>
            </div>
            <div v-else-if="question.type === 'rating'" class="ml-1 mt-4 flex items-center space-x-1">
                <Star v-for="i in 5" :key="i" class="w-6 h-6 text-muted-foreground" />
            </div>
            <div v-else-if="question.type === 'grid'" class="ml-1 mt-4 space-y-6">
                {{ initGridConfig() }}
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Rows -->
                    <div>
                        <div class="text-sm font-medium mb-3">Baris (Pilihan)</div>
                        <div class="space-y-2">
                            <div v-for="(row, rIdx) in question.config.rows" :key="'row-'+rIdx" class="flex items-center gap-2 group/row">
                                <span class="text-xs text-muted-foreground w-4">{{ rIdx + 1 }}.</span>
                                <Input 
                                    v-model="question.config.rows[rIdx]" 
                                    class="border-none shadow-none h-8 px-2 focus-visible:ring-0 rounded-none border-b focus-visible:border-border bg-transparent hover:border-b-border"
                                />
                                <Button 
                                    variant="ghost" 
                                    size="icon" 
                                    class="h-8 w-8 opacity-0 group-hover/row:opacity-100"
                                    @click="removeGridRow(rIdx)"
                                    v-if="question.config.rows.length > 1"
                                >
                                    <Trash2 class="w-4 h-4 text-muted-foreground" />
                                </Button>
                            </div>
                            <Button variant="link" class="px-2 h-8 text-muted-foreground hover:text-foreground ml-4" @click="addGridRow">
                                Tambahkan baris
                            </Button>
                        </div>
                    </div>

                    <!-- Columns -->
                    <div>
                        <div class="text-sm font-medium mb-3">Kolom (Penilaian)</div>
                        <div class="space-y-2">
                            <div v-for="(col, cIdx) in question.config.columns" :key="'col-'+cIdx" class="flex items-center gap-2 group/col">
                                <Circle class="w-3.5 h-3.5 text-muted-foreground shrink-0" />
                                <Input 
                                    v-model="question.config.columns[cIdx]" 
                                    class="border-none shadow-none h-8 px-2 focus-visible:ring-0 rounded-none border-b focus-visible:border-border bg-transparent hover:border-b-border"
                                />
                                <Button 
                                    variant="ghost" 
                                    size="icon" 
                                    class="h-8 w-8 opacity-0 group-hover/col:opacity-100"
                                    @click="removeGridCol(cIdx)"
                                    v-if="question.config.columns.length > 1"
                                >
                                    <Trash2 class="w-4 h-4 text-muted-foreground" />
                                </Button>
                            </div>
                            <Button variant="link" class="px-2 h-8 text-muted-foreground hover:text-foreground ml-4" @click="addGridCol">
                                Tambahkan kolom
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
            <div v-else-if="question.type === 'section_break'" class="ml-1 mt-4">
                <Textarea 
                    v-model="question.description"
                    class="border-none shadow-none px-0 py-2 focus-visible:ring-0 rounded-none border-b focus-visible:border-border bg-transparent resize-none w-full text-sm"
                    placeholder="Deskripsi (opsional)"
                    rows="2"
                />
            </div>
            
            <div v-else-if="question.type === 'image_block'" class="ml-1 mt-4">
                <div class="mb-2">
                    <Input 
                        v-model="question.config.url" 
                        class="text-sm border focus-visible:ring-0"
                        placeholder="URL Gambar (https://...)"
                    />
                </div>
                <div v-if="question.config?.url" class="mt-4 flex justify-center border rounded-lg overflow-hidden bg-muted/10 p-2">
                    <img :src="question.config.url" alt="Preview Gambar" class="max-w-full max-h-[300px] object-contain" />
                </div>
                <div v-else class="h-32 border-2 border-dashed rounded-lg flex items-center justify-center text-muted-foreground">
                    <ImageIcon class="w-8 h-8 mr-2 opacity-50" />
                    <span>Masukkan URL gambar untuk melihat preview</span>
                </div>
            </div>

            <div v-else-if="question.type === 'video_block'" class="ml-1 mt-4">
                <div class="mb-2">
                    <Input 
                        v-model="question.config.url" 
                        class="text-sm border focus-visible:ring-0"
                        placeholder="URL Video (YouTube, dll)"
                    />
                </div>
                <div v-if="question.config?.url" class="mt-4 aspect-video border rounded-lg overflow-hidden bg-black flex justify-center">
                    <iframe :src="question.config.url.replace('watch?v=', 'embed/')" class="w-full h-full" frameborder="0" allowfullscreen></iframe>
                </div>
                <div v-else class="h-32 border-2 border-dashed rounded-lg flex items-center justify-center text-muted-foreground">
                    <Video class="w-8 h-8 mr-2 opacity-50" />
                    <span>Masukkan URL video untuk melihat preview</span>
                </div>
            </div>
        </div>

        <!-- Footer / Toolbar -->
        <div class="border-t px-6 py-3 bg-muted/20 flex justify-end items-center gap-4">
            <Button variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground" title="Duplikasi" @click="emit('duplicate')">
                <Copy class="w-4 h-4" />
            </Button>
            <Button variant="ghost" size="icon" class="h-9 w-9 text-muted-foreground" title="Hapus" @click="emit('remove')">
                <Trash2 class="w-4 h-4" />
            </Button>
            
            <template v-if="!['section_break', 'image_block', 'video_block'].includes(question.type)">
                <div class="h-6 w-px bg-border mx-2"></div>
                
                <div class="flex items-center space-x-2">
                    <Label class="text-sm font-normal text-muted-foreground cursor-pointer" :for="'req-' + question.id">Wajib diisi</Label>
                    <Switch :id="'req-' + question.id" v-model="question.is_required" />
                </div>
            </template>
        </div>
    </Card>
</template>
