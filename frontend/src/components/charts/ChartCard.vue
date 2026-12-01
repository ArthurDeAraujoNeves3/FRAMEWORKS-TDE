<script setup lang="ts">
import { PhChartBar, PhTable } from '@phosphor-icons/vue'
import { ref } from 'vue'

/** Moldura dos gráficos: título, subtítulo e alternância entre gráfico e tabela. */
defineProps<{ title: string; subtitle?: string; hasTable?: boolean }>()

const showTable = ref(false)
</script>

<template>
  <section class="flex min-w-0 flex-col rounded-xl border border-line bg-white p-5">
    <header class="flex items-start justify-between gap-3">
      <div class="min-w-0">
        <h2 class="font-display text-[15px] font-semibold">{{ title }}</h2>
        <p v-if="subtitle" class="mt-0.5 text-xs text-muted">{{ subtitle }}</p>
      </div>
      <button
        v-if="hasTable"
        type="button"
        class="inline-flex shrink-0 items-center gap-1.5 rounded-full px-2.5 py-1 text-xs text-muted hover:bg-surface hover:text-ink"
        :aria-pressed="showTable"
        @click="showTable = !showTable"
      >
        <component :is="showTable ? PhChartBar : PhTable" :size="14" />
        {{ showTable ? 'Ver gráfico' : 'Ver tabela' }}
      </button>
    </header>
    <div class="mt-4 flex-1">
      <slot v-if="showTable && hasTable" name="table" />
      <slot v-else />
    </div>
  </section>
</template>
