import { ref } from 'vue'
import { api } from './api'

/** Quantidade de notificações não lidas do usuário logado (compartilhada entre telas). */
export const unreadNotifications = ref(0)

export async function refreshUnreadNotifications(): Promise<void> {
  try {
    const { data } = await api.get<{ unread: number }>('/notifications/unread-count')
    unreadNotifications.value = data.unread
  } catch {
    // o contador é só um aviso; se falhar, tenta de novo no próximo ciclo
  }
}

let timer: ReturnType<typeof setInterval> | null = null

/** Atualiza o contador agora e a cada minuto, enquanto o painel estiver aberto. */
export function startNotificationPolling(): void {
  refreshUnreadNotifications()
  timer ??= setInterval(refreshUnreadNotifications, 60_000)
}

export function stopNotificationPolling(): void {
  if (timer) clearInterval(timer)
  timer = null
}
