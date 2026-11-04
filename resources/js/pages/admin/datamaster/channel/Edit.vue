<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, useForm } from '@inertiajs/vue3'

type Role = {
  id: number
  name: string
}

type Channel = {
  id: number
  name: string
  slug: string
  description: string | null
  color: string
  roles?: Role[]
}

const props = defineProps<{
  channel: Channel
  roles: Role[]
}>()

const form = useForm({
  name: props.channel.name,
  description: props.channel.description || '',
  color: props.channel.color,
  roles: props.channel.roles?.map(r => r.id) || [] as number[]
})

const submitForm = () => {
  form.put(`/admin/channels/${props.channel.id}`)
}
</script>

<template>
  <Head title="Edit Saluran" />

  <AppLayout>
    <div class="flex h-full flex-1 flex-col gap-4 p-4 md:p-6 bg-background text-foreground">
      <div class="flex flex-col gap-2 md:flex-row md:items-center md:justify-between">
        <div>
          <h1 class="text-2xl font-semibold tracking-tight">Edit Saluran</h1>
          <p class="text-sm text-muted-foreground">Perbarui data saluran komunikasi.</p>
        </div>

        <Link
          href="/admin/channels"
          class="inline-flex items-center justify-center rounded-md border border-input bg-background px-4 py-2 text-sm font-medium transition-colors hover:bg-accent hover:text-accent-foreground"
        >
          Kembali
        </Link>
      </div>

      <div class="rounded-xl border border-border bg-card text-card-foreground shadow-sm">
        <form @submit.prevent="submitForm" class="p-6 space-y-6">
          <div class="grid gap-6 md:grid-cols-2">
            
            <div class="md:col-span-2 space-y-2">
              <label class="text-sm font-medium leading-none">Nama Saluran</label>
              <input
                v-model="form.name"
                type="text"
                required
                class="flex h-10 w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50"
                placeholder="Contoh: Info IT, Casual Chat"
              />
              <div v-if="form.errors.name" class="text-sm font-medium text-destructive">{{ form.errors.name }}</div>
            </div>

            <div class="md:col-span-2 space-y-2">
              <label class="text-sm font-medium leading-none">Deskripsi</label>
              <textarea
                v-model="form.description"
                rows="3"
                class="flex min-h-[80px] w-full rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50"
                placeholder="Deskripsi singkat mengenai saluran..."
              ></textarea>
              <div v-if="form.errors.description" class="text-sm font-medium text-destructive">{{ form.errors.description }}</div>
            </div>

            <div class="md:col-span-2 space-y-2">
              <label class="text-sm font-medium leading-none">Warna Label</label>
              <div class="flex items-center gap-3">
                <input
                  v-model="form.color"
                  type="color"
                  class="w-10 h-10 border border-input rounded-md cursor-pointer bg-transparent"
                />
                <input
                  v-model="form.color"
                  type="text"
                  required
                  maxlength="7"
                  class="flex h-10 w-full flex-1 rounded-md border border-input bg-background px-3 py-2 text-sm ring-offset-background focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring disabled:opacity-50 uppercase"
                  placeholder="#HEXCOLOR"
                />
              </div>
              <div v-if="form.errors.color" class="text-sm font-medium text-destructive">{{ form.errors.color }}</div>
            </div>

            <div class="md:col-span-2 space-y-2">
              <div class="flex items-center justify-between">
                <label class="text-sm font-medium leading-none">Roles yang Diizinkan</label>
                <label class="flex items-center space-x-2 cursor-pointer text-sm font-medium text-primary hover:underline">
                  <input 
                    type="checkbox" 
                    :checked="form.roles.length === roles.length && roles.length > 0"
                    :indeterminate.prop="form.roles.length > 0 && form.roles.length < roles.length"
                    @change="(e) => form.roles = e.target.checked ? roles.map(r => r.id) : []"
                    class="h-4 w-4 rounded border-primary text-primary shadow focus:ring-primary"
                  >
                  <span>Pilih Semua</span>
                </label>
              </div>
              <div class="grid grid-cols-2 md:grid-cols-3 gap-2 mt-2">
                <label v-for="role in roles" :key="role.id" class="flex items-center space-x-2 cursor-pointer text-sm">
                  <input 
                    type="checkbox" 
                    :value="role.id" 
                    v-model="form.roles"
                    class="h-4 w-4 rounded border-primary text-primary shadow focus:ring-primary"
                  >
                  <span class="text-foreground">{{ role.name }}</span>
                </label>
              </div>
              <div v-if="form.errors.roles" class="text-sm font-medium text-destructive">{{ form.errors.roles }}</div>
            </div>

          </div>

          <div class="flex justify-end pt-4 border-t mt-6">
            <button
              type="submit"
              :disabled="form.processing"
              class="inline-flex items-center justify-center rounded-md bg-primary px-8 py-2 text-sm font-medium text-primary-foreground shadow hover:bg-primary/90 disabled:opacity-50 cursor-pointer"
            >
              Simpan Perubahan
            </button>
          </div>
        </form>
      </div>
    </div>
  </AppLayout>
</template>
