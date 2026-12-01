<script setup lang="ts">
import { PhCaretLeft, PhCaretRight } from '@phosphor-icons/vue'
import { computed } from 'vue'
import type { PaginationMeta } from '@/types'

const props = defineProps<{ meta: PaginationMeta; noun: string }>()
const emit = defineEmits<{ change: [page: number] }>()

/** Páginas visíveis: 1 2 3 … último (com a atual sempre aparecendo). */
const pages = computed<(number | '…')[]>(() => {
  const { current_page: current, last_page: last } = props.meta
  if (last <= 6) return Array.from({ length: last }, (_, i) => i + 1)
  const set = new Set([1, 2, 3, current - 1, current, current + 1, last].filter((p) => p >= 1 && p <= last))
  const sorted = [...set].sort((a, b) => a - b)
  const result: (number | '…')[] = []
  sorted.forEach((page, index) => {
    if (index > 0 && page - (sorted[index - 1] ?? 0) > 1) result.push('…')
    result.push(page)
  })
  return result
})

const btn = 'grid h-8 min-w-8 place-items-center rounded-lg border px-2 font-display text-[13px] font-medium transition-colors'
</script>

<template>
  <div class="flex flex-col items-center justify-between gap-3 px-4 py-3 sm:flex-row">
    <p class="text-[13px] text-muted">
      <template v-if="meta.total">Mostrando {{ meta.from }}–{{ meta.to }} de {{ meta.total }} {{ noun }}</template>
      <template v-else>Nenhum registro</template>
    </p>
    <nav v-if="meta.last_page > 1" class="flex items-center gap-1.5" aria-label="Paginação">
      <button
        type="button"
        :class="[btn, 'border-line bg-white hover:bg-surface disabled:opacity-40']"
        :disabled="meta.current_page === 1"
        aria-label="Página anterior"
        @click="emit('change', meta.current_page - 1)"
      >
        <PhCaretLeft :size="12" />
      </button>
      <template v-for="(page, i) in pages" :key="i">
        <span v-if="page === '…'" :class="[btn, 'border-line bg-white']">…</span>
        <button
          v-else
          type="button"
          :class="[btn, page === meta.current_page ? 'border-brand bg-brand text-secondary' : 'border-line bg-white hover:bg-surface']"
          :aria-current="page === meta.current_page ? 'page' : undefined"
          @click="emit('change', page)"
        >
          {{ page }}
        </button>
      </template>
      <button
        type="button"
        :class="[btn, 'border-line bg-white hover:bg-surface disabled:opacity-40']"
        :disabled="meta.current_page === meta.last_page"
        aria-label="Próxima página"
        @click="emit('change', meta.current_page + 1)"
      >
        <PhCaretRight :size="12" />
      </button>
    </nav>
  </div>
</template>
