import { familyStatus } from './alerts'
import { addMonths, br, diffDays, endOfMonth, startOfMonth, today } from './dates'
import { db, INACTIVE_AFTER_DAYS, RISK_AFTER_DAYS } from './db'

/** Relatórios em tabela (equivalente ao ReportBuilder do backend). */

export interface Report {
  title: string
  description: string
  period: string
  columns: string[]
  rows: (string | number | null)[][]
  summary: Record<string, string | number>
}

export const REPORT_TYPES = {
  evasion_alert: { title: 'Alerta precoce de evasão', description: 'Famílias sem presença há mais de 60 dias.' },
  attendance_rate: { title: 'Assiduidade e taxa de retenção', description: 'Percentual de presença por família no período.' },
  by_status: { title: 'Famílias por status', description: 'Quantidade de famílias ativas, em risco e inativas.' },
  registry: { title: 'Cadastro geral de famílias', description: 'Lista completa com membros, contatos e endereço.' },
  active_vs_inactive: { title: 'Comparativo ativos vs. inativos', description: 'Evolução mês a mês da situação das famílias.' },
} as const

export type ReportType = keyof typeof REPORT_TYPES

const STATUS_LABEL = { active: 'Ativo', risk: 'Risco de evasão', inactive: 'Inativo' } as const
const MONTHS = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro']

export const rate = (presences: number, absences: number): number | null =>
  presences + absences > 0 ? Math.round((presences / (presences + absences)) * 100) : null

function phone(value: string | null | undefined): string {
  if (!value) return ''
  return value.length === 11
    ? `(${value.slice(0, 2)}) ${value.slice(2, 7)}-${value.slice(7)}`
    : `(${value.slice(0, 2)}) ${value.slice(2, 6)}-${value.slice(6)}`
}

const byName = <T extends { name: string }>(a: T, b: T) => a.name.localeCompare(b.name, 'pt')
const responsibleOf = (familyId: number) => db.members.find((m) => m.family_id === familyId && m.is_responsible)

export function buildReport(type: ReportType, from: string, to: string): Report {
  const meta = REPORT_TYPES[type]
  const period = `${br(from)} a ${br(to)}`
  const [columns, rows, summary] = {
    evasion_alert: evasionAlert,
    attendance_rate: () => attendanceRate(from, to),
    by_status: byStatus,
    registry,
    active_vs_inactive: () => activeVsInactive(from, to),
  }[type]()
  return { title: meta.title, description: meta.description, period, columns, rows, summary }
}

type Built = [string[], (string | number | null)[][], Record<string, string | number>]

function evasionAlert(): Built {
  const t = today()
  const rows = db.families
    .filter((f) => diffDays(f.last_activity_on, t) >= RISK_AFTER_DAYS)
    .sort((a, b) => a.last_activity_on.localeCompare(b.last_activity_on))
    .map((f) => {
      const r = responsibleOf(f.id)
      return [
        f.code,
        f.name,
        r?.name ?? null,
        phone(r?.phone),
        f.city,
        f.last_attendance_on ? br(f.last_attendance_on) : 'Nunca',
        diffDays(f.last_activity_on, t),
        STATUS_LABEL[familyStatus(f)],
      ]
    })
  return [
    ['Código', 'Família', 'Responsável', 'Telefone', 'Cidade', 'Última presença', 'Dias sem atividade', 'Status'],
    rows,
    { 'Famílias em alerta': rows.length },
  ]
}

function attendanceRate(from: string, to: string): Built {
  let totalPresences = 0
  let totalAbsences = 0
  const rows = [...db.families].sort(byName).map((family) => {
    const attendances = db.attendances.filter((a) => a.family_id === family.id && a.date >= from && a.date <= to)
    const presences = attendances.reduce((sum, a) => sum + a.present.length, 0)
    const absences = attendances.reduce((sum, a) => sum + a.members.length - a.present.length, 0)
    totalPresences += presences
    totalAbsences += absences
    const r = rate(presences, absences)
    return [family.code, family.name, attendances.length, presences, absences, r === null ? '—' : `${r}%`]
  })
  const overall = rate(totalPresences, totalAbsences)
  return [
    ['Código', 'Família', 'Encontros', 'Presenças', 'Faltas', 'Taxa de presença'],
    rows,
    {
      'Presenças no período': totalPresences,
      'Faltas no período': totalAbsences,
      'Taxa geral': overall === null ? '—' : `${overall}%`,
    },
  ]
}

function byStatus(): Built {
  const order = ['active', 'risk', 'inactive']
  const families = [...db.families].sort(byName)
  const rows = [...families]
    .sort((a, b) => order.indexOf(familyStatus(a)) - order.indexOf(familyStatus(b)))
    .map((f) => [
      STATUS_LABEL[familyStatus(f)],
      f.code,
      f.name,
      responsibleOf(f.id)?.name ?? null,
      db.members.filter((m) => m.family_id === f.id).length,
      f.city,
      f.last_attendance_on ? br(f.last_attendance_on) : 'Nunca',
    ])
  const count = (status: string) => families.filter((f) => familyStatus(f) === status).length
  return [
    ['Status', 'Código', 'Família', 'Responsável', 'Membros', 'Cidade', 'Última presença'],
    rows,
    { Ativas: count('active'), 'Em risco': count('risk'), Inativas: count('inactive'), Total: families.length },
  ]
}

function registry(): Built {
  const families = [...db.families].sort(byName)
  const rows: Built[1] = []
  for (const family of families) {
    const members = db.members
      .filter((m) => m.family_id === family.id)
      .sort((a, b) => Number(b.is_responsible) - Number(a.is_responsible) || a.birth_date.localeCompare(b.birth_date))
    for (const member of members) {
      rows.push([
        family.code,
        family.name,
        member.name,
        member.relationship,
        br(member.birth_date),
        phone(member.phone),
        `${family.street}, ${family.number} — ${family.neighborhood}`,
        family.city,
      ])
    }
  }
  return [
    ['Código', 'Família', 'Membro', 'Parentesco', 'Nascimento', 'Telefone', 'Endereço', 'Cidade'],
    rows,
    { Famílias: families.length, Pessoas: rows.length },
  ]
}

function activeVsInactive(from: string, to: string): Built {
  const t = today()
  const presenceDates = new Map<number, string[]>()
  for (const a of [...db.attendances].sort((x, y) => x.date.localeCompare(y.date))) {
    if (a.present.length === 0) continue
    presenceDates.set(a.family_id, [...(presenceDates.get(a.family_id) ?? []), a.date])
  }

  const rows: Built[1] = []
  for (let month = startOfMonth(from); month <= to; month = addMonths(month, 1)) {
    const end = endOfMonth(month) > t ? t : endOfMonth(month)
    const counts = { active: 0, risk: 0, inactive: 0 }
    for (const family of db.families) {
      const created = family.created_at.slice(0, 10)
      if (created > end) continue
      const lastPresence = (presenceDates.get(family.id) ?? []).filter((d) => d <= end).pop()
      const reference = lastPresence && lastPresence > created ? lastPresence : created
      const days = diffDays(reference, end)
      counts[days >= INACTIVE_AFTER_DAYS ? 'inactive' : days >= RISK_AFTER_DAYS ? 'risk' : 'active']++
    }
    const total = counts.active + counts.risk + counts.inactive
    const [y, m] = month.split('-')
    rows.push([
      `${MONTHS[Number(m) - 1]}/${y}`,
      counts.active,
      counts.risk,
      counts.inactive,
      total,
      total > 0 ? `${Math.round((counts.active / total) * 100)}%` : '—',
    ])
  }
  return [['Mês', 'Ativas', 'Em risco', 'Inativas', 'Total', '% ativas'], rows, {}]
}

/** CSV com BOM e ponto e vírgula, que o Excel em português abre direto. */
export function buildCsv(report: Report): Blob {
  const line = (values: (string | number | null)[]) =>
    values
      .map((v) => {
        const s = v === null ? '' : String(v)
        return /[;"\n\r\t ]/.test(s) ? `"${s.replace(/"/g, '""')}"` : s
      })
      .join(';')

  const lines = [line([`${report.title} — ${report.period}`]), '', line(report.columns), ...report.rows.map(line)]
  const summary = Object.entries(report.summary)
  if (summary.length) lines.push('', ...summary.map(([label, value]) => line([label, value])))
  return new Blob([`﻿${lines.join('\n')}\n`], { type: 'text/csv;charset=utf-8' })
}

/** "Alerta precoce de evasão" → "alerta-precoce-de-evasao" */
export function slug(text: string): string {
  return text
    .normalize('NFD')
    .replace(/[̀-ͯ]/g, '')
    .toLowerCase()
    .replace(/[^a-z0-9]+/g, '-')
    .replace(/^-|-$/g, '')
}
