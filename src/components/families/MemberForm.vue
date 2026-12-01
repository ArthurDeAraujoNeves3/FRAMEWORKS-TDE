<script setup lang="ts">
import { computed, reactive, ref } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import { masks } from '@/lib/format'
import { useOptions } from '@/lib/options'

export interface MemberDraft {
  id?: number
  name: string
  relationship: string
  birth_date: string
  cpf: string
  education: string
  participates: boolean
}

const props = defineProps<{ position: number; initial?: MemberDraft }>()
const emit = defineEmits<{ cancel: []; save: [member: MemberDraft] }>()

const options = useOptions()
const form = reactive<MemberDraft>(
  props.initial
    ? { ...props.initial }
    : { name: '', relationship: '', birth_date: '', cpf: '', education: '', participates: true },
)
const errors = ref<Record<string, string>>({})

const ageHint = computed(() => {
  if (!form.birth_date) return undefined
  const birth = new Date(`${form.birth_date}T00:00:00`)
  const now = new Date()
  let age = now.getFullYear() - birth.getFullYear()
  if (now < new Date(now.getFullYear(), birth.getMonth(), birth.getDate())) age--
  return age >= 0 ? `${age} ${age === 1 ? 'ano' : 'anos'}` : undefined
})

function submit() {
  errors.value = {}
  if (!form.name.trim()) errors.value.name = 'Informe o nome.'
  if (!form.relationship) errors.value.relationship = 'Escolha o parentesco.'
  if (!form.birth_date) errors.value.birth_date = 'Informe a data de nascimento.'
  if (form.cpf && form.cpf.replace(/\D/g, '').length !== 11) errors.value.cpf = 'CPF incompleto.'
  if (Object.keys(errors.value).length) return
  emit('save', { ...form, name: form.name.trim() })
}
</script>

<template>
  <div class="rounded-xl border border-brand/40 bg-brand-soft/30 p-4">
    <div class="flex items-start justify-between gap-3">
      <div>
        <p class="font-display text-sm font-semibold">{{ initial ? 'Editar membro' : 'Novo membro' }}</p>
        <p class="text-xs text-muted">Preencha os dados e clique em "{{ initial ? 'Salvar' : 'Adicionar' }}".</p>
      </div>
      <span class="rounded-full border border-brand/40 bg-white px-2 py-0.5 font-display text-[11px] text-secondary">
        {{ position }}º membro
      </span>
    </div>

    <div class="mt-4 grid gap-3 sm:grid-cols-2">
      <div class="sm:col-span-2">
        <AppInput v-model="form.name" label="Nome completo" required :error="errors.name" placeholder="Nome do membro" />
      </div>
      <AppSelect
        v-model="form.relationship"
        label="Parentesco"
        required
        :options="options.relationships"
        :error="errors.relationship"
      />
      <AppInput v-model="form.birth_date" label="Data de nascimento" type="date" required :error="errors.birth_date" :hint="ageHint" />
      <AppInput v-model="form.cpf" label="CPF" placeholder="000.000.000-00" :mask="masks.cpf" :error="errors.cpf" />
      <AppSelect v-model="form.education" label="Escolaridade" :options="options.educations" placeholder="Não informado" />
    </div>

    <div class="mt-4 flex flex-wrap items-center justify-between gap-3">
      <label class="flex cursor-pointer items-center gap-2.5">
        <button
          type="button"
          role="switch"
          :aria-checked="form.participates"
          class="relative h-5 w-9 rounded-full transition-colors"
          :class="form.participates ? 'bg-brand' : 'bg-[#c4c4c4]'"
          @click="form.participates = !form.participates"
        >
          <span class="absolute top-0.5 size-4 rounded-full bg-white transition-all" :class="form.participates ? 'left-[18px]' : 'left-0.5'" />
        </button>
        <span>
          <span class="block text-[13px]">Participa das atividades</span>
          <span class="block text-[11px] text-muted">Conta na frequência da família</span>
        </span>
      </label>
      <div class="flex gap-2">
        <AppButton size="sm" variant="muted" @click="emit('cancel')">Cancelar</AppButton>
        <AppButton size="sm" @click="submit">{{ initial ? 'Salvar membro' : 'Adicionar membro' }}</AppButton>
      </div>
    </div>
  </div>
</template>
