<script setup lang="ts">
import { ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppDrawer from '@/components/ui/AppDrawer.vue'
import { downloadFile, errorMessage } from '@/lib/api'
import { toIsoDate } from '@/lib/format'
import { toast } from '@/lib/toast'

const props = defineProps<{ open: boolean }>()
const emit = defineEmits<{ close: [] }>()

const TYPES = [
  { value: 'evasion_alert', label: 'Alerta precoce de evasão', description: 'Famílias sem presença há mais de 60 dias.' },
  { value: 'attendance_rate', label: 'Assiduidade e taxa de retenção', description: 'Percentual de presença por família no período.' },
  { value: 'by_status', label: 'Famílias por status', description: 'Quantidade de famílias ativas, em risco e inativas.' },
  { value: 'registry', label: 'Cadastro geral de famílias', description: 'Lista completa com membros, contatos e endereço.' },
  { value: 'active_vs_inactive', label: 'Comparativo ativos vs. inativos', description: 'Evolução mês a mês da situação das famílias.' },
]

type Preset = 'last30' | 'lastMonth' | 'thisYear'

const type = ref('attendance_rate')
const from = ref('')
const to = ref('')
const format = ref<'pdf' | 'csv'>('pdf')
const preset = ref<Preset | null>('lastMonth')
const loading = ref(false)

function applyPreset(value: Preset) {
  const now = new Date()
  preset.value = value
  if (value === 'last30') {
    const start = new Date()
    start.setDate(now.getDate() - 30)
    from.value = toIsoDate(start)
    to.value = toIsoDate(now)
  } else if (value === 'lastMonth') {
    from.value = toIsoDate(new Date(now.getFullYear(), now.getMonth() - 1, 1))
    to.value = toIsoDate(new Date(now.getFullYear(), now.getMonth(), 0))
  } else {
    from.value = toIsoDate(new Date(now.getFullYear(), 0, 1))
    to.value = toIsoDate(now)
  }
}

watch(
  () => props.open,
  (open) => open && applyPreset('lastMonth'),
  { immediate: true },
)

async function generate() {
  if (!from.value || !to.value || from.value > to.value) {
    toast.error('Escolha um período válido.')
    return
  }
  loading.value = true
  try {
    await downloadFile('/reports', { type: type.value, from: from.value, to: to.value, format: format.value })
    toast.success('Relatório gerado.')
    emit('close')
  } catch (error) {
    toast.error(errorMessage(error, 'Não foi possível gerar o relatório.'))
  } finally {
    loading.value = false
  }
}

const presets: { value: Preset; label: string }[] = [
  { value: 'last30', label: 'Últimos 30 dias' },
  { value: 'lastMonth', label: 'Mês passado' },
  { value: 'thisYear', label: 'Este ano' },
]
</script>

<template>
  <AppDrawer :open="open" title="Gerar relatório" subtitle="Escolha o tipo de relatório, o período e o formato." @close="emit('close')">
    <section>
      <h3 class="text-sm font-semibold">Tipo de relatório</h3>
      <div class="mt-3 flex flex-col gap-2" role="radiogroup" aria-label="Tipo de relatório">
        <button
          v-for="item in TYPES"
          :key="item.value"
          type="button"
          role="radio"
          :aria-checked="type === item.value"
          class="flex items-start gap-3 rounded-xl border px-4 py-3 text-left transition-colors"
          :class="type === item.value ? 'border-brand bg-brand-soft/50' : 'border-line hover:bg-surface'"
          @click="type = item.value"
        >
          <span
            class="mt-0.5 grid size-4 shrink-0 place-items-center rounded-full border-2"
            :class="type === item.value ? 'border-brand' : 'border-[#c4c4c4]'"
          >
            <span v-if="type === item.value" class="size-2 rounded-full bg-brand" />
          </span>
          <span>
            <span class="block font-display text-sm font-medium">{{ item.label }}</span>
            <span class="block text-xs text-muted">{{ item.description }}</span>
          </span>
        </button>
      </div>
    </section>

    <section class="mt-6">
      <h3 class="text-sm font-semibold">Período</h3>
      <div class="mt-3 grid grid-cols-2 gap-3">
        <label class="flex h-10 items-center gap-2 rounded-lg border border-line px-3 text-sm">
          <span class="text-xs text-muted">De</span>
          <input v-model="from" type="date" class="min-w-0 flex-1 bg-transparent focus:outline-none" @input="preset = null" />
        </label>
        <label class="flex h-10 items-center gap-2 rounded-lg border border-line px-3 text-sm">
          <span class="text-xs text-muted">Até</span>
          <input v-model="to" type="date" class="min-w-0 flex-1 bg-transparent focus:outline-none" @input="preset = null" />
        </label>
      </div>
      <div class="mt-3 flex flex-wrap gap-2">
        <button
          v-for="item in presets"
          :key="item.value"
          type="button"
          class="h-7 rounded-full px-3 text-xs transition-colors"
          :class="preset === item.value ? 'bg-brand-soft text-secondary' : 'bg-surface text-ink hover:bg-line'"
          @click="applyPreset(item.value)"
        >
          {{ item.label }}
        </button>
      </div>
    </section>

    <section class="mt-6">
      <h3 class="text-sm font-semibold">Formato</h3>
      <div class="mt-3 grid grid-cols-2 gap-1 rounded-xl bg-surface p-1" role="radiogroup" aria-label="Formato">
        <button
          v-for="item in [
            { value: 'pdf', label: 'PDF' },
            { value: 'csv', label: 'Planilha (Excel)' },
          ] as const"
          :key="item.value"
          type="button"
          role="radio"
          :aria-checked="format === item.value"
          class="h-9 rounded-lg text-[13px] transition-colors"
          :class="format === item.value ? 'bg-white font-medium shadow-sm' : 'text-muted hover:text-ink'"
          @click="format = item.value"
        >
          {{ item.label }}
        </button>
      </div>
    </section>

    <template #footer>
      <AppButton variant="muted" @click="emit('close')">Cancelar</AppButton>
      <AppButton :loading="loading" @click="generate">Gerar relatório</AppButton>
    </template>
  </AppDrawer>
</template>
