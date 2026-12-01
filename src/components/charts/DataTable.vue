<script setup lang="ts">
/** Visão em tabela dos dados de um gráfico (acessibilidade: nenhum valor fica só no gráfico). */
defineProps<{ columns: string[]; rows: (string | number)[][] }>()
</script>

<template>
  <div class="max-h-72 overflow-auto rounded-lg border border-line">
    <table class="w-full text-left text-[13px] tabular-nums">
      <thead class="sticky top-0 bg-surface">
        <tr>
          <th v-for="(col, i) in columns" :key="col" class="px-3 py-2 font-medium text-muted" :class="i > 0 && 'text-right'">{{ col }}</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(row, r) in rows" :key="r" class="border-t border-line">
          <td v-for="(cell, c) in row" :key="c" class="px-3 py-1.5" :class="c > 0 && 'text-right'">{{ cell }}</td>
        </tr>
      </tbody>
    </table>
  </div>
</template>
