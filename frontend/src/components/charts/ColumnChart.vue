<script setup lang="ts">
import { computed, ref } from 'vue'
import { columnPath, formatNumber, niceTicks } from '@/lib/chart'
import { useWidth } from './useWidth'

/**
 * Colunas de uma série só (magnitude): colunas de até 24px, 4px arredondados no topo,
 * grade fina, valor só na coluna em destaque e tooltip por coluna (mouse e teclado).
 */
const props = withDefaults(
  defineProps<{
    points: { label: string; value: number; title?: string; detail?: string }[]
    /** Índice da coluna em destaque (rótulo de valor no topo). Padrão: a última. */
    highlight?: number | null
    height?: number
    unit?: string
  }>(),
  { highlight: undefined, height: 220, unit: '' },
)

const root = ref<HTMLElement | null>(null)
const width = useWidth(root)
const hovered = ref<number | null>(null)

const PAD = { top: 20, right: 8, bottom: 28, left: 40 }

const layout = computed(() => {
  const ticks = niceTicks(Math.max(...props.points.map((p) => p.value), 0))
  const top = ticks[ticks.length - 1] ?? 1
  const plotW = width.value - PAD.left - PAD.right
  const plotH = props.height - PAD.top - PAD.bottom
  const band = plotW / Math.max(props.points.length, 1)
  const barW = Math.min(24, band * 0.6)
  const y = (v: number) => PAD.top + plotH - (v / top) * plotH
  const highlight = props.highlight === undefined ? props.points.length - 1 : props.highlight

  return {
    ticks: ticks.map((t) => ({ value: t, y: y(t) })),
    baseline: y(0),
    bars: props.points.map((p, i) => {
      const x = PAD.left + band * i + (band - barW) / 2
      const yTop = y(p.value)
      return {
        ...p,
        index: i,
        x,
        center: x + barW / 2,
        barW,
        band,
        bandX: PAD.left + band * i,
        yTop,
        path: columnPath(x, yTop, barW, y(0) - yTop),
        showValue: i === highlight && p.value > 0,
      }
    }),
    // Rótulos do eixo X: todos se couberem, senão um sim, um não (sempre o último)
    labelEvery: band < 34 ? 2 : 1,
  }
})

const tooltip = computed(() => {
  if (hovered.value === null) return null
  const bar = layout.value.bars[hovered.value]
  if (!bar) return null
  const left = Math.min(Math.max(bar.center, 70), width.value - 70)
  return { bar, left, top: Math.max(bar.yTop - 8, 0) }
})
</script>

<template>
  <div ref="root" class="relative w-full" @pointerleave="hovered = null">
    <svg :width="width" :height="height" role="img" class="block overflow-visible">
      <g aria-hidden="true">
        <g v-for="tick in layout.ticks" :key="tick.value">
          <line :x1="PAD.left" :x2="width - PAD.right" :y1="tick.y" :y2="tick.y" class="stroke-chart-grid" stroke-width="1" />
          <text :x="PAD.left - 8" :y="tick.y" dy="0.32em" text-anchor="end" class="fill-muted text-[11px] tabular-nums">
            {{ formatNumber(tick.value) }}
          </text>
        </g>
        <line :x1="PAD.left" :x2="width - PAD.right" :y1="layout.baseline" :y2="layout.baseline" class="stroke-chart-axis" stroke-width="1" />
      </g>

      <g
        v-for="bar in layout.bars"
        :key="bar.label"
        tabindex="0"
        role="img"
        :aria-label="`${bar.title ?? bar.label}: ${formatNumber(bar.value)}${unit}${bar.detail ? `, ${bar.detail}` : ''}`"
        class="cursor-default outline-none"
        @pointerenter="hovered = bar.index"
        @focus="hovered = bar.index"
        @blur="hovered = null"
      >
        <!-- Alvo de hover: a faixa inteira, maior que a coluna -->
        <rect :x="bar.bandX" :y="PAD.top" :width="bar.band" :height="height - PAD.top - PAD.bottom" fill="transparent" />
        <path :d="bar.path" class="fill-chart transition-opacity" :class="hovered !== null && hovered !== bar.index && 'opacity-50'" />
        <text v-if="bar.showValue" :x="bar.center" :y="bar.yTop - 6" text-anchor="middle" class="fill-ink text-[11px] font-semibold tabular-nums">
          {{ formatNumber(bar.value) }}
        </text>
        <text
          v-if="bar.index % layout.labelEvery === (layout.bars.length - 1) % layout.labelEvery"
          :x="bar.center"
          :y="height - 8"
          text-anchor="middle"
          class="fill-muted text-[11px]"
        >
          {{ bar.label }}
        </text>
      </g>
    </svg>

    <div
      v-if="tooltip"
      class="pointer-events-none absolute z-10 -translate-x-1/2 -translate-y-full rounded-lg border border-line bg-white px-3 py-2 text-xs whitespace-nowrap shadow-lg"
      :style="{ left: `${tooltip.left}px`, top: `${tooltip.top}px` }"
    >
      <p class="text-[15px] font-semibold tabular-nums">{{ formatNumber(tooltip.bar.value) }}{{ unit }}</p>
      <p class="text-muted">{{ tooltip.bar.title ?? tooltip.bar.label }}</p>
      <p v-if="tooltip.bar.detail" class="mt-0.5 text-muted">{{ tooltip.bar.detail }}</p>
    </div>
  </div>
</template>
