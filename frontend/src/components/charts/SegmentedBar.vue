<script setup lang="ts">
import { computed, ref } from 'vue'
import { useWidth } from './useWidth'

/**
 * Barra segmentada alta (28px): um todo dividido em até 6 partes, com a porcentagem
 * impressa no bloco quando cabe e a legenda com ícone + nome + quantidade.
 * Cores de status sempre acompanham ícone e rótulo (nunca só a cor).
 */
const props = defineProps<{
  parts: { key: string; label: string; value: number; color: string; textColor: string; icon: unknown }[]
  noun: string
}>()

const root = ref<HTMLElement | null>(null)
const width = useWidth(root, 300)
const hovered = ref<string | null>(null)

const total = computed(() => props.parts.reduce((sum, p) => sum + p.value, 0))

const blocks = computed(() => {
  const visible = props.parts.filter((p) => p.value > 0)
  const gaps = Math.max(visible.length - 1, 0) * 2
  const usable = width.value - gaps
  return visible.map((p) => {
    const share = total.value ? p.value / total.value : 0
    const w = usable * share
    const pct = Math.round(share * 100)
    return { ...p, pct, w, showLabel: w >= 40 }
  })
})
</script>

<template>
  <div>
    <div
      ref="root"
      class="flex h-7 w-full gap-0.5"
      role="img"
      :aria-label="parts.map((p) => `${p.label}: ${p.value}`).join(', ')"
    >
      <div
        v-for="block in blocks"
        :key="block.key"
        tabindex="0"
        class="relative flex h-full items-center rounded px-2 text-xs font-semibold outline-none transition-opacity"
        :class="hovered && hovered !== block.key && 'opacity-50'"
        :style="{ width: `${block.w}px`, backgroundColor: block.color, color: block.textColor }"
        :aria-label="`${block.label}: ${block.value} ${noun} (${block.pct}%)`"
        @pointerenter="hovered = block.key"
        @pointerleave="hovered = null"
        @focus="hovered = block.key"
        @blur="hovered = null"
      >
        <span v-if="block.showLabel">{{ block.pct }}%</span>
      </div>
      <div v-if="!total" class="h-full w-full rounded bg-surface" />
    </div>

    <ul class="mt-4 flex flex-col gap-2.5">
      <li
        v-for="part in parts"
        :key="part.key"
        class="flex items-center gap-2.5 text-[13px]"
        @pointerenter="hovered = part.key"
        @pointerleave="hovered = null"
      >
        <span class="grid size-6 shrink-0 place-items-center rounded-full" :style="{ backgroundColor: part.color, color: part.textColor }">
          <component :is="part.icon" :size="13" weight="bold" />
        </span>
        <span class="flex-1 text-ink-soft">{{ part.label }}</span>
        <span class="font-semibold tabular-nums">{{ part.value }}</span>
        <span class="w-10 text-right text-muted tabular-nums">{{ total ? Math.round((part.value / total) * 100) : 0 }}%</span>
      </li>
    </ul>
  </div>
</template>
