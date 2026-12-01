<script setup lang="ts">
import {
  PhBell,
  PhCaretRight,
  PhChartLineUp,
  PhClockCounterClockwise,
  PhHouseLine,
  PhArrowCounterClockwise,
  PhList,
  PhSquaresFour,
  PhUsersThree,
  PhX,
} from '@phosphor-icons/vue'
import { computed, onMounted, onUnmounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import BrandLogo from '@/components/BrandLogo.vue'
import BrandBanner from '@/components/BrandBanner.vue'
import { startNotificationPolling, stopNotificationPolling, unreadNotifications } from '@/lib/notifications'
import { clearSession, useSession } from '@/lib/session'
import { resetDemo } from '@/mock/server'

const route = useRoute()
const { user, isCoordinator } = useSession()
const menuOpen = ref(false)
const resetting = ref(false)

const links = computed(() => [
  { to: '/inicio', label: 'Início', icon: PhChartLineUp },
  { to: '/frequencia', label: 'Frequência', icon: PhSquaresFour },
  { to: '/familias', label: 'Famílias', icon: PhHouseLine },
  { to: '/administradores', label: 'Administradores', icon: PhUsersThree },
  { to: '/notificacoes', label: 'Notificações', icon: PhBell, badge: true },
  // Histórico de alterações: só a coordenação geral vê
  ...(isCoordinator.value ? [{ to: '/historico', label: 'Histórico', icon: PhClockCounterClockwise }] : []),
])

watch(() => route.fullPath, () => (menuOpen.value = false))

onMounted(startNotificationPolling)
onUnmounted(stopNotificationPolling)

/** Apaga o que foi feito na demonstração e volta aos dados (e ao acesso) iniciais. */
function restoreDemo() {
  if (!window.confirm('Restaurar os dados iniciais da demonstração? Tudo o que foi cadastrado neste navegador será apagado.')) return
  resetting.value = true
  resetDemo()
  clearSession()
  window.location.reload()
}
</script>

<template>
  <div class="min-h-dvh bg-white lg:pl-60">
    <!-- Menu lateral -->
    <Transition name="fade">
      <div v-if="menuOpen" class="fixed inset-0 z-30 bg-black/45 lg:hidden" @click="menuOpen = false" />
    </Transition>
    <aside
      class="fixed inset-y-0 left-0 z-40 flex w-60 flex-col bg-sidebar px-5 py-6 transition-transform lg:translate-x-0"
      :class="menuOpen ? 'translate-x-0' : '-translate-x-full'"
    >
      <div class="flex items-center justify-between">
        <BrandLogo tone="light" />
        <button type="button" class="text-white/70 lg:hidden" aria-label="Fechar menu" @click="menuOpen = false">
          <PhX :size="20" />
        </button>
      </div>

      <nav class="mt-12 flex flex-col gap-2" aria-label="Menu principal">
        <RouterLink
          v-for="link in links"
          :key="link.to"
          :to="link.to"
          class="flex h-12 items-center gap-3 rounded-2xl px-4 text-sm text-white/90 transition-colors hover:bg-white/10"
          active-class="!bg-white !text-ink"
        >
          <component :is="link.icon" :size="20" weight="fill" />
          {{ link.label }}
          <span
            v-if="'badge' in link && unreadNotifications > 0"
            class="ml-auto grid h-5 min-w-5 place-items-center rounded-full bg-brand px-1.5 text-[11px] font-semibold text-secondary"
            :aria-label="`${unreadNotifications} não lidas`"
          >
            {{ unreadNotifications > 99 ? '99+' : unreadNotifications }}
          </span>
        </RouterLink>
      </nav>

      <div class="mt-auto flex flex-col gap-3">
        <div v-if="user" class="px-1 text-xs text-white/60">
          <p class="truncate font-display text-[13px] font-medium text-white">{{ user.name }}</p>
          <p class="truncate">{{ user.position }}</p>
        </div>
        <button
          type="button"
          class="flex h-10 items-center justify-center gap-2 rounded-full bg-[#9a9a9a] text-[13px] text-white transition-colors hover:bg-[#8a8a8a] disabled:opacity-60"
          :disabled="resetting"
          @click="restoreDemo"
        >
          <PhArrowCounterClockwise :size="16" />
          Restaurar dados iniciais
        </button>
      </div>
    </aside>

    <!-- Conteúdo -->
    <div class="relative">
      <div class="h-36 overflow-hidden sm:h-48 lg:h-52">
        <BrandBanner />
      </div>

      <button
        type="button"
        class="absolute top-4 left-4 grid size-10 place-items-center rounded-xl bg-white/95 shadow lg:hidden"
        aria-label="Abrir menu"
        @click="menuOpen = true"
      >
        <PhList :size="20" />
        <!-- Ponto de aviso no celular quando há notificações não lidas -->
        <span v-if="unreadNotifications > 0" class="absolute -top-1 -right-1 size-3 rounded-full bg-danger ring-2 ring-white" />
      </button>

      <main class="relative -mt-6 min-h-[calc(100dvh-8rem)] rounded-t-3xl bg-white px-4 pt-6 pb-10 sm:px-6 lg:px-8">
        <nav class="flex items-center gap-2 text-[13px] text-ink-soft" aria-label="Você está em">
          <span>Painel administrativo</span>
          <PhCaretRight :size="12" />
          <span>{{ route.meta.title }}</span>
        </nav>
        <RouterView />
      </main>
    </div>
  </div>
</template>
