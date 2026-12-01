export type FamilyStatus = 'active' | 'risk' | 'inactive'
export type AdminStatus = 'active' | 'pending' | 'inactive'

export interface User {
  id: number
  name: string
  email: string
  position: string
  unit: string
  status: AdminStatus
  is_coordinator: boolean
  invited_at: string | null
  last_login_at: string | null
}

export interface Member {
  id: number
  name: string
  relationship: string
  birth_date: string
  age: number
  cpf: string | null
  phone: string | null
  education: string | null
  is_responsible: boolean
  participates: boolean
}

export interface Family {
  id: number
  code: string
  name: string
  status: FamilyStatus
  status_label: string
  public_token: string
  members_count?: number
  responsible?: { name: string; phone: string | null } | null
  cep: string
  city: string
  street: string
  number: string
  neighborhood: string
  reference: string | null
  last_attendance_on: string | null
  /** Só vem quando a listagem é pedida com `with_attendance`. */
  last_attendance?: LastAttendance | null
  created_at: string | null
  members?: Member[]
}

export interface LastAttendance {
  date: string
  present: number
  total: number
  members: { id: number; name: string; present: boolean }[]
}

export type ActivityAction =
  | 'invited'
  | 'updated'
  | 'invite_resent'
  | 'invite_accepted'
  | 'deactivated'
  | 'activated'
  | 'family_created'
  | 'family_updated'
  | 'family_deleted'
  | 'family_reactivated'
  | 'attendance_recorded'
  | 'attendance_updated'

/** Uma alteração no sistema (conta, família ou presença): o que mudou e quem fez. */
export interface ActivityLog {
  id: number
  action: ActivityAction
  action_label: string
  subject: { type: 'account' | 'family'; id: number | null; name: string; detail: string | null }
  actor: { id: number | null; name: string } | null
  changes: Record<string, { from: string | null; to: string | null }> | null
  created_at: string
}

export type AlertType = 'absence_streak' | 'family_risk' | 'family_inactive' | 'invite_pending' | 'invite_accepted'

/** Notificação gerada pelo sistema (faltas seguidas, risco de evasão, convites...). */
export interface AppNotification {
  id: number
  type: AlertType
  type_label: string
  severity: 'danger' | 'warning' | 'info'
  title: string
  message: string
  family: { id: number; name: string; code: string } | null
  user_id: number | null
  is_read: boolean
  resolved_at: string | null
  created_at: string
  updated_at: string
}

export interface PaginationMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface Paginated<T, C = Record<string, number>> {
  data: T[]
  meta: PaginationMeta
  counts: C
}

export interface Options {
  cities: string[]
  relationships: string[]
  educations: string[]
  positions: string[]
}

/** Indicadores da tela Início (GET /api/insights). */
export interface Insights {
  period: { from: string; to: string; months: number; previous_from: string; previous_to: string }
  filters: { from: string; to: string; city: string | null; status: FamilyStatus | null }
  kpis: {
    families_total: number
    active_families: number
    new_families: number
    new_families_previous: number
    people_served: number
    presences: number
    presences_previous: number
    rate: number | null
    rate_previous: number | null
    meetings: number
    meetings_previous: number
    open_alerts: number
  }
  monthly: { month: string; presences: number; absences: number; meetings: number; rate: number | null }[]
  status: { active: number; risk: number; inactive: number }
  cities: { city: string; total: number; active: number; risk: number; inactive: number }[]
  age_bands: { band: string; presences: number; absences: number; rate: number | null }[]
  weekdays: { day: string; presences: number; meetings: number }[]
  attention: {
    id: number
    code: string
    name: string
    status: FamilyStatus
    city: string
    members_count: number
    last_attendance_on: string | null
    days_without_activity: number
  }[]
}

export interface Dashboard {
  active_families: number
  new_families_this_month: number
  presences_this_month: number
  last_update: string | null
  risk_families: number
  inactive_families: number
  risk_after_days: number
  inactive_after_days: number
}

export interface PublicMemberStats {
  id: number
  name: string
  relationship: string
  presences: number
  absences: number
  meetings: number
  rate: number | null
  total_presences: number
}

export interface PublicFamily {
  family: { name: string; code: string; city: string }
  month: string
  first_month: string
  current_month: string
  summary: {
    rate: number | null
    presences: number
    absences: number
    meetings: number
    total_presences: number
    members_count: number
  }
  members: PublicMemberStats[]
}
