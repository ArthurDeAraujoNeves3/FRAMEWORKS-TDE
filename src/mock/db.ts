import type { ActivityAction, AdminStatus, AlertType } from '@/types'
import { addDays, addMonths, age, at, diffDays, nowIso, today, weekday } from './dates'

/**
 * "Banco de dados" da demonstração: fica na memória do navegador e é salvo no
 * localStorage, então o que for cadastrado continua lá ao recarregar a página.
 */

export const CITIES = ['Barbalha', 'Crato', 'Orós', 'Quitaiús'] as const
export const POSITIONS = ['Coordenação geral', 'Assistente social', 'Educador social'] as const
export const RELATIONSHIPS = ['Cônjuge', 'Filho', 'Filha', 'Pai', 'Mãe', 'Avô/Avó', 'Neto(a)', 'Irmão(ã)', 'Sobrinho(a)', 'Outro'] as const
export const EDUCATIONS = [
  'Não se aplica',
  'Não alfabetizado',
  'Educação infantil',
  'Ensino fundamental',
  'Ensino médio',
  'Ensino técnico',
  'Ensino superior',
] as const

export const RISK_AFTER_DAYS = 60
export const INACTIVE_AFTER_DAYS = 180
export const ABSENCE_STREAK = 3
export const INVITE_PENDING_DAYS = 7

/** Acesso usado para entrar automaticamente no painel (a demonstração não tem tela de login). */
export const DEMO_LOGIN = { email: 'admin@bloom.org.br', password: 'password' }

export interface DbUser {
  id: number
  name: string
  email: string
  password: string | null
  position: string
  unit: string
  status: AdminStatus
  invite_token: string | null
  invited_at: string | null
  last_login_at: string | null
}

export interface DbFamily {
  id: number
  code: string
  public_token: string
  name: string
  cep: string
  city: string
  street: string
  number: string
  neighborhood: string
  reference: string | null
  last_attendance_on: string | null
  last_activity_on: string
  created_at: string
}

export interface DbMember {
  id: number
  family_id: number
  name: string
  relationship: string
  birth_date: string
  cpf: string | null
  phone: string | null
  education: string | null
  is_responsible: boolean
  participates: boolean
}

export interface DbAttendance {
  id: number
  family_id: number
  date: string
  note: string | null
  user_id: number | null
  /** Membros que estavam na chamada (participantes no dia). */
  members: number[]
  /** Quem esteve presente (subconjunto de `members`). */
  present: number[]
  created_at: string
  updated_at: string
}

export interface DbAlert {
  id: number
  key: string
  type: AlertType
  audience: 'all' | 'coordinators'
  title: string
  message: string
  family_id: number | null
  member_id: number | null
  user_id: number | null
  resolved_at: string | null
  created_at: string
  updated_at: string
  /** Usuários que já leram. */
  readers: number[]
}

export interface DbLog {
  id: number
  actor_id: number | null
  actor_name: string | null
  subject_type: 'account' | 'family'
  subject_id: number | null
  subject_name: string
  subject_detail: string | null
  action: ActivityAction
  changes: Record<string, { from: string | null; to: string | null }> | null
  created_at: string
}

export interface Db {
  version: number
  seeded_on: string
  seq: Record<'users' | 'families' | 'members' | 'attendances' | 'alerts' | 'logs', number>
  tokens: Record<string, number>
  users: DbUser[]
  families: DbFamily[]
  members: DbMember[]
  attendances: DbAttendance[]
  alerts: DbAlert[]
  logs: DbLog[]
}

const STORAGE_KEY = 'bloom_demo_db'
const VERSION = 1

// ---------------------------------------------------------------------------
// Gerador pseudoaleatório com semente fixa: os dados de demonstração são sempre os mesmos.
// ---------------------------------------------------------------------------

function mulberry32(seed: number) {
  return () => {
    seed |= 0
    seed = (seed + 0x6d2b79f5) | 0
    let t = Math.imul(seed ^ (seed >>> 15), 1 | seed)
    t = (t + Math.imul(t ^ (t >>> 7), 61 | t)) ^ t
    return ((t ^ (t >>> 14)) >>> 0) / 4294967296
  }
}

let rand = mulberry32(20261130)
const int = (min: number, max: number) => min + Math.floor(rand() * (max - min + 1))
const pick = <T>(items: readonly T[]): T => items[Math.floor(rand() * items.length)] as T
const chance = (percent: number) => rand() * 100 < percent

export function randomToken(length = 40): string {
  const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789'
  let out = ''
  for (let i = 0; i < length; i++) out += chars[Math.floor(Math.random() * chars.length)]
  return out
}

/** CPF válido (só dígitos). */
export function fakeCpf(random: () => number = Math.random): string {
  const digits = Array.from({ length: 9 }, () => Math.floor(random() * 10))
  for (let t = 9; t < 11; t++) {
    let sum = 0
    for (let i = 0; i < t; i++) sum += (digits[i] ?? 0) * (t + 1 - i)
    digits.push(((10 * sum) % 11) % 10)
  }
  return digits.join('')
}

// ---------------------------------------------------------------------------
// Dados de demonstração (inspirados no DemoSeeder do backend)
// ---------------------------------------------------------------------------

const MALE = ['José', 'Francisco', 'Antônio', 'João', 'Pedro', 'Lucas', 'Gabriel', 'Rafael', 'Mateus', 'Davi', 'Miguel', 'Arthur', 'Heitor', 'Enzo', 'Samuel', 'Cícero', 'Raimundo', 'Luiz', 'Paulo', 'Thiago']
const FEMALE = ['Maria', 'Ana', 'Francisca', 'Antônia', 'Adriana', 'Juliana', 'Márcia', 'Fernanda', 'Patrícia', 'Aline', 'Sandra', 'Camila', 'Beatriz', 'Alice', 'Laura', 'Helena', 'Valentina', 'Sofia', 'Luiza', 'Cecília']
const SURNAMES = ['Oliveira', 'Santos', 'Pereira', 'Alves', 'Ferreira', 'Rodrigues', 'Gomes', 'Ribeiro', 'Carvalho', 'Araújo', 'Sousa', 'Cardoso', 'Teixeira', 'Barbosa', 'Rocha', 'Dias', 'Macedo', 'Feitosa', 'Tavares', 'Brito']
const STREETS = ['Rua Santos Dumont', 'Rua Dr. João Pessoa', 'Rua Tristão Gonçalves', 'Av. Padre Cícero', 'Rua Monsenhor Esmeraldo', 'Rua Coronel Antônio Luiz', 'Rua Bárbara de Alencar', 'Rua Senador Pompeu', 'Rua José Alves de Figueiredo', 'Travessa da Matriz']
const NEIGHBORHOODS = ['Centro', 'Pimenta', 'Seminário', 'Alto da Alegria', 'Pirajá', 'Triângulo', 'Salesianos']
const NOTES = ['Encontro com roda de conversa sobre saúde.', 'Oficina de artesanato.', 'Entrega de cestas básicas.', 'Atividade de leitura com as crianças.']

/** Dias da semana com encontros: segunda, quarta e sexta. */
const MEETING_DAYS = [1, 3, 5]

function birthDate(minYears: number, maxYears: number): string {
  return addDays(today(), -int(minYears * 365, maxYears * 365))
}

function seed(): Db {
  rand = mulberry32(20261130)
  const t = today()
  const db: Db = {
    version: VERSION,
    seeded_on: t,
    seq: { users: 0, families: 0, members: 0, attendances: 0, alerts: 0, logs: 0 },
    tokens: {},
    users: [],
    families: [],
    members: [],
    attendances: [],
    alerts: [],
    logs: [],
  }
  const next = (table: keyof Db['seq']) => ++db.seq[table]

  // Administradores
  const user = (data: Partial<DbUser> & Pick<DbUser, 'name' | 'email' | 'position' | 'unit'>): DbUser => {
    const u: DbUser = {
      id: next('users'),
      password: 'password',
      status: 'active',
      invite_token: null,
      invited_at: null,
      last_login_at: null,
      ...data,
    }
    db.users.push(u)
    return u
  }
  const admin = user({
    name: 'Coordenação Bloom',
    email: DEMO_LOGIN.email,
    password: DEMO_LOGIN.password,
    position: 'Coordenação geral',
    unit: 'Crato',
    invited_at: at(addDays(t, -320), 9),
    last_login_at: at(addDays(t, -1), 8, 12),
  })
  const maria = user({
    name: 'Maria Fernanda Alves',
    email: 'maria.alves@bloom.org.br',
    position: 'Assistente social',
    unit: 'Barbalha',
    invited_at: at(addDays(t, -300), 10),
    last_login_at: at(t, 7, 48),
  })
  const jose = user({
    name: 'José Wellington Souza',
    email: 'jose.souza@bloom.org.br',
    position: 'Educador social',
    unit: 'Orós',
    invited_at: at(addDays(t, -240), 14),
    last_login_at: at(addDays(t, -3), 18, 30),
  })
  const larissa = user({
    name: 'Larissa Bezerra',
    email: 'larissa.bezerra@bloom.org.br',
    position: 'Educador social',
    unit: 'Quitaiús',
    password: null,
    status: 'pending',
    invite_token: 'convite-demo-larissa',
    invited_at: at(addDays(t, -9), 15, 20),
  })
  const paulo = user({
    name: 'Paulo Henrique Rocha',
    email: 'paulo.rocha@bloom.org.br',
    position: 'Assistente social',
    unit: 'Crato',
    status: 'inactive',
    invited_at: at(addDays(t, -280), 11),
    last_login_at: at(addDays(t, -95), 16, 5),
  })
  const staff = [admin, maria, jose]

  const log = (entry: Omit<DbLog, 'id'>) => db.logs.push({ id: 0, ...entry })
  const accountLog = (u: DbUser, action: ActivityAction, actor: DbUser, created: string, changes: DbLog['changes'] = null) =>
    log({ actor_id: actor.id, actor_name: actor.name, subject_type: 'account', subject_id: u.id, subject_name: u.name, subject_detail: u.email, action, changes, created_at: created })

  for (const u of [maria, jose, paulo, larissa]) {
    accountLog(u, 'invited', admin, u.invited_at!)
    if (u.status !== 'pending') accountLog(u, 'invite_accepted', u, new Date(new Date(u.invited_at!).getTime() + 26 * 3_600_000).toISOString())
  }
  accountLog(jose, 'updated', admin, at(addDays(t, -120), 10, 15), { unit: { from: 'Crato', to: 'Orós' } })
  accountLog(paulo, 'deactivated', admin, at(addDays(t, -90), 9, 30), { status: { from: 'active', to: 'inactive' } })

  // Famílias
  const usedCodes = new Set<string>()
  const code = () => {
    let c: string
    do c = String(int(10000, 99999))
    while (usedCodes.has(c))
    usedCodes.add(c)
    return c
  }

  const addMember = (family: DbFamily, data: Partial<DbMember> & Pick<DbMember, 'name'>): DbMember => {
    const m: DbMember = {
      id: next('members'),
      family_id: family.id,
      relationship: 'Filho',
      birth_date: birthDate(2, 40),
      cpf: null,
      phone: null,
      education: null,
      is_responsible: false,
      participates: true,
      ...data,
    }
    if (m.education === null && !m.is_responsible) {
      const a = age(m.birth_date)
      m.education = a < 4 ? 'Não se aplica' : a < 6 ? 'Educação infantil' : a < 15 ? 'Ensino fundamental' : pick(EDUCATIONS.slice(3))
    }
    db.members.push(m)
    return m
  }

  const addFamily = (spec: {
    name: string
    responsible: string
    city: string
    neighborhood?: string
    street?: string
    number?: string
    members: number
    daysSinceLast: number
    /** Índice (entre os membros não responsáveis) de quem faltou os últimos encontros. */
    skipper?: number
  }) => {
    const surname = spec.name.replace('Família ', '').split(' ').pop() ?? ''
    const family: DbFamily = {
      id: next('families'),
      code: code(),
      public_token: randomToken(40),
      name: spec.name,
      cep: `63${String(int(0, 999999)).padStart(6, '0')}`,
      city: spec.city,
      street: spec.street ?? pick(STREETS),
      number: spec.number ?? String(int(10, 999)),
      neighborhood: spec.neighborhood ?? pick(NEIGHBORHOODS),
      reference: chance(30) ? pick(['Próximo à igreja matriz', 'Em frente ao posto de saúde', 'Ao lado da escola municipal', 'Perto da praça']) : null,
      last_attendance_on: null,
      last_activity_on: t,
      created_at: t,
    }
    db.families.push(family)

    const female = FEMALE.includes(spec.responsible.split(' ')[0] ?? '')
    addMember(family, {
      name: spec.responsible,
      relationship: 'Responsável',
      birth_date: birthDate(25, 60),
      cpf: fakeCpf(rand),
      phone: `889${String(int(10000000, 99999999))}`,
      education: pick(EDUCATIONS.slice(2)),
      is_responsible: true,
    })
    const others: DbMember[] = []
    let hasSpouse = false
    for (let i = 0; i < spec.members; i++) {
      const spouse = !hasSpouse && chance(35)
      hasSpouse ||= spouse
      if (spouse) {
        others.push(addMember(family, { name: `${pick(female ? MALE : FEMALE)} ${pick(SURNAMES)} ${surname}`, relationship: 'Cônjuge', birth_date: birthDate(24, 58) }))
        continue
      }
      const son = chance(50)
      const grandparent = chance(8)
      others.push(
        addMember(family, {
          name: `${pick(son ? MALE : FEMALE)} ${surname}`,
          relationship: grandparent ? 'Avô/Avó' : son ? 'Filho' : 'Filha',
          birth_date: grandparent ? birthDate(60, 80) : birthDate(1, 22),
          participates: !chance(8),
        }),
      )
    }

    // Encontros nos meses anteriores à última presença
    const last = addDays(t, -spec.daysSinceLast)
    const start = addMonths(last, -int(6, 12))
    family.created_at = at(addDays(start, -10), 10, int(0, 59))
    const roll = db.members.filter((m) => m.family_id === family.id && m.participates).map((m) => m.id)
    const skipper = spec.skipper !== undefined ? others[spec.skipper]?.id : undefined
    const meetings: string[] = []
    for (let date = start; date <= last; date = addDays(date, 1)) if (MEETING_DAYS.includes(weekday(date))) meetings.push(date)

    meetings.forEach((date, index) => {
      const fromEnd = meetings.length - index
      const present = roll.filter((id) => (id === skipper && fromEnd <= 4 ? false : chance(88)))
      const actor = pick(staff)
      const scheduled = at(date, int(8, 17), int(0, 59))
      const created = scheduled > nowIso() ? nowIso() : scheduled
      const attendance: DbAttendance = {
        id: next('attendances'),
        family_id: family.id,
        date,
        note: chance(6) ? pick(NOTES) : null,
        user_id: actor.id,
        members: [...roll],
        present,
        created_at: created,
        updated_at: created,
      }
      db.attendances.push(attendance)

      if (diffDays(date, t) <= 21) {
        const names = db.members
          .filter((m) => present.includes(m.id))
          .map((m) => m.name)
          .sort((a, b) => a.localeCompare(b, 'pt'))
        log({
          actor_id: actor.id,
          actor_name: actor.name,
          subject_type: 'family',
          subject_id: family.id,
          subject_name: family.name,
          subject_detail: `ID ${family.code}`,
          action: 'attendance_recorded',
          changes: {
            date: { from: null, to: date },
            present: { from: null, to: names.length ? names.join(', ') : 'Ninguém' },
            ...(attendance.note ? { note: { from: null, to: attendance.note } } : {}),
          },
          created_at: created,
        })
      }
    })

    const withPresence = db.attendances.filter((a) => a.family_id === family.id && a.present.length > 0).map((a) => a.date)
    family.last_attendance_on = withPresence.length ? withPresence[withPresence.length - 1]! : null
    family.last_activity_on = family.last_attendance_on ?? family.created_at.slice(0, 10)

    const creator = pick([admin, maria])
    log({
      actor_id: creator.id,
      actor_name: creator.name,
      subject_type: 'family',
      subject_id: family.id,
      subject_name: family.name,
      subject_detail: `ID ${family.code}`,
      action: 'family_created',
      changes: null,
      created_at: family.created_at,
    })
    return family
  }

  addFamily({ name: 'Família Marcondes', responsible: 'Ana Marcondes', city: 'Crato', neighborhood: 'Centro', street: 'Rua São Pedro', number: '120', members: 3, daysSinceLast: 0 })
  addFamily({ name: 'Família Morais', responsible: 'José Morais', city: 'Crato', neighborhood: 'Pimenta', street: 'Av. Castelo Branco', number: '450', members: 2, daysSinceLast: 2, skipper: 0 })
  addFamily({ name: 'Família Nascimento', responsible: 'Francisco Nascimento', city: 'Barbalha', neighborhood: 'Alto da Alegria', street: 'Rua do Cruzeiro', number: '32', members: 4, daysSinceLast: 1 })
  addFamily({ name: 'Família Lima', responsible: 'Marcos Lima', city: 'Orós', neighborhood: 'Centro', street: 'Rua Padre Cícero', number: '890', members: 2, daysSinceLast: 75 })
  addFamily({ name: 'Família Silva', responsible: 'Antônia Silva', city: 'Quitaiús', neighborhood: 'Sítio Malhada', street: 'Rua Doze de Outubro', number: '15', members: 1, daysSinceLast: 240 })
  const bezerra = addFamily({ name: 'Família Bezerra', responsible: 'Raimundo Bezerra', city: 'Crato', neighborhood: 'Seminário', street: 'Rua José Carvalho', number: '215', members: 5, daysSinceLast: 3, skipper: 2 })
  addFamily({ name: 'Família Silva Lima', responsible: 'Marcos da Silva Lima', city: 'Crato', neighborhood: 'Centro', members: 2, daysSinceLast: 0 })

  const usedSurnames = new Set(db.families.map((f) => f.name))
  for (let i = 0; i < 14; i++) {
    let surname: string
    do surname = pick(SURNAMES)
    while (usedSurnames.has(`Família ${surname}`))
    usedSurnames.add(`Família ${surname}`)
    const first = chance(55) ? pick(FEMALE) : pick(MALE)
    addFamily({
      name: `Família ${surname}`,
      responsible: `${first} ${surname}`,
      city: pick(CITIES),
      members: int(1, 4),
      daysSinceLast: pick([0, 1, 2, 4, 6, 70, 200]),
    })
  }

  // Uma alteração de cadastro, para o histórico ter exemplos variados
  const bezerraResponsible = db.members.find((m) => m.family_id === bezerra.id && m.is_responsible)!
  const oldPhone = `889${String(int(10000000, 99999999))}`
  log({
    actor_id: maria.id,
    actor_name: maria.name,
    subject_type: 'family',
    subject_id: bezerra.id,
    subject_name: bezerra.name,
    subject_detail: `ID ${bezerra.code}`,
    action: 'family_updated',
    changes: { phone: { from: oldPhone, to: bezerraResponsible.phone } },
    created_at: at(addDays(t, -12), 14, 40),
  })

  // Ids do histórico em ordem cronológica
  db.logs.sort((a, b) => a.created_at.localeCompare(b.created_at)).forEach((l) => (l.id = next('logs')))

  return db
}

// ---------------------------------------------------------------------------
// Persistência
// ---------------------------------------------------------------------------

function load(): Db {
  try {
    const raw = localStorage.getItem(STORAGE_KEY)
    if (raw) {
      const parsed = JSON.parse(raw) as Db
      if (parsed.version === VERSION) return parsed
    }
  } catch {
    // dados corrompidos ou armazenamento bloqueado: começa do zero
  }
  return seed()
}

export let db: Db = load()

export function save(): void {
  try {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(db))
  } catch {
    // sem armazenamento (modo privado): os dados duram até recarregar a página
  }
}

/** Volta os dados da demonstração ao estado inicial. */
export function resetDb(): void {
  db = seed()
  save()
}

export function nextId(table: keyof Db['seq']): number {
  return ++db.seq[table]
}

export { nowIso }
