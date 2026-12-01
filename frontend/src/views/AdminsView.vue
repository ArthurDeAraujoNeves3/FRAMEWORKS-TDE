<script setup lang="ts">
import { PhUser, PhX } from '@phosphor-icons/vue'
import { computed, onMounted, reactive, ref, watch } from 'vue'
import AdminModal from '@/components/admins/AdminModal.vue'
import AppButton from '@/components/ui/AppButton.vue'
import AvatarInitials from '@/components/ui/AvatarInitials.vue'
import ConfirmModal from '@/components/ui/ConfirmModal.vue'
import FilterTabs from '@/components/ui/FilterTabs.vue'
import IconButton from '@/components/ui/IconButton.vue'
import SearchInput from '@/components/ui/SearchInput.vue'
import StatusBadge from '@/components/ui/StatusBadge.vue'
import TableState from '@/components/ui/TableState.vue'
import { api, errorMessage } from '@/lib/api'
import { formatLastAccess, formatShortDate, initials, plural } from '@/lib/format'
import { useSession } from '@/lib/session'
import { toast } from '@/lib/toast'
import type { User } from '@/types'

type Counts = { all: number; active: number; pending: number; inactive: number }

const { user: me, isCoordinator } = useSession()
const admins = ref<User[]>([])
const counts = ref<Counts>({ all: 0, active: 0, pending: 0, inactive: 0 })
const loading = ref(true)
const filters = reactive({ search: '', status: '' })
const modalTarget = ref<'new' | User | null>(null)
const toDeactivate = ref<User | null>(null)
const busy = ref<number | null>(null)

const tabs = computed(() => [
  { value: '', label: 'Todos', count: counts.value.all },
  { value: 'active', label: 'Ativos', count: counts.value.active },
  { value: 'pending', label: 'Convites pendentes', count: counts.value.pending },
  { value: 'inactive', label: 'Inativos', count: counts.value.inactive },
])

async function load() {
  loading.value = true
  try {
    const { data } = await api.get<{ data: User[]; counts: Counts }>('/admins', {
      params: { search: filters.search || undefined, status: filters.status || undefined },
    })
    admins.value = data.data
    counts.value = data.counts
  } catch (error) {
    toast.error(errorMessage(error, 'Não foi possível carregar os administradores.'))
  } finally {
    loading.value = false
  }
}

async function action(admin: User, path: string, message: string) {
  busy.value = admin.id
  try {
    await api.post(`/admins/${admin.id}/${path}`)
    toast.success(message)
    await load()
  } catch (error) {
    toast.error(errorMessage(error))
  } finally {
    busy.value = null
  }
}

async function deactivate() {
  if (!toDeactivate.value) return
  await action(toDeactivate.value, 'deactivate', `Acesso de ${toDeactivate.value.name} desativado.`)
  toDeactivate.value = null
}

function lastAccess(admin: User): string {
  if (admin.status === 'pending') return `Convite enviado em ${formatShortDate(admin.invited_at?.slice(0, 10)).slice(0, 6)}`
  return formatLastAccess(admin.last_login_at)
}

watch(() => filters.status, load)
onMounted(load)
</script>

<template>
  <h1 class="mt-3 text-2xl font-bold">Administradores</h1>

  <section class="mt-5 flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-end">
    <div class="flex flex-1 gap-2 lg:max-w-md">
      <SearchInput v-model="filters.search" placeholder="Pesquisar por nome ou e-mail" @submit="load" />
      <AppButton @click="load">Pesquisar</AppButton>
    </div>
    <AppButton v-if="isCoordinator" class="lg:ml-4" @click="modalTarget = 'new'">Convidar administrador</AppButton>
  </section>

  <FilterTabs v-model="filters.status" :tabs="tabs" class="mt-4" />

  <section class="mt-4 overflow-hidden rounded-xl border border-line">
    <div class="overflow-x-auto">
      <table class="w-full min-w-[860px] text-left text-sm">
        <thead class="bg-surface">
          <tr class="table-head">
            <th class="px-4 py-3 font-medium">Administrador</th>
            <th class="px-4 py-3 font-medium">Função</th>
            <th class="px-4 py-3 font-medium">Unidade</th>
            <th class="px-4 py-3 font-medium">Último acesso</th>
            <th class="px-4 py-3 font-medium">Status</th>
            <th v-if="isCoordinator" class="px-4 py-3 text-right font-medium">Ações</th>
          </tr>
        </thead>
        <tbody>
          <TableState :loading="loading" :empty="!admins.length" :colspan="6" empty-text="Nenhum administrador encontrado." />
          <template v-if="!loading">
            <tr v-for="admin in admins" :key="admin.id" class="border-t border-line">
              <td class="px-4 py-3">
                <div class="flex items-center gap-3">
                  <AvatarInitials :text="initials(admin.name)" />
                  <div class="min-w-0">
                    <p class="truncate font-display font-medium">
                      {{ admin.name }}
                      <span v-if="admin.id === me?.id" class="ml-1 text-xs font-normal text-muted">(você)</span>
                    </p>
                    <p class="truncate text-xs text-muted">{{ admin.email }}</p>
                  </div>
                </div>
              </td>
              <td class="px-4 py-3">{{ admin.position }}</td>
              <td class="px-4 py-3">{{ admin.unit }}</td>
              <td class="px-4 py-3 whitespace-nowrap" :class="admin.status !== 'active' && 'text-muted'">{{ lastAccess(admin) }}</td>
              <td class="px-4 py-3"><StatusBadge :status="admin.status" /></td>
              <td v-if="isCoordinator" class="px-4 py-3">
                <div class="flex items-center justify-end gap-2">
                  <button
                    v-if="admin.status === 'pending'"
                    type="button"
                    class="text-[13px] text-secondary hover:underline disabled:opacity-50"
                    :disabled="busy === admin.id"
                    @click="action(admin, 'resend-invite', `Convite reenviado para ${admin.email}.`)"
                  >
                    Reenviar convite
                  </button>
                  <template v-else>
                    <IconButton label="Editar administrador" @click="modalTarget = admin">
                      <PhUser :size="16" weight="fill" />
                    </IconButton>
                    <AppButton
                      v-if="admin.status === 'inactive'"
                      size="sm"
                      variant="secondary"
                      :loading="busy === admin.id"
                      @click="action(admin, 'activate', `Acesso de ${admin.name} reativado.`)"
                    >
                      Reativar
                    </AppButton>
                    <IconButton
                      v-else
                      label="Desativar acesso"
                      :disabled="admin.id === me?.id"
                      @click="toDeactivate = admin"
                    >
                      <PhX :size="14" />
                    </IconButton>
                  </template>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <p class="border-t border-line px-4 py-3 text-xs text-muted">
      {{ plural(counts.all, 'administrador', 'administradores') }} · Apenas a Coordenação geral pode convidar ou desativar acessos.
    </p>
  </section>

  <AdminModal :target="modalTarget" @close="modalTarget = null" @saved="load" />
  <ConfirmModal
    :open="toDeactivate !== null"
    title="Desativar acesso?"
    :message="`${toDeactivate?.name ?? ''} não conseguirá mais entrar no painel. Você pode reativar depois.`"
    confirm-label="Desativar"
    :loading="busy !== null"
    @close="toDeactivate = null"
    @confirm="deactivate"
  />
</template>
