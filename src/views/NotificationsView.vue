<script setup lang="ts">
import {
  PhArrowRight,
  PhBellSimpleSlash,
  PhCaretDown,
  PhCheck,
  PhCheckCircle,
  PhEnvelopeSimple,
  PhUserMinus,
  PhWarning,
  PhWarningOctagon,
} from '@phosphor-icons/vue'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import FilterTabs from '@/components/ui/FilterTabs.vue'
import PaginationBar from '@/components/ui/PaginationBar.vue'
import { api, errorMessage } from '@/lib/api'
import { formatLastAccess } from '@/lib/format'
import { unreadNotifications } from '@/lib/notifications'
import { useSession } from '@/lib/session'
import { toast } from '@/lib/toast'
import type { AlertType, AppNotification, PaginationMeta } from '@/types'

const PER_PAGE = 20

type Status = 'open' | 'unread' | 'resolved' | 'all'

const { isCoordinator } = useSession()
const notifications = ref<AppNotification[]>([])
const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: PER_PAGE, total: 0, from: null, to: null })
const loading = ref(true)
const markingAll = ref(false)
const filters = reactive({ status: 'open' as Status, type: '' as AlertType | '', page: 1 })

const tabs = computed(() => [
  { value: 'open', label: 'Em aberto' },
  { value: 'unread', label: 'Não lidas', count: unreadNotifications.value },
  { value: 'resolved', label: 'Resolvidas' },
  { value: 'all', label: 'Todas' },
])

/** Ícone e tipo de cada notificação; as de convite só aparecem para a coordenação. */
const TYPES: Record<AlertType, { label: string; icon: unknown; coordinatorOnly?: boolean }> = {
  absence_streak: { label: 'Faltas seguidas', icon: PhUserMinus },
  family_risk: { label: 'Risco de evasão', icon: PhWarning },
  family_inactive: { label: 'Família inativa', icon: PhWarningOctagon },
  invite_pending: { label: 'Convite pendente', icon: PhEnvelopeSimple, coordinatorOnly: true },
  invite_accepted: { label: 'Convite aceito', icon: PhCheckCircle, coordinatorOnly: true },
}

const typeOptions = computed(() =>
  (Object.entries(TYPES) as [AlertType, (typeof TYPES)[AlertType]][]).filter(([, t]) => !t.coordinatorOnly || isCoordinator.value),
)

const SEVERITY: Record<AppNotification['severity'], { icon: string; border: string }> = {
  danger: { icon: 'bg-danger-soft text-danger', border: 'border-l-danger' },
  warning: { icon: 'bg-warning-soft text-warning', border: 'border-l-warning-bar' },
  info: { icon: 'bg-info-soft text-info', border: 'border-l-info' },
}

const EMPTY_TEXT: Record<Status, string> = {
  open: 'Tudo em dia! Nenhuma notificação em aberto.',
  unread: 'Você já leu todas as notificações.',
  resolved: 'Nenhuma notificação resolvida ainda.',
  all: 'Nenhuma notificação por aqui.',
}

/** Para onde a notificação leva: a família na tela de Frequência ou a tela de administradores. */
function actionFor(item: AppNotification): { to: string | { path: string; query: Record<string, string> }; label: string } | null {
  if (item.family) return { to: { path: '/frequencia', query: { busca: item.family.code } }, label: 'Ver na frequência' }
  if (item.type === 'invite_pending') return { to: '/administradores', label: 'Ver convites' }
  return null
}

async function load() {
  loading.value = true
  try {
    const { data } = await api.get<{ data: AppNotification[]; meta: PaginationMeta; unread: number }>('/notifications', {
      params: { status: filters.status, type: filters.type || undefined, page: filters.page, per_page: PER_PAGE },
    })
    notifications.value = data.data
    meta.value = data.meta
    unreadNotifications.value = data.unread
  } catch (error) {
    toast.error(errorMessage(error, 'Não foi possível carregar as notificações.'))
  } finally {
    loading.value = false
  }
}

async function markRead(item: AppNotification) {
  if (item.is_read) return
  try {
    const { data } = await api.post<{ unread: number }>(`/notifications/${item.id}/read`)
    item.is_read = true
    unreadNotifications.value = data.unread
    if (filters.status === 'unread') notifications.value = notifications.value.filter((n) => n.id !== item.id)
  } catch (error) {
    toast.error(errorMessage(error))
  }
}

async function markAllRead() {
  markingAll.value = true
  try {
    await api.post('/notifications/read-all')
    unreadNotifications.value = 0
    toast.success('Todas as notificações foram marcadas como lidas.')
    await load()
  } catch (error) {
    toast.error(errorMessage(error))
  } finally {
    markingAll.value = false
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

watch(() => [filters.status, filters.type], search)

onMounted(load)
</script>

<template>
  <div class="mt-3 flex flex-wrap items-end justify-between gap-3">
    <div>
      <h1 class="text-2xl font-bold">Notificações</h1>
      <p class="mt-1 text-[13px] text-muted">Avisos automáticos sobre faltas, risco de evasão e convites que precisam de atenção.</p>
    </div>
    <AppButton v-if="unreadNotifications > 0" variant="ghost" :loading="markingAll" @click="markAllRead">
      <PhCheck :size="16" weight="bold" />
      Marcar todas como lidas
    </AppButton>
  </div>

  <section class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
    <FilterTabs v-model="filters.status" :tabs="tabs" />
    <div class="relative">
      <select
        v-model="filters.type"
        aria-label="Filtrar por tipo de notificação"
        class="h-10 w-full appearance-none rounded-full border border-line bg-white pr-9 pl-4 text-[13px] text-ink-soft focus:outline-none lg:w-56"
      >
        <option value="">Todos os tipos</option>
        <option v-for="[key, item] in typeOptions" :key="key" :value="key">{{ item.label }}</option>
      </select>
      <PhCaretDown :size="14" class="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-muted" />
    </div>
  </section>

  <section class="mt-4">
    <div v-if="loading" class="flex flex-col gap-3" aria-busy="true">
      <div v-for="i in 3" :key="i" class="h-24 animate-pulse rounded-xl bg-surface" />
    </div>

    <div v-else-if="!notifications.length" class="grid place-items-center rounded-xl border border-line py-16 text-center">
      <PhBellSimpleSlash :size="32" class="text-muted" />
      <p class="mt-3 text-sm text-muted">{{ EMPTY_TEXT[filters.status] }}</p>
    </div>

    <ul v-else class="flex flex-col gap-3">
      <li
        v-for="item in notifications"
        :key="item.id"
        class="flex gap-4 rounded-xl border border-l-4 border-line p-4 transition-colors"
        :class="[
          item.resolved_at ? 'border-l-line bg-surface/60' : SEVERITY[item.severity].border,
          !item.is_read && !item.resolved_at && 'bg-brand-soft/40',
        ]"
      >
        <span
          class="grid size-10 shrink-0 place-items-center rounded-full"
          :class="item.resolved_at ? 'bg-neutral-soft text-muted' : SEVERITY[item.severity].icon"
          aria-hidden="true"
        >
          <component :is="TYPES[item.type].icon" :size="20" weight="fill" />
        </span>

        <div class="min-w-0 flex-1">
          <div class="flex flex-wrap items-center gap-x-2 gap-y-1">
            <p class="font-display font-semibold" :class="item.resolved_at && 'text-ink-soft'">{{ item.title }}</p>
            <span v-if="!item.is_read && !item.resolved_at" class="size-2 rounded-full bg-secondary" aria-label="Não lida" />
            <span v-if="item.resolved_at" class="rounded-full bg-success-soft px-2 py-0.5 text-[11px] font-medium text-success">
              Resolvida
            </span>
          </div>
          <p class="mt-1 text-[13px] text-ink-soft">{{ item.message }}</p>
          <p class="mt-2 text-xs text-muted">
            {{ item.type_label }} · {{ formatLastAccess(item.updated_at) }}
            <template v-if="item.resolved_at"> · resolvida {{ formatLastAccess(item.resolved_at).toLowerCase() }}</template>
          </p>
        </div>

        <div class="flex shrink-0 flex-col items-end justify-between gap-2 sm:flex-row sm:items-center">
          <RouterLink
            v-if="actionFor(item)"
            :to="actionFor(item)!.to"
            class="inline-flex items-center gap-1 text-[13px] whitespace-nowrap text-secondary hover:underline"
            @click="markRead(item)"
          >
            {{ actionFor(item)!.label }}
            <PhArrowRight :size="14" />
          </RouterLink>
          <button
            v-if="!item.is_read && !item.resolved_at"
            type="button"
            class="text-[13px] whitespace-nowrap text-muted hover:text-ink hover:underline"
            @click="markRead(item)"
          >
            Marcar como lida
          </button>
        </div>
      </li>
    </ul>

    <div v-if="!loading && meta.last_page > 1" class="mt-4 rounded-xl border border-line">
      <PaginationBar :meta="meta" noun="notificações" @change="goTo" />
    </div>
  </section>
</template>
