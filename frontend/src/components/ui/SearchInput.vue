<script setup lang="ts">
import { PhMagnifyingGlass } from '@phosphor-icons/vue'

defineProps<{ placeholder?: string }>()
const model = defineModel<string>({ default: '' })
const emit = defineEmits<{ submit: [] }>()
</script>

<template>
  <form class="relative w-full" role="search" @submit.prevent="emit('submit')">
    <PhMagnifyingGlass :size="16" class="pointer-events-none absolute top-1/2 left-3.5 -translate-y-1/2 text-ink-soft" />
    <input
      v-model="model"
      type="search"
      :placeholder="placeholder"
      :aria-label="placeholder"
      class="h-10 w-full rounded-full border border-line bg-white pr-4 pl-10 text-[13px] focus:border-ink-soft focus:outline-none"
    />
  </form>
</template>
