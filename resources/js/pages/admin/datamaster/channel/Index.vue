<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, Link, router, usePage, useForm } from '@inertiajs/vue3'
import { ref, watch } from 'vue'
import { debounce } from 'lodash'
import { Search, X } from 'lucide-vue-next'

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
type PaginationLink = { url: string | null; label: string; active: boolean }

const props = defineProps<{
  channelsData: {
    data: Channel[]
    links: PaginationLink[]
    from: number
    to: number
    total: number
  }
  roles: Role[]
  filters: {
    search?: string
  }
}>()

const page = usePage()
const search = ref(props.filters.search || '')

watch(
  search,
  debounce((newSearch: string) => {
    const params = new URLSearchParams()
    if (newSearch) params.append('search', newSearch)
    
    router.get(window.location.pathname, Object.fromEntries(params), {
      preserveState: true,
      preserveScroll: true,
      replace: true
    })
  }, 300)
)

const destroyChannel = (id: number) => {
  if (!confirm('Apakah Anda yakin ingin menghapus saluran ini? Semua postingan di dalam saluran ini juga akan terhapus.')) return
  router.delete(`/admin/channels/${id}`)
}
</script>

<template>
  <Head title="Manajemen Saluran" />

  <AppLayout>
    <div class="flex h-full flex-1 flex-col gap-6 p-4 md:p-6 bg-background text-foreground">
      <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
        <div>
          <h1 class="text-2xl font-bold tracking-tight text-foreground">Manajemen Saluran</h1>
          <p class="text-sm text-muted-foreground">Kelola saluran (channels) untuk timeline dan feed umum.</p>
        </div>

        <Link
          href="/admin/channels/create"
          class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-primary-foreground shadow-sm hover:hover:bg-primary/90 transition-colors border-none cursor-pointer"
        >
          + Tambah Saluran
        </Link>
      </div>

      <div
        v-if="page.props.flash?.success"
        class="rounded-lg border border-emerald-500/20 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-400 select-none"
      >
        {{ page.props.flash.success }}
      </div>

      <div class="grid gap-3 md:grid-cols-4">
        <div class="relative col-span-1 md:col-span-2">
          <Search class="absolute left-3 top-1/2 -translate-y-1/2 text-muted-foreground size-5" />
          <input
            v-model="search"
            type="text"
            placeholder="Cari saluran..."
            class="flex h-10 w-full rounded-lg border border-input bg-background pl-10 pr-3 py-2 text-sm text-foreground focus:outline-none focus:border-primary"
          />
        </div>
      </div>

      <div class="rounded-xl border border-border bg-card text-foreground shadow-sm overflow-hidden">
        <div class="relative w-full overflow-auto">
          <table class="w-full caption-bottom text-sm border-collapse">
            <thead class="bg-muted border-b border-border">
              <tr>
                <th class="h-12 px-4 text-left align-middle font-semibold text-muted-foreground">Warna</th>
                <th class="h-12 px-4 text-left align-middle font-semibold text-muted-foreground">Nama Saluran</th>
                <th class="h-12 px-4 text-left align-middle font-semibold text-muted-foreground">Deskripsi</th>
                <th class="h-12 px-4 text-left align-middle font-semibold text-muted-foreground">Roles</th>
                <th class="h-12 px-4 text-right align-middle font-semibold text-muted-foreground">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-outline-variant">
              <tr
                v-for="ch in channelsData.data"
                :key="ch.id"
                class="hover:bg-background transition-colors"
              >
                <td class="p-4 align-middle">
                  <div class="w-6 h-6 rounded-full border border-border" :style="{ backgroundColor: ch.color }"></div>
                </td>
                <td class="p-4 align-middle">
                  <div class="font-bold text-foreground">{{ ch.name }}</div>
                  <div class="text-xs text-muted-foreground">Slug: {{ ch.slug }}</div>
                </td>
                <td class="p-4 align-middle text-muted-foreground">
                  {{ ch.description || '-' }}
                </td>
                <td class="p-4 align-middle">
                  <div class="flex flex-wrap gap-1">
                    <span v-for="role in ch.roles" :key="role.id" class="px-2 py-0.5 bg-muted text-foreground text-xs rounded border border-border">
                      {{ role.name }}
                    </span>
                    <span v-if="!ch.roles || ch.roles.length === 0" class="text-xs text-muted-foreground">-</span>
                  </div>
                </td>
                <td class="p-4 text-right align-middle">
                  <div class="flex justify-end gap-2">
                    <Link
                      :href="`/admin/channels/${ch.id}/edit`"
                      class="inline-flex items-center justify-center rounded-lg border border-input bg-transparent hover:bg-accent transition-colors h-9 px-4 text-xs font-semibold text-foreground cursor-pointer"
                    >
                      Edit
                    </Link>
                    <button
                      type="button"
                      @click="destroyChannel(ch.id)"
                      class="inline-flex items-center justify-center rounded-lg bg-destructive hover:bg-red-700 text-destructive-foreground transition-colors h-9 px-4 text-xs font-semibold border-none cursor-pointer"
                    >
                      Hapus
                    </button>
                  </div>
                </td>
              </tr>
              <tr v-if="!channelsData.data.length">
                <td colspan="4" class="p-8 text-center text-muted-foreground select-none">
                  Tidak ada saluran ditemukan.
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div v-if="channelsData.links.length > 3" class="flex items-center justify-between mt-2 select-none">
        <div class="text-sm text-muted-foreground">
          Menampilkan {{ channelsData.from ?? 0 }} sampai {{ channelsData.to ?? 0 }} dari {{ channelsData.total }} data
        </div>
        <div class="flex gap-1">
          <template v-for="(link, key) in channelsData.links" :key="key">
            <div
              v-if="link.url === null"
              class="px-3 py-1.5 text-sm text-outline border border-transparent"
              v-html="link.label"
            />
            <Link
              v-else
              :href="link.url"
              preserve-state 
              preserve-scroll
              class="px-3 py-1.5 text-sm rounded-lg border transition-colors cursor-pointer"
              :class="link.active
                ? 'bg-primary text-primary-foreground border-primary font-semibold'
                : 'border-input bg-muted hover:bg-accent text-foreground'"
              v-html="link.label"
            />
          </template>
        </div>
      </div>
    </div>
  </AppLayout>
</template>
