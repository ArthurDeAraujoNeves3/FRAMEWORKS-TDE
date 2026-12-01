/** Utilitários dos gráficos da tela Início. */

const nf = new Intl.NumberFormat('pt-BR')
const compact = new Intl.NumberFormat('pt-BR', { notation: 'compact', maximumFractionDigits: 1 })

/** 1.284 · 12,9 mil (compacto só a partir de 10 mil). */
export function formatNumber(value: number): string {
  return Math.abs(value) >= 10_000 ? compact.format(value) : nf.format(value)
}

export function formatPercent(value: number | null): string {
  return value === null ? '—' : `${value}%`
}

/** Escala "bonita" para o eixo Y: 0 até um teto redondo, com ~4 divisões. */
export function niceTicks(max: number, count = 4): number[] {
  if (max <= 0) return [0, 1]
  const raw = max / count
  const magnitude = 10 ** Math.floor(Math.log10(raw))
  const step = [1, 2, 2.5, 5, 10].map((m) => m * magnitude).find((s) => s >= raw) ?? raw
  const top = Math.ceil(max / step) * step
  return Array.from({ length: Math.round(top / step) + 1 }, (_, i) => Math.round(i * step * 100) / 100)
}

const MONTHS = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez']
const MONTHS_LONG = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro']

/** "2026-11" → "nov" */
export function shortMonth(value: string): string {
  return MONTHS[Number(value.slice(5, 7)) - 1] ?? value
}

/** "2026-11" → "novembro de 2026" */
export function longMonth(value: string): string {
  return `${MONTHS_LONG[Number(value.slice(5, 7)) - 1] ?? value} de ${value.slice(0, 4)}`
}

/** Caminho de uma coluna com 4px arredondados só no topo (base reta, presa ao eixo). */
export function columnPath(x: number, y: number, width: number, height: number, radius = 4): string {
  if (height <= 0) return ''
  const r = Math.min(radius, width / 2, height)
  return `M${x},${y + height} V${y + r} Q${x},${y} ${x + r},${y} H${x + width - r} Q${x + width},${y} ${x + width},${y + r} V${y + height} Z`
}
