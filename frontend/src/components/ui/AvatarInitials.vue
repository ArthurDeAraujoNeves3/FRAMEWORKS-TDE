<script setup lang="ts">
withDefaults(defineProps<{ text: string; size?: 'sm' | 'md'; tone?: 'brand' | 'info' | 'success' }>(), {
  size: 'sm',
  tone: 'brand',
})
</script>

<template>
  <span
    class="grid shrink-0 place-items-center rounded-full font-display font-semibold"
    :class="[
      size === 'sm' ? 'size-9 text-[13px]' : 'size-11 text-sm',
      {
        brand: 'bg-brand-soft text-secondary',
        info: 'bg-info-soft text-info',
        success: 'bg-success-soft text-success',
      }[tone],
    ]"
  >
    {{ text }}
  </span>
</template>
