<script setup lang="ts">
import AppButton from './AppButton.vue'
import AppModal from './AppModal.vue'

defineProps<{ open: boolean; title: string; message: string; confirmLabel?: string; loading?: boolean }>()
const emit = defineEmits<{ close: []; confirm: [] }>()
</script>

<template>
  <AppModal :open="open" :title="title" width="max-w-md" @close="emit('close')">
    <p class="text-sm text-ink-soft">{{ message }}</p>
    <template #footer>
      <AppButton variant="muted" @click="emit('close')">Cancelar</AppButton>
      <AppButton :loading="loading" @click="emit('confirm')">{{ confirmLabel ?? 'Confirmar' }}</AppButton>
    </template>
  </AppModal>
</template>
