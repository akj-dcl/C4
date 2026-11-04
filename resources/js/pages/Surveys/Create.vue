<script setup lang="ts">
import { Head, useForm, router } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { Button } from '@/components/ui/button';
import { Card, CardHeader, CardTitle, CardDescription, CardContent, CardFooter } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';

defineProps<{
    channels: Array<{ id: number; name: string }>;
}>();

const form = useForm({
    title: '',
    description: '',
    visibility: 'public',
    channel_id: null as number | null,
});

const submit = () => {
    form.post('/surveys', {
        preserveScroll: true,
    });
};
</script>

<template>
    <AppLayout>
        <Head title="Buat Survei Baru" />

        <div class="p-6 max-w-2xl mx-auto w-full">
            <Card>
                <CardHeader>
                    <CardTitle>Buat Survei Baru</CardTitle>
                    <CardDescription>Mulai dengan memberikan judul dan deskripsi singkat untuk survei Anda.</CardDescription>
                </CardHeader>
                
                <form @submit.prevent="submit">
                    <CardContent class="space-y-4">
                        <div class="space-y-2">
                            <Label for="title">Judul Survei <span class="text-destructive">*</span></Label>
                            <Input 
                                id="title" 
                                v-model="form.title" 
                                placeholder="Contoh: Survei Kepuasan Pelanggan 2026" 
                                required 
                                autofocus
                            />
                            <div v-if="form.errors.title" class="text-sm text-destructive">
                                {{ form.errors.title }}
                            </div>
                        </div>
                        
                        <div class="space-y-2">
                            <Label for="description">Deskripsi (Opsional)</Label>
                            <Textarea 
                                id="description" 
                                v-model="form.description" 
                                placeholder="Jelaskan tujuan dari survei ini secara singkat..."
                                rows="4"
                            />
                            <div v-if="form.errors.description" class="text-sm text-destructive">
                                {{ form.errors.description }}
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="space-y-2">
                                <Label for="visibility">Visibilitas</Label>
                                <select 
                                    id="visibility" 
                                    v-model="form.visibility" 
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <option value="public">Publik</option>
                                    <option value="internal">Internal Pegawai (Wajib Login)</option>
                                    <option value="restricted">Khusus Channel Tertentu</option>
                                </select>
                            </div>
                            
                            <div class="space-y-2" v-if="form.visibility === 'restricted'">
                                <Label for="channel_id">Pilih Channel</Label>
                                <select 
                                    id="channel_id" 
                                    v-model="form.channel_id" 
                                    class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background file:border-0 file:bg-transparent file:text-sm file:font-medium placeholder:text-muted-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
                                >
                                    <option :value="null">-- Pilih Channel --</option>
                                    <option v-for="channel in channels" :key="channel.id" :value="channel.id">
                                        {{ channel.name }}
                                    </option>
                                </select>
                            </div>
                        </div>
                    </CardContent>
                    
                    <CardFooter class="flex justify-end space-x-2">
                        <Button variant="outline" type="button" @click="() => router.visit('/surveys')">
                            Batal
                        </Button>
                        <Button type="submit" :disabled="form.processing">
                            Buat & Lanjut ke Editor
                        </Button>
                    </CardFooter>
                </form>
            </Card>
        </div>
    </AppLayout>
</template>
