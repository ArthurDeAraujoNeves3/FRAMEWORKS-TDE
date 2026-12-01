<script setup lang="ts">
import {
  PhCalendarBlank,
  PhCalendarCheck,
  PhCaretLeft,
  PhCaretRight,
  PhChartBar,
  PhCheckCircle,
  PhInfo,
  PhSpinnerGap,
  PhWarningCircle,
} from '@phosphor-icons/vue'
import { computed, onMounted, ref } from 'vue'
import { useRoute } from 'vue-router'
import BrandLogo from '@/components/BrandLogo.vue'
import BrandBanner from '@/components/BrandBanner.vue'
import StatCard from '@/components/ui/StatCard.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import { api } from '@/lib/api'
import { formatMonth } from '@/lib/format'
import type { PublicFamily, PublicMemberStats } from '@/types'

/** Meta de frequência mensal usada como referência para a família. */
const GOAL = 75
const TONES = ['bg-info-soft text-info', 'bg-success-soft text-success', 'bg-brand-soft text-secondary'] as const

const route = useRoute()
const token = String(route.params.token)

const data = ref<PublicFamily | null>(null)
const state = ref<'loading' | 'ready' | 'error'>('loading')
const month = ref<string | null>(null)

const monthName = computed(() => (data.value ? formatMonth(data.value.month).split(' de ')[0] : ''))
const canGoBack = computed(() => !!data.value && data.value.month > data.value.first_month)
const canGoForward = computed(() => !!data.value && data.value.month < data.value.current_month)

const absenceHint = computed(() => {
  const members = data.value?.members ?? []
  const missing = members.filter((m) => m.absences > 0).sort((a, b) => b.absences - a.absences)
  const first = missing[0]
  if (!first) return 'Nenhuma falta no mês. Muito bem!'
  const name = first.name.split(' ')[0]
  if (missing.length > 1) return `${name} e mais ${missing.length - 1} tiveram faltas`
  return `${name} faltou ${first.absences} ${first.absences === 1 ? 'encontro' : 'encontros'}`
})

async function load() {
  state.value = data.value ? 'ready' : 'loading'
  try {
    const { data: response } = await api.get<{ data: PublicFamily }>(`/public/families/${token}`, {
      params: month.value ? { month: month.value } : {},
    })
    data.value = response.data
    state.value = 'ready'
    document.title = `${response.data.family.name} · Frequência Bloom`
  } catch {
    state.value = 'error'
  }
}

function shiftMonth(delta: number) {
  if (!data.value) return
  const [y, m] = data.value.month.split('-').map(Number)
  const date = new Date(y ?? 2026, (m ?? 1) - 1 + delta, 1)
  month.value = `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}`
  load()
}

function memberStatus(member: PublicMemberStats): { status: string; label: string } {
  if (!member.meetings) return { status: 'inactive', label: 'Sem encontros' }
  return member.absences === 0 ? { status: 'ok', label: 'Em dia' } : { status: 'attention', label: 'Atenção' }
}

/** Duas primeiras letras do primeiro nome, para diferenciar parentes com o mesmo sobrenome. */
const memberInitials = (name: string) => name.trim().slice(0, 2).toUpperCase()
const capitalize = (text: string) => text.charAt(0).toUpperCase() + text.slice(1)

const barColor = (member: PublicMemberStats) => (member.absences === 0 ? 'bg-success-bar' : 'bg-warning-bar')

onMounted(load)
</script>

<template>
  <div class="min-h-dvh bg-white">
    <div class="h-40 overflow-hidden sm:h-56">
      <BrandBanner />
    </div>

    <main class="relative -mt-8 rounded-t-[28px] bg-white px-4 pt-8 pb-12 shadow-[0_-6px_24px_rgba(0,0,0,0.12)] sm:px-8 lg:px-14">
      <div v-if="state === 'loading'" class="grid place-items-center py-24 text-muted">
        <PhSpinnerGap :size="26" class="animate-spin" />
      </div>

      <div v-else-if="state === 'error'" class="mx-auto max-w-md py-16 text-center">
        <div class="flex justify-center"><BrandLogo /></div>
        <h1 class="mt-8 text-xl font-semibold">Link inválido</h1>
        <p class="mt-2 text-sm text-muted">
          Não encontramos esta família. Confira o link ou peça um novo QR code à coordenação do Bloom.
        </p>
      </div>

      <div v-else-if="data" class="mx-auto max-w-[1400px]">
        <!-- Cabeçalho -->
        <header class="flex flex-col gap-5 md:flex-row md:items-center md:justify-between">
          <div>
            <span class="inline-block rounded-full bg-brand-soft px-2.5 py-1 font-display text-[11px] font-semibold tracking-wider text-secondary">
              PORTAL DA FAMÍLIA
            </span>
            <h1 class="mt-2 text-2xl font-bold sm:text-[30px]">Olá, {{ data.family.name.replace(/^Família/, 'família') }}</h1>
            <p class="mt-1 text-[15px] text-muted">Acompanhe a frequência dos seus familiares nos encontros do Bloom.</p>
          </div>
          <div class="flex items-center justify-between gap-5">
            <div class="flex items-center gap-1 rounded-xl border border-[#e6e6e6] bg-white p-1.5">
              <button
                type="button"
                class="grid size-7 place-items-center rounded-lg bg-surface text-ink-soft disabled:opacity-40"
                aria-label="Mês anterior"
                :disabled="!canGoBack"
                @click="shiftMonth(-1)"
              >
                <PhCaretLeft :size="14" />
              </button>
              <span class="flex items-center gap-2 px-2 font-display text-sm font-medium whitespace-nowrap sm:px-2.5">
                <PhCalendarBlank :size="16" class="text-secondary" />
                {{ capitalize(formatMonth(data.month)) }}
              </span>
              <button
                type="button"
                class="grid size-7 place-items-center rounded-lg bg-surface text-ink-soft disabled:opacity-40"
                aria-label="Próximo mês"
                :disabled="!canGoForward"
                @click="shiftMonth(1)"
              >
                <PhCaretRight :size="14" />
              </button>
            </div>
            <BrandLogo size="sm" />
          </div>
        </header>

        <!-- Resumo -->
        <section class="mt-7 grid grid-cols-2 gap-3 lg:grid-cols-4 lg:gap-4">
          <StatCard
            featured
            label="Frequência no mês"
            :value="data.summary.rate === null ? '—' : `${data.summary.rate}%`"
            :hint="
              data.summary.rate === null
                ? 'Nenhum encontro registrado'
                : data.summary.rate >= GOAL
                  ? `Acima da meta de ${GOAL}% — parabéns!`
                  : `Abaixo da meta de ${GOAL}%`
            "
            hint-tone="white"
          >
            <template #icon>
              <span class="grid size-8 place-items-center rounded-[10px] bg-white/20"><PhChartBar :size="18" /></span>
            </template>
            <div class="h-2 overflow-hidden rounded-full bg-white/30">
              <div class="h-full rounded-full bg-white" :style="{ width: `${data.summary.rate ?? 0}%` }" />
            </div>
          </StatCard>
          <StatCard
            :label="`Presenças em ${monthName}`"
            :value="data.summary.presences"
            :hint="`De ${data.summary.meetings} encontros possíveis`"
          >
            <template #icon>
              <span class="grid size-8 place-items-center rounded-[10px] bg-success-soft text-success"><PhCheckCircle :size="18" /></span>
            </template>
          </StatCard>
          <StatCard label="Faltas no mês" :value="data.summary.absences" :hint="absenceHint" :hint-tone="data.summary.absences ? 'warning' : 'success'">
            <template #icon>
              <span class="grid size-8 place-items-center rounded-[10px] bg-warning-soft text-warning-bar"><PhWarningCircle :size="18" /></span>
            </template>
          </StatCard>
          <StatCard label="Presenças totais" :value="data.summary.total_presences" hint="Desde o cadastro da família">
            <template #icon>
              <span class="grid size-8 place-items-center rounded-[10px] bg-info-soft text-info"><PhCalendarCheck :size="18" /></span>
            </template>
          </StatCard>
        </section>

        <!-- Membros -->
        <section class="mt-7 overflow-hidden rounded-2xl border border-line">
          <div class="flex items-center justify-between gap-3 px-5 py-5 sm:px-6">
            <div>
              <h2 class="text-[17px] font-semibold">Membros da família</h2>
              <p class="mt-0.5 text-[13px] text-muted">Detalhamento das presenças em {{ formatMonth(data.month) }}</p>
            </div>
            <span class="rounded-full bg-[#f2f2f2] px-3 py-1 font-display text-xs font-medium whitespace-nowrap text-ink-soft">
              {{ data.summary.members_count }} {{ data.summary.members_count === 1 ? 'membro' : 'membros' }}
            </span>
          </div>

          <!-- Celular: cards -->
          <ul class="divide-y divide-line-soft border-t border-line md:hidden">
            <li v-for="(member, i) in data.members" :key="member.id" class="flex flex-col gap-3 px-5 py-4">
              <div class="flex items-center gap-3">
                <span class="grid size-10 shrink-0 place-items-center rounded-full font-display text-sm font-semibold" :class="TONES[i % 3]">
                  {{ memberInitials(member.name) }}
                </span>
                <div class="min-w-0 flex-1">
                  <p class="truncate font-display font-medium">{{ member.name }}</p>
                  <p class="text-xs text-muted">{{ member.relationship }}</p>
                </div>
                <StatusBadge v-bind="memberStatus(member)" />
              </div>
              <div class="flex items-center gap-3">
                <div class="h-2 flex-1 overflow-hidden rounded-full bg-line-soft">
                  <div class="h-full rounded-full" :class="barColor(member)" :style="{ width: `${member.rate ?? 0}%` }" />
                </div>
                <span class="w-11 text-right font-display text-sm font-semibold">{{ member.rate === null ? '—' : `${member.rate}%` }}</span>
              </div>
              <dl class="grid grid-cols-3 gap-2 text-center">
                <div class="rounded-lg bg-surface py-2">
                  <dt class="text-[11px] text-muted">Presenças</dt>
                  <dd class="font-display font-medium">{{ member.presences }}</dd>
                </div>
                <div class="rounded-lg bg-surface py-2">
                  <dt class="text-[11px] text-muted">Faltas</dt>
                  <dd class="font-display font-medium" :class="member.absences && 'text-warning'">{{ member.absences }}</dd>
                </div>
                <div class="rounded-lg bg-surface py-2">
                  <dt class="text-[11px] text-muted">Totais</dt>
                  <dd class="font-display font-medium">{{ member.total_presences }}</dd>
                </div>
              </dl>
            </li>
          </ul>

          <!-- Desktop: tabela -->
          <table class="hidden w-full text-left md:table">
            <thead class="border-t border-line bg-surface">
              <tr class="table-head">
                <th class="px-6 py-3 font-medium">Membro</th>
                <th class="px-4 py-3 font-medium">Frequência no mês</th>
                <th class="px-4 py-3 font-medium">Presenças ({{ monthName.slice(0, 3) }})</th>
                <th class="px-4 py-3 font-medium">Faltas</th>
                <th class="px-4 py-3 font-medium">Presenças totais</th>
                <th class="px-4 py-3 font-medium">Situação</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="(member, i) in data.members" :key="member.id" class="border-t border-line-soft">
                <td class="px-6 py-4">
                  <div class="flex items-center gap-3">
                    <span class="grid size-[42px] shrink-0 place-items-center rounded-full font-display text-sm font-semibold" :class="TONES[i % 3]">
                      {{ memberInitials(member.name) }}
                    </span>
                    <div>
                      <p class="font-display text-[15px] font-medium">{{ member.name }}</p>
                      <p class="text-xs text-muted">
                        <template v-if="member.meetings">Presente em {{ member.presences }} de {{ member.meetings }} encontros</template>
                        <template v-else>{{ member.relationship }}</template>
                      </p>
                    </div>
                  </div>
                </td>
                <td class="px-4 py-4">
                  <div class="flex items-center gap-3">
                    <div class="h-2 w-40 overflow-hidden rounded-full bg-line-soft xl:w-48">
                      <div class="h-full rounded-full" :class="barColor(member)" :style="{ width: `${member.rate ?? 0}%` }" />
                    </div>
                    <span class="font-display text-sm font-semibold">{{ member.rate === null ? '—' : `${member.rate}%` }}</span>
                  </div>
                </td>
                <td class="px-4 py-4 font-display text-[15px] font-medium">{{ member.presences }}</td>
                <td class="px-4 py-4 font-display text-[15px]" :class="member.absences ? 'font-semibold text-warning' : 'font-medium'">
                  {{ member.absences }}
                </td>
                <td class="px-4 py-4 font-display text-[15px] font-medium">{{ member.total_presences }}</td>
                <td class="px-4 py-4"><StatusBadge v-bind="memberStatus(member)" /></td>
              </tr>
            </tbody>
          </table>

          <p v-if="!data.members.length" class="border-t border-line py-10 text-center text-[13px] text-muted">
            Nenhum membro participa das atividades ainda.
          </p>
        </section>

        <aside class="mt-7 flex items-start gap-2.5 rounded-xl bg-surface px-4 py-3.5 text-[13px] text-ink-soft">
          <PhInfo :size="18" class="mt-px shrink-0 text-muted" />
          A frequência é atualizada após cada encontro. Em caso de dúvidas, procure a coordenação do Bloom.
        </aside>
      </div>
    </main>
  </div>
</template>
