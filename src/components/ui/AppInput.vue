<script setup lang="ts">
import { useId } from 'vue'
import FormField from './FormField.vue'

const props = defineProps<{
  label?: string
  required?: boolean
  error?: string
  hint?: string
  type?: string
  placeholder?: string
  autocomplete?: string
  /** Função que formata o texto enquanto digita (máscara). */
  mask?: (value: string) => string
}>()

const model = defineModel<string>({ default: '' })
const id = useId()

function onInput(event: Event) {
  const input = event.target as HTMLInputElement
  const value = props.mask ? props.mask(input.value) : input.value
  input.value = value
  model.value = value
}
</script>

<template>
  <FormField :label="label" :required="required" :error="error" :hint="hint" :for="id">
    <div class="relative">
      <input
        :id="id"
        :value="model"
        :type="type ?? 'text'"
        :placeholder="placeholder"
        :autocomplete="autocomplete"
        :aria-invalid="!!error"
        class="input-base"
        :class="[error && 'input-error', $slots.suffix && 'pr-10']"
        @input="onInput"
      />
      <div v-if="$slots.suffix" class="absolute inset-y-0 right-2 flex items-center">
        <slot name="suffix" />
      </div>
    </div>
  </FormField>
</template>
