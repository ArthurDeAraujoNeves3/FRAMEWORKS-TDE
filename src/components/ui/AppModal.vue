<script setup lang="ts">
import { PhX } from '@phosphor-icons/vue'
import { onBeforeUnmount, watch } from 'vue'

const props = withDefaults(defineProps<{ open: boolean; title: string; subtitle?: string; width?: string }>(), {
  width: 'max-w-lg',
})
const emit = defineEmits<{ close: [] }>()

function onKey(event: KeyboardEvent) {
  if (event.key === 'Escape') emit('close')
}

watch(
  () => props.open,
  (open) => {
    document.body.style.overflow = open ? 'hidden' : ''
    if (open) window.addEventListener('keydown', onKey)
    else window.removeEventListener('keydown', onKey)
  },
)
onBeforeUnmount(() => {
  document.body.style.overflow = ''
  window.removeEventListener('keydown', onKey)
})
</script>

<template>
  <Teleport to="body">
    <Transition name="fade">
      <div v-if="open" class="fixed inset-0 z-40 bg-black/45" @click="emit('close')" />
    </Transition>
    <Transition name="pop">
      <div v-if="open" class="pointer-events-none fixed inset-0 z-50 grid place-items-center p-4">
        <div
          role="dialog"
          aria-modal="true"
          :aria-label="title"
          class="pointer-events-auto flex max-h-[calc(100dvh-2rem)] w-full flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
          :class="width"
        >
          <header class="flex items-start justify-between gap-4 px-6 pt-6 pb-4">
            <div>
              <h2 class="text-lg font-semibold">{{ title }}</h2>
              <p v-if="subtitle" class="mt-0.5 text-[13px] text-muted">{{ subtitle }}</p>
            </div>
            <button
              type="button"
              aria-label="Fechar"
              class="grid size-8 place-items-center rounded-lg border border-line hover:bg-surface"
              @click="emit('close')"
            >
              <PhX :size="14" />
            </button>
          </header>
          <div class="overflow-y-auto px-6 pb-2">
            <slot />
          </div>
          <footer v-if="$slots.footer" class="flex justify-end gap-2 px-6 pt-4 pb-6">
            <slot name="footer" />
          </footer>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>
