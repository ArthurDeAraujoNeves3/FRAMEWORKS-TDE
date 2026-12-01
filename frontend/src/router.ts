import { createRouter, createWebHashHistory } from 'vue-router'
import AdminLayout from '@/layouts/AdminLayout.vue'
import { handleUnauthorized } from '@/lib/api'
import { clearSession, loadSession } from '@/lib/session'

declare module 'vue-router' {
  interface RouteMeta {
    title?: string
    auth?: boolean
    /** Só a coordenação geral acessa */
    coordinator?: boolean
  }
}

export const router = createRouter({
  // Hash (#/rota): o GitHub Pages só serve arquivos estáticos, sem fallback para o index.html
  history: createWebHashHistory(),
  scrollBehavior: () => ({ top: 0 }),
  routes: [
    { path: '/convite/:token', component: () => import('@/views/InviteView.vue'), meta: { title: 'Aceitar convite' } },
    { path: '/familia/:token', component: () => import('@/views/PublicFamilyView.vue'), meta: { title: 'Frequência da família' } },
    {
      path: '/',
      component: AdminLayout,
      meta: { auth: true },
      children: [
        { path: '', redirect: '/inicio' },
        { path: 'inicio', component: () => import('@/views/HomeView.vue'), meta: { title: 'Início' } },
        { path: 'frequencia', component: () => import('@/views/AttendanceView.vue'), meta: { title: 'Frequência' } },
        { path: 'familias', component: () => import('@/views/FamiliesView.vue'), meta: { title: 'Famílias' } },
        { path: 'administradores', component: () => import('@/views/AdminsView.vue'), meta: { title: 'Administradores' } },
        { path: 'notificacoes', component: () => import('@/views/NotificationsView.vue'), meta: { title: 'Notificações' } },
        {
          path: 'historico',
          component: () => import('@/views/HistoryView.vue'),
          meta: { title: 'Histórico de alterações', coordinator: true },
        },
      ],
    },
    { path: '/:pathMatch(.*)*', component: () => import('@/views/NotFoundView.vue'), meta: { title: 'Página não encontrada' } },
  ],
})

router.beforeEach(async (to) => {
  // Sem tela de login: o painel entra automaticamente com o acesso da demonstração
  if (!to.matched.some((r) => r.meta.auth)) return
  const user = await loadSession()

  // Telas exclusivas da coordenação geral
  if (to.meta.coordinator && !user?.is_coordinator) return '/inicio'
})

router.afterEach((to) => {
  document.title = to.meta.title ? `${to.meta.title} · Bloom` : 'Bloom · Frequência'
})

// Sessão perdida: recarrega a tela, que entra de novo automaticamente
handleUnauthorized(() => {
  clearSession()
  if (router.currentRoute.value.matched.some((r) => r.meta.auth)) window.location.reload()
})
