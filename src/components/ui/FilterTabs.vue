<script setup lang="ts">
defineProps<{ tabs: { value: string; label: string; count?: number }[] }>()
const model = defineModel<string>({ required: true })
</script>

<template>
  <div class="flex flex-wrap gap-2" role="tablist">
    <button
      v-for="tab in tabs"
      :key="tab.value"
      type="button"
      role="tab"
      :aria-selected="model === tab.value"
      class="inline-flex h-8 items-center gap-1.5 rounded-full border px-3.5 text-[13px] transition-colors"
      :class="model === tab.value ? 'border-ink bg-ink text-white' : 'border-line bg-white text-ink hover:bg-surface'"
      @click="model = tab.value"
    >
      {{ tab.label }}
      <span v-if="tab.count !== undefined" class="text-[11px]" :class="model === tab.value ? 'text-white/70' : 'text-muted'">
        {{ tab.count }}
      </span>
    </button>
  </div>
</template>
