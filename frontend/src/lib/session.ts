import { computed, ref } from 'vue'
import { api, getToken, setToken } from './api'
import { DEMO_LOGIN } from '@/mock/db'
import type { User } from '@/types'

const user = ref<User | null>(null)
let loading: Promise<User | null> | null = null

export function useSession() {
  return {
    user,
    isLoggedIn: computed(() => user.value !== null),
    isCoordinator: computed(() => user.value?.is_coordinator ?? false),
  }
}

async function fetchSession(): Promise<User | null> {
  if (getToken()) {
    try {
      const { data } = await api.get<{ data: User }>('/me')
      return (user.value = data.data)
    } catch {
      setToken(null)
    }
  }
  // Versão de demonstração sem tela de login: entra direto com o acesso da coordenação
  try {
    const { data } = await api.post<{ token: string; user: User }>('/login', DEMO_LOGIN)
    startSession(data.token, data.user)
    return data.user
  } catch {
    return null
  }
}

/** Carrega o usuário logado (uma vez); sem sessão salva, entra automaticamente. */
export function loadSession(): Promise<User | null> {
  if (user.value) return Promise.resolve(user.value)
  loading ??= fetchSession().finally(() => (loading = null))
  return loading
}

export function startSession(token: string, sessionUser: User): void {
  setToken(token)
  user.value = sessionUser
}

export function clearSession(): void {
  setToken(null)
  user.value = null
}
