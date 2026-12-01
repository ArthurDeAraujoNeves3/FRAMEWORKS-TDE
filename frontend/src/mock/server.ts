import type { ActivityAction, AlertType, FamilyStatus } from '@/types'
import { ALERT_LABELS, ALERT_SEVERITY, checkAbsences, familyStatus, inviteAccepted, isCoordinator, refreshFamily, resolveInvite, scan, seedAlerts, unreadBy, unreadCount, visibleTo } from './alerts'
import { addDays, addMonths, age, diffDays, diffMonths, endOfMonth, isValidDate, monthOf, nowIso, startOfMonth, today, weekday } from './dates'
import {
  CITIES,
  db,
  type DbAttendance,
  type DbFamily,
  type DbLog,
  type DbMember,
  type DbUser,
  EDUCATIONS,
  INACTIVE_AFTER_DAYS,
  nextId,
  POSITIONS,
  RELATIONSHIPS,
  randomToken,
  resetDb,
  RISK_AFTER_DAYS,
  save,
} from './db'
import { buildPdf } from './pdf'
import { buildCsv, buildReport, rate, REPORT_TYPES, type ReportType, slug } from './reports'

/**
 * "Servidor" da demonstração: responde às mesmas rotas da API Laravel,
 * no mesmo formato, usando os dados guardados no navegador.
 */

export interface MockRequest {
  method: string
  path: string
  query: Record<string, unknown>
  body: Record<string, unknown>
  token: string | null
}

export interface MockResponse {
  status: number
  data: unknown
  headers?: Record<string, string>
}

class HttpError extends Error {
  constructor(
    public status: number,
    public data: unknown,
  ) {
    super(`HTTP ${status}`)
  }
}

const abort = (status: number, message: string): never => {
  throw new HttpError(status, { message })
}

/** Erros de validação no formato do Laravel (422). */
class Validator {
  errors: Record<string, string> = {}

  add(field: string, message: string): void {
    this.errors[field] ??= message
  }

  check(): void {
    const messages = Object.values(this.errors)
    if (!messages.length) return
    const extra = messages.length > 1 ? ` (e mais ${messages.length - 1} ${messages.length === 2 ? 'erro' : 'erros'})` : ''
    throw new HttpError(422, {
      message: `${messages[0]}${extra}`,
      errors: Object.fromEntries(Object.entries(this.errors).map(([k, v]) => [k, [v]])),
    })
  }
}

const fail = (field: string, message: string): never => {
  const v = new Validator()
  v.add(field, message)
  v.check()
  throw new Error('unreachable')
}

// ---------------------------------------------------------------------------
// Utilitários
// ---------------------------------------------------------------------------

const str = (value: unknown): string | undefined => (typeof value === 'string' && value.trim() !== '' ? value.trim() : typeof value === 'number' ? String(value) : undefined)
const int = (value: unknown, fallback: number): number => {
  const n = Number(value)
  return Number.isInteger(n) && n > 0 ? n : fallback
}
const digitsOf = (value: unknown): string => (typeof value === 'string' ? value.replace(/\D/g, '') : '')
const normalize = (text: string) => text.normalize('NFD').replace(/[̀-ͯ]/g, '').toLowerCase()
const contains = (haystack: string | null | undefined, needle: string) => !!haystack && normalize(haystack).includes(normalize(needle))
const isEmail = (value: string) => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(value)
const isMonth = (value: string) => /^\d{4}-(0[1-9]|1[0-2])$/.test(value)
/** Resposta com status/cabeçalhos próprios (o padrão é 200 com o objeto retornado). */
class Reply {
  constructor(
    public status: number,
    public data: unknown,
    public headers?: Record<string, string>,
  ) {}
}
const created = (data: unknown) => new Reply(201, data)
const noContent = () => new Reply(204, '')

function paginate<T>(items: T[], page: number, perPage: number) {
  const total = items.length
  const data = items.slice((page - 1) * perPage, page * perPage)
  const from = data.length ? (page - 1) * perPage + 1 : null
  return {
    data,
    meta: { current_page: page, last_page: Math.max(1, Math.ceil(total / perPage)), per_page: perPage, total, from, to: from === null ? null : from + data.length - 1 },
  }
}

function isValidCpf(cpf: string): boolean {
  if (!/^\d{11}$/.test(cpf) || /^(\d)\1{10}$/.test(cpf)) return false
  for (let t = 9; t < 11; t++) {
    let sum = 0
    for (let i = 0; i < t; i++) sum += Number(cpf[i]) * (t + 1 - i)
    if (Number(cpf[t]) !== ((10 * sum) % 11) % 10) return false
  }
  return true
}

/** Link do app (com o roteamento por # do GitHub Pages). */
const appUrl = (path: string) => `${window.location.origin}${window.location.pathname}#${path}`

// ---------------------------------------------------------------------------
// Serialização (mesmo formato dos Resources do Laravel)
// ---------------------------------------------------------------------------

const userResource = (u: DbUser) => ({
  id: u.id,
  name: u.name,
  email: u.email,
  position: u.position,
  unit: u.unit,
  status: u.status,
  is_coordinator: isCoordinator(u),
  invited_at: u.invited_at,
  last_login_at: u.last_login_at,
})

const STATUS_LABEL: Record<FamilyStatus, string> = { active: 'Ativo', risk: 'Risco de evasão', inactive: 'Inativo' }

const membersOf = (familyId: number) =>
  db.members
    .filter((m) => m.family_id === familyId)
    .sort((a, b) => Number(b.is_responsible) - Number(a.is_responsible) || a.birth_date.localeCompare(b.birth_date))

const responsibleOf = (familyId: number) => db.members.find((m) => m.family_id === familyId && m.is_responsible) ?? null

const memberResource = (m: DbMember) => ({
  id: m.id,
  name: m.name,
  relationship: m.relationship,
  birth_date: m.birth_date,
  age: age(m.birth_date),
  cpf: m.cpf,
  phone: m.phone,
  education: m.education,
  is_responsible: m.is_responsible,
  participates: m.participates,
})

function lastAttendanceSummary(family: DbFamily) {
  const latest = db.attendances.filter((a) => a.family_id === family.id).sort((a, b) => b.date.localeCompare(a.date))[0]
  if (!latest) return null
  const members = membersOf(family.id)
    .filter((m) => m.participates || latest.present.includes(m.id))
    .map((m) => ({ id: m.id, name: m.name, present: latest.present.includes(m.id) }))
  return { date: latest.date, present: members.filter((m) => m.present).length, total: members.length, members }
}

function familyResource(f: DbFamily, include: { responsible?: boolean; count?: boolean; members?: boolean; lastAttendance?: boolean } = {}) {
  const status = familyStatus(f)
  const responsible = responsibleOf(f.id)
  return {
    id: f.id,
    code: f.code,
    name: f.name,
    status,
    status_label: STATUS_LABEL[status],
    public_token: f.public_token,
    ...(include.count ? { members_count: db.members.filter((m) => m.family_id === f.id).length } : {}),
    ...(include.responsible ? { responsible: responsible ? { name: responsible.name, phone: responsible.phone } : null } : {}),
    cep: f.cep,
    city: f.city,
    street: f.street,
    number: f.number,
    neighborhood: f.neighborhood,
    reference: f.reference,
    last_attendance_on: f.last_attendance_on,
    ...(include.lastAttendance ? { last_attendance: lastAttendanceSummary(f) } : {}),
    created_at: f.created_at.slice(0, 10),
    ...(include.members ? { members: membersOf(f.id).map(memberResource) } : {}),
  }
}

const ACTION_LABELS: Record<ActivityAction, string> = {
  invited: 'Convite enviado',
  updated: 'Conta alterada',
  invite_resent: 'Convite reenviado',
  invite_accepted: 'Convite aceito',
  deactivated: 'Acesso desativado',
  activated: 'Acesso reativado',
  family_created: 'Família cadastrada',
  family_updated: 'Família alterada',
  family_deleted: 'Família excluída',
  family_reactivated: 'Família reativada',
  attendance_recorded: 'Presença registrada',
  attendance_updated: 'Presença alterada',
}

const logResource = (l: DbLog) => ({
  id: l.id,
  action: l.action,
  action_label: ACTION_LABELS[l.action],
  subject: { type: l.subject_type, id: l.subject_id, name: l.subject_name, detail: l.subject_detail },
  actor: l.actor_name === null ? null : { id: l.actor_id, name: l.actor_name },
  changes: l.changes,
  created_at: l.created_at,
})

// ---------------------------------------------------------------------------
// Histórico de alterações
// ---------------------------------------------------------------------------

type Changes = Record<string, { from: string | null; to: string | null }>

function diff(before: Record<string, string | null>, after: Record<string, string | null>): Changes {
  const changes: Changes = {}
  for (const [field, value] of Object.entries(after)) {
    if ((before[field] ?? null) !== value) changes[field] = { from: before[field] ?? null, to: value }
  }
  return changes
}

function writeLog(action: ActivityAction, actor: DbUser | null, subject: { type: 'account' | 'family'; id: number; name: string; detail: string | null }, changes: Changes | null = null) {
  db.logs.push({
    id: nextId('logs'),
    actor_id: actor?.id ?? null,
    actor_name: actor?.name ?? null,
    subject_type: subject.type,
    subject_id: subject.id,
    subject_name: subject.name,
    subject_detail: subject.detail,
    action,
    changes: changes && Object.keys(changes).length ? changes : null,
    created_at: nowIso(),
  })
}

const accountLog = (u: DbUser, action: ActivityAction, actor: DbUser | null, changes: Changes | null = null) =>
  writeLog(action, actor, { type: 'account', id: u.id, name: u.name, detail: u.email }, changes)

const familyLog = (f: DbFamily, action: ActivityAction, actor: DbUser | null, changes: Changes | null = null) =>
  writeLog(action, actor, { type: 'family', id: f.id, name: f.name, detail: `ID ${f.code}` }, changes)

// ---------------------------------------------------------------------------
// Rotas
// ---------------------------------------------------------------------------

interface Ctx {
  req: MockRequest
  params: string[]
  user: DbUser
}

type Handler = (ctx: Ctx) => unknown

const routes: { method: string; pattern: RegExp; handler: Handler; auth: boolean }[] = []
const route = (method: string, path: string, handler: Handler, auth = true) =>
  routes.push({ method, pattern: new RegExp(`^${path.replace(/:\w+/g, '([^/]+)')}$`), handler, auth })

// --- Autenticação -----------------------------------------------------------

function issueToken(user: DbUser): string {
  const token = `demo|${randomToken(40)}`
  db.tokens[token] = user.id
  return token
}

route(
  'POST',
  '/login',
  ({ req }) => {
    const v = new Validator()
    const email = str(req.body.email)
    const password = typeof req.body.password === 'string' ? req.body.password : ''
    if (!email) v.add('email', 'O campo e-mail é obrigatório.')
    else if (!isEmail(email)) v.add('email', 'O campo e-mail deve ser um e-mail válido.')
    if (!password) v.add('password', 'O campo senha é obrigatório.')
    v.check()

    const user = db.users.find((u) => u.email.toLowerCase() === email!.toLowerCase())
    if (!user || !user.password || user.password !== password) fail('email', 'E-mail ou senha incorretos.')
    if (user!.status !== 'active') fail('email', 'Seu acesso está desativado. Procure a coordenação geral.')

    user!.last_login_at = nowIso()
    return { token: issueToken(user!), user: userResource(user!) }
  },
  false,
)

route('GET', '/me', ({ user }) => ({ data: userResource(user) }))

route('POST', '/logout', ({ req }) => {
  if (req.token) delete db.tokens[req.token]
  return noContent()
})

route('GET', '/options', () => ({
  cities: [...CITIES],
  relationships: [...RELATIONSHIPS],
  educations: [...EDUCATIONS],
  positions: [...POSITIONS],
}))

// --- Convites ---------------------------------------------------------------

function findPending(token: string): DbUser {
  const user = db.users.find((u) => u.invite_token === token && u.status === 'pending')
  return user ?? abort(404, 'Convite não encontrado.')
}

route('GET', '/invites/:token', ({ params }) => {
  const user = findPending(decodeURIComponent(params[0]!))
  return { data: { name: user.name, email: user.email } }
}, false)

route(
  'POST',
  '/invites/:token',
  ({ req, params }) => {
    const user = findPending(decodeURIComponent(params[0]!))
    const password = typeof req.body.password === 'string' ? req.body.password : ''
    const v = new Validator()
    if (!password) v.add('password', 'O campo senha é obrigatório.')
    else if (password !== req.body.password_confirmation) v.add('password', 'A confirmação de senha não confere.')
    else if (password.length < 8) v.add('password', 'O campo senha deve ter pelo menos 8 caracteres.')
    v.check()

    Object.assign(user, { password, status: 'active', invite_token: null, last_login_at: nowIso() })
    accountLog(user, 'invite_accepted', user)
    inviteAccepted(user)
    return { token: issueToken(user), user: userResource(user) }
  },
  false,
)

// --- Painel -----------------------------------------------------------------

route('GET', '/dashboard', () => {
  const t = today()
  const monthStart = startOfMonth(t)
  const monthEnd = endOfMonth(t)
  const lastUpdate = db.attendances.reduce<string | null>((max, a) => (max === null || a.updated_at > max ? a.updated_at : max), null)
  return {
    data: {
      active_families: db.families.filter((f) => familyStatus(f) === 'active').length,
      new_families_this_month: db.families.filter((f) => f.created_at.slice(0, 10) >= monthStart).length,
      presences_this_month: db.attendances.filter((a) => a.date >= monthStart && a.date <= monthEnd).reduce((sum, a) => sum + a.present.length, 0),
      last_update: lastUpdate,
      risk_families: db.families.filter((f) => familyStatus(f) === 'risk').length,
      inactive_families: db.families.filter((f) => familyStatus(f) === 'inactive').length,
      risk_after_days: RISK_AFTER_DAYS,
      inactive_after_days: INACTIVE_AFTER_DAYS,
    },
  }
})

const AGE_BANDS = [
  { label: '0 a 5 anos', min: 0, max: 5 },
  { label: '6 a 11 anos', min: 6, max: 11 },
  { label: '12 a 17 anos', min: 12, max: 17 },
  { label: '18 a 29 anos', min: 18, max: 29 },
  { label: '30 a 59 anos', min: 30, max: 59 },
  { label: '60 anos ou mais', min: 60, max: 200 },
]
const WEEKDAYS = ['Dom', 'Seg', 'Ter', 'Qua', 'Qui', 'Sex', 'Sáb']

route('GET', '/insights', ({ req, user }) => {
  scan()
  const q = req.query
  const v = new Validator()
  const fromParam = str(q.from)
  const toParam = str(q.to)
  const city = str(q.city)
  const status = str(q.status) as FamilyStatus | undefined
  if (fromParam && !isMonth(fromParam)) v.add('from', 'O campo from deve estar no formato AAAA-MM.')
  if (toParam && !isMonth(toParam)) v.add('to', 'O campo to deve estar no formato AAAA-MM.')
  if (city && !(CITIES as readonly string[]).includes(city)) v.add('city', 'A cidade selecionada é inválida.')
  if (status && !['active', 'risk', 'inactive'].includes(status)) v.add('status', 'A situação selecionada é inválida.')
  v.check()

  const t = today()
  let to = toParam ? endOfMonth(`${toParam}-01`) : endOfMonth(t)
  if (to > endOfMonth(t)) to = endOfMonth(t)
  const from = fromParam ? `${fromParam}-01` : addMonths(startOfMonth(to), -11)
  if (from > to) fail('from', 'O mês inicial precisa ser anterior ao mês final.')
  const months = diffMonths(monthOf(from), monthOf(to)) + 1
  if (months > 36) fail('from', 'Escolha um período de até 36 meses.')

  const previousFrom = addMonths(from, -months)
  const previousTo = addDays(from, -1)

  const families = db.families.filter((f) => (!city || f.city === city) && (!status || familyStatus(f) === status))
  const familyIds = new Set(families.map((f) => f.id))
  const memberById = new Map(db.members.map((m) => [m.id, m]))

  type Mark = { attendance_id: number; date: string; present: boolean; age: number }
  const marks: Mark[] = []
  for (const a of db.attendances) {
    if (!familyIds.has(a.family_id) || a.date < previousFrom || a.date > to) continue
    for (const id of a.members) {
      const member = memberById.get(id)
      if (member) marks.push({ attendance_id: a.id, date: a.date, present: a.present.includes(id), age: age(member.birth_date) })
    }
  }
  const current = marks.filter((m) => m.date >= from && m.date <= to)
  const previous = marks.filter((m) => m.date >= previousFrom && m.date <= previousTo)

  const presences = (rows: Mark[]) => rows.filter((m) => m.present).length
  const rateOf = (rows: Mark[]) => rate(presences(rows), rows.length - presences(rows))
  const meetings = (rows: Mark[]) => new Set(rows.map((m) => m.attendance_id)).size
  const createdBetween = (start: string, end: string) => families.filter((f) => f.created_at.slice(0, 10) >= start && f.created_at.slice(0, 10) <= end).length
  const filtered = !!city || !!status
  const countStatus = (list: DbFamily[], s: FamilyStatus) => list.filter((f) => familyStatus(f) === s).length

  const monthly = Array.from({ length: months }, (_, i) => {
    const month = monthOf(addMonths(from, i))
    const rows = current.filter((m) => monthOf(m.date) === month)
    const p = presences(rows)
    return { month, presences: p, absences: rows.length - p, meetings: meetings(rows), rate: rate(p, rows.length - p) }
  })

  return {
    data: {
      period: { from, to: to > t ? t : to, months, previous_from: previousFrom, previous_to: previousTo },
      filters: { from: monthOf(from), to: monthOf(to), city: city ?? null, status: status ?? null },
      kpis: {
        families_total: families.length,
        active_families: countStatus(families, 'active'),
        new_families: createdBetween(from, to),
        new_families_previous: createdBetween(previousFrom, previousTo),
        people_served: db.members.filter((m) => m.participates && familyIds.has(m.family_id)).length,
        presences: presences(current),
        presences_previous: presences(previous),
        rate: rateOf(current),
        rate_previous: rateOf(previous),
        meetings: meetings(current),
        meetings_previous: meetings(previous),
        open_alerts: db.alerts
          .filter(visibleTo(user))
          .filter((a) => a.resolved_at === null && (!filtered || (a.family_id !== null && familyIds.has(a.family_id)))).length,
      },
      monthly,
      status: { active: countStatus(families, 'active'), risk: countStatus(families, 'risk'), inactive: countStatus(families, 'inactive') },
      cities: CITIES.map((c) => {
        const inCity = families.filter((f) => f.city === c)
        return { city: c, total: inCity.length, active: countStatus(inCity, 'active'), risk: countStatus(inCity, 'risk'), inactive: countStatus(inCity, 'inactive') }
      }).sort((a, b) => b.total - a.total),
      age_bands: AGE_BANDS.map((band) => {
        const rows = current.filter((m) => m.age >= band.min && m.age <= band.max)
        const p = presences(rows)
        return { band: band.label, presences: p, absences: rows.length - p, rate: rate(p, rows.length - p) }
      }),
      weekdays: [1, 2, 3, 4, 5, 6, 0].map((dow) => {
        const rows = current.filter((m) => weekday(m.date) === dow)
        return { day: WEEKDAYS[dow], presences: presences(rows), meetings: meetings(rows) }
      }),
      attention: families
        .filter((f) => familyStatus(f) !== 'active')
        .sort((a, b) => (familyStatus(a) === 'risk' ? 0 : 1) - (familyStatus(b) === 'risk' ? 0 : 1) || a.last_activity_on.localeCompare(b.last_activity_on))
        .slice(0, 6)
        .map((f) => ({
          id: f.id,
          code: f.code,
          name: f.name,
          status: familyStatus(f),
          city: f.city,
          members_count: db.members.filter((m) => m.family_id === f.id).length,
          last_attendance_on: f.last_attendance_on,
          days_without_activity: diffDays(f.last_activity_on, t),
        })),
    },
  }
})

// --- Famílias ---------------------------------------------------------------

function findFamily(id: string | undefined): DbFamily {
  return db.families.find((f) => f.id === Number(id)) ?? abort(404, 'Registro não encontrado.')
}

function searchFamilies(term: string | undefined): DbFamily[] {
  if (!term) return [...db.families]
  return db.families.filter(
    (f) => contains(f.name, term) || f.code === term || db.members.some((m) => m.family_id === f.id && contains(m.name, term)),
  )
}

route('GET', '/families', ({ req }) => {
  const q = req.query
  const search = str(q.search)
  const status = str(q.status) as FamilyStatus | undefined
  const perPage = Math.min(int(q.per_page, 10), 50)
  const withAttendance = q.with_attendance === 1 || q.with_attendance === '1' || q.with_attendance === true
  if (status && !['active', 'risk', 'inactive'].includes(status)) fail('status', 'A situação selecionada é inválida.')

  const base = searchFamilies(search)
  const list = base.filter((f) => !status || familyStatus(f) === status).sort((a, b) => b.id - a.id)
  const page = paginate(list, int(q.page, 1), perPage)
  const count = (s: FamilyStatus) => base.filter((f) => familyStatus(f) === s).length

  return {
    data: page.data.map((f) => familyResource(f, { responsible: true, count: true, members: withAttendance, lastAttendance: withAttendance })),
    meta: page.meta,
    counts: { all: base.length, active: count('active'), risk: count('risk'), inactive: count('inactive') },
  }
})

route('GET', '/families/:id', ({ params }) => ({ data: familyResource(findFamily(params[0]), { responsible: true, members: true, count: true }) }))

interface MemberInput {
  id?: number | null
  name: string
  relationship: string
  birth_date: string
  cpf: string | null
  education: string | null
  participates: boolean
}

/** Validação equivalente ao FamilyRequest (remove máscaras antes). */
function validateFamily(body: Record<string, unknown>) {
  const v = new Validator()
  const t = today()
  const responsible = (body.responsible ?? {}) as Record<string, unknown>
  const members = Array.isArray(body.members) ? (body.members as Record<string, unknown>[]) : null

  const required = (field: string, value: unknown, label: string) => {
    if (str(value) === undefined) v.add(field, `O campo ${label} é obrigatório.`)
    return str(value)
  }
  const date = (field: string, value: unknown, label: string) => {
    const d = required(field, value, label)
    if (d === undefined) return d
    if (!isValidDate(d)) v.add(field, `O campo ${label} deve ser uma data válida.`)
    else if (d > t) v.add(field, `O campo ${label} deve ser uma data igual ou anterior a hoje.`)
    return d
  }

  const cep = digitsOf(body.cep)
  if (!cep) v.add('cep', 'O campo CEP é obrigatório.')
  else if (cep.length !== 8) v.add('cep', 'O campo CEP deve ter 8 dígitos.')
  const city = required('city', body.city, 'cidade')
  if (city && !(CITIES as readonly string[]).includes(city)) v.add('city', 'A cidade selecionada é inválida.')
  const street = required('street', body.street, 'rua')
  const number = required('number', body.number, 'número')
  const neighborhood = required('neighborhood', body.neighborhood, 'bairro')

  const rName = required('responsible.name', responsible.name, 'nome do responsável')
  const rCpf = digitsOf(responsible.cpf)
  if (!rCpf) v.add('responsible.cpf', 'O campo CPF do responsável é obrigatório.')
  else if (!isValidCpf(rCpf)) v.add('responsible.cpf', 'O CPF informado é inválido.')
  const rBirth = date('responsible.birth_date', responsible.birth_date, 'nascimento do responsável')
  const rPhone = digitsOf(responsible.phone)
  if (!rPhone) v.add('responsible.phone', 'O campo telefone é obrigatório.')
  else if (rPhone.length < 10 || rPhone.length > 11) v.add('responsible.phone', 'O campo telefone deve ter entre 10 e 11 dígitos.')

  if (members === null) v.add('members', 'O campo membros deve estar presente.')
  else if (members.length > 30) v.add('members', 'O campo membros não pode ter mais de 30 itens.')

  const parsed: MemberInput[] = (members ?? []).map((m, i) => {
    const name = required(`members.${i}.name`, m.name, 'nome do membro')
    const relationship = required(`members.${i}.relationship`, m.relationship, 'parentesco')
    if (relationship && !(RELATIONSHIPS as readonly string[]).includes(relationship)) v.add(`members.${i}.relationship`, 'O parentesco selecionado é inválido.')
    const birth = date(`members.${i}.birth_date`, m.birth_date, 'data de nascimento')
    const cpf = digitsOf(m.cpf) || null
    if (cpf && !isValidCpf(cpf)) v.add(`members.${i}.cpf`, 'O CPF informado é inválido.')
    const education = str(m.education) ?? null
    if (education && !(EDUCATIONS as readonly string[]).includes(education)) v.add(`members.${i}.education`, 'A escolaridade selecionada é inválida.')
    return {
      id: typeof m.id === 'number' ? m.id : null,
      name: name ?? '',
      relationship: relationship ?? '',
      birth_date: birth ?? '',
      cpf,
      education,
      participates: m.participates === undefined ? true : !!m.participates,
    }
  })

  v.check()
  return {
    name: str(body.name) ?? null,
    cep,
    city: city!,
    street: street!,
    number: number!,
    neighborhood: neighborhood!,
    reference: str(body.reference) ?? null,
    responsible: {
      name: rName!,
      cpf: rCpf,
      birth_date: rBirth!,
      phone: rPhone,
      participates: responsible.participates === undefined ? true : !!responsible.participates,
    },
    members: parsed,
  }
}

function nameFromResponsible(fullName: string): string {
  const parts = fullName.trim().split(/\s+/)
  const surname = parts.length > 1 ? parts[parts.length - 1]! : (parts[0] ?? '')
  return `Família ${surname.charAt(0).toUpperCase()}${surname.slice(1)}`
}

/** Remove membros e tudo que depende deles (presenças e alertas). */
function deleteMembers(ids: number[]): void {
  if (!ids.length) return
  db.members = db.members.filter((m) => !ids.includes(m.id))
  for (const a of db.attendances) {
    a.members = a.members.filter((id) => !ids.includes(id))
    a.present = a.present.filter((id) => !ids.includes(id))
  }
  db.alerts = db.alerts.filter((a) => a.member_id === null || !ids.includes(a.member_id))
}

function saveFamily(data: ReturnType<typeof validateFamily>, family?: DbFamily): DbFamily {
  const attributes = {
    name: data.name ?? nameFromResponsible(data.responsible.name),
    cep: data.cep,
    city: data.city,
    street: data.street,
    number: data.number,
    neighborhood: data.neighborhood,
    reference: data.reference,
  }

  if (family) Object.assign(family, attributes)
  else {
    let code: string
    do code = String(10000 + Math.floor(Math.random() * 90000))
    while (db.families.some((f) => f.code === code))
    family = { id: nextId('families'), code, public_token: randomToken(40), last_attendance_on: null, last_activity_on: today(), created_at: nowIso(), ...attributes }
    db.families.push(family)
  }
  const familyId = family.id

  const responsibleData = {
    name: data.responsible.name,
    cpf: data.responsible.cpf,
    birth_date: data.responsible.birth_date,
    phone: data.responsible.phone,
    relationship: 'Responsável',
    participates: data.responsible.participates,
  }
  const responsible = responsibleOf(familyId)
  if (responsible) Object.assign(responsible, responsibleData)
  else db.members.push({ id: nextId('members'), family_id: familyId, education: null, is_responsible: true, ...responsibleData })

  const existing = db.members.filter((m) => m.family_id === familyId && !m.is_responsible)
  const keep: number[] = []
  for (const input of data.members) {
    const attributes = {
      name: input.name,
      relationship: input.relationship,
      birth_date: input.birth_date,
      cpf: input.cpf,
      education: input.education,
      participates: input.participates,
      is_responsible: false,
    }
    const current = input.id ? existing.find((m) => m.id === input.id) : undefined
    if (current) {
      Object.assign(current, attributes)
      keep.push(current.id)
    } else {
      const member: DbMember = { id: nextId('members'), family_id: familyId, phone: null, ...attributes }
      db.members.push(member)
      keep.push(member.id)
    }
  }
  deleteMembers(existing.filter((m) => !keep.includes(m.id)).map((m) => m.id))
  return family
}

/** Retrato da família para o histórico de alterações. */
function familySnapshot(f: DbFamily): Record<string, string | null> {
  const responsible = responsibleOf(f.id)
  const others = membersOf(f.id)
    .filter((m) => !m.is_responsible)
    .map((m) => m.name)
    .sort((a, b) => a.localeCompare(b, 'pt'))
  return {
    name: f.name,
    responsible: responsible?.name ?? null,
    phone: responsible?.phone ?? null,
    cep: f.cep,
    city: f.city,
    street: f.street,
    number: f.number,
    neighborhood: f.neighborhood,
    reference: f.reference,
    members: others.length ? others.join(', ') : null,
  }
}

const fullFamily = (f: DbFamily) => ({ data: familyResource(f, { responsible: true, members: true, count: true }) })

route('POST', '/families', ({ req, user }) => {
  const family = saveFamily(validateFamily(req.body))
  familyLog(family, 'family_created', user)
  return created(fullFamily(family))
})

route('PUT', '/families/:id', ({ req, params, user }) => {
  const family = findFamily(params[0])
  const data = validateFamily(req.body)
  const before = familySnapshot(family)
  saveFamily(data, family)
  const changes = diff(before, familySnapshot(family))
  if (Object.keys(changes).length) familyLog(family, 'family_updated', user, changes)
  return fullFamily(family)
})

route('DELETE', '/families/:id', ({ params, user }) => {
  const family = findFamily(params[0])
  familyLog(family, 'family_deleted', user)
  const memberIds = db.members.filter((m) => m.family_id === family.id).map((m) => m.id)
  deleteMembers(memberIds)
  db.attendances = db.attendances.filter((a) => a.family_id !== family.id)
  db.alerts = db.alerts.filter((a) => a.family_id !== family.id)
  db.families = db.families.filter((f) => f.id !== family.id)
  return noContent()
})

route('POST', '/families/:id/reactivate', ({ params, user }) => {
  const family = findFamily(params[0])
  const from = familyStatus(family)
  family.last_activity_on = today()
  familyLog(family, 'family_reactivated', user, { status: { from, to: familyStatus(family) } })
  refreshFamily(family)
  return { data: familyResource(family, { responsible: true, count: true }) }
})

// --- Presenças --------------------------------------------------------------

route('GET', '/families/:id/attendance', ({ req, params }) => {
  const family = findFamily(params[0])
  const date = str(req.query.date)
  if (!date) fail('date', 'O campo data é obrigatório.')
  if (!isValidDate(date)) fail('date', 'O campo data deve ser uma data válida.')
  const attendance = db.attendances.find((a) => a.family_id === family.id && a.date === date)
  return { data: attendance ? { date: attendance.date, note: attendance.note, present: [...attendance.present] } : null }
})

function attendanceSnapshot(a: DbAttendance): Record<string, string | null> {
  const names = db.members
    .filter((m) => a.present.includes(m.id))
    .map((m) => m.name)
    .sort((x, y) => x.localeCompare(y, 'pt'))
  return { date: a.date, present: names.length ? names.join(', ') : 'Ninguém', note: a.note }
}

route('POST', '/families/:id/attendance', ({ req, params, user }) => {
  const family = findFamily(params[0])
  const v = new Validator()
  const date = str(req.body.date)
  if (!date) v.add('date', 'O campo data é obrigatório.')
  else if (!isValidDate(date)) v.add('date', 'O campo data deve ser uma data válida.')
  else if (date > today()) v.add('date', 'O campo data deve ser uma data igual ou anterior a hoje.')
  const present = req.body.present
  if (!Array.isArray(present)) v.add('present', 'O campo presentes deve ser uma lista.')
  const familyMemberIds = db.members.filter((m) => m.family_id === family.id).map((m) => m.id)
  ;(Array.isArray(present) ? present : []).forEach((id, i) => {
    if (!familyMemberIds.includes(Number(id))) v.add(`present.${i}`, 'O membro selecionado é inválido.')
  })
  const note = typeof req.body.note === 'string' && req.body.note.trim() ? req.body.note.trim() : null
  if (note && note.length > 500) v.add('note', 'O campo observação não pode ter mais de 500 caracteres.')
  v.check()

  const presentIds = (present as unknown[]).map(Number)
  const now = nowIso()
  let attendance = db.attendances.find((a) => a.family_id === family.id && a.date === date)
  const before = attendance ? attendanceSnapshot(attendance) : null
  if (!attendance) {
    attendance = { id: nextId('attendances'), family_id: family.id, date: date!, note: null, user_id: null, members: [], present: [], created_at: now, updated_at: now }
    db.attendances.push(attendance)
  }
  const participants = db.members.filter((m) => m.family_id === family.id && m.participates).map((m) => m.id)
  Object.assign(attendance, {
    note,
    user_id: user.id,
    members: participants,
    present: participants.filter((id) => presentIds.includes(id)),
    updated_at: now,
  })

  // Datas da última presença e da última atividade
  const withPresence = db.attendances.filter((a) => a.family_id === family.id && a.present.length > 0).map((a) => a.date).sort()
  family.last_attendance_on = withPresence[withPresence.length - 1] ?? null
  if (family.last_attendance_on && family.last_attendance_on > family.last_activity_on) family.last_activity_on = family.last_attendance_on

  const after = attendanceSnapshot(attendance)
  if (before === null) {
    familyLog(family, 'attendance_recorded', user, {
      date: { from: null, to: after.date },
      present: { from: null, to: after.present },
      ...(after.note !== null ? { note: { from: null, to: after.note } } : {}),
    })
  } else {
    const changes = diff(before, after)
    if (Object.keys(changes).length) familyLog(family, 'attendance_updated', user, { date: { from: after.date, to: after.date }, ...changes })
  }

  checkAbsences(family)
  refreshFamily(family)

  return created({ data: { id: attendance.id, date: attendance.date, present_count: attendance.present.length, members_count: attendance.members.length } })
})

// --- Relatórios -------------------------------------------------------------

route('GET', '/reports', ({ req }) => {
  const q = req.query
  const v = new Validator()
  const type = str(q.type) as ReportType | undefined
  const from = str(q.from)
  const to = str(q.to)
  const format = str(q.format)
  if (!type || !(type in REPORT_TYPES)) v.add('type', 'Escolha um tipo de relatório válido.')
  if (!from || !isValidDate(from)) v.add('from', 'Informe uma data inicial válida.')
  if (!to || !isValidDate(to)) v.add('to', 'Informe uma data final válida.')
  else if (from && to < from) v.add('to', 'A data final deve ser igual ou posterior à data inicial.')
  if (format !== 'pdf' && format !== 'csv') v.add('format', 'Escolha PDF ou planilha.')
  v.check()

  const report = buildReport(type!, from!, to!)
  const filename = `${slug(report.title)}-${today()}.${format}`
  const blob = format === 'pdf' ? buildPdf(report) : buildCsv(report)
  return new Reply(200, blob, { 'content-type': blob.type, 'content-disposition': `attachment; filename="${filename}"` })
})

// --- Administradores --------------------------------------------------------

function authorizeManage(user: DbUser): void {
  if (!isCoordinator(user)) abort(403, 'This action is unauthorized.')
}

function findAdmin(id: string | undefined): DbUser {
  return db.users.find((u) => u.id === Number(id)) ?? abort(404, 'Registro não encontrado.')
}

function validateAdmin(body: Record<string, unknown>, ignoreId?: number) {
  const v = new Validator()
  const name = str(body.name)
  const email = str(body.email)
  const position = str(body.position)
  const unit = str(body.unit)
  if (!name) v.add('name', 'O campo nome é obrigatório.')
  else if (name.length > 150) v.add('name', 'O campo nome não pode ter mais de 150 caracteres.')
  if (!email) v.add('email', 'O campo e-mail é obrigatório.')
  else if (!isEmail(email)) v.add('email', 'O campo e-mail deve ser um e-mail válido.')
  else if (db.users.some((u) => u.id !== ignoreId && u.email.toLowerCase() === email.toLowerCase())) v.add('email', 'Este e-mail já está em uso.')
  if (!position) v.add('position', 'O campo função é obrigatório.')
  else if (!(POSITIONS as readonly string[]).includes(position)) v.add('position', 'A função selecionada é inválida.')
  if (!unit) v.add('unit', 'O campo unidade é obrigatório.')
  else if (!(CITIES as readonly string[]).includes(unit)) v.add('unit', 'A unidade selecionada é inválida.')
  v.check()
  return { name: name!, email: email!, position: position!, unit: unit! }
}

/** Na demonstração não há e-mail: o link do convite aparece no console do navegador. */
function sendInvite(admin: DbUser): void {
  console.info(`✉ Convite para ${admin.email}: ${appUrl(`/convite/${admin.invite_token}`)}`)
}

route('GET', '/admins', ({ req }) => {
  const search = str(req.query.search)
  const status = str(req.query.status)
  const base = db.users.filter((u) => !search || contains(u.name, search) || contains(u.email, search))
  const list = base
    .filter((u) => !status || u.status === status)
    .sort((a, b) => Number(isCoordinator(b)) - Number(isCoordinator(a)) || a.name.localeCompare(b.name, 'pt'))
  const count = (s: string) => base.filter((u) => u.status === s).length
  return { data: list.map(userResource), counts: { all: base.length, active: count('active'), pending: count('pending'), inactive: count('inactive') } }
})

route('POST', '/admins', ({ req, user }) => {
  authorizeManage(user)
  const data = validateAdmin(req.body)
  const admin: DbUser = { id: nextId('users'), ...data, password: null, status: 'pending', invite_token: randomToken(64), invited_at: nowIso(), last_login_at: null }
  db.users.push(admin)
  accountLog(admin, 'invited', user)
  sendInvite(admin)
  return created({ data: userResource(admin) })
})

route('PUT', '/admins/:id', ({ req, params, user }) => {
  authorizeManage(user)
  const admin = findAdmin(params[0])
  const data = validateAdmin(req.body, admin.id)
  if (admin.id === user.id && data.position !== admin.position) fail('position', 'Você não pode alterar o seu próprio acesso.')
  const tracked = (u: DbUser) => ({ name: u.name, email: u.email, position: u.position, unit: u.unit })
  const before = tracked(admin)
  Object.assign(admin, data)
  const changes = diff(before, tracked(admin))
  if (Object.keys(changes).length) accountLog(admin, 'updated', user, changes)
  return { data: userResource(admin) }
})

route('POST', '/admins/:id/resend-invite', ({ params, user }) => {
  authorizeManage(user)
  const admin = findAdmin(params[0])
  if (admin.status !== 'pending') fail('admin', 'Este administrador já aceitou o convite.')
  Object.assign(admin, { invite_token: randomToken(64), invited_at: nowIso() })
  accountLog(admin, 'invite_resent', user)
  resolveInvite(admin)
  sendInvite(admin)
  return { data: userResource(admin) }
})

route('POST', '/admins/:id/deactivate', ({ params, user }) => {
  authorizeManage(user)
  const admin = findAdmin(params[0])
  if (admin.id === user.id) fail('admin', 'Você não pode alterar o seu próprio acesso.')
  const from = admin.status
  Object.assign(admin, { status: 'inactive', invite_token: null })
  for (const [token, id] of Object.entries(db.tokens)) if (id === admin.id) delete db.tokens[token]
  resolveInvite(admin)
  accountLog(admin, 'deactivated', user, { status: { from, to: admin.status } })
  return { data: userResource(admin) }
})

route('POST', '/admins/:id/activate', ({ params, user }) => {
  authorizeManage(user)
  const admin = findAdmin(params[0])
  const from = admin.status
  Object.assign(admin, admin.password ? { status: 'active', invite_token: null } : { status: 'pending', invite_token: randomToken(64) })
  accountLog(admin, 'activated', user, { status: { from, to: admin.status } })
  return { data: userResource(admin) }
})

route('GET', '/activity-logs', ({ req, user }) => {
  authorizeManage(user)
  const q = req.query
  const search = str(q.search)
  const action = str(q.action)
  const type = str(q.type)
  const list = db.logs
    .filter((l) => !search || contains(l.subject_name, search) || contains(l.subject_detail, search) || contains(l.actor_name, search))
    .filter((l) => !action || l.action === action)
    .filter((l) => !type || l.subject_type === type)
    .sort((a, b) => b.created_at.localeCompare(a.created_at) || b.id - a.id)
  const page = paginate(list, int(q.page, 1), Math.min(int(q.per_page, 15), 50))
  return { data: page.data.map(logResource), meta: page.meta }
})

// --- Notificações -----------------------------------------------------------

route('GET', '/notifications', ({ req, user }) => {
  scan()
  const q = req.query
  const status = str(q.status) ?? 'open'
  const type = str(q.type) as AlertType | undefined
  if (!['unread', 'open', 'resolved', 'all'].includes(status)) fail('status', 'O status selecionado é inválido.')

  const familyById = new Map(db.families.map((f) => [f.id, f]))
  const list = db.alerts
    .filter(visibleTo(user))
    .filter((a) => !type || a.type === type)
    .filter((a) => (status === 'unread' ? unreadBy(user)(a) : status === 'open' ? a.resolved_at === null : status === 'resolved' ? a.resolved_at !== null : true))
    .sort((a, b) => b.updated_at.localeCompare(a.updated_at) || b.id - a.id)
  const page = paginate(list, int(q.page, 1), Math.min(int(q.per_page, 20), 50))

  return {
    data: page.data.map((a) => {
      const family = a.family_id !== null ? familyById.get(a.family_id) : undefined
      return {
        id: a.id,
        type: a.type,
        type_label: ALERT_LABELS[a.type],
        severity: ALERT_SEVERITY[a.type],
        title: a.title,
        message: a.message,
        family: family ? { id: family.id, name: family.name, code: family.code } : null,
        user_id: a.user_id,
        is_read: a.readers.includes(user.id),
        resolved_at: a.resolved_at,
        created_at: a.created_at,
        updated_at: a.updated_at,
      }
    }),
    meta: page.meta,
    unread: unreadCount(user),
  }
})

route('GET', '/notifications/unread-count', ({ user }) => {
  scan()
  return { unread: unreadCount(user) }
})

route('POST', '/notifications/read-all', ({ user }) => {
  for (const alert of db.alerts.filter(visibleTo(user)).filter(unreadBy(user))) alert.readers.push(user.id)
  return { unread: 0 }
})

route('POST', '/notifications/:id/read', ({ params, user }) => {
  const alert = db.alerts.filter(visibleTo(user)).find((a) => a.id === Number(params[0])) ?? abort(404, 'Registro não encontrado.')
  if (!alert.readers.includes(user.id)) alert.readers.push(user.id)
  return { unread: unreadCount(user) }
})

// --- Página pública da família ---------------------------------------------

function statsByMember(familyId: number, from?: string, to?: string) {
  const stats = new Map<number, { presences: number; absences: number }>()
  for (const a of db.attendances) {
    if (a.family_id !== familyId || (from && a.date < from) || (to && a.date > to)) continue
    for (const id of a.members) {
      const s = stats.get(id) ?? { presences: 0, absences: 0 }
      if (a.present.includes(id)) s.presences++
      else s.absences++
      stats.set(id, s)
    }
  }
  return stats
}

route(
  'GET',
  '/public/families/:token',
  ({ req, params }) => {
    const family = db.families.find((f) => f.public_token === decodeURIComponent(params[0]!)) ?? abort(404, 'Registro não encontrado.')
    const monthParam = str(req.query.month)
    if (monthParam && !isMonth(monthParam)) fail('month', 'O campo mês deve estar no formato AAAA-MM.')

    const month = monthParam ? `${monthParam}-01` : startOfMonth(today())
    const monthly = statsByMember(family.id, month, endOfMonth(month))
    const allTime = statsByMember(family.id)

    const members = membersOf(family.id)
      .filter((m) => m.participates || monthly.has(m.id))
      .map((m) => {
        const { presences, absences } = monthly.get(m.id) ?? { presences: 0, absences: 0 }
        return {
          id: m.id,
          name: m.name,
          relationship: m.relationship,
          presences,
          absences,
          meetings: presences + absences,
          rate: rate(presences, absences),
          total_presences: allTime.get(m.id)?.presences ?? 0,
        }
      })

    const presences = members.reduce((sum, m) => sum + m.presences, 0)
    const absences = members.reduce((sum, m) => sum + m.absences, 0)
    const firstDate = db.attendances.filter((a) => a.family_id === family.id).reduce<string | null>((min, a) => (min === null || a.date < min ? a.date : min), null)

    return {
      data: {
        family: { name: family.name, code: family.code, city: family.city },
        month: monthOf(month),
        first_month: monthOf(firstDate ?? family.created_at.slice(0, 10)),
        current_month: monthOf(today()),
        summary: {
          rate: rate(presences, absences),
          presences,
          absences,
          meetings: presences + absences,
          total_presences: members.reduce((sum, m) => sum + m.total_presences, 0),
          members_count: members.length,
        },
        members,
      },
    }
  },
  false,
)

// ---------------------------------------------------------------------------
// Entrada
// ---------------------------------------------------------------------------

/** Gera as notificações iniciais na primeira vez que a demonstração é aberta. */
function ensureSeeded(): void {
  if (db.seq.alerts === 0 && db.alerts.length === 0) {
    seedAlerts()
    save()
  }
}

/** Apaga tudo o que foi feito na demonstração e volta aos dados iniciais. */
export function resetDemo(): void {
  resetDb()
  ensureSeeded()
}

export function handle(req: MockRequest): MockResponse {
  ensureSeeded()
  const path = req.path.replace(/\/+$/, '') || '/'

  try {
    for (const r of routes) {
      if (r.method !== req.method) continue
      const match = r.pattern.exec(path)
      if (!match) continue

      let user: DbUser | null = null
      if (r.auth) {
        const userId = req.token ? db.tokens[req.token] : undefined
        user = db.users.find((u) => u.id === userId) ?? null
        if (!user) return { status: 401, data: { message: 'Unauthenticated.' } }
      }

      const result = r.handler({ req, params: match.slice(1), user: user as DbUser })
      if (req.method !== 'GET' || path === '/insights' || path.startsWith('/notifications')) save()
      return result instanceof Reply ? { status: result.status, data: result.data, headers: result.headers } : { status: 200, data: result }
    }
    return { status: 404, data: { message: 'Not Found' } }
  } catch (error) {
    if (error instanceof HttpError) return { status: error.status, data: error.data }
    console.error('[demo] erro inesperado', error)
    return { status: 500, data: { message: 'Server Error' } }
  }
}
