<script setup lang="ts">
defineProps<{ label?: string; required?: boolean; error?: string; hint?: string; for?: string }>()
</script>

<template>
  <div class="flex min-w-0 flex-col gap-1.5">
    <label v-if="label" :for="$props.for" class="text-[13px] text-ink">
      {{ label }}<span v-if="required" class="ml-0.5 text-danger">*</span>
    </label>
    <slot />
    <p v-if="error" class="text-xs text-danger">{{ error }}</p>
    <p v-else-if="hint" class="text-xs text-muted">{{ hint }}</p>
  </div>
</template>
