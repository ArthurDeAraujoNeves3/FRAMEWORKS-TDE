<script setup lang="ts">
import { PhCaretRight, PhQrCode, PhUser } from '@phosphor-icons/vue'
import { computed, onMounted, ref } from 'vue'
import AttendanceSummary from '@/components/attendance/AttendanceSummary.vue'
import FamilyDrawer from '@/components/families/FamilyDrawer.vue'
import FamilyQrModal from '@/components/families/FamilyQrModal.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AvatarInitials from '@/components/ui/AvatarInitials.vue'
import FilterTabs from '@/components/ui/FilterTabs.vue'
import IconButton from '@/components/ui/IconButton.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import TableState from '@/components/ui/TableState.vue'
import { familyLink } from '@/composables/useFamilyLink'
import { useFamilyList } from '@/composables/useFamilyList'
import { familyInitials, formatShortDate, plural } from '@/lib/format'
import type { Family } from '@/types'

const { families, counts, meta, loading, filters, load, search, goTo } = useFamilyList(10, { withAttendance: true })

const drawerTarget = ref<'new' | number | null>(null)
const qrFamily = ref<Family | null>(null)

const tabs = computed(() => [
  { value: '', label: 'Todas', count: counts.value.all },
  { value: 'active', label: 'Ativas', count: counts.value.active },
  { value: 'risk', label: 'Em risco', count: counts.value.risk },
  { value: 'inactive', label: 'Inativas', count: counts.value.inactive },
])

onMounted(load)
</script>

<template>
  <h1 class="mt-3 text-2xl font-bold">Famílias</h1>

  <section class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-end">
    <div class="flex flex-1 gap-2 lg:max-w-md">
      <SearchInput v-model="filters.search" placeholder="Pesquisar por família" @submit="search" />
      <AppButton @click="search">Pesquisar</AppButton>
    </div>
    <AppButton class="lg:ml-4" @click="drawerTarget = 'new'">Registrar nova família</AppButton>
  </section>

  <FilterTabs v-model="filters.status" :tabs="tabs" class="mt-4" />

  <section class="mt-4 overflow-hidden rounded-xl border border-line">
    <div class="overflow-x-auto">
      <table class="w-full min-w-[1000px] text-left text-sm">
        <thead class="bg-surface">
          <tr class="table-head">
            <th class="px-4 py-3 font-medium">ID</th>
            <th class="px-4 py-3 font-medium">Família</th>
            <th class="px-4 py-3 font-medium">Membros</th>
            <th class="px-4 py-3 font-medium">Bairro / Cidade</th>
            <th class="px-4 py-3 font-medium">Status</th>
            <th class="px-4 py-3 font-medium"><span class="sr-only">Presentes no último encontro</span></th>
            <th class="px-4 py-3 font-medium">Cadastrada em</th>
            <th class="px-4 py-3 text-right font-medium">Ações</th>
          </tr>
        </thead>
        <tbody>
          <TableState :loading="loading" :empty="!families.length" :colspan="8" empty-text="Nenhuma família encontrada." />
          <template v-if="!loading">
            <tr v-for="family in families" :key="family.id" class="border-t border-line">
              <td class="px-4 py-3 text-muted">{{ family.code }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <AvatarInitials :text="familyInitials(family.name)" />
                  <div class="min-w-0">
                    <p class="truncate font-display font-medium">{{ family.name }}</p>
                    <p class="truncate text-xs text-muted">Resp.: {{ family.responsible?.name ?? '—' }}</p>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3">{{ plural(family.members_count ?? 0, 'pessoa', 'pessoas') }}</td>
              <td class="px-4 py-3">
                <p>{{ family.neighborhood }}</p>
                <p class="text-xs text-muted">{{ family.city }}</p>
              </td>
              <td class="px-4 py-3"><StatusBadge :status="family.status" /></td>
              <td class="px-4 py-3"><AttendanceSummary :attendance="family.last_attendance" avatars-only /></td>
              <td class="px-4 py-3 whitespace-nowrap">{{ formatShortDate(family.created_at) }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center justify-end gap-2">
                  <IconButton label="Editar família e membros" @click="drawerTarget = family.id">
                    <PhUser :size="16" weight="fill" />
                  </IconButton>
                  <IconButton label="QR code da família" @click="qrFamily = family">
                    <PhQrCode :size="16" weight="fill" />
                  </IconButton>
                  <a
                    :href="familyLink(family)"
                    target="_blank"
                    rel="noopener"
                    aria-label="Ver página de frequência da família"
                    title="Ver página de frequência da família"
                    class="grid size-8 place-items-center rounded-lg border border-line hover:bg-surface"
                  >
                    <PhCaretRight :size="14" />
                  </a>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <div class="border-t border-line">
      <PaginationBar :meta="meta" noun="famílias" @change="goTo" />
    </div>
  </section>

  <FamilyDrawer :target="drawerTarget" @close="drawerTarget = null" @saved="load" />
  <FamilyQrModal :family="qrFamily" @close="qrFamily = null" />
</template>
