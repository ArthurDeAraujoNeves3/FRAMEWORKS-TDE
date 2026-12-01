<script setup lang="ts">
import { PhCalendarBlank, PhCaretDown, PhMapPin, PhUsersThree, PhX } from '@phosphor-icons/vue'
import { computed } from 'vue'

/**
 * Filtros da tela Início, numa linha só acima de todos os gráficos:
 * período (atalhos + personalizado por mês), cidade e situação da família.
 */
export type PeriodPreset = '3m' | '6m' | '12m' | 'ano' | 'personalizado'

export interface InsightsFilterState {
  period: PeriodPreset
  from: string
  to: string
  city: string
  status: string
}

const model = defineModel<InsightsFilterState>({ required: true })
defineProps<{ cities: string[]; loading?: boolean }>()

const PERIODS: { value: PeriodPreset; label: string }[] = [
  { value: '3m', label: 'Últimos 3 meses' },
  { value: '6m', label: 'Últimos 6 meses' },
  { value: '12m', label: 'Últimos 12 meses' },
  { value: 'ano', label: 'Este ano' },
  { value: 'personalizado', label: 'Personalizado' },
]

const STATUSES = [
  { value: '', label: 'Todas as situações' },
  { value: 'active', label: 'Ativas' },
  { value: 'risk', label: 'Em risco de evasão' },
  { value: 'inactive', label: 'Inativas' },
]

const thisMonth = new Date().toISOString().slice(0, 7)

const isDefault = computed(() => model.value.period === '12m' && !model.value.city && !model.value.status)

function update(patch: Partial<InsightsFilterState>) {
  model.value = { ...model.value, ...patch }
}

function reset() {
  model.value = { period: '12m', from: '', to: '', city: '', status: '' }
}

const selectClass =
  'h-10 w-full appearance-none rounded-full border border-line bg-white pr-9 pl-9 text-[13px] text-ink-soft focus:outline-none focus-visible:border-secondary'
</script>

<template>
  <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Filtros dos indicadores">
    <!-- Período (primeiro: o filtro que todo mundo procura) -->
    <label class="relative min-w-44 flex-1 sm:flex-none">
      <span class="sr-only">Período</span>
      <PhCalendarBlank :size="16" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted" />
      <select :value="model.period" :class="selectClass" @change="update({ period: ($event.target as HTMLSelectElement).value as PeriodPreset })">
        <option v-for="p in PERIODS" :key="p.value" :value="p.value">{{ p.label }}</option>
      </select>
      <PhCaretDown :size="14" class="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-muted" />
    </label>

    <template v-if="model.period === 'personalizado'">
      <label class="flex items-center gap-2 text-[13px] text-muted">
        de
        <input
          type="month"
          :value="model.from"
          :max="model.to || thisMonth"
          class="h-10 rounded-full border border-line bg-white px-3.5 text-[13px] text-ink-soft focus:outline-none focus-visible:border-secondary"
          @change="update({ from: ($event.target as HTMLInputElement).value })"
        />
      </label>
      <label class="flex items-center gap-2 text-[13px] text-muted">
        até
        <input
          type="month"
          :value="model.to"
          :min="model.from"
          :max="thisMonth"
          class="h-10 rounded-full border border-line bg-white px-3.5 text-[13px] text-ink-soft focus:outline-none focus-visible:border-secondary"
          @change="update({ to: ($event.target as HTMLInputElement).value })"
        />
      </label>
    </template>

    <label class="relative min-w-40 flex-1 sm:flex-none">
      <span class="sr-only">Cidade</span>
      <PhMapPin :size="16" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted" />
      <select :value="model.city" :class="selectClass" @change="update({ city: ($event.target as HTMLSelectElement).value })">
        <option value="">Todas as cidades</option>
        <option v-for="c in cities" :key="c" :value="c">{{ c }}</option>
      </select>
      <PhCaretDown :size="14" class="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-muted" />
    </label>

    <label class="relative min-w-48 flex-1 sm:flex-none">
      <span class="sr-only">Situação da família</span>
      <PhUsersThree :size="16" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-muted" />
      <select :value="model.status" :class="selectClass" @change="update({ status: ($event.target as HTMLSelectElement).value })">
        <option v-for="s in STATUSES" :key="s.value" :value="s.value">{{ s.label }}</option>
      </select>
      <PhCaretDown :size="14" class="pointer-events-none absolute top-1/2 right-3.5 -translate-y-1/2 text-muted" />
    </label>

    <button
      v-if="!isDefault"
      type="button"
      class="inline-flex h-10 items-center gap-1.5 rounded-full px-3 text-[13px] text-muted hover:bg-surface hover:text-ink"
      @click="reset"
    >
      <PhX :size="14" weight="bold" />
      Limpar filtros
    </button>

    <span v-if="loading" class="text-xs text-muted" aria-live="polite">Atualizando…</span>
  </div>
</template>
