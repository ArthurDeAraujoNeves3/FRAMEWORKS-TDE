<script setup lang="ts">
import { PhSpinnerGap } from '@phosphor-icons/vue'

defineProps<{ loading: boolean; empty: boolean; colspan: number; emptyText?: string }>()
</script>

<template>
  <tr v-if="loading">
    <td :colspan="colspan" class="py-14 text-center text-muted">
      <PhSpinnerGap :size="22" class="mx-auto animate-spin" />
    </td>
  </tr>
  <tr v-else-if="empty">
    <td :colspan="colspan" class="py-14 text-center text-[13px] text-muted">
      {{ emptyText ?? 'Nenhum registro encontrado.' }}
    </td>
  </tr>
</template>
