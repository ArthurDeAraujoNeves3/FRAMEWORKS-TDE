import { ref } from 'vue'
import { api } from './api'
import type { Options } from '@/types'

const options = ref<Options>({ cities: [], relationships: [], educations: [], positions: [] })
let loaded: Promise<void> | null = null

/** Listas dos selects (cidades, parentescos...) carregadas uma única vez. */
export function useOptions() {
  loaded ??= api
    .get<Options>('/options')
    .then(({ data }) => {
      options.value = data
    })
    .catch(() => {
      loaded = null
    })
  return options
}
