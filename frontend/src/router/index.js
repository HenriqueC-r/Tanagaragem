import { defineRouter } from '#q-app'
import {
  createMemoryHistory,
  createRouter,
  createWebHashHistory,
  createWebHistory,
} from 'vue-router'

import { setUnauthorizedHandler } from '../api'
import { useAuth } from '../stores/auth'
import routes from './routes.js'

/*
 * If not building with SSR mode, you can
 * directly export the Router instantiation;
 *
 * The function below can be async too; either use
 * async/await or return a Promise which resolves
 * with the Router instance.
 */

export default defineRouter((/* { store, ssrContext } */) => {
  const createHistory = import.meta.env.QUASAR_SERVER
    ? createMemoryHistory
    : import.meta.env.QUASAR_VUE_ROUTER_MODE === 'history'
      ? createWebHistory
      : createWebHashHistory

  const Router = createRouter({
    scrollBehavior: () => ({ left: 0, top: 0 }),
    routes,

    // Leave this as is and make changes in quasar.conf.js instead!
    // quasar.conf.js -> build -> vueRouterMode
    // quasar.conf.js -> build -> publicPath
    history: createHistory(import.meta.env.QUASAR_VUE_ROUTER_BASE),
  })

  const auth = useAuth()

  // Telas marcadas com meta.requiresAuth só abrem para quem está logado.
  // Quem não está vai para o login e volta para cá depois de entrar.
  Router.beforeEach((to) => {
    if (to.meta.requiresAuth && !auth.isAuthenticated.value) {
      return { path: '/entrar', query: { redirect: to.fullPath } }
    }

    return true
  })

  // Se o servidor recusar o token (401), limpa a sessão e, se a pessoa
  // estiver numa tela protegida, leva para o login.
  setUnauthorizedHandler(() => {
    auth.clearSession()

    const current = Router.currentRoute.value
    if (current.meta.requiresAuth) {
      Router.push({ path: '/entrar', query: { redirect: current.fullPath } })
    }
  })

  return Router
})
