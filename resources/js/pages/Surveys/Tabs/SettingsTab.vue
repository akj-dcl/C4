<script setup lang="ts">
import { ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { Card, CardHeader, CardTitle, CardDescription, CardContent } from '@/components/ui/card';
import { Switch } from '@/components/ui/switch';
import { Label } from '@/components/ui/label';
import { Select, SelectContent, SelectGroup, SelectItem, SelectTrigger, SelectValue } from '@/components/ui/select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Trash2 } from 'lucide-vue-next';

const props = defineProps<{
    survey: any;
    form: any;
    channels: Array<{ id: number; name: string }>;
}>();

const collaboratorEmail = ref('');

const inviteCollaborator = () => {
    if (!collaboratorEmail.value) return;
    router.post(`/surveys/${props.survey.id}/collaborators`, {
        email: collaboratorEmail.value
    }, {
        preserveScroll: true,
        onSuccess: () => {
            collaboratorEmail.value = '';
        }
    });
};

const removeCollaborator = (collabId: number) => {
    router.delete(`/surveys/${props.survey.id}/collaborators/${collabId}`, {
        preserveScroll: true
    });
};
</script>

<template>
    <div class="max-w-3xl mx-auto w-full space-y-6">
        <Card>
            <CardHeader>
                <CardTitle>Pengaturan Formulir</CardTitle>
                <CardDescription>Atur cara survei ini merespons pengguna.</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
                <!-- Status Survey -->
                <div class="flex items-center justify-between border-b border-border pb-6">
                    <div class="space-y-0.5">
                        <Label class="text-base font-semibold">Status Survei</Label>
                        <p class="text-sm text-muted-foreground">Tentukan apakah survei ini aktif dan dapat menerima tanggapan.</p>
                    </div>
                    <div class="w-48">
                        <Select v-model="form.status">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih status" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="draft">Draft (Konsep)</SelectItem>
                                    <SelectItem value="published">Diterbitkan (Aktif)</SelectItem>
                                    <SelectItem value="closed">Ditutup</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Visibility -->
                <div class="flex items-center justify-between border-b border-border pb-6">
                    <div class="space-y-0.5">
                        <Label class="text-base font-semibold">Visibilitas</Label>
                        <p class="text-sm text-muted-foreground">Siapa yang dapat melihat dan mengisi survei ini.</p>
                    </div>
                    <div class="w-64">
                        <Select v-model="form.visibility">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih visibilitas" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem value="public">Publik</SelectItem>
                                    <SelectItem value="internal">Internal Pegawai (Wajib Login)</SelectItem>
                                    <SelectItem value="restricted">Khusus Channel Tertentu</SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Channel Selection (Only if restricted) -->
                <div v-if="form.visibility === 'restricted'" class="flex items-center justify-between border-b border-border pb-6">
                    <div class="space-y-0.5">
                        <Label class="text-base font-semibold">Target Channel</Label>
                        <p class="text-sm text-muted-foreground">Pilih channel spesifik untuk survei ini.</p>
                    </div>
                    <div class="w-64">
                        <Select v-model="form.channel_id">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih Channel" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectGroup>
                                    <SelectItem v-for="channel in channels" :key="channel.id" :value="channel.id.toString()">
                                        {{ channel.name }}
                                    </SelectItem>
                                </SelectGroup>
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                <!-- Anonymous Toggle -->
                <div class="flex items-center justify-between">
                    <div class="space-y-0.5">
                        <Label class="text-base">Kumpulkan Email (Wajib Login)</Label>
                        <p class="text-sm text-muted-foreground">Mewajibkan responden login sebelum mengisi formulir.</p>
                    </div>
                    <Switch v-model="form.requires_login" />
                </div>
                
                <!-- Limit 1 response -->
                <div class="flex items-center justify-between">
                    <div class="space-y-0.5">
                        <Label class="text-base">Batasi 1 tanggapan per pengguna</Label>
                        <p class="text-sm text-muted-foreground">Responden hanya dapat mengirimkan formulir satu kali.</p>
                    </div>
                    <Switch v-model="form.one_response_per_user" />
                </div>
                
                <!-- Edit response -->
                <div class="flex items-center justify-between">
                    <div class="space-y-0.5">
                        <Label class="text-base">Izinkan edit setelah mengirim</Label>
                        <p class="text-sm text-muted-foreground">Responden dapat mengubah jawaban mereka setelah submit.</p>
                    </div>
                    <Switch v-model="form.allow_edit_response" />
                </div>
            </CardContent>
        </Card>

        <!-- Periode Pengisian -->
        <Card>
            <CardHeader>
                <CardTitle>Periode Pengisian</CardTitle>
                <CardDescription>Tentukan kapan survei ini dapat diakses oleh responden.</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="space-y-2">
                        <Label class="font-semibold text-foreground">Mulai Pengisian</Label>
                        <Input 
                            type="datetime-local" 
                            v-model="form.starts_at"
                        />
                        <p class="text-xs text-muted-foreground">Kosongkan jika bisa diisi kapan saja.</p>
                    </div>
                    <div class="space-y-2">
                        <Label class="font-semibold text-foreground">Akhir Pengisian (Batas Waktu)</Label>
                        <Input 
                            type="datetime-local" 
                            v-model="form.ends_at"
                        />
                        <p class="text-xs text-muted-foreground">Kosongkan jika tidak ada batas waktu penutupan.</p>
                    </div>
                </div>
            </CardContent>
        </Card>

        <Card>
            <CardHeader>
                <CardTitle>Kelola Editor (Kolaborator)</CardTitle>
                <CardDescription>Editor dapat mengubah pertanyaan dan melihat semua jawaban survei ini.</CardDescription>
            </CardHeader>
            <CardContent class="space-y-6">
                <!-- Tambah Kolaborator -->
                <div class="space-y-2">
                    <Label class="font-semibold text-foreground">Undang Editor Baru</Label>
                    <div class="flex space-x-2">
                        <Input 
                            v-model="collaboratorEmail" 
                            type="email" 
                            placeholder="Email rekan kerja..." 
                            @keyup.enter="inviteCollaborator"
                        />
                        <Button variant="outline" @click="inviteCollaborator">
                            Undang
                        </Button>
                    </div>
                    
                    <div v-if="survey.collaborators && survey.collaborators.length > 0" class="mt-6 space-y-2 pt-4">
                        <Label class="font-semibold text-foreground block mb-3">Daftar Editor</Label>
                        <ul class="space-y-2">
                            <li v-for="collab in survey.collaborators" :key="collab.id" class="flex items-center justify-between text-sm bg-muted p-3 rounded-md border border-border">
                                <div>
                                    <p class="font-medium text-foreground">{{ collab.user?.name }}</p>
                                    <p class="text-muted-foreground text-xs">{{ collab.user?.email }}</p>
                                </div>
                                <Button variant="ghost" size="sm" class="text-destructive hover:text-destructive hover:bg-destructive/10" @click="removeCollaborator(collab.id)">
                                    <Trash2 class="w-4 h-4" />
                                </Button>
                            </li>
                        </ul>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>
</template>
