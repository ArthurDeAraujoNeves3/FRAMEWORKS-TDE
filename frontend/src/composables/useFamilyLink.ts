import { toast } from '@/lib/toast'
import type { Family } from '@/types'

/** Link público da página "Frequência da família". */
export function familyLink(family: Pick<Family, 'public_token'>): string {
  return `${window.location.origin}${window.location.pathname}#/familia/${family.public_token}`
}

/** Compartilha o link (menu nativo no celular) ou copia para a área de transferência. */
export async function shareFamilyLink(family: Pick<Family, 'public_token' | 'name'>): Promise<void> {
  const url = familyLink(family)
  const text = `Acompanhe a frequência da ${family.name} no Bloom`

  if (navigator.share) {
    try {
      await navigator.share({ title: 'Frequência Bloom', text, url })
      return
    } catch (error) {
      if (error instanceof DOMException && error.name === 'AbortError') return
    }
  }

  try {
    await navigator.clipboard.writeText(url)
    toast.success('Link copiado para a área de transferência.')
  } catch {
    toast.error('Não foi possível copiar o link.')
  }
}
