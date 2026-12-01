<script setup lang="ts">
import { PhCopy, PhDownloadSimple, PhShareNetwork } from '@phosphor-icons/vue'
import QRCode from 'qrcode'
import { computed, ref, watch } from 'vue'
import AppButton from '@/components/ui/AppButton.vue'
import AppModal from '@/components/ui/AppModal.vue'
import { familyLink, shareFamilyLink } from '@/composables/useFamilyLink'
import { toast } from '@/lib/toast'
import type { Family } from '@/types'

const props = defineProps<{ family: Family | null }>()
const emit = defineEmits<{ close: [] }>()

const qr = ref('')
const link = computed(() => (props.family ? familyLink(props.family) : ''))

watch(
  () => props.family,
  async (family) => {
    qr.value = family ? await QRCode.toDataURL(familyLink(family), { width: 480, margin: 1, color: { dark: '#1d1d1d' } }) : ''
  },
)

async function copy() {
  try {
    await navigator.clipboard.writeText(link.value)
    toast.success('Link copiado.')
  } catch {
    toast.error('Não foi possível copiar o link.')
  }
}
</script>

<template>
  <AppModal
    :open="family !== null"
    title="QR code da família"
    :subtitle="family ? `${family.name} · ID ${family.code}` : ''"
    width="max-w-sm"
    @close="emit('close')"
  >
    <div class="flex flex-col items-center gap-4">
      <p class="text-center text-[13px] text-muted">
        A família pode escanear este código para acompanhar a própria frequência, sem precisar de senha.
      </p>
      <img v-if="qr" :src="qr" alt="QR code do link da família" class="size-56 rounded-xl border border-line p-2" />
      <div class="flex w-full items-center gap-2 rounded-lg bg-surface px-3 py-2">
        <span class="flex-1 truncate text-xs text-ink-soft">{{ link }}</span>
        <button type="button" class="text-ink-soft hover:text-ink" aria-label="Copiar link" @click="copy">
          <PhCopy :size="16" />
        </button>
      </div>
    </div>
    <template #footer>
      <a
        v-if="family && qr"
        :href="qr"
        :download="`qrcode-${family.code}.png`"
        class="inline-flex h-10 items-center gap-2 rounded-full border border-line px-5 text-sm text-ink-soft hover:bg-surface"
      >
        <PhDownloadSimple :size="16" /> Baixar
      </a>
      <AppButton v-if="family" @click="shareFamilyLink(family)"><PhShareNetwork :size="16" /> Compartilhar</AppButton>
    </template>
  </AppModal>
</template>
