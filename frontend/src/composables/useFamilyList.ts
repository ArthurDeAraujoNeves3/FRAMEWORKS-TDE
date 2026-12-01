import { reactive, ref, watch } from 'vue'
import { api, errorMessage } from '@/lib/api'
import { toast } from '@/lib/toast'
import type { Family, Paginated, PaginationMeta } from '@/types'

export type FamilyCounts = { all: number; active: number; risk: number; inactive: number }

/**
 * Lista paginada de famílias com busca e filtro por status.
 * `withAttendance` traz junto o resumo do último encontro (quem veio e quem faltou).
 */
export function useFamilyList(perPage = 10, { withAttendance = false } = {}) {
  const families = ref<Family[]>([])
  const counts = ref<FamilyCounts>({ all: 0, active: 0, risk: 0, inactive: 0 })
  const meta = ref<PaginationMeta>({ current_page: 1, last_page: 1, per_page: perPage, total: 0, from: null, to: null })
  const loading = ref(true)
  const filters = reactive({ search: '', status: '', page: 1 })

  async function load() {
    loading.value = true
    try {
      const { data } = await api.get<Paginated<Family, FamilyCounts>>('/families', {
        params: {
          search: filters.search || undefined,
          status: filters.status || undefined,
          page: filters.page,
          per_page: perPage,
          with_attendance: withAttendance ? 1 : undefined,
        },
      })
      families.value = data.data
      counts.value = data.counts
      meta.value = data.meta
    } catch (error) {
      toast.error(errorMessage(error, 'Não foi possível carregar as famílias.'))
    } finally {
      loading.value = false
    }
  }

  function search() {
    filters.page = 1
    load()
  }

  function goTo(page: number) {
    filters.page = page
    load()
  }

  watch(
    () => filters.status,
    () => search(),
  )

  return { families, counts, meta, loading, filters, load, search, goTo }
}
