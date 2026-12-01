<script setup lang="ts">
import { computed } from 'vue'
import type { LastAttendance } from '@/types'

/**
 * Resumo visual do último encontro: uma bolinha por membro,
 * verde com ✓ para quem veio e cinza para quem faltou.
 */
const props = defineProps<{
  attendance: LastAttendance | null | undefined
  /** Só as bolinhas, sem o texto "x de y presentes" (tela de Famílias). */
  avatarsOnly?: boolean
}>()

const MAX_VISIBLE = 6

const visible = computed(() => props.attendance?.members.slice(0, MAX_VISIBLE) ?? [])
const hidden = computed(() => props.attendance?.members.slice(MAX_VISIBLE) ?? [])

function initials(name: string): string {
  const parts = name.replace(/^(Sr|Sra|Dr|Dra)\.?\s+/i, '').split(/\s+/).filter(Boolean)
  return ((parts[0]?.[0] ?? '') + (parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : '')).toUpperCase()
}

const hiddenLabel = computed(() =>
  hidden.value.map((m) => `${m.name}: ${m.present ? 'presente' : 'faltou'}`).join('\n'),
)
</script>

<template>
  <p v-if="!attendance" class="text-xs text-muted">{{ avatarsOnly ? '—' : 'Nenhum encontro registrado' }}</p>

  <div v-else class="flex flex-col gap-1.5">
    <ul class="flex flex-wrap items-center gap-1" :aria-label="`${attendance.present} de ${attendance.total} membros presentes`">
      <li
        v-for="member in visible"
        :key="member.id"
        class="relative grid size-7 place-items-center rounded-full font-display text-[10px] font-semibold"
        :class="member.present ? 'bg-brand text-secondary' : 'bg-neutral-soft text-muted'"
        :title="`${member.name}: ${member.present ? 'presente' : 'faltou'}`"
      >
        {{ initials(member.name) }}
        <span
          v-if="member.present"
          class="absolute -right-0.5 -bottom-0.5 grid size-3 place-items-center rounded-full bg-secondary text-[7px] leading-none text-white ring-2 ring-white"
          aria-hidden="true"
        >✓</span>
      </li>
      <li
        v-if="hidden.length"
        class="grid size-7 place-items-center rounded-full bg-surface text-[10px] font-semibold text-ink-soft"
        :title="hiddenLabel"
      >
        +{{ hidden.length }}
      </li>
    </ul>
    <p v-if="!avatarsOnly" class="text-xs" :class="attendance.present ? 'text-ink-soft' : 'text-muted'">
      <span class="font-semibold text-secondary">{{ attendance.present }}</span> de {{ attendance.total }} presentes
    </p>
  </div>
</template>
