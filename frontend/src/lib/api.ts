import axios, { AxiosError } from 'axios'
import { mockAdapter } from '@/mock/adapter'

const TOKEN_KEY = 'bloom_token'

/**
 * Versão de demonstração (GitHub Pages): não há backend. Todas as chamadas
 * são respondidas no próprio navegador pelo `mockAdapter`, com dados mockados.
 */
export const api = axios.create({
  headers: { Accept: 'application/json' },
  adapter: mockAdapter,
})

export function getToken(): string | null {
  try {
    return localStorage.getItem(TOKEN_KEY)
  } catch {
    return null
  }
}

export function setToken(token: string | null): void {
  try {
    if (token) localStorage.setItem(TOKEN_KEY, token)
    else localStorage.removeItem(TOKEN_KEY)
  } catch {
    // armazenamento indisponível (modo privado): a sessão dura até recarregar a página
  }
}

api.interceptors.request.use((config) => {
  const token = getToken()
  if (token) config.headers.Authorization = `Bearer ${token}`
  return config
})

type UnauthorizedHandler = () => void
let onUnauthorized: UnauthorizedHandler = () => {}

/** Define o que fazer quando a API responde 401 (sessão expirada). */
export function handleUnauthorized(handler: UnauthorizedHandler): void {
  onUnauthorized = handler
}

api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (error.response?.status === 401 && getToken()) {
      setToken(null)
      onUnauthorized()
    }
    return Promise.reject(error)
  },
)

interface LaravelError {
  message?: string
  errors?: Record<string, string[]>
}

/** Erros de validação do Laravel no formato { campo: 'mensagem' }. */
export function fieldErrors(error: unknown): Record<string, string> {
  if (error instanceof AxiosError && error.response?.status === 422) {
    const data = error.response.data as LaravelError
    return Object.fromEntries(Object.entries(data.errors ?? {}).map(([key, messages]) => [key, messages[0] ?? '']))
  }
  return {}
}

/** Mensagem amigável para exibir num toast. */
export function errorMessage(error: unknown, fallback = 'Algo deu errado. Tente novamente.'): string {
  if (error instanceof AxiosError) {
    if (!error.response) return 'Não foi possível conectar ao servidor. Verifique sua internet.'
    const data = error.response.data as LaravelError
    const first = Object.values(data?.errors ?? {})[0]?.[0]
    if (first) return first
    if (error.response.status === 403) return 'Você não tem permissão para esta ação.'
    if (error.response.status === 404) return 'Registro não encontrado.'
    if (error.response.status === 429) return 'Muitas tentativas. Aguarde um minuto.'
    // 503: serviço externo indisponível (ex.: envio de e-mail), a API manda uma mensagem própria
    if (data?.message && (error.response.status < 500 || error.response.status === 503)) return data.message
  }
  return fallback
}

/** Baixa um arquivo da API (relatórios) mantendo o token. */
export async function downloadFile(url: string, params: Record<string, string>): Promise<void> {
  const response = await api.get<Blob>(url, { params, responseType: 'blob' })
  const disposition = String(response.headers['content-disposition'] ?? '')
  const filename = /filename="?([^";]+)"?/.exec(disposition)?.[1] ?? 'relatorio'
  const href = URL.createObjectURL(response.data)
  const link = document.createElement('a')
  link.href = href
  link.download = filename
  document.body.appendChild(link)
  link.click()
  link.remove()
  URL.revokeObjectURL(href)
}
