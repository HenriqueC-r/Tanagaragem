<template>
  <q-page class="q-py-xl">
    <div class="container q-px-md profile-page">
      <div class="row items-center justify-between q-mb-lg">
        <div>
          <h1 class="page-title">Meu perfil</h1>
          <div class="text-grey-7">Veja os dados da sua conta e atualize sua foto.</div>
        </div>
        <q-btn
          flat
          no-caps
          color="primary"
          label="Voltar à minha conta"
          to="/minha-conta/anuncios"
        />
      </div>

      <q-banner v-if="error" rounded class="bg-red-1 text-negative q-mb-md">
        <template #avatar><q-icon name="error_outline" /></template>
        {{ error }}
      </q-banner>

      <q-card flat bordered class="q-pa-lg">
        <div class="profile-identity">
          <q-avatar size="104px" color="grey-3" text-color="grey-8">
            <img
              v-if="user?.profile_photo_url"
              :src="user.profile_photo_url"
              :alt="`Foto de ${accountName}`"
            />
            <q-icon v-else :name="user?.type === 'store' ? 'storefront' : 'person'" size="52px" />
          </q-avatar>
          <div>
            <div class="text-h5 text-weight-bold">{{ accountName }}</div>
            <div class="text-grey-7">
              {{ user?.type === 'store' ? 'Conta de loja' : 'Pessoa física' }}
            </div>
            <q-file
              v-model="photo"
              outlined
              dense
              clearable
              accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
              max-file-size="2097152"
              label="Escolher foto (até 2 MB)"
              class="q-mt-md"
              :loading="uploading"
              :disable="uploading"
              @update:model-value="uploadPhoto"
              @rejected="handleRejected"
            >
              <template #prepend><q-icon name="photo_camera" /></template>
            </q-file>
          </div>
        </div>

        <q-separator class="q-my-lg" />

        <q-list>
          <q-item>
            <q-item-section avatar><q-icon name="mail_outline" /></q-item-section>
            <q-item-section>
              <q-item-label caption>E-mail</q-item-label>
              <q-item-label>{{ user?.email || '—' }}</q-item-label>
            </q-item-section>
          </q-item>
          <q-item v-if="user?.type === 'store'">
            <q-item-section avatar><q-icon name="business" /></q-item-section>
            <q-item-section>
              <q-item-label caption>Razão social</q-item-label>
              <q-item-label>{{ user.company_name || '—' }}</q-item-label>
            </q-item-section>
          </q-item>
        </q-list>
      </q-card>
    </div>
  </q-page>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Notify } from 'quasar'
import { updateProfilePhoto } from '../api'
import { useAuth } from '../stores/auth'

const auth = useAuth()
const user = auth.user
const photo = ref(null)
const uploading = ref(false)
const error = ref('')
const accountName = computed(() =>
  user.value?.type === 'store'
    ? user.value.company_name || user.value.name
    : user.value?.name || 'Minha conta',
)

onMounted(async () => {
  document.title = 'Meu perfil | Tá na Garagem'
  if (!user.value) {
    try {
      await auth.loadUser()
    } catch {
      error.value = 'Não foi possível carregar os dados do perfil. Tente novamente.'
    }
  }
})

async function uploadPhoto(file) {
  if (!file) return

  uploading.value = true
  error.value = ''

  try {
    const response = await updateProfilePhoto(auth.token.value, file)
    user.value = response.user
    Notify.create({ type: 'positive', message: response.message })
  } catch (e) {
    error.value =
      e.status === 422
        ? Object.values(e.data?.errors || {}).flat()[0] ||
          'Escolha uma imagem JPG, PNG ou WebP de até 2 MB.'
        : 'Não foi possível atualizar a foto. Verifique a conexão e tente novamente.'
  } finally {
    uploading.value = false
    photo.value = null
  }
}

function handleRejected() {
  Notify.create({
    type: 'negative',
    message: 'Escolha uma imagem JPG, PNG ou WebP de até 2 MB.',
  })
}
</script>

<style scoped>
.page-title {
  font-size: clamp(1.6rem, 4vw, 2.2rem);
  font-weight: 800;
  line-height: 1.1;
  margin: 0 0 4px;
}

.profile-page {
  max-width: 920px;
}

.profile-identity {
  display: flex;
  align-items: center;
  gap: 24px;
}

@media (max-width: 600px) {
  .profile-identity {
    align-items: flex-start;
    flex-direction: column;
  }
}
</style>
