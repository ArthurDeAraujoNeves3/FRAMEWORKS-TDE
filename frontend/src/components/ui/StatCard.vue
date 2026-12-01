<script setup lang="ts">
defineProps<{
  label: string
  value: string | number
  hint?: string
  hintTone?: 'muted' | 'success' | 'warning' | 'white'
  featured?: boolean
  loading?: boolean
}>()
</script>

<template>
  <div
    class="flex flex-col gap-1.5 rounded-2xl p-4 sm:p-5"
    :class="featured ? 'bg-brand text-secondary shadow-[0_8px_20px_-6px_rgba(31,70,71,0.25)]' : 'border border-line bg-white'"
  >
    <div class="flex items-center justify-between gap-2">
      <span class="text-[13px]" :class="featured ? 'text-secondary/80' : 'text-muted'">{{ label }}</span>
      <slot name="icon" />
    </div>
    <span v-if="loading" class="my-1 h-8 w-16 animate-pulse rounded bg-surface" />
    <span v-else class="font-display text-[28px] leading-tight font-semibold">{{ value }}</span>
    <slot />
    <span
      v-if="hint"
      class="text-xs"
      :class="
        {
          muted: 'text-muted',
          success: 'text-success',
          warning: 'text-warning',
          white: 'text-secondary',
        }[hintTone ?? 'muted']
      "
    >
      {{ hint }}
    </span>
  </div>
</template>
