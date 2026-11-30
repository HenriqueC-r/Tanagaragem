<template>
  <q-layout view="hHh lpR fff">
    <q-header elevated class="bg-dark text-white">
      <q-toolbar class="container q-py-sm">
        <q-btn
          flat
          dense
          round
          icon="menu"
          class="lt-md q-mr-sm"
          aria-label="Abrir menu"
          @click="drawer = !drawer"
        />

        <router-link to="/" class="brand"
          >Tá na <span class="text-primary">Garagem</span></router-link
        >

        <div class="gt-sm q-ml-xl row q-gutter-sm">
          <q-btn
            v-for="link in links"
            :key="link.to"
            flat
            no-caps
            exact
            :label="link.label"
            :to="link.to"
          />
        </div>

        <q-space />

        <q-btn
          v-if="!isAuthenticated"
          flat
          no-caps
          icon="person"
          label="Entrar"
          to="/entrar"
          class="gt-xs q-mr-sm"
        />
        <q-btn
          v-else
          flat
          round
          dense
          aria-label="Menu da conta"
          class="q-mr-sm"
        >
          <q-avatar v-if="user?.profile_photo_url" size="28px">
            <img :src="user.profile_photo_url" :alt="`Foto de ${accountName}`" />
          </q-avatar>
          <q-icon v-else name="account_circle" />
          <q-menu>
            <q-list style="min-width: 220px">
              <q-item-label header>{{ accountName }}</q-item-label>
              <q-separator />
              <q-item v-close-popup clickable to="/minha-conta/perfil">
                <q-item-section avatar><q-icon name="person" /></q-item-section>
                <q-item-section>Meu perfil</q-item-section>
              </q-item>
              <q-item v-close-popup clickable to="/minha-conta/configuracoes">
                <q-item-section avatar><q-icon name="settings" /></q-item-section>
                <q-item-section>Configurações</q-item-section>
              </q-item>
              <q-item v-close-popup clickable to="/minha-conta/anuncios">
                <q-item-section avatar><q-icon name="directions_car" /></q-item-section>
                <q-item-section>Meus anúncios</q-item-section>
              </q-item>
              <q-item v-close-popup clickable @click="handleLogout">
                <q-item-section avatar><q-icon name="logout" /></q-item-section>
                <q-item-section>Sair</q-item-section>
              </q-item>
            </q-list>
          </q-menu>
        </q-btn>
        <q-btn
          v-if="isAuthenticated"
          unelevated
          no-caps
          color="primary"
          :label="accountLabel"
          to="/minha-conta/anuncios"
          class="gt-xs q-mr-sm"
        />
        <q-btn
          v-if="!isAuthenticated"
          flat
          no-caps
          label="Cadastrar"
          to="/cadastrar"
          class="gt-xs q-mr-sm"
        />
        <q-btn
          unelevated
          no-caps
          color="primary"
          icon="add"
          :label="$q.screen.lt.sm ? 'Anunciar' : 'Anunciar Agora'"
          to="/anunciar"
        />
      </q-toolbar>
    </q-header>

    <q-drawer
      v-model="drawer"
      overlay
      behavior="mobile"
      bordered
      :width="260"
      class="bg-dark text-white"
    >
      <q-list padding>
        <q-item
          v-for="link in links"
          :key="link.to"
          v-ripple
          clickable
          exact
          :to="link.to"
          @click="drawer = false"
        >
          <q-item-section avatar><q-icon :name="link.icon" /></q-item-section>
          <q-item-section>{{ link.label }}</q-item-section>
        </q-item>

        <q-item v-if="!isAuthenticated" v-ripple clickable to="/entrar" @click="drawer = false">
          <q-item-section avatar><q-icon name="person" /></q-item-section>
          <q-item-section>Entrar</q-item-section>
        </q-item>
        <q-item v-if="!isAuthenticated" v-ripple clickable to="/cadastrar" @click="drawer = false">
          <q-item-section avatar><q-icon name="person_add" /></q-item-section>
          <q-item-section>Cadastrar</q-item-section>
        </q-item>
        <q-item
          v-if="isAuthenticated"
          v-ripple
          clickable
          to="/minha-conta/anuncios"
          @click="drawer = false"
        >
          <q-item-section avatar><q-icon name="directions_car" /></q-item-section>
          <q-item-section>{{ accountLabel }}</q-item-section>
        </q-item>
        <q-item
          v-if="isAuthenticated"
          v-ripple
          clickable
          to="/minha-conta/perfil"
          @click="drawer = false"
        >
          <q-item-section avatar><q-icon name="person" /></q-item-section>
          <q-item-section>Meu perfil</q-item-section>
        </q-item>
        <q-item
          v-if="isAuthenticated"
          v-ripple
          clickable
          to="/minha-conta/configuracoes"
          @click="drawer = false"
        >
          <q-item-section avatar><q-icon name="settings" /></q-item-section>
          <q-item-section>Configurações</q-item-section>
        </q-item>
        <q-item v-if="isAuthenticated" v-ripple clickable @click="handleLogout">
          <q-item-section avatar><q-icon name="logout" /></q-item-section>
          <q-item-section>Sair da conta</q-item-section>
        </q-item>
      </q-list>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>

    <q-footer class="bg-dark text-grey-5 text-center q-pa-md"> © 2026 Tá na Garagem </q-footer>
  </q-layout>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Notify, useQuasar } from 'quasar'
import { useAuth } from '../stores/auth'

const drawer = ref(false)
const $q = useQuasar()
const savedTheme = localStorage.getItem('tanagaragem.theme')
$q.dark.set(savedTheme === 'dark')

const auth = useAuth()
const { isAuthenticated, user } = auth
const accountName = computed(() =>
  user.value?.type === 'store'
    ? user.value.company_name || user.value.name
    : user.value?.name || 'Minha conta',
)
const accountLabel = computed(() => (user.value?.type === 'store' ? 'Minha empresa' : 'Minha conta'))

const links = [
  { label: 'Início', to: '/', icon: 'home' },
  { label: 'Veículos', to: '/veiculos', icon: 'directions_car' },
  { label: 'Planos', to: '/planos', icon: 'sell' },
]

onMounted(async () => {
  try {
    await auth.loadUser()
  } catch {
    Notify.create({
      type: 'negative',
      message: 'Não foi possível validar sua sessão. Verifique a conexão e tente novamente.',
    })
  }
})

async function handleLogout() {
  try {
    await auth.logout()
    drawer.value = false
    Notify.create({
      type: 'positive',
      message: 'Você saiu da sua conta.',
    })
  } catch {
    drawer.value = false
    Notify.create({
      type: 'warning',
      message:
        'A sessão foi encerrada neste dispositivo, mas não foi possível confirmar com o servidor.',
    })
  }
}
</script>

<style scoped>
.brand {
  color: #fff;
  font-size: 1.5rem;
  font-weight: 800;
  letter-spacing: -0.5px;
  text-decoration: none;
}
</style>
