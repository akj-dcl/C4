<script setup lang="ts">
import { ref, watch } from 'vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Button } from '@/components/ui/button';
import { Badge } from '@/components/ui/badge';
import { ArrowLeft, Save, Play, Eye, Share2 } from 'lucide-vue-next';
import BuilderTab from './Tabs/BuilderTab.vue';
import ResponsesTab from './Tabs/ResponsesTab.vue';
import SettingsTab from './Tabs/SettingsTab.vue';

const props = defineProps<{
    survey: any;
    channels: Array<{ id: number; name: string }>;
    filterOptions: any;
}>();

const toLocalISO = (dateStr: string) => {
    if (!dateStr) return '';
    const d = new Date(dateStr);
    d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
    return d.toISOString().slice(0, 16);
};

const form = useForm({
    title: props.survey.title,
    description: props.survey.description || '',
    requires_login: props.survey.requires_login ?? false,
    one_response_per_user: props.survey.one_response_per_user ?? false,
    allow_edit_response: props.survey.allow_edit_response ?? false,
    status: props.survey.status || 'draft',
    visibility: props.survey.visibility || 'public',
    channel_id: props.survey.channel_id ? props.survey.channel_id.toString() : null,
    starts_at: toLocalISO(props.survey.starts_at),
    ends_at: toLocalISO(props.survey.ends_at),
    questions: props.survey.sections?.[0]?.questions || [],
});

const activeTab = ref('questions');
const isAutoSaving = ref(false);
const lastSaved = ref(new Date());

const saveSurvey = (isAuto = false) => {
    if (isAuto) isAutoSaving.value = true;
    
    const prepareDate = (dateStr: string) => {
        if (!dateStr) return null;
        return new Date(dateStr).toISOString();
    };

    form.transform((data) => ({
        ...data,
        starts_at: prepareDate(data.starts_at),
        ends_at: prepareDate(data.ends_at),
    })).put(`/surveys/${props.survey.id}`, {
        preserveScroll: true,
        preserveState: true,
        onSuccess: () => {
            lastSaved.value = new Date();
            if (isAuto) isAutoSaving.value = false;
        },
        onError: () => {
            if (isAuto) isAutoSaving.value = false;
        }
    });
};

const publishSurvey = () => {
    form.status = 'published';
    saveSurvey(false);
};

let debounceTimer: any = null;
watch(() => form.data(), () => {
    if (form.isDirty) {
        clearTimeout(debounceTimer);
        debounceTimer = setTimeout(() => {
            saveSurvey(true);
        }, 2000);
    }
}, { deep: true });
</script>

<template>
    <AppLayout>
        <Head :title="`Editor - ${survey.title}`" />

        <Tabs v-model="activeTab" class="w-full h-full flex flex-col">
        <!-- Header Builder -->
        <div class="border-b border-border bg-card">
            <div class="flex items-center justify-between px-4 h-14">
                <div class="flex items-center space-x-4">
                    <Link href="/surveys">
                        <Button variant="ghost" size="icon" class="h-8 w-8">
                            <ArrowLeft class="h-4 w-4" />
                        </Button>
                    </Link>
                    <div class="flex flex-col">
                        <div class="flex items-center space-x-2">
                            <h1 class="text-lg font-semibold tracking-tight">{{ survey.title }}</h1>
                            <Badge variant="outline" class="text-xs py-0 h-5" :class="survey.status === 'published' ? 'bg-green-50 text-green-700 dark:bg-green-900/30 dark:text-green-300' : 'bg-muted text-muted-foreground'">
                                {{ survey.status.toUpperCase() }}
                            </Badge>
                        </div>
                    </div>
                </div>

                <div class="flex flex-1 justify-center max-w-sm absolute left-1/2 -translate-x-1/2">
                    <TabsList class="grid w-[300px] grid-cols-3">
                        <TabsTrigger value="questions">Pertanyaan</TabsTrigger>
                        <TabsTrigger value="responses">
                            Jawaban
                            <Badge v-if="survey.responses_count > 0" variant="secondary" class="ml-1.5 px-1 py-0 text-[10px] h-4">
                                {{ survey.responses_count }}
                            </Badge>
                        </TabsTrigger>
                        <TabsTrigger value="settings">Setelan</TabsTrigger>
                    </TabsList>
                </div>

                <div class="flex items-center space-x-2">
                    <div class="text-xs text-muted-foreground mr-2 flex items-center gap-1">
                        <Save class="h-3 w-3" />
                        <span v-if="isAutoSaving">Menyimpan...</span>
                        <span v-else-if="form.isDirty">Perlu Disimpan</span>
                        <span v-else>Tersimpan</span>
                    </div>
                    <Button variant="ghost" size="sm" class="text-muted-foreground hidden sm:flex" @click="saveSurvey(false)" :disabled="form.processing || isAutoSaving">
                        <Save class="h-4 w-4 mr-1.5" /> Simpan Manual
                    </Button>
                    <Link :href="`/surveys/${survey.id}/preview`" target="_blank">
                        <Button variant="outline" size="sm">
                            <Eye class="h-4 w-4 mr-1.5" /> Pratinjau
                        </Button>
                    </Link>
                    <Button v-if="survey.status === 'draft'" @click="publishSurvey" size="sm" class="bg-primary text-primary-foreground">
                        Terbitkan
                    </Button>
                    <Button v-else variant="outline" size="sm" disabled>
                        Diterbitkan
                    </Button>
                </div>
            </div>
        </div>

        <!-- Main Content (Tabs) -->
        <div class="min-h-[calc(100vh-3.5rem-4rem)] bg-muted/20">
            <TabsContent value="questions" class="m-0 border-none outline-none data-[state=active]:block h-full">
                <BuilderTab :form="form" />
            </TabsContent>
            
            <TabsContent value="responses" class="m-0 border-none outline-none data-[state=active]:block p-6">
                <ResponsesTab :survey="survey" :filterOptions="filterOptions" />
            </TabsContent>
            
            <TabsContent value="settings" class="flex-1 p-6 overflow-y-auto">
                <SettingsTab :form="form" :survey="survey" :channels="channels" />
            </TabsContent>
        </div>
        </Tabs>
    </AppLayout>
</template>
