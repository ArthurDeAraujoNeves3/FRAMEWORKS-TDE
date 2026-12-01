<script setup lang="ts">
import { PhCalendarBlank, PhCheck, PhSpinnerGap } from '@phosphor-icons/vue'
import { computed, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { api, errorMessage } from '@/lib/api'
import { formatLongDate, toIsoDate } from '@/lib/format'
import { toast } from '@/lib/toast'
import type { Family, Member } from '@/types'

const props = defineProps<{ family: Family | null }>()
const emit = defineEmits<{ close: []; saved: [] }>()

const members = ref<Member[]>([])
const present = ref<number[]>([])
const note = ref('')
const date = ref(toIsoDate(new Date()))
const loading = ref(false)
const saving = ref(false)
const today = toIsoDate(new Date())

const participants = computed(() => members.value.filter((m) => m.participates))
const allMarked = computed(() => participants.value.length > 0 && present.value.length === participants.value.length)

async function loadFamily(family: Family) {
  loading.value = true
  try {
    const [{ data: detail }, { data: existing }] = await Promise.all([
      api.get<{ data: Family }>(`/families/${family.id}`),
      api.get<{ data: { present: number[]; note: string | null } | null }>(`/families/${family.id}/attendance`, {
        params: { date: date.value },
      }),
    ])
    members.value = detail.data.members ?? []
    present.value = existing.data?.present ?? []
    note.value = existing.data?.note ?? ''
  } catch (error) {
    toast.error(errorMessage(error))
    emit('close')
  } finally {
    loading.value = false
  }
}

watch(
  () => props.family,
  (family) => {
    if (!family) return
    // Se a data mudar, o watcher de `date` recarrega; senão carrega aqui.
    if (date.value !== today) date.value = today
    else loadFamily(family)
  },
)

watch(date, () => {
  if (props.family && date.value) loadFamily(props.family)
})

function toggle(id: number) {
  present.value = present.value.includes(id) ? present.value.filter((p) => p !== id) : [...present.value, id]
}

function toggleAll() {
  present.value = allMarked.value ? [] : participants.value.map((m) => m.id)
}

function describe(member: Member): string {
  if (member.is_responsible) return 'Responsável'
  return `${member.relationship} · ${member.age} ${member.age === 1 ? 'ano' : 'anos'}`
}

async function save() {
  if (!props.family) return
  saving.value = true
  try {
    await api.post(`/families/${props.family.id}/attendance`, { date: date.value, present: present.value, note: note.value || null })
    toast.success(`Presença registrada: ${present.value.length} de ${participants.value.length} membros.`)
    emit('saved')
    emit('close')
  } catch (error) {
    toast.error(errorMessage(error))
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <AppModal
    :open="family !== null"
    title="Confirmar presença"
    :subtitle="family ? `${family.name} · ID ${family.code}` : ''"
    @close="emit('close')"
  >
    <label class="relative flex items-center gap-2 rounded-lg bg-surface px-3 py-2.5 text-[13px]">
      <PhCalendarBlank :size="16" weight="fill" />
      <span class="flex-1">{{ date ? formatLongDate(date) : 'Escolha a data' }}</span>
      <span class="text-xs text-secondary">Alterar</span>
      <input
        v-model="date"
        type="date"
        :max="today"
        aria-label="Data do encontro"
        class="absolute inset-0 cursor-pointer opacity-0"
      />
    </label>

    <div class="mt-5 flex items-center justify-between">
      <p class="font-display text-sm font-medium">
        Membros presentes <span class="text-muted">· {{ present.length }} de {{ participants.length }}</span>
      </p>
      <button type="button" class="text-xs text-secondary hover:underline" @click="toggleAll">
        {{ allMarked ? 'Desmarcar todos' : 'Marcar todos' }}
      </button>
    </div>

    <div v-if="loading" class="grid place-items-center py-10 text-muted">
      <PhSpinnerGap :size="22" class="animate-spin" />
    </div>
    <ul v-else class="mt-3 flex flex-col gap-2">
      <li v-for="member in participants" :key="member.id">
        <button
          type="button"
          role="checkbox"
          :aria-checked="present.includes(member.id)"
          class="flex w-full items-center gap-3 rounded-xl border px-4 py-3 text-left transition-colors"
          :class="present.includes(member.id) ? 'border-brand/30 bg-brand-soft/60' : 'border-line hover:bg-surface'"
          @click="toggle(member.id)"
        >
          <span
            class="grid size-5 shrink-0 place-items-center rounded-md border-2"
            :class="present.includes(member.id) ? 'border-brand bg-brand text-secondary' : 'border-[#c4c4c4]'"
          >
            <PhCheck v-if="present.includes(member.id)" :size="12" weight="bold" />
          </span>
          <span class="min-w-0">
            <span class="block truncate font-display text-sm font-medium">{{ member.name }}</span>
            <span class="block text-xs text-muted">{{ describe(member) }}</span>
          </span>
        </button>
      </li>
      <li v-if="!participants.length" class="py-6 text-center text-[13px] text-muted">
        Nenhum membro participa das atividades. Edite a família para incluir participantes.
      </li>
    </ul>

    <label class="mt-5 block">
      <span class="font-display text-sm font-medium">Observação (opcional)</span>
      <textarea
        v-model="note"
        rows="3"
        maxlength="500"
        placeholder="Ex.: Fabrício faltou por motivo de saúde"
        class="input-base mt-2 h-auto resize-none py-2.5"
      />
    </label>

    <template #footer>
      <AppButton variant="muted" @click="emit('close')">Cancelar</AppButton>
      <AppButton :loading="saving" :disabled="loading" @click="save">Confirmar presença</AppButton>
    </template>
  </AppModal>
</template>
