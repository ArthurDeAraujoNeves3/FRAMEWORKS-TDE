import type { AlertType, FamilyStatus } from '@/types'
import { addDays, at, br, diffDays, nowIso, today } from './dates'
import {
  ABSENCE_STREAK,
  db,
  type DbAlert,
  type DbFamily,
  type DbUser,
  INACTIVE_AFTER_DAYS,
  INVITE_PENDING_DAYS,
  nextId,
  RISK_AFTER_DAYS,
} from './db'

/** Notificações geradas a partir dos dados (equivalente ao AlertScanner do backend). */

export const ALERT_LABELS: Record<AlertType, string> = {
  absence_streak: 'Faltas seguidas',
  family_risk: 'Risco de evasão',
  family_inactive: 'Família inativa',
  invite_pending: 'Convite pendente',
  invite_accepted: 'Convite aceito',
}

export const ALERT_SEVERITY: Record<AlertType, 'danger' | 'warning' | 'info'> = {
  family_inactive: 'danger',
  absence_streak: 'warning',
  family_risk: 'warning',
  invite_pending: 'warning',
  invite_accepted: 'info',
}

const COORDINATOR_ONLY: AlertType[] = ['invite_pending', 'invite_accepted']

export function familyStatus(family: DbFamily): FamilyStatus {
  const days = diffDays(family.last_activity_on, today())
  if (days >= INACTIVE_AFTER_DAYS) return 'inactive'
  if (days >= RISK_AFTER_DAYS) return 'risk'
  return 'active'
}

export const isCoordinator = (user: DbUser) => user.position === 'Coordenação geral'

export const visibleTo = (user: DbUser) => (alert: DbAlert) => isCoordinator(user) || alert.audience === 'all'

export const unreadBy = (user: DbUser) => (alert: DbAlert) => alert.resolved_at === null && !alert.readers.includes(user.id)

export function unreadCount(user: DbUser): number {
  return db.alerts.filter(visibleTo(user)).filter(unreadBy(user)).length
}

/** Nunca no futuro: o horário "natural" do alerta é limitado a agora. */
const notAfterNow = (iso: string) => (iso > nowIso() ? nowIso() : iso)

type Links = { family_id?: number | null; member_id?: number | null; user_id?: number | null }

function raise(type: AlertType, key: string, title: string, message: string, links: Links, naturalTime: string): void {
  const existing = db.alerts.find((a) => a.key === key)
  if (!existing) {
    const created = notAfterNow(naturalTime)
    db.alerts.push({
      id: nextId('alerts'),
      key,
      type,
      audience: COORDINATOR_ONLY.includes(type) ? 'coordinators' : 'all',
      title,
      message,
      family_id: links.family_id ?? null,
      member_id: links.member_id ?? null,
      user_id: links.user_id ?? null,
      resolved_at: null,
      created_at: created,
      updated_at: created,
      readers: [],
    })
    return
  }
  if (existing.title !== title || existing.message !== message || existing.resolved_at !== null) {
    Object.assign(existing, { title, message, resolved_at: null, updated_at: nowIso() })
  }
}

function resolve(match: (alert: DbAlert) => boolean): void {
  const now = nowIso()
  for (const alert of db.alerts) {
    if (alert.resolved_at === null && match(alert)) {
      alert.resolved_at = now
      alert.updated_at = now
    }
  }
}

/** Alerta para cada membro que faltou N encontros seguidos; resolve quando ele volta. */
export function checkAbsences(family: DbFamily): void {
  const attendances = db.attendances
    .filter((a) => a.family_id === family.id)
    .sort((a, b) => b.date.localeCompare(a.date))
    .slice(0, 60)
  const participants = db.members.filter((m) => m.family_id === family.id && m.participates)

  for (const member of participants) {
    let count = 0
    let last: string | null = null
    let start: string | null = null
    for (const attendance of attendances) {
      if (!attendance.members.includes(member.id)) continue
      if (attendance.present.includes(member.id)) break
      count++
      last ??= attendance.date
      start = attendance.date
    }

    if (count >= ABSENCE_STREAK && last && start) {
      raise(
        'absence_streak',
        `absence_streak:${member.id}:${start}`,
        `${member.name} faltou ${count} encontros seguidos`,
        `${family.name} · última falta em ${br(last)}. Vale entrar em contato com a família para entender o motivo.`,
        { family_id: family.id, member_id: member.id },
        at(last, 19),
      )
    } else {
      resolve((a) => a.type === 'absence_streak' && a.member_id === member.id)
    }
  }
}

/** Resolve os alertas de risco/inatividade de uma família que voltou a ficar ativa. */
export function refreshFamily(family: DbFamily): void {
  if (familyStatus(family) === 'active') {
    resolve((a) => (a.type === 'family_risk' || a.type === 'family_inactive') && a.family_id === family.id)
  }
}

export function inviteAccepted(user: DbUser): void {
  raise(
    'invite_accepted',
    `invite_accepted:${user.id}`,
    `${user.name} aceitou o convite`,
    `${user.position} · ${user.unit}. A conta já está ativa e pode acessar o painel.`,
    { user_id: user.id },
    nowIso(),
  )
  resolveInvite(user)
}

export function resolveInvite(user: DbUser): void {
  resolve((a) => a.type === 'invite_pending' && a.user_id === user.id)
}

function scanFamilyStatus(): void {
  const open: string[] = []
  for (const family of db.families) {
    const status = familyStatus(family)
    if (status === 'active') continue
    const since = family.last_activity_on
    const days = diffDays(since, today())
    const type: AlertType = status === 'risk' ? 'family_risk' : 'family_inactive'
    const key = `${type}:${family.id}:${since}`
    raise(
      type,
      key,
      status === 'risk' ? `${family.name} está em risco de evasão` : `${family.name} ficou inativa`,
      status === 'risk'
        ? `Sem presença há ${days} dias (desde ${br(since)}). Considere uma busca ativa: ligação, mensagem ou visita.`
        : `Sem presença há ${days} dias (desde ${br(since)}). Se a família voltar a participar, reative-a no painel.`,
      { family_id: family.id },
      at(addDays(since, status === 'risk' ? RISK_AFTER_DAYS : INACTIVE_AFTER_DAYS), 6),
    )
    open.push(key)
  }
  resolve((a) => (a.type === 'family_risk' || a.type === 'family_inactive') && !open.includes(a.key))
}

function scanInvites(): void {
  const open: string[] = []
  const limit = Date.now() - INVITE_PENDING_DAYS * 86_400_000
  for (const user of db.users) {
    if (user.status !== 'pending' || !user.invited_at || new Date(user.invited_at).getTime() > limit) continue
    const key = `invite_pending:${user.id}:${Math.floor(new Date(user.invited_at).getTime() / 1000)}`
    const elapsed = diffDays(user.invited_at.slice(0, 10), today())
    raise(
      'invite_pending',
      key,
      `Convite de ${user.name} sem resposta`,
      `Enviado há ${elapsed} dias para ${user.email}. Reenvie o convite se a pessoa não recebeu o e-mail.`,
      { user_id: user.id },
      new Date(new Date(user.invited_at).getTime() + INVITE_PENDING_DAYS * 86_400_000).toISOString(),
    )
    open.push(key)
  }
  resolve((a) => a.type === 'invite_pending' && !open.includes(a.key))
}

export function scan(): void {
  scanFamilyStatus()
  scanInvites()
  const withAttendances = new Set(db.attendances.map((a) => a.family_id))
  for (const family of db.families) if (withAttendances.has(family.id)) checkAbsences(family)
}

/** Primeira verificação após gerar os dados: os alertas mais antigos já aparecem como lidos. */
export function seedAlerts(): void {
  scan()
  const tenDaysAgo = new Date(Date.now() - 10 * 86_400_000).toISOString()
  for (const alert of db.alerts) {
    if (alert.created_at < tenDaysAgo) alert.readers = db.users.filter((u) => u.status === 'active').map((u) => u.id)
  }
}
