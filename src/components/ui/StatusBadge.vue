<script setup lang="ts">
import { computed } from 'vue'

const props = defineProps<{ status: string; label?: string }>()

const STYLES: Record<string, { label: string; class: string; dot: string }> = {
  active: { label: 'Ativo', class: 'bg-success-soft text-success', dot: 'bg-success-bar' },
  risk: { label: 'Risco de evasão', class: 'bg-warning-soft text-warning', dot: 'bg-warning-bar' },
  attention: { label: 'Atenção', class: 'bg-warning-soft text-warning', dot: 'bg-warning-bar' },
  pending: { label: 'Pendente', class: 'bg-info-soft text-info', dot: 'bg-info' },
  inactive: { label: 'Inativo', class: 'bg-neutral-soft text-neutral', dot: 'bg-neutral' },
  ok: { label: 'Em dia', class: 'bg-success-soft text-success', dot: 'bg-success-bar' },
}

const style = computed(() => STYLES[props.status] ?? STYLES.inactive!)
</script>

<template>
  <span
    class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 font-display text-xs font-medium whitespace-nowrap"
    :class="style.class"
  >
    <span class="size-1.5 rounded-full" :class="style.dot" />
    {{ label ?? style.label }}
  </span>
</template>
