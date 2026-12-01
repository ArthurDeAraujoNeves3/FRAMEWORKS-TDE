<script setup lang="ts">
import { PhPencilSimple, PhPlus, PhSpinnerGap, PhTrash, PhX } from '@phosphor-icons/vue'
import { computed, reactive, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppDrawer from '@/components/ui/AppDrawer.vue'
import AppInput from '@/components/ui/AppInput.vue'
import AppSelect from '@/components/ui/AppSelect.vue'
import AvatarInitials from '@/components/ui/AvatarInitials.vue'
import ConfirmModal from '@/components/ui/ConfirmModal.vue'
import { api, errorMessage, fieldErrors } from '@/lib/api'
import { digits, formatCep, initials, masks } from '@/lib/format'
import { useOptions } from '@/lib/options'
import { toast } from '@/lib/toast'
import type { Family, Member } from '@/types'
import MemberForm, { type MemberDraft } from './MemberForm.vue'

/** `null` = fechado, `'new'` = cadastro, número = edição da família com esse id. */
const props = defineProps<{ target: 'new' | number | null }>()
const emit = defineEmits<{ close: []; saved: [] }>()

const options = useOptions()

const empty = () => ({
  name: '',
  cep: '',
  city: '',
  street: '',
  number: '',
  neighborhood: '',
  reference: '',
  responsible: { name: '', cpf: '', birth_date: '', phone: '' },
})

const form = reactive(empty())
const members = ref<MemberDraft[]>([])
const editingIndex = ref<number | 'new' | null>(null)
const errors = ref<Record<string, string>>({})
const loading = ref(false)
const saving = ref(false)
const confirmDelete = ref(false)
const deleting = ref(false)

const isEdit = computed(() => typeof props.target === 'number')

function memberAge(birth: string): number {
  const date = new Date(`${birth}T00:00:00`)
  const now = new Date()
  let age = now.getFullYear() - date.getFullYear()
  if (now < new Date(now.getFullYear(), date.getMonth(), date.getDate())) age--
  return age
}

function reset() {
  Object.assign(form, empty())
  members.value = []
  editingIndex.value = null
  errors.value = {}
}

async function loadFamily(id: number) {
  loading.value = true
  try {
    const { data } = await api.get<{ data: Family }>(`/families/${id}`)
    const family = data.data
    const all = family.members ?? []
    const responsible = all.find((m) => m.is_responsible)
    Object.assign(form, {
      name: family.name,
      cep: formatCep(family.cep),
      city: family.city,
      street: family.street,
      number: family.number,
      neighborhood: family.neighborhood,
      reference: family.reference ?? '',
      responsible: {
        name: responsible?.name ?? '',
        cpf: masks.cpf(responsible?.cpf ?? ''),
        birth_date: responsible?.birth_date ?? '',
        phone: masks.phone(responsible?.phone ?? ''),
      },
    })
    members.value = all
      .filter((m) => !m.is_responsible)
      .map((m: Member) => ({
        id: m.id,
        name: m.name,
        relationship: m.relationship,
        birth_date: m.birth_date,
        cpf: masks.cpf(m.cpf ?? ''),
        education: m.education ?? '',
        participates: m.participates,
      }))
  } catch (error) {
    toast.error(errorMessage(error))
    emit('close')
  } finally {
    loading.value = false
  }
}

watch(
  () => props.target,
  (target) => {
    reset()
    if (typeof target === 'number') loadFamily(target)
  },
)

/** Preenche o endereço pelo CEP (ViaCEP). */
async function lookupCep() {
  const cep = digits(form.cep)
  if (cep.length !== 8) return
  try {
    const response = await fetch(`https://viacep.com.br/ws/${cep}/json/`)
    const data = (await response.json()) as { erro?: boolean; logradouro?: string; bairro?: string; localidade?: string }
    if (data.erro) return
    if (data.logradouro && !form.street) form.street = data.logradouro
    if (data.bairro && !form.neighborhood) form.neighborhood = data.bairro
    const city = options.value.cities.find((c) => c.localeCompare(data.localidade ?? '', 'pt', { sensitivity: 'base' }) === 0)
    if (city) form.city = city
  } catch {
    // sem internet ou ViaCEP fora do ar: o usuário preenche manualmente
  }
}

function saveMember(member: MemberDraft) {
  if (editingIndex.value === 'new') members.value.push(member)
  else if (typeof editingIndex.value === 'number') members.value[editingIndex.value] = member
  editingIndex.value = null
}

function memberError(index: number): string | undefined {
  const key = Object.keys(errors.value).find((k) => k.startsWith(`members.${index}.`))
  return key ? errors.value[key] : undefined
}

async function submit() {
  if (editingIndex.value !== null) {
    toast.error('Termine de adicionar o membro antes de salvar.')
    return
  }
  errors.value = {}
  saving.value = true
  const payload = {
    ...form,
    reference: form.reference || null,
    name: form.name || null,
    members: members.value.map((m) => ({ ...m, cpf: m.cpf || null, education: m.education || null })),
  }
  try {
    if (isEdit.value) await api.put(`/families/${props.target}`, payload)
    else await api.post('/families', payload)
    toast.success(isEdit.value ? 'Família atualizada.' : 'Família cadastrada.')
    emit('saved')
    emit('close')
  } catch (error) {
    errors.value = fieldErrors(error)
    toast.error(Object.keys(errors.value).length ? 'Confira os campos destacados.' : errorMessage(error))
  } finally {
    saving.value = false
  }
}

async function destroy() {
  deleting.value = true
  try {
    await api.delete(`/families/${props.target}`)
    toast.success('Família excluída.')
    confirmDelete.value = false
    emit('saved')
    emit('close')
  } catch (error) {
    toast.error(errorMessage(error))
  } finally {
    deleting.value = false
  }
}
</script>

<template>
  <AppDrawer
    :open="target !== null"
    :title="isEdit ? 'Editar família' : 'Nova família'"
    subtitle="Preencha os dados do responsável, o endereço e os membros."
    @close="emit('close')"
  >
    <div v-if="loading" class="grid place-items-center py-20 text-muted">
      <PhSpinnerGap :size="24" class="animate-spin" />
    </div>

    <form v-else class="flex flex-col gap-7" novalidate @submit.prevent="submit">
      <section class="flex flex-col gap-3">
        <h3 class="text-sm font-semibold">Responsável</h3>
        <AppInput
          v-model="form.responsible.name"
          label="Nome completo"
          required
          placeholder="Nome do responsável"
          :error="errors['responsible.name']"
        />
        <div class="grid gap-3 sm:grid-cols-3">
          <AppInput
            v-model="form.responsible.cpf"
            label="CPF"
            required
            placeholder="000.000.000-00"
            :mask="masks.cpf"
            :error="errors['responsible.cpf']"
          />
          <AppInput
            v-model="form.responsible.birth_date"
            label="Nascimento"
            type="date"
            required
            :error="errors['responsible.birth_date']"
          />
          <AppInput
            v-model="form.responsible.phone"
            label="Telefone"
            required
            placeholder="(88) 9 0000-0000"
            :mask="masks.phone"
            :error="errors['responsible.phone']"
          />
        </div>
        <AppInput
          v-model="form.name"
          label="Nome da família"
          placeholder="Ex.: Família Bezerra"
          hint="Se ficar em branco, usamos o último sobrenome do responsável."
          :error="errors.name"
        />
      </section>

      <section class="flex flex-col gap-3">
        <h3 class="text-sm font-semibold">Endereço</h3>
        <div class="grid gap-3 sm:grid-cols-2">
          <AppInput
            v-model="form.cep"
            label="CEP"
            required
            placeholder="00000-000"
            :mask="masks.cep"
            :error="errors.cep"
            @focusout="lookupCep"
          />
          <AppSelect v-model="form.city" label="Cidade" required :options="options.cities" :error="errors.city" />
        </div>
        <div class="grid grid-cols-[1fr_7rem] gap-3">
          <AppInput v-model="form.street" label="Rua" required placeholder="Nome da rua" :error="errors.street" />
          <AppInput v-model="form.number" label="Número" required placeholder="Nº" :error="errors.number" />
        </div>
        <div class="grid gap-3 sm:grid-cols-2">
          <AppInput v-model="form.neighborhood" label="Bairro" required placeholder="Bairro" :error="errors.neighborhood" />
          <AppInput v-model="form.reference" label="Ponto de referência" placeholder="Próximo à escola" :error="errors.reference" />
        </div>
      </section>

      <section class="flex flex-col gap-3">
        <h3 class="text-sm font-semibold">
          Membros da família <span class="text-muted">· {{ members.length + 1 }}</span>
        </h3>

        <template v-for="(member, index) in members" :key="member.id ?? `new-${index}`">
          <MemberForm
            v-if="editingIndex === index"
            :position="index + 2"
            :initial="member"
            @cancel="editingIndex = null"
            @save="saveMember"
          />
          <div v-else class="flex items-center gap-3 rounded-xl border px-4 py-3" :class="memberError(index) ? 'border-brand' : 'border-line'">
            <AvatarInitials :text="initials(member.name)" />
            <div class="min-w-0 flex-1">
              <p class="truncate font-display text-sm font-medium">{{ member.name }}</p>
              <p class="text-xs text-muted">
                {{ member.relationship }} · {{ memberAge(member.birth_date) }} anos
                <span v-if="!member.participates"> · não participa</span>
              </p>
              <p v-if="memberError(index)" class="text-xs text-danger">{{ memberError(index) }}</p>
            </div>
            <button
              type="button"
              class="grid size-8 place-items-center rounded-lg border border-line hover:bg-surface"
              :aria-label="`Editar ${member.name}`"
              @click="editingIndex = index"
            >
              <PhPencilSimple :size="14" />
            </button>
            <button
              type="button"
              class="grid size-8 place-items-center rounded-lg border border-line hover:bg-surface"
              :aria-label="`Remover ${member.name}`"
              @click="members.splice(index, 1)"
            >
              <PhX :size="14" />
            </button>
          </div>
        </template>

        <MemberForm v-if="editingIndex === 'new'" :position="members.length + 2" @cancel="editingIndex = null" @save="saveMember" />
        <button
          v-else-if="editingIndex === null"
          type="button"
          class="flex h-11 items-center justify-center gap-2 rounded-xl border border-dashed border-brand/60 text-[13px] text-secondary transition-colors hover:bg-brand-soft/40"
          @click="editingIndex = 'new'"
        >
          <PhPlus :size="14" weight="bold" /> Adicionar membro
        </button>
        <p class="text-xs text-muted">O responsável já conta como o 1º membro.</p>
      </section>
    </form>

    <template #footer>
      <AppButton v-if="isEdit" variant="ghost" class="mr-auto" @click="confirmDelete = true">
        <PhTrash :size="16" /> Excluir
      </AppButton>
      <AppButton variant="muted" @click="emit('close')">Cancelar</AppButton>
      <AppButton :loading="saving" :disabled="loading" @click="submit">Salvar família</AppButton>
    </template>
  </AppDrawer>

  <ConfirmModal
    :open="confirmDelete"
    title="Excluir família?"
    message="Todos os membros e o histórico de presenças desta família serão apagados. Esta ação não pode ser desfeita."
    confirm-label="Excluir família"
    :loading="deleting"
    @close="confirmDelete = false"
    @confirm="destroy"
  />
</template>
