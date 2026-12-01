<script setup lang="ts">
import { computed } from 'vue'
import { formatNumber } from '@/lib/chart'

/**
 * Barras horizontais ranqueadas (maior primeiro), uma cor só: nome e detalhe em cima,
 * barra e valor na mesma linha. Comparar partes entre si é mais exato numa base comum.
 */
const props = defineProps<{ rows: { label: string; value: number; detail?: string }[] }>()

const max = computed(() => Math.max(...props.rows.map((r) => r.value), 1))
</script>

<template>
  <ul class="flex flex-col gap-4">
    <li v-for="row in rows" :key="row.label" class="text-[13px]">
      <div class="flex items-baseline justify-between gap-3">
        <span class="font-medium">{{ row.label }}</span>
        <span v-if="row.detail" class="truncate text-xs text-muted">{{ row.detail }}</span>
      </div>
      <div class="mt-1.5 flex items-center gap-3">
        <div class="h-3 flex-1" role="img" :aria-label="`${row.label}: ${row.value}${row.detail ? `, ${row.detail}` : ''}`">
          <div
            v-if="row.value > 0"
            class="h-full rounded-r bg-chart"
            :style="{ width: `${(row.value / max) * 100}%`, minWidth: '4px' }"
          />
        </div>
        <span class="w-8 text-right font-semibold tabular-nums">{{ formatNumber(row.value) }}</span>
      </div>
    </li>
  </ul>
</template>
