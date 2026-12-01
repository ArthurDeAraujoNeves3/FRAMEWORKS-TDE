<script setup lang="ts">
import { PhArrowDownRight, PhArrowRight, PhArrowUpRight } from '@phosphor-icons/vue'
import { computed } from 'vue'

/**
 * Indicador: rótulo, valor, variação contra um período nomeado e minigráfico de 12 pontos
 * (tendência em cinza, ponto atual no acento).
 */
const props = withDefaults(defineProps<{
  label: string
  value: string
  /** Variação já formatada (ex.: "+12%", "−3 p.p."), com o período em `deltaLabel`. */
  delta?: string | null
  deltaLabel?: string
  /** Direção da variação e se subir é bom: define a cor do texto da variação. */
  direction?: 'up' | 'down' | 'flat'
  upIsGood?: boolean
  hint?: string
  trend?: (number | null)[]
}>(), {
  // Prop booleana sem valor vira `false` no Vue; o padrão precisa ser explícito
  upIsGood: true,
  delta: null,
  deltaLabel: undefined,
  direction: undefined,
  hint: undefined,
  trend: undefined,
})

const deltaTone = computed(() => {
  if (!props.direction || props.direction === 'flat') return 'text-muted'
  const good = (props.direction === 'up') === props.upIsGood
  return good ? 'text-success' : 'text-danger'
})

const deltaIcon = computed(() =>
  props.direction === 'up' ? PhArrowUpRight : props.direction === 'down' ? PhArrowDownRight : PhArrowRight,
)

const W = 96
const H = 28
const spark = computed(() => {
  const values = props.trend ?? []
  const known = values.filter((v): v is number => v !== null)
  if (known.length < 2) return null
  const max = Math.max(...known)
  const min = Math.min(...known)
  const span = max - min || 1
  const x = (i: number) => (i / (values.length - 1)) * (W - 8) + 4
  const y = (v: number) => H - 4 - ((v - min) / span) * (H - 8)
  let d = ''
  let pen = false
  values.forEach((v, i) => {
    if (v === null) {
      pen = false
      return
    }
    d += `${pen ? 'L' : 'M'}${x(i).toFixed(1)},${y(v).toFixed(1)} `
    pen = true
  })
  const lastIndex = values.length - 1
  const last = values[lastIndex]
  return { d, end: last !== null && last !== undefined ? { x: x(lastIndex), y: y(last) } : null }
})
</script>

<template>
  <div class="flex min-w-0 flex-col justify-between gap-3 rounded-xl border border-line bg-white p-4">
    <p class="text-[13px] text-muted">{{ label }}</p>
    <div class="flex items-end justify-between gap-2">
      <p class="font-display text-[28px] leading-none font-semibold">{{ value }}</p>
      <svg v-if="spark" :width="W" :height="H" :viewBox="`0 0 ${W} ${H}`" aria-hidden="true" class="shrink-0">
        <path :d="spark.d" fill="none" class="stroke-chart-muted" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
        <circle v-if="spark.end" :cx="spark.end.x" :cy="spark.end.y" r="4" class="fill-chart stroke-white" stroke-width="2" />
      </svg>
    </div>
    <p v-if="delta || hint" class="flex flex-wrap items-center gap-1 text-xs">
      <span v-if="delta" class="inline-flex items-center gap-0.5 font-medium" :class="deltaTone">
        <component :is="deltaIcon" :size="13" weight="bold" />
        {{ delta }}
      </span>
      <span v-if="delta && deltaLabel" class="text-muted">{{ deltaLabel }}</span>
      <span v-if="hint" class="text-muted">{{ hint }}</span>
    </p>
  </div>
</template>
