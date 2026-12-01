<script setup lang="ts">
import { computed, ref } from 'vue'
import { formatPercent } from '@/lib/chart'
import { useWidth } from './useWidth'

/**
 * Linha de uma série só, em porcentagem (0–100%): linha de 2px, área a 10%,
 * ponto final com anel, valor no fim da linha e mira vertical com tooltip.
 * Meses sem dado (null) interrompem a linha em vez de cair a zero.
 */
const props = withDefaults(
  defineProps<{
    points: { label: string; value: number | null; title?: string; detail?: string }[]
    height?: number
  }>(),
  { height: 220 },
)

const root = ref<HTMLElement | null>(null)
const width = useWidth(root)
const hovered = ref<number | null>(null)

const PAD = { top: 16, right: 44, bottom: 28, left: 40 }
const TICKS = [0, 25, 50, 75, 100]

const layout = computed(() => {
  const plotW = width.value - PAD.left - PAD.right
  const plotH = props.height - PAD.top - PAD.bottom
  const n = Math.max(props.points.length - 1, 1)
  const x = (i: number) => PAD.left + (i / n) * plotW
  const y = (v: number) => PAD.top + plotH - (v / 100) * plotH

  // Segmentos contínuos (sem atravessar meses sem dado)
  const segments: { x: number; y: number }[][] = []
  let current: { x: number; y: number }[] = []
  props.points.forEach((p, i) => {
    if (p.value === null) {
      if (current.length) segments.push(current)
      current = []
    } else {
      current.push({ x: x(i), y: y(p.value) })
    }
  })
  if (current.length) segments.push(current)

  const line = segments.map((s) => s.map((pt, i) => `${i ? 'L' : 'M'}${pt.x.toFixed(1)},${pt.y.toFixed(1)}`).join(' ')).join(' ')
  const area = segments
    .filter((s) => s.length > 1)
    .map((s) => `M${s[0]!.x},${y(0)} ${s.map((pt) => `L${pt.x},${pt.y}`).join(' ')} L${s[s.length - 1]!.x},${y(0)} Z`)
    .join(' ')

  let lastIndex = -1
  props.points.forEach((p, i) => {
    if (p.value !== null) lastIndex = i
  })
  const last = lastIndex >= 0 ? props.points[lastIndex] : undefined

  return {
    x,
    y,
    line,
    area,
    ticks: TICKS.map((t) => ({ value: t, y: y(t) })),
    baseline: y(0),
    end: last && last.value !== null ? { x: x(lastIndex), y: y(last.value), value: last.value } : null,
    labelEvery: plotW / Math.max(props.points.length, 1) < 34 ? 2 : 1,
  }
})

function onMove(event: PointerEvent) {
  const box = root.value?.getBoundingClientRect()
  if (!box || !props.points.length) return
  const plotW = width.value - PAD.left - PAD.right
  const ratio = (event.clientX - box.left - PAD.left) / plotW
  hovered.value = Math.min(Math.max(Math.round(ratio * (props.points.length - 1)), 0), props.points.length - 1)
}

function onKey(event: KeyboardEvent) {
  const last = props.points.length - 1
  if (event.key === 'ArrowRight') hovered.value = Math.min((hovered.value ?? -1) + 1, last)
  else if (event.key === 'ArrowLeft') hovered.value = Math.max((hovered.value ?? last + 1) - 1, 0)
  else return
  event.preventDefault()
}

const tooltip = computed(() => {
  if (hovered.value === null) return null
  const p = props.points[hovered.value]
  if (!p) return null
  const cx = layout.value.x(hovered.value)
  return {
    point: p,
    cx,
    cy: p.value === null ? null : layout.value.y(p.value),
    left: Math.min(Math.max(cx, 70), width.value - 70),
  }
})
</script>

<template>
  <div
    ref="root"
    class="relative w-full outline-none"
    tabindex="0"
    role="img"
    :aria-label="`Gráfico de linha. Use as setas para percorrer os meses.`"
    @pointermove="onMove"
    @pointerleave="hovered = null"
    @keydown="onKey"
    @blur="hovered = null"
  >
    <svg :width="width" :height="height" aria-hidden="true" class="block overflow-visible">
      <g v-for="tick in layout.ticks" :key="tick.value">
        <line :x1="PAD.left" :x2="width - PAD.right" :y1="tick.y" :y2="tick.y" class="stroke-chart-grid" stroke-width="1" />
        <text :x="PAD.left - 8" :y="tick.y" dy="0.32em" text-anchor="end" class="fill-muted text-[11px] tabular-nums">{{ tick.value }}%</text>
      </g>
      <line :x1="PAD.left" :x2="width - PAD.right" :y1="layout.baseline" :y2="layout.baseline" class="stroke-chart-axis" stroke-width="1" />

      <path :d="layout.area" class="fill-chart" fill-opacity="0.1" />
      <path :d="layout.line" fill="none" class="stroke-chart" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />

      <template v-for="(p, i) in points" :key="p.label">
        <text
          v-if="i % layout.labelEvery === (points.length - 1) % layout.labelEvery"
          :x="layout.x(i)"
          :y="height - 8"
          text-anchor="middle"
          class="fill-muted text-[11px]"
        >
          {{ p.label }}
        </text>
      </template>

      <g v-if="layout.end">
        <circle :cx="layout.end.x" :cy="layout.end.y" r="4" class="fill-chart stroke-white" stroke-width="2" />
        <text :x="layout.end.x + 8" :y="layout.end.y" dy="0.32em" class="fill-ink text-[11px] font-semibold tabular-nums">
          {{ layout.end.value }}%
        </text>
      </g>

      <g v-if="tooltip">
        <line :x1="tooltip.cx" :x2="tooltip.cx" :y1="PAD.top" :y2="layout.baseline" class="stroke-chart-axis" stroke-width="1" />
        <circle v-if="tooltip.cy !== null" :cx="tooltip.cx" :cy="tooltip.cy" r="4" class="fill-chart stroke-white" stroke-width="2" />
      </g>
    </svg>

    <div
      v-if="tooltip"
      class="pointer-events-none absolute top-0 z-10 -translate-x-1/2 rounded-lg border border-line bg-white px-3 py-2 text-xs whitespace-nowrap shadow-lg"
      :style="{ left: `${tooltip.left}px` }"
    >
      <p class="flex items-center gap-1.5">
        <span class="h-0.5 w-3 rounded bg-chart" aria-hidden="true" />
        <span class="text-[15px] font-semibold tabular-nums">{{ formatPercent(tooltip.point.value) }}</span>
      </p>
      <p class="text-muted">{{ tooltip.point.title ?? tooltip.point.label }}</p>
      <p v-if="tooltip.point.detail" class="mt-0.5 text-muted">{{ tooltip.point.detail }}</p>
    </div>
  </div>
</template>
