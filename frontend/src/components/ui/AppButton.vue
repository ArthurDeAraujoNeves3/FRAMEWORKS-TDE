<script setup lang="ts">
import { PhSpinnerGap } from '@phosphor-icons/vue'
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    variant?: 'primary' | 'secondary' | 'ghost' | 'muted' | 'dark'
    size?: 'sm' | 'md'
    type?: 'button' | 'submit'
    loading?: boolean
    disabled?: boolean
    block?: boolean
  }>(),
  { variant: 'primary', size: 'md', type: 'button', loading: false, disabled: false, block: false },
)

const classes = computed(() => [
  'inline-flex items-center justify-center gap-2 rounded-full font-sans whitespace-nowrap transition-colors disabled:cursor-not-allowed disabled:opacity-60',
  props.size === 'sm' ? 'h-8 px-3.5 text-xs' : 'h-10 px-5 text-sm',
  props.block && 'w-full',
  {
    primary: 'bg-brand text-secondary hover:bg-brand-dark',
    secondary: 'border border-line bg-white text-ink-soft hover:bg-surface',
    ghost: 'text-secondary hover:bg-brand-soft',
    muted: 'bg-[#a8a8a8] text-white hover:bg-[#949494]',
    dark: 'bg-ink text-white hover:bg-black',
  }[props.variant],
])
</script>

<template>
  <button :type="type" :class="classes" :disabled="disabled || loading">
    <PhSpinnerGap v-if="loading" class="animate-spin" :size="16" />
    <slot />
  </button>
</template>
