const routes = [
  {
    path: '/',
    component: () => import('../layouts/MainLayout.vue'),
    children: [
      {
        path: '',
        component: () => import('../pages/IndexPage.vue'),
      },
      {
        path: 'veiculos',
        component: () => import('../pages/VehiclesPage.vue'),
      },
      {
        path: 'veiculos/:id',
        component: () => import('../pages/VehicleDetailPage.vue'),
      },
      {
        path: 'planos',
        component: () => import('../pages/PlansPage.vue'),
      },
      {
        path: 'entrar',
        component: () => import('../pages/LoginPage.vue'),
      },
      {
        path: 'cadastrar',
        component: () => import('../pages/RegisterPage.vue'),
      },
      {
        path: 'minha-conta/anuncios',
        component: () => import('../pages/MyVehiclesPage.vue'),
        meta: { requiresAuth: true },
      },
      {
        path: 'minha-conta/perfil',
        component: () => import('../pages/AccountProfilePage.vue'),
        meta: { requiresAuth: true },
      },
      {
        path: 'minha-conta/configuracoes',
        component: () => import('../pages/AccountSettingsPage.vue'),
        meta: { requiresAuth: true },
      },
      {
        path: 'minha-conta/anuncios/novo',
        component: () => import('../pages/VehicleFormPage.vue'),
        meta: { requiresAuth: true },
      },
      {
        path: 'minha-conta/anuncios/:id/editar',
        component: () => import('../pages/VehicleFormPage.vue'),
        meta: { requiresAuth: true },
      },
      // "Anunciar Agora" leva ao formulário (se não estiver logado, pede o login antes).
      {
        path: 'anunciar',
        redirect: '/minha-conta/anuncios/novo',
      },
    ],
  },

  {
    path: '/:catchAll(.*)*',
    component: () => import('../pages/ErrorNotFound.vue'),
  },
]

export default routes
