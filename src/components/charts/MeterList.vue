<script setup lang="ts">
/**
 * Lista de medidores: uma taxa (0–100%) por linha, cada uma contra o próprio total.
 * Trilho no degrau claro da mesma rampa do preenchimento.
 */
defineProps<{ rows: { label: string; value: number | null; detail?: string }[] }>()
</script>

<template>
  <ul class="flex flex-col gap-3.5">
    <li v-for="row in rows" :key="row.label" class="grid grid-cols-[minmax(0,7.5rem)_1fr_3rem] items-center gap-3 text-[13px]">
      <span class="truncate text-ink-soft" :title="row.label">{{ row.label }}</span>
      <div
        class="h-2 overflow-hidden rounded-full bg-chart-track"
        role="meter"
        aria-valuemin="0"
        aria-valuemax="100"
        :aria-valuenow="row.value ?? undefined"
        :aria-label="`${row.label}: ${row.value === null ? 'sem dados' : `${row.value}%`}${row.detail ? `, ${row.detail}` : ''}`"
        :title="row.detail"
      >
        <div v-if="row.value !== null" class="h-full rounded-full bg-chart" :style="{ width: `${row.value}%` }" />
      </div>
      <span class="text-right font-semibold tabular-nums" :class="row.value === null && 'font-normal text-muted'">
        {{ row.value === null ? '—' : `${row.value}%` }}
      </span>
    </li>
  </ul>
</template>
