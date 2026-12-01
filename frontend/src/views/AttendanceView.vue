<script setup lang="ts">
import { PhCaretDown, PhQrCode, PhShareNetwork } from '@phosphor-icons/vue'
import { onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import AttendanceModal from '@/components/attendance/AttendanceModal.vue'
import AttendanceSummary from '@/components/attendance/AttendanceSummary.vue'
import ReportDrawer from '@/components/attendance/ReportDrawer.vue'
import FamilyQrModal from '@/components/families/FamilyQrModal.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AvatarInitials from '@/components/ui/AvatarInitials.vue'
import IconButton from '@/components/ui/IconButton.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import TableState from '@/components/ui/TableState.vue'
import { shareFamilyLink } from '@/composables/useFamilyLink'
import { useFamilyList } from '@/composables/useFamilyList'
import { api, errorMessage } from '@/lib/api'
import { currentMonthName, familyInitials, formatPhone, formatShortDate, plural } from '@/lib/format'
import { toast } from '@/lib/toast'
import type { Dashboard, Family } from '@/types'

const { families, meta, loading, filters, load, search, goTo } = useFamilyList(10, { withAttendance: true })

const dashboard = ref<Dashboard | null>(null)
const attendanceFamily = ref<Family | null>(null)
const qrFamily = ref<Family | null>(null)
const reportOpen = ref(false)
const reactivating = ref<number | null>(null)

async function loadDashboard() {
  try {
    const { data } = await api.get<{ data: Dashboard }>('/dashboard')
    dashboard.value = data.data
  } catch {
    // os cards ficam vazios; a tabela continua funcionando
  }
}

function lastUpdateText(value: string | null): string {
  if (!value) return 'Nenhuma presença registrada ainda'
  const date = new Date(value)
  const isToday = date.toDateString() === new Date().toDateString()
  const time = date.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })
  return isToday ? `Atualizado hoje às ${time}` : `Atualizado em ${date.toLocaleDateString('pt-BR')}`
}

async function reactivate(family: Family) {
  reactivating.value = family.id
  try {
    await api.post(`/families/${family.id}/reactivate`)
    toast.success(`${family.name} reativada.`)
    await Promise.all([load(), loadDashboard()])
  } catch (error) {
    toast.error(errorMessage(error))
  } finally {
    reactivating.value = null
  }
}

function onSaved() {
  load()
  loadDashboard()
}

const route = useRoute()

onMounted(() => {
  // Vindo de uma notificação: já abre filtrado pela família (?busca=código)
  if (typeof route.query.busca === 'string') filters.search = route.query.busca
  load()
  loadDashboard()
})
</script>

<template>
  <h1 class="mt-3 text-2xl font-bold">Frequência</h1>

  <section class="mt-5 grid grid-cols-2 gap-3 xl:grid-cols-4 xl:gap-4">
    <StatCard
      label="Famílias ativas"
      :value="dashboard?.active_families ?? 0"
      :loading="!dashboard"
      :hint="dashboard ? `+${dashboard.new_families_this_month} cadastradas este mês` : ''"
      hint-tone="success"
    />
    <StatCard
      :label="`Presenças em ${currentMonthName()}`"
      :value="dashboard?.presences_this_month ?? 0"
      :loading="!dashboard"
      :hint="dashboard ? lastUpdateText(dashboard.last_update) : ''"
    />
    <StatCard
      label="Em risco de evasão"
      :value="dashboard?.risk_families ?? 0"
      :loading="!dashboard"
      :hint="dashboard ? `Sem presença há mais de ${dashboard.risk_after_days} dias` : ''"
      hint-tone="warning"
    />
    <StatCard
      label="Famílias inativas"
      :value="dashboard?.inactive_families ?? 0"
      :loading="!dashboard"
      :hint="dashboard ? `Sem presença há mais de ${Math.round(dashboard.inactive_after_days / 30)} meses` : ''"
    />
  </section>

  <section class="mt-6 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-end">
    <div class="flex flex-1 gap-2 lg:max-w-md">
      <SearchInput v-model="filters.search" placeholder="Pesquisar por família" @submit="search" />
      <AppButton @click="search">Pesquisar</AppButton>
    </div>
    <div class="flex gap-2">
      <div class="relative flex-1 lg:flex-none">
        <select
          v-model="filters.status"
          aria-label="Filtrar por status"
          class="h-10 w-full appearance-none rounded-full border border-line bg-white pr-9 pl-4 text-[13px] text-ink-soft focus:outline-none"
        >
          <option value="">Filtrar por status</option>
          <option value="active">Ativas</option>
          <option value="risk">Em risco</option>
          <option value="inactive">Inativas</option>
        </select>
        <PhCaretDown :size="14" class="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-muted" />
      </div>
      <AppButton @click="reportOpen = true">Gerar relatório</AppButton>
    </div>
  </section>

  <section class="mt-4 overflow-hidden rounded-xl border border-line">
    <div class="overflow-x-auto">
      <table class="w-full min-w-[1120px] text-left text-sm">
        <thead class="bg-surface">
          <tr class="table-head">
            <th class="px-4 py-3 font-medium">ID</th>
            <th class="px-4 py-3 font-medium">Família</th>
            <th class="px-4 py-3 font-medium">Status</th>
            <th class="px-4 py-3 font-medium">Telefone</th>
            <th class="px-4 py-3 font-medium">Endereço</th>
            <th class="px-4 py-3 font-medium">Última presença</th>
            <th class="px-4 py-3 font-medium">Presentes no último encontro</th>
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
                    <p class="text-xs text-muted">{{ plural(family.members_count ?? 0, 'membro', 'membros') }}</p>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3"><StatusBadge :status="family.status" /></td>
              <td class="px-4 py-3 whitespace-nowrap">{{ formatPhone(family.responsible?.phone) || '—' }}</td>
              <td class="px-4 py-3">
                <p>{{ family.street }}, nº {{ family.number }}</p>
                <p class="text-xs text-muted">{{ family.neighborhood }}</p>
              </td>
              <td class="px-4 py-3 whitespace-nowrap" :class="family.status !== 'active' && 'text-muted'">
                {{ formatShortDate(family.last_attendance_on) }}
              </td>
              <td class="px-4 py-3">
                <AttendanceSummary :attendance="family.last_attendance" />
              </td>
              <td class="px-4 py-3">
                <div class="flex items-center justify-end gap-2">
                  <AppButton
                    v-if="family.status === 'inactive'"
                    size="sm"
                    variant="muted"
                    :loading="reactivating === family.id"
                    @click="reactivate(family)"
                  >
                    Reativar
                  </AppButton>
                  <AppButton v-else size="sm" @click="attendanceFamily = family">Marcar presença</AppButton>
                  <IconButton label="QR code da família" @click="qrFamily = family"><PhQrCode :size="16" weight="fill" /></IconButton>
                  <IconButton label="Compartilhar link da família" @click="shareFamilyLink(family)">
                    <PhShareNetwork :size="16" weight="fill" />
                  </IconButton>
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

  <AttendanceModal :family="attendanceFamily" @close="attendanceFamily = null" @saved="onSaved" />
  <FamilyQrModal :family="qrFamily" @close="qrFamily = null" />
  <ReportDrawer :open="reportOpen" @close="reportOpen = false" />
</template>
