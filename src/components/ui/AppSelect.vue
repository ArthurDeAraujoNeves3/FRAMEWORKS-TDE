<script setup lang="ts">
import { PhCaretDown } from '@phosphor-icons/vue'
import { useId } from 'vue'
import FormField from './FormField.vue'

defineProps<{
  label?: string
  required?: boolean
  error?: string
  hint?: string
  options: string[]
  placeholder?: string
}>()

const model = defineModel<string>({ default: '' })
const id = useId()
</script>

<template>
  <FormField :label="label" :required="required" :error="error" :hint="hint" :for="id">
    <div class="relative">
      <select
        :id="id"
        v-model="model"
        class="input-base appearance-none pr-9"
        :class="[error && 'input-error', !model && 'text-muted/70']"
      >
        <option value="" disabled>{{ placeholder ?? 'Selecione' }}</option>
        <option v-for="option in options" :key="option" :value="option" class="text-ink">{{ option }}</option>
      </select>
      <PhCaretDown :size="14" class="pointer-events-none absolute top-1/2 right-3 -translate-y-1/2 text-muted" />
    </div>
  </FormField>
</template>
