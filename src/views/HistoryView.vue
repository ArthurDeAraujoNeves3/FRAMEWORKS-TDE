<script setup lang="ts">
import {
  PhArrowClockwise,
  PhArrowRight,
  PhCaretDown,
  PhCheckCircle,
  PhEnvelopeSimple,
  PhHouseLine,
  PhPaperPlaneTilt,
  PhPencilSimple,
  PhPlusCircle,
  PhProhibit,
  PhTrash,
  PhUserCheck,
} from '@phosphor-icons/vue'
import { onMounted, reactive, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AvatarInitials from '@/components/ui/AvatarInitials.vue'
import FilterTabs from '@/components/ui/FilterTabs.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import TableState from '@/components/ui/TableState.vue'
import { api, errorMessage } from '@/lib/api'
import { formatDate, formatShortDate, initials, toIsoDate } from '@/lib/format'
import { toast } from '@/lib/toast'
import type { ActivityAction, ActivityLog, PaginationMeta } from '@/types'

const PER_PAGE = 15

type SubjectType = '' | 'account' | 'family'

const logs = ref<ActivityLog[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: PER_PAGE, total: 0, from: null, to: null })
const loading = ref(true)
const filters = reactive({ search: '', type: '' as SubjectType, action: '' as ActivityAction | '', page: 1 })

const tabs = [
  { value: '', label: 'Tudo' },
  { value: 'family', label: 'Famílias e presenças' },
  { value: 'account', label: 'Contas' },
]

/** Ícone, cor e grupo de cada tipo de alteração. */
const ACTIONS: Record<ActivityAction, { label: string; icon: unknown; tone: string; type: 'account' | 'family' }> = {
  attendance_recorded: { label: 'Presença registrada', icon: PhUserCheck, tone: 'bg-success-soft text-success', type: 'family' },
  attendance_updated: { label: 'Presença alterada', icon: PhPencilSimple, tone: 'bg-warning-soft text-warning', type: 'family' },
  family_created: { label: 'Família cadastrada', icon: PhPlusCircle, tone: 'bg-info-soft text-info', type: 'family' },
  family_updated: { label: 'Família alterada', icon: PhPencilSimple, tone: 'bg-warning-soft text-warning', type: 'family' },
  family_reactivated: { label: 'Família reativada', icon: PhArrowClockwise, tone: 'bg-success-soft text-success', type: 'family' },
  family_deleted: { label: 'Família excluída', icon: PhTrash, tone: 'bg-danger-soft text-danger', type: 'family' },
  invited: { label: 'Convite enviado', icon: PhEnvelopeSimple, tone: 'bg-info-soft text-info', type: 'account' },
  invite_resent: { label: 'Convite reenviado', icon: PhPaperPlaneTilt, tone: 'bg-info-soft text-info', type: 'account' },
  invite_accepted: { label: 'Convite aceito', icon: PhCheckCircle, tone: 'bg-success-soft text-success', type: 'account' },
  updated: { label: 'Conta alterada', icon: PhPencilSimple, tone: 'bg-warning-soft text-warning', type: 'account' },
  deactivated: { label: 'Acesso desativado', icon: PhProhibit, tone: 'bg-danger-soft text-danger', type: 'account' },
  activated: { label: 'Acesso reativado', icon: PhArrowClockwise, tone: 'bg-success-soft text-success', type: 'account' },
}

const actionOptions = (type: SubjectType) =>
  (Object.entries(ACTIONS) as [ActivityAction, (typeof ACTIONS)[ActivityAction]][]).filter(([, item]) => !type || item.type === type)

const FIELD_LABELS: Record<string, string> = {
  // contas
  name: 'Nome',
  email: 'E-mail',
  position: 'Função',
  unit: 'Unidade',
  status: 'Status',
  // famílias
  responsible: 'Responsável',
  phone: 'Telefone',
  cep: 'CEP',
  city: 'Cidade',
  street: 'Rua',
  number: 'Número',
  neighborhood: 'Bairro',
  reference: 'Referência',
  members: 'Membros',
  // presenças
  date: 'Encontro',
  present: 'Presentes',
  note: 'Observação',
}

const STATUS_LABELS: Record<string, string> = {
  active: 'Ativo',
  pending: 'Convite pendente',
  inactive: 'Inativo',
  risk: 'Risco de evasão',
}

function fieldValue(field: string, value: string | null): string {
  if (value === null || value === '') return '—'
  if (field === 'status') return STATUS_LABELS[value] ?? value
  if (field === 'date') return formatDate(value)
  return value
}

/** "17 nov 2026, 20:15" */
function when(value: string): string {
  const date = new Date(value)
  const time = date.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })
  return `${formatShortDate(toIsoDate(date))}, ${time}`
}

function actorText(log: ActivityLog): string {
  if (!log.actor) return 'Sistema'
  if (log.subject.type === 'account' && log.actor.id !== null && log.actor.id === log.subject.id) return 'A própria pessoa'
  return log.actor.name
}

async function load() {
  loading.value = true
  try {
    const { data } = await api.get<{ data: ActivityLog[]; meta: PaginationMeta }>('/activity-logs', {
      params: {
        search: filters.search || undefined,
        type: filters.type || undefined,
        action: filters.action || undefined,
        page: filters.page,
        per_page: PER_PAGE,
      },
    })
    logs.value = data.data
    meta.value = data.meta
  } catch (error) {
    toast.error(errorMessage(error, 'Não foi possível carregar o histórico.'))
  } finally {
    loading.value = false
  }
}

function search() {
  filters.page = 1
  load()
}

function goTo(page: number) {
  filters.page = page
  load()
}

watch(
  () => filters.type,
  (type) => {
    // Se o tipo de alteração escolhido não pertence à aba, limpa o filtro
    if (filters.action && type && ACTIONS[filters.action].type !== type) filters.action = ''
    search()
  },
)
watch(() => filters.action, search)

onMounted(load)
</script>

<template>
  <h1 class="mt-3 text-2xl font-bold">Histórico de alterações</h1>
  <p class="mt-1 text-[13px] text-muted">Tudo o que foi alterado no sistema — presenças, famílias e contas —, com o que mudou e quem fez.</p>

  <section class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-end">
    <div class="flex flex-1 gap-2 lg:max-w-md">
      <SearchInput v-model="filters.search" placeholder="Pesquisar por família, conta ou quem fez" @submit="search" />
      <AppButton @click="search">Pesquisar</AppButton>
    </div>
    <div class="relative">
      <select
        v-model="filters.action"
        aria-label="Filtrar por tipo de alteração"
        class="h-10 w-full appearance-none rounded-full border border-line bg-white pr-9 pl-4 text-[13px] text-ink-soft focus:outline-none lg:w-60"
      >
        <option value="">Todos os tipos</option>
        <option v-for="[key, item] in actionOptions(filters.type)" :key="key" :value="key">{{ item.label }}</option>
      </select>
      <PhCaretDown :size="14" class="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-muted" />
    </div>
  </section>

  <FilterTabs v-model="filters.type" :tabs="tabs" class="mt-4" />

  <section class="mt-4 overflow-hidden rounded-xl border border-line">
    <div class="overflow-x-auto">
      <table class="w-full min-w-[1000px] text-left text-sm">
        <thead class="bg-surface">
          <tr class="table-head">
            <th class="px-4 py-3 font-medium">Quando</th>
            <th class="px-4 py-3 font-medium">Registro</th>
            <th class="px-4 py-3 font-medium">Alteração</th>
            <th class="px-4 py-3 font-medium">O que mudou</th>
            <th class="px-4 py-3 font-medium">Feito por</th>
          </tr>
        </thead>
        <tbody>
          <TableState :loading="loading" :empty="!logs.length" :colspan="5" empty-text="Nenhuma alteração registrada." />
          <template v-if="!loading">
            <tr v-for="log in logs" :key="log.id" class="border-t border-line align-top">
              <td class="px-4 py-3 whitespace-nowrap text-ink-soft">{{ when(log.created_at) }}</td>
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <span
                    v-if="log.subject.type === 'family'"
                    class="grid size-9 shrink-0 place-items-center rounded-full bg-surface text-ink-soft"
                    aria-hidden="true"
                  >
                    <PhHouseLine :size="18" weight="fill" />
                  </span>
                  <AvatarInitials v-else :text="initials(log.subject.name)" />
                  <div class="min-w-0">
                    <p class="truncate font-display font-medium">{{ log.subject.name }}</p>
                    <p class="truncate text-xs text-muted">{{ log.subject.detail }}</p>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3">
                <span
                  class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-xs font-medium whitespace-nowrap"
                  :class="ACTIONS[log.action].tone"
                >
                  <component :is="ACTIONS[log.action].icon" :size="14" weight="bold" />
                  {{ log.action_label }}
                </span>
              </td>
              <td class="px-4 py-3">
                <ul v-if="log.changes" class="flex flex-col gap-1">
                  <li v-for="(change, field) in log.changes" :key="field" class="flex flex-wrap items-center gap-1.5 text-[13px]">
                    <span class="text-muted">{{ FIELD_LABELS[field] ?? field }}:</span>
                    <!-- Valor novo sem "antes" (cadastro) ou que não mudou (data do encontro) aparece sozinho -->
                    <template v-if="change.from !== null && change.from !== change.to">
                      <span class="text-muted line-through">{{ fieldValue(String(field), change.from) }}</span>
                      <PhArrowRight :size="12" class="text-muted" />
                    </template>
                    <span class="font-medium">{{ fieldValue(String(field), change.to) }}</span>
                  </li>
                </ul>
                <span v-else class="text-muted">—</span>
              </td>
              <td class="px-4 py-3">
                <p class="font-medium" :class="!log.actor && 'text-muted'">{{ actorText(log) }}</p>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <div class="border-t border-line">
      <PaginationBar :meta="meta" noun="alterações" @change="goTo" />
    </div>
  </section>
</template>
