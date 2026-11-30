<template>
  <q-page class="q-py-xl">
    <div class="container q-px-md settings-page">
      <h1 class="page-title">Configurações</h1>
      <p class="text-grey-7 q-mb-lg">Personalize o tema e gerencie as informações da sua conta.</p>

      <q-card flat bordered class="q-mb-lg">
        <q-card-section class="row items-center justify-between q-col-gutter-md">
          <div class="col">
            <div class="text-subtitle1 text-weight-medium">Tema</div>
            <div class="text-caption text-grey-7">Escolha a aparência do site.</div>
          </div>
          <div class="col-auto">
            <q-btn-toggle
              v-model="theme"
              no-caps
              unelevated
              toggle-color="primary"
              :color="$q.dark.isActive ? 'grey-9' : 'grey-2'"
              :text-color="$q.dark.isActive ? 'white' : 'dark'"
              :options="[
                { label: 'Claro', value: 'light', icon: 'light_mode' },
                { label: 'Escuro', value: 'dark', icon: 'dark_mode' },
              ]"
              aria-label="Escolher tema"
              @update:model-value="setTheme"
            />
          </div>
        </q-card-section>
      </q-card>

      <q-list bordered separator class="rounded-borders">
        <q-item v-ripple clickable to="/minha-conta/perfil">
          <q-item-section avatar><q-icon name="person" color="primary" /></q-item-section>
          <q-item-section>
            <q-item-label class="text-weight-medium">Perfil</q-item-label>
            <q-item-label caption>Confira seus dados e atualize sua foto.</q-item-label>
          </q-item-section>
          <q-item-section side><q-icon name="chevron_right" /></q-item-section>
        </q-item>
        <q-item v-ripple clickable to="/minha-conta/anuncios">
          <q-item-section avatar><q-icon name="directions_car" color="primary" /></q-item-section>
          <q-item-section>
            <q-item-label class="text-weight-medium">{{ accountLabel }}</q-item-label>
            <q-item-label caption>Gerencie seus anúncios de veículos.</q-item-label>
          </q-item-section>
          <q-item-section side><q-icon name="chevron_right" /></q-item-section>
        </q-item>
      </q-list>
    </div>
  </q-page>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useQuasar } from 'quasar'
import { useAuth } from '../stores/auth'

const $q = useQuasar()
const { user } = useAuth()
const theme = ref($q.dark.isActive ? 'dark' : 'light')
const accountLabel = computed(() =>
  user.value?.type === 'store' ? 'Minha empresa' : 'Minha conta',
)

function setTheme(value) {
  $q.dark.set(value === 'dark')
  localStorage.setItem('tanagaragem.theme', value)
}

onMounted(() => {
  document.title = 'Configurações | Tá na Garagem'
})
</script>

<style scoped>
.page-title {
  font-size: clamp(1.6rem, 4vw, 2.2rem);
  font-weight: 800;
  line-height: 1.1;
  margin: 0 0 4px;
}

.settings-page {
  max-width: 920px;
}
</style>
