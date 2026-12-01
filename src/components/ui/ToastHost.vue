<script setup lang="ts">
import { PhCheckCircle, PhWarningCircle, PhX } from '@phosphor-icons/vue'
import { dismiss, useToasts } from '@/lib/toast'

const toasts = useToasts()
</script>

<template>
  <div class="pointer-events-none fixed right-4 bottom-4 z-[60] flex w-[min(100%-2rem,22rem)] flex-col gap-2" aria-live="polite">
    <TransitionGroup name="pop">
      <div
        v-for="item in toasts"
        :key="item.id"
        class="pointer-events-auto flex items-start gap-3 rounded-xl bg-ink px-4 py-3 text-sm text-white shadow-xl"
      >
        <PhCheckCircle v-if="item.type === 'success'" :size="20" weight="fill" class="shrink-0 text-success-bar" />
        <PhWarningCircle v-else :size="20" weight="fill" class="shrink-0 text-warning-bar" />
        <span class="flex-1">{{ item.message }}</span>
        <button type="button" aria-label="Fechar aviso" class="text-white/60 hover:text-white" @click="dismiss(item.id)">
          <PhX :size="14" />
        </button>
      </div>
    </TransitionGroup>
  </div>
</template>
