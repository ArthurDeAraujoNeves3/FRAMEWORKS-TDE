<script setup lang="ts">
import { computed, reactive, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppModal from '@/components/ui/AppModal.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'
import { useOptions } from '@/lib/options'
import { toast } from '@/lib/toast'
import type { User } from '@/types'

/** `null` = fechado, `'new'` = convite, usuário = edição. */
const props = defineProps<{ target: 'new' | User | null }>()
const emit = defineEmits<{ close: []; saved: [] }>()

const options = useOptions()
const form = reactive({ name: '', email: '', position: '', unit: '' })
const errors = ref<Record<string, string>>({})
const saving = ref(false)
const isEdit = computed(() => props.target !== null && props.target !== 'new')

watch(
  () => props.target,
  (target) => {
    errors.value = {}
    if (target && target !== 'new') {
      Object.assign(form, { name: target.name, email: target.email, position: target.position, unit: target.unit })
    } else {
      Object.assign(form, { name: '', email: '', position: '', unit: '' })
    }
  },
)

async function submit() {
  errors.value = {}
  saving.value = true
  try {
    if (props.target && props.target !== 'new') {
      await api.put(`/admins/${props.target.id}`, form)
      toast.success('Administrador atualizado.')
    } else {
      await api.post('/admins', form)
      toast.success(`Convite enviado para ${form.email}.`)
    }
    emit('saved')
    emit('close')
  } catch (error) {
    errors.value = fieldErrors(error)
    if (!Object.keys(errors.value).length) toast.error(errorMessage(error))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal
    :open="target !== null"
    :title="isEdit ? 'Editar administrador' : 'Convidar administrador'"
    :subtitle="isEdit ? undefined : 'A pessoa recebe um e-mail para criar a própria senha.'"
    @close="emit('close')"
  >
    <form class="flex flex-col gap-3" novalidate @submit.prevent="submit">
      <AppInput v-model="form.name" label="Nome completo" required placeholder="Nome do administrador" :error="errors.name" />
      <AppInput
        v-model="form.email"
        label="E-mail da instituição"
        type="email"
        required
        placeholder="nome@bloom.org.br"
        :error="errors.email"
      />
      <div class="grid gap-3 sm:grid-cols-2">
        <AppSelect v-model="form.position" label="Função" required :options="options.positions" :error="errors.position" />
        <AppSelect v-model="form.unit" label="Unidade" required :options="options.cities" :error="errors.unit" />
      </div>
      <button type="submit" class="hidden" />
    </form>
    <template #footer>
      <AppButton variant="muted" @click="emit('close')">Cancelar</AppButton>
      <AppButton :loading="saving" @click="submit">{{ isEdit ? 'Salvar' : 'Enviar convite' }}</AppButton>
    </template>
  </AppModal>
</template>
