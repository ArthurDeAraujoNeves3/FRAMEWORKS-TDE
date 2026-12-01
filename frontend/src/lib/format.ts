const MONTHS_SHORT = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez']
const MONTHS = [
  'janeiro',
  'fevereiro',
  'março',
  'abril',
  'maio',
  'junho',
  'julho',
  'agosto',
  'setembro',
  'outubro',
  'novembro',
  'dezembro',
]
const WEEKDAYS = ['Domingo', 'Segunda-feira', 'Terça-feira', 'Quarta-feira', 'Quinta-feira', 'Sexta-feira', 'Sábado']

export const digits = (value: string | null | undefined): string => (value ?? '').replace(/\D/g, '')

export function formatPhone(value: string | null | undefined): string {
  const d = digits(value)
  if (d.length === 11) return `(${d.slice(0, 2)}) ${d.slice(2, 7)}-${d.slice(7)}`
  if (d.length === 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`
  return value ?? ''
}

export function formatCep(value: string | null | undefined): string {
  const d = digits(value)
  return d.length === 8 ? `${d.slice(0, 5)}-${d.slice(5)}` : (value ?? '')
}

/** Máscaras aplicadas enquanto o usuário digita. */
export const masks = {
  cpf(value: string): string {
    const d = digits(value).slice(0, 11)
    return d
      .replace(/^(\d{3})(\d)/, '$1.$2')
      .replace(/^(\d{3})\.(\d{3})(\d)/, '$1.$2.$3')
      .replace(/\.(\d{3})(\d)/, '.$1-$2')
  },
  phone(value: string): string {
    const d = digits(value).slice(0, 11)
    if (d.length <= 2) return d.length ? `(${d}` : ''
    if (d.length <= 6) return `(${d.slice(0, 2)}) ${d.slice(2)}`
    if (d.length <= 10) return `(${d.slice(0, 2)}) ${d.slice(2, 6)}-${d.slice(6)}`
    return `(${d.slice(0, 2)}) ${d.slice(2, 3)} ${d.slice(3, 7)}-${d.slice(7)}`
  },
  cep(value: string): string {
    const d = digits(value).slice(0, 8)
    return d.length > 5 ? `${d.slice(0, 5)}-${d.slice(5)}` : d
  },
}

/** Converte "2026-11-09" em Date local (sem deslocar o fuso). */
export function parseDate(value: string): Date {
  const [y, m, d] = value.slice(0, 10).split('-').map(Number)
  return new Date(y ?? 1970, (m ?? 1) - 1, d ?? 1)
}

export function toIsoDate(date: Date): string {
  const pad = (n: number) => String(n).padStart(2, '0')
  return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`
}

/** "10 nov 2026" */
export function formatShortDate(value: string | null | undefined): string {
  if (!value) return '—'
  const date = parseDate(value)
  return `${String(date.getDate()).padStart(2, '0')} ${MONTHS_SHORT[date.getMonth()]} ${date.getFullYear()}`
}

/** "09/11/2026" */
export function formatDate(value: string | null | undefined): string {
  if (!value) return '—'
  const date = parseDate(value)
  return date.toLocaleDateString('pt-BR')
}

/** "Segunda-feira, 9 de novembro de 2026" */
export function formatLongDate(value: string): string {
  const date = parseDate(value)
  return `${WEEKDAYS[date.getDay()]}, ${date.getDate()} de ${MONTHS[date.getMonth()]} de ${date.getFullYear()}`
}

/** "Hoje, 14:20" · "Ontem, 17:05" · "02 nov 2026" */
export function formatLastAccess(value: string | null | undefined): string {
  if (!value) return '—'
  const date = new Date(value)
  const time = date.toLocaleTimeString('pt-BR', { hour: '2-digit', minute: '2-digit' })
  const today = new Date()
  const yesterday = new Date()
  yesterday.setDate(today.getDate() - 1)
  if (date.toDateString() === today.toDateString()) return `Hoje, ${time}`
  if (date.toDateString() === yesterday.toDateString()) return `Ontem, ${time}`
  return formatShortDate(toIsoDate(date))
}

/** "novembro de 2026" a partir de "2026-11" */
export function formatMonth(value: string): string {
  const [y, m] = value.split('-').map(Number)
  return `${MONTHS[(m ?? 1) - 1]} de ${y}`
}

export const currentMonthName = (): string => MONTHS[new Date().getMonth()] ?? ''

/** Pessoas: primeira letra do primeiro e do último nome ("Arthur de Araujo" → "AA"). */
export function initials(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean)
  const first = parts[0]?.[0] ?? ''
  const last = parts.length > 1 ? (parts[parts.length - 1]?.[0] ?? '') : (parts[0]?.[1] ?? '')
  return (first + last).toUpperCase()
}

/** Famílias: duas primeiras letras do sobrenome ("Família Marcondes" → "MA"). */
export function familyInitials(name: string): string {
  return name.replace(/^Família\s+/i, '').trim().slice(0, 2).toUpperCase()
}

export function plural(count: number, singular: string, pluralWord: string): string {
  return `${count} ${count === 1 ? singular : pluralWord}`
}
