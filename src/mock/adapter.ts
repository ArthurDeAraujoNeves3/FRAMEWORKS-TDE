import { AxiosError, AxiosHeaders, type AxiosAdapter, type AxiosResponse } from 'axios'
import { handle } from './server'

/**
 * Adapter do axios que responde às chamadas com o "servidor" da demonstração,
 * sem nenhuma requisição de rede. As telas continuam usando `api.get/post/...` normalmente.
 */

const STATUS_TEXT: Record<number, string> = { 200: 'OK', 201: 'Created', 204: 'No Content', 401: 'Unauthorized', 403: 'Forbidden', 404: 'Not Found', 422: 'Unprocessable Content', 500: 'Server Error' }

/** Pequena espera para as telas mostrarem o carregamento como num servidor real. */
const latency = () => new Promise((resolve) => setTimeout(resolve, 120 + Math.random() * 230))

function parseBody(data: unknown): Record<string, unknown> {
  if (typeof data === 'string') {
    try {
      return JSON.parse(data) as Record<string, unknown>
    } catch {
      return {}
    }
  }
  return data && typeof data === 'object' ? (data as Record<string, unknown>) : {}
}

export const mockAdapter: AxiosAdapter = async (config) => {
  await latency()

  const url = new URL(config.url ?? '/', 'http://demo.local')
  const query: Record<string, unknown> = Object.fromEntries(url.searchParams)
  for (const [key, value] of Object.entries((config.params ?? {}) as Record<string, unknown>)) {
    if (value !== undefined && value !== null) query[key] = value
  }

  const authorization = String(AxiosHeaders.from(config.headers).get('Authorization') ?? '')
  const result = handle({
    method: (config.method ?? 'get').toUpperCase(),
    path: url.pathname,
    query,
    body: parseBody(config.data),
    token: authorization.startsWith('Bearer ') ? authorization.slice(7) : null,
  })

  // Cópia para que as telas não alterem os dados "do servidor" por referência
  const data = result.data instanceof Blob || typeof result.data !== 'object' ? result.data : structuredClone(result.data)

  const response: AxiosResponse = {
    data,
    status: result.status,
    statusText: STATUS_TEXT[result.status] ?? '',
    headers: AxiosHeaders.from(result.headers ?? { 'content-type': 'application/json' }),
    config,
    request: {},
  }

  if (result.status >= 400) {
    throw new AxiosError(
      `Request failed with status code ${result.status}`,
      result.status >= 500 ? AxiosError.ERR_BAD_RESPONSE : AxiosError.ERR_BAD_REQUEST,
      config,
      {},
      response,
    )
  }
  return response
}
