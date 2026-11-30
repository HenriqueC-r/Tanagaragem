<template>
  <q-page class="q-py-xl">
    <div class="container q-px-md settings-page">
      <h1 class="page-title">Configurações</h1>
      <p class="text-grey-7 q-mb-lg">Acesse e gerencie as informações da sua conta.</p>

      <q-list bordered separator class="rounded-borders bg-white">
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
import { computed, onMounted } from 'vue'
import { useAuth } from '../stores/auth'

const { user } = useAuth()
const accountLabel = computed(() => (user.value?.type === 'store' ? 'Minha empresa' : 'Minha conta'))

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
