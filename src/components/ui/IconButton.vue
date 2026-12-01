<script setup lang="ts">
defineProps<{ label: string; disabled?: boolean }>()
</script>

<template>
  <button
    type="button"
    :aria-label="label"
    :title="label"
    :disabled="disabled"
    class="grid size-8 shrink-0 place-items-center rounded-lg border border-line bg-white text-ink transition-colors hover:bg-surface disabled:opacity-50"
  >
    <slot />
  </button>
</template>
