/**
 * Datas no formato AAAA-MM-DD, sempre no fuso local do navegador.
 * Os cálculos usam UTC por dentro para não sofrer com horário de verão.
 */

const pad = (n: number) => String(n).padStart(2, '0')

function toUtc(iso: string): number {
  const [y, m, d] = iso.slice(0, 10).split('-').map(Number)
  return Date.UTC(y ?? 1970, (m ?? 1) - 1, d ?? 1)
}

function fromUtc(ms: number): string {
  const date = new Date(ms)
  return `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`
}

export function today(): string {
  const now = new Date()
  return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`
}

export const nowIso = (): string => new Date().toISOString()

export const addDays = (iso: string, days: number): string => fromUtc(toUtc(iso) + days * 86_400_000)

export function addMonths(iso: string, months: number): string {
  const [y, m, d] = iso.slice(0, 10).split('-').map(Number)
  const target = new Date(Date.UTC(y ?? 1970, (m ?? 1) - 1 + months, 1))
  const lastDay = new Date(Date.UTC(target.getUTCFullYear(), target.getUTCMonth() + 1, 0)).getUTCDate()
  target.setUTCDate(Math.min(d ?? 1, lastDay))
  return fromUtc(target.getTime())
}

/** Dias inteiros de `from` até `to` (positivo quando `to` é depois). */
export const diffDays = (from: string, to: string): number => Math.round((toUtc(to) - toUtc(from)) / 86_400_000)

/** 0 = domingo ... 6 = sábado */
export const weekday = (iso: string): number => new Date(toUtc(iso)).getUTCDay()

export const monthOf = (iso: string): string => iso.slice(0, 7)

export const startOfMonth = (iso: string): string => `${iso.slice(0, 7)}-01`

export function endOfMonth(iso: string): string {
  const [y, m] = iso.slice(0, 7).split('-').map(Number)
  return fromUtc(Date.UTC(y ?? 1970, m ?? 1, 0))
}

/** Meses inteiros entre dois meses AAAA-MM. */
export function diffMonths(from: string, to: string): number {
  const [fy, fm] = from.split('-').map(Number)
  const [ty, tm] = to.split('-').map(Number)
  return ((ty ?? 0) - (fy ?? 0)) * 12 + ((tm ?? 0) - (fm ?? 0))
}

/** Idade completa em anos na data de hoje. */
export function age(birthDate: string, on = today()): number {
  const [by, bm, bd] = birthDate.split('-').map(Number)
  const [ty, tm, td] = on.split('-').map(Number)
  let years = (ty ?? 0) - (by ?? 0)
  if ((tm ?? 0) < (bm ?? 0) || ((tm ?? 0) === (bm ?? 0) && (td ?? 0) < (bd ?? 0))) years--
  return Math.max(0, years)
}

/** "30/11/2026" */
export function br(iso: string): string {
  const [y, m, d] = iso.slice(0, 10).split('-')
  return `${d}/${m}/${y}`
}

/** Data AAAA-MM-DD + horário local → ISO 8601 completo. */
export function at(iso: string, hours: number, minutes = 0): string {
  const [y, m, d] = iso.split('-').map(Number)
  return new Date(y ?? 1970, (m ?? 1) - 1, d ?? 1, hours, minutes).toISOString()
}

export const isValidDate = (value: unknown): value is string =>
  typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value) && !Number.isNaN(toUtc(value)) && fromUtc(toUtc(value)) === value
