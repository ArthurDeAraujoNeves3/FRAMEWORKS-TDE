<script setup lang="ts">
import { PhArrowRight, PhCheck, PhProhibit, PhWarning } from '@phosphor-icons/vue'
import { computed, ref, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import ChartCard from '@/components/charts/ChartCard.vue'
import ColumnChart from '@/components/charts/ColumnChart.vue'
import DataTable from '@/components/charts/DataTable.vue'
import InsightsFilters, { type InsightsFilterState, type PeriodPreset } from '@/components/charts/InsightsFilters.vue'
import LineChart from '@/components/charts/LineChart.vue'
import MeterList from '@/components/charts/MeterList.vue'
import RankedBars from '@/components/charts/RankedBars.vue'
import SegmentedBar from '@/components/charts/SegmentedBar.vue'
import StatTile from '@/components/charts/StatTile.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { api, errorMessage } from '@/lib/api'
import { formatNumber, formatPercent, longMonth, shortMonth } from '@/lib/chart'
import { formatShortDate, plural } from '@/lib/format'
import { useSession } from '@/lib/session'
import { toast } from '@/lib/toast'
import type { Insights } from '@/types'

const { user } = useSession()
const route = useRoute()
const router = useRouter()
const data = ref<Insights | null>(null)
const loading = ref(true)

const PRESETS: PeriodPreset[] = ['3m', '6m', '12m', 'ano', 'personalizado']
const CITIES = ['Barbalha', 'Crato', 'Orós', 'Quitaiús']

/** Filtros lidos da URL (?periodo=6m&cidade=Crato&situacao=risk), para recarregar e compartilhar a mesma visão. */
const filters = computed<InsightsFilterState>({
  get() {
    const q = route.query
    const str = (key: string) => (typeof q[key] === 'string' ? (q[key] as string) : '')
    const period = PRESETS.includes(str('periodo') as PeriodPreset) ? (str('periodo') as PeriodPreset) : '12m'
    return { period, from: str('de'), to: str('ate'), city: str('cidade'), status: str('situacao') }
  },
  set(value) {
    const query: Record<string, string> = {}
    if (value.period !== '12m') query.periodo = value.period
    if (value.period === 'personalizado') {
      // Ao escolher "personalizado", começa do intervalo que estava na tela
      query.de = value.from || data.value?.filters.from || ''
      query.ate = value.to || data.value?.filters.to || ''
    }
    if (value.city) query.cidade = value.city
    if (value.status) query.situacao = value.status
    router.replace({ query })
  },
})

function monthsAgo(n: number): string {
  const d = new Date()
  d.setDate(1)
  d.setMonth(d.getMonth() - n)
  return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}`
}

/** Converte o atalho de período em mês inicial e final (AAAA-MM). */
function periodRange(f: InsightsFilterState): { from?: string; to?: string } {
  switch (f.period) {
    case '3m':
      return { from: monthsAgo(2) }
    case '6m':
      return { from: monthsAgo(5) }
    case 'ano':
      return { from: `${new Date().getFullYear()}-01` }
    case 'personalizado':
      return { from: f.from || undefined, to: f.to || undefined }
    default:
      return {}
  }
}

let requestId = 0

async function load() {
  const id = ++requestId
  loading.value = true
  const f = filters.value
  try {
    const { data: response } = await api.get<{ data: Insights }>('/insights', {
      params: { ...periodRange(f), city: f.city || undefined, status: f.status || undefined },
    })
    // Ignora respostas atrasadas de filtros que já mudaram
    if (id === requestId) data.value = response.data
  } catch (error) {
    if (id === requestId) toast.error(errorMessage(error, 'Não foi possível carregar os indicadores.'))
  } finally {
    if (id === requestId) loading.value = false
  }
}

watch(() => route.query, load, { immediate: true })

const periodText = computed(() => {
  const p = data.value?.period
  if (!p) return ''
  return `${formatShortDate(p.from)} a ${formatShortDate(p.to)}`
})

const STATUS_TEXT: Record<string, string> = { active: 'famílias ativas', risk: 'famílias em risco', inactive: 'famílias inativas' }
const scopeText = computed(() => {
  const f = data.value?.filters
  if (!f) return ''
  return [f.city, f.status ? STATUS_TEXT[f.status] : null].filter(Boolean).join(' · ')
})

const firstName = computed(() => user.value?.name.split(' ')[0] ?? '')

/** Variação da taxa de assiduidade em pontos percentuais contra o período anterior de mesmo tamanho. */
const rateDelta = computed(() => {
  const k = data.value?.kpis
  if (!k || k.rate === null || k.rate_previous === null) return null
  const diff = k.rate - k.rate_previous
  return {
    text: `${diff > 0 ? '+' : diff < 0 ? '−' : ''}${Math.abs(diff)} p.p.`,
    direction: (diff > 0 ? 'up' : diff < 0 ? 'down' : 'flat') as 'up' | 'down' | 'flat',
  }
})

const monthly = computed(() =>
  (data.value?.monthly ?? []).map((m) => ({
    ...m,
    label: shortMonth(m.month),
    title: longMonth(m.month),
  })),
)

const presencePoints = computed(() =>
  monthly.value.map((m) => ({
    label: m.label,
    title: m.title,
    value: m.presences,
    detail: `${plural(m.meetings, 'encontro', 'encontros')} · ${formatNumber(m.absences)} faltas`,
  })),
)

const ratePoints = computed(() =>
  monthly.value.map((m) => ({
    label: m.label,
    title: m.title,
    value: m.rate,
    detail: m.rate === null ? 'Sem encontros no mês' : `${formatNumber(m.presences)} presenças de ${formatNumber(m.presences + m.absences)}`,
  })),
)

const statusParts = computed(() => {
  const s = data.value?.status
  return [
    { key: 'active', label: 'Ativas', value: s?.active ?? 0, color: 'var(--color-status-good)', textColor: '#ffffff', icon: PhCheck },
    { key: 'risk', label: 'Em risco de evasão', value: s?.risk ?? 0, color: 'var(--color-status-warning)', textColor: '#0b0b0b', icon: PhWarning },
    { key: 'inactive', label: 'Inativas', value: s?.inactive ?? 0, color: 'var(--color-status-critical)', textColor: '#ffffff', icon: PhProhibit },
  ]
})

const cityRows = computed(() =>
  (data.value?.cities ?? []).map((c) => ({
    label: c.city,
    value: c.total,
    detail: c.total ? `${c.active} ativas · ${c.risk} em risco · ${c.inactive} inativas` : 'Nenhuma família',
  })),
)

const ageRows = computed(() =>
  (data.value?.age_bands ?? []).map((a) => ({
    label: a.band,
    value: a.rate,
    detail: `${formatNumber(a.presences)} presenças · ${formatNumber(a.absences)} faltas`,
  })),
)

const weekdayPoints = computed(() => {
  const days = data.value?.weekdays ?? []
  const top = days.reduce((best, d, i) => (d.presences > (days[best]?.presences ?? -1) ? i : best), 0)
  return {
    top,
    points: days.map((d) => ({ label: d.day, value: d.presences, detail: plural(d.meetings, 'encontro', 'encontros') })),
  }
})
</script>

<template>
  <div class="mt-3 flex flex-wrap items-end justify-between gap-2">
    <div>
      <h1 class="text-2xl font-bold">Olá{{ firstName ? `, ${firstName}` : '' }}!</h1>
      <p class="mt-1 text-[13px] text-muted">
        Visão geral da frequência das famílias
        <template v-if="data"> · {{ periodText }}</template>
        <template v-if="scopeText"> · {{ scopeText }}</template>
      </p>
    </div>
  </div>

  <InsightsFilters v-model="filters" :cities="CITIES" :loading="loading && !!data" class="mt-4" />

  <!-- Carregando -->
  <div v-if="loading && !data" class="mt-5 grid grid-cols-2 gap-3 xl:grid-cols-5" aria-busy="true">
    <div v-for="i in 5" :key="i" class="h-32 animate-pulse rounded-xl bg-surface" />
    <div class="col-span-2 h-72 animate-pulse rounded-xl bg-surface xl:col-span-3" />
    <div class="col-span-2 h-72 animate-pulse rounded-xl bg-surface" />
  </div>

  <!-- Ao trocar o filtro, os gráficos ficam na tela (mais apagados) até os dados novos chegarem -->
  <div v-else-if="data" class="transition-opacity" :class="loading && 'pointer-events-none opacity-50'" :aria-busy="loading">
    <!-- Indicadores -->
    <section class="mt-5 grid grid-cols-2 gap-3 lg:grid-cols-3 xl:grid-cols-5">
      <StatTile
        label="Taxa de assiduidade no período"
        :value="formatPercent(data.kpis.rate)"
        :delta="rateDelta?.text"
        :direction="rateDelta?.direction"
        delta-label="vs. período anterior"
        :hint="rateDelta ? undefined : 'Sem encontros para comparar'"
        :trend="data.monthly.map((m) => m.rate)"
      />
      <StatTile
        label="Presenças no período"
        :value="formatNumber(data.kpis.presences)"
        :hint="`${plural(data.kpis.meetings, 'encontro', 'encontros')} · ${formatNumber(data.kpis.presences_previous)} no período anterior`"
        :trend="data.monthly.map((m) => m.presences)"
      />
      <StatTile
        label="Famílias ativas"
        :value="formatNumber(data.kpis.active_families)"
        :hint="`de ${data.kpis.families_total} · ${plural(data.kpis.new_families, 'nova', 'novas')} no período`"
      />
      <StatTile label="Pessoas acompanhadas" :value="formatNumber(data.kpis.people_served)" hint="membros que participam das atividades" />
      <RouterLink to="/notificacoes" class="group col-span-2 flex lg:col-span-1">
        <StatTile
          class="w-full transition-colors group-hover:border-secondary/40"
          label="Notificações em aberto"
          :value="formatNumber(data.kpis.open_alerts)"
          :hint="data.kpis.open_alerts ? 'Clique para ver os avisos' : 'Nenhum aviso pendente'"
        />
      </RouterLink>
    </section>

    <!-- Presenças por mês + situação das famílias -->
    <section class="mt-4 grid gap-4 xl:grid-cols-3">
      <ChartCard class="xl:col-span-2" title="Presenças por mês" subtitle="Total de presenças de membros registradas em cada mês" has-table>
        <ColumnChart :points="presencePoints" />
        <template #table>
          <DataTable
            :columns="['Mês', 'Presenças', 'Faltas', 'Encontros']"
            :rows="monthly.map((m) => [m.title, formatNumber(m.presences), formatNumber(m.absences), m.meetings])"
          />
        </template>
      </ChartCard>

      <ChartCard title="Situação das famílias" :subtitle="`${data.kpis.families_total} famílias cadastradas`">
        <SegmentedBar :parts="statusParts" noun="famílias" />
        <p class="mt-4 text-xs text-muted">Risco de evasão: 60 dias sem presença · Inativa: 180 dias.</p>
      </ChartCard>
    </section>

    <!-- Assiduidade + faixa etária -->
    <section class="mt-4 grid gap-4 lg:grid-cols-2">
      <ChartCard title="Taxa de assiduidade por mês" subtitle="Presenças sobre o total de membros chamados em cada mês" has-table>
        <LineChart :points="ratePoints" />
        <template #table>
          <DataTable :columns="['Mês', 'Taxa', 'Presenças', 'Chamados']" :rows="monthly.map((m) => [m.title, formatPercent(m.rate), formatNumber(m.presences), formatNumber(m.presences + m.absences)])" />
        </template>
      </ChartCard>

      <ChartCard title="Assiduidade por faixa etária" subtitle="Taxa de presença no período, pela idade atual" has-table>
        <MeterList :rows="ageRows" />
        <template #table>
          <DataTable :columns="['Faixa', 'Taxa', 'Presenças', 'Faltas']" :rows="data.age_bands.map((a) => [a.band, formatPercent(a.rate), a.presences, a.absences])" />
        </template>
      </ChartCard>
    </section>

    <!-- Cidades + dias da semana -->
    <section class="mt-4 grid gap-4 lg:grid-cols-2">
      <ChartCard title="Famílias por cidade" subtitle="Quantidade de famílias e a situação delas">
        <RankedBars :rows="cityRows" />
      </ChartCard>

      <ChartCard title="Presenças por dia da semana" subtitle="Somadas no período" has-table>
        <ColumnChart :points="weekdayPoints.points" :highlight="weekdayPoints.top" :height="200" />
        <template #table>
          <DataTable :columns="['Dia', 'Presenças', 'Encontros']" :rows="data.weekdays.map((d) => [d.day, formatNumber(d.presences), d.meetings])" />
        </template>
      </ChartCard>
    </section>

    <!-- Famílias que pedem atenção -->
    <section class="mt-4 mb-2 rounded-xl border border-line bg-white">
      <header class="flex flex-wrap items-center justify-between gap-2 p-5 pb-3">
        <div>
          <h2 class="font-display text-[15px] font-semibold">Famílias que pedem atenção</h2>
          <p class="mt-0.5 text-xs text-muted">Primeiro as em risco de evasão (ainda dá para resgatar), depois as inativas</p>
        </div>
        <RouterLink to="/notificacoes" class="inline-flex items-center gap-1 text-[13px] text-secondary hover:underline">
          Ver notificações <PhArrowRight :size="14" />
        </RouterLink>
      </header>

      <p v-if="!data.attention.length" class="px-5 pb-6 text-sm text-muted">Nenhuma família em risco ou inativa. 🎉</p>

      <div v-else class="overflow-x-auto">
        <table class="w-full min-w-[720px] text-left text-sm">
          <thead class="bg-surface">
            <tr class="table-head">
              <th class="px-5 py-2.5 font-medium">Família</th>
              <th class="px-4 py-2.5 font-medium">Cidade</th>
              <th class="px-4 py-2.5 font-medium">Situação</th>
              <th class="px-4 py-2.5 text-right font-medium">Sem presença há</th>
              <th class="px-4 py-2.5 font-medium">Última presença</th>
              <th class="px-5 py-2.5"><span class="sr-only">Ações</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="family in data.attention" :key="family.id" class="border-t border-line">
              <td class="px-5 py-3">
                <p class="font-display font-medium">{{ family.name }}</p>
                <p class="text-xs text-muted">ID {{ family.code }} · {{ plural(family.members_count, 'membro', 'membros') }}</p>
              </td>
              <td class="px-4 py-3">{{ family.city }}</td>
              <td class="px-4 py-3"><StatusBadge :status="family.status" /></td>
              <td class="px-4 py-3 text-right font-semibold tabular-nums">{{ family.days_without_activity }} dias</td>
              <td class="px-4 py-3 whitespace-nowrap text-muted">{{ formatShortDate(family.last_attendance_on) }}</td>
              <td class="px-5 py-3 text-right">
                <RouterLink
                  :to="{ path: '/frequencia', query: { busca: family.code } }"
                  class="inline-flex items-center gap-1 text-[13px] whitespace-nowrap text-secondary hover:underline"
                >
                  Ver na frequência <PhArrowRight :size="14" />
                </RouterLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </div>
</template>
