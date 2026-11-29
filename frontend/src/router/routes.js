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
      // Por enquanto "Anunciar" leva à lista; vira o formulário na próxima etapa.
      {
        path: 'anunciar',
        redirect: '/minha-conta/anuncios',
      },
    ],
  },

  {
    path: '/:catchAll(.*)*',
    component: () => import('../pages/ErrorNotFound.vue'),
  },
]

export default routes
