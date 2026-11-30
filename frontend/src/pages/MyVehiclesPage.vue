<template>
  <q-page class="q-py-xl">
    <div class="container q-px-md">
      <div class="row items-center q-mb-lg q-col-gutter-md">
        <div class="col-12 col-sm">
          <h1 class="page-title">Meus anúncios</h1>
          <div class="text-grey-7">Gerencie os veículos que você anunciou.</div>
        </div>
        <div class="col-12 col-sm-auto">
          <q-btn
            unelevated
            no-caps
            color="primary"
            icon="add"
            label="Novo anúncio"
            to="/minha-conta/anuncios/novo"
          />
        </div>
      </div>

      <q-card v-if="account" flat bordered class="account-card q-pa-md q-mb-lg">
        <q-avatar size="64px" color="grey-3" text-color="grey-8">
          <img
            v-if="account.profile_photo_url"
            :src="account.profile_photo_url"
            :alt="`Foto de ${accountName}`"
          />
          <q-icon v-else :name="account.type === 'store' ? 'storefront' : 'person'" size="32px" />
        </q-avatar>
        <div class="account-info">
          <div class="text-subtitle1 text-weight-bold">{{ accountName }}</div>
          <div class="text-caption text-grey-7">
            {{ account.type === 'store' ? 'Conta de loja' : 'Pessoa física' }} · {{ account.email }}
          </div>
        </div>
        <q-btn flat no-caps color="primary" label="Editar perfil" to="/minha-conta/perfil" />
      </q-card>

      <q-card flat bordered class="q-pa-md q-mb-lg">
        <q-skeleton v-if="!summary" height="48px" />

        <q-banner
          v-else-if="summary.store_status === 'pending'"
          rounded
          class="bg-orange-1 text-orange-10"
        >
          <template #avatar><q-icon name="pending_actions" /></template>
          Sua loja está em análise. Você poderá publicar anúncios assim que o CNPJ for aprovado.
        </q-banner>

        <template v-else-if="summary.plan">
          <div class="row items-center justify-between q-mb-sm">
            <div>
              <span class="text-weight-bold">Plano {{ planName }}</span>
              <span class="text-grey-7">
                · {{ summary.active_vehicles }} de {{ summary.plan.vehicle_limit }} anúncios ativos
              </span>
            </div>
            <q-btn flat dense no-caps color="primary" label="Ver planos" to="/planos" />
          </div>

          <q-linear-progress
            rounded
            size="10px"
            track-color="grey-3"
            :value="usage"
            :color="usage >= 1 ? 'negative' : 'primary'"
          />

          <div v-if="usage >= 1" class="text-caption text-negative q-mt-xs">
            Você atingiu o limite do plano. Pause ou venda um anúncio para publicar outro.
          </div>
        </template>
      </q-card>

      <q-tabs
        v-model="filter"
        dense
        no-caps
        align="left"
        active-color="primary"
        indicator-color="primary"
        class="q-mb-md"
      >
        <q-tab
          v-for="tab in tabs"
          :key="tab.value"
          :name="tab.value"
          :label="`${tab.label} (${counts[tab.value]})`"
        />
      </q-tabs>

      <q-banner v-if="error" rounded class="bg-red-1 text-red-9 q-mb-md">
        {{ error }}
        <template #action>
          <q-btn flat no-caps label="Tentar novamente" @click="load()" />
        </template>
      </q-banner>

      <div v-else-if="loading" class="vehicle-list">
        <q-skeleton v-for="n in 3" :key="n" height="110px" />
      </div>

      <div v-else-if="visible.length" class="vehicle-list">
        <q-card v-for="vehicle in visible" :key="vehicle.id" flat bordered class="vehicle-row">
          <div class="thumb">
            <q-img v-if="vehicle.photos?.length" :src="vehicle.photos[0].url" :ratio="4 / 3" />
            <div v-else class="no-photo flex flex-center">
              <q-icon name="photo_camera" size="32px" color="grey-5" />
            </div>
          </div>

          <div class="info">
            <div class="row items-center no-wrap">
              <div class="text-subtitle1 text-weight-bold ellipsis">{{ title(vehicle) }}</div>
              <q-chip
                dense
                square
                size="sm"
                text-color="white"
                class="q-ml-sm q-mr-none"
                :color="STATUS[vehicle.status].color"
              >
                {{ STATUS[vehicle.status].label }}
              </q-chip>
            </div>

            <div class="text-caption text-grey-7">
              {{ vehicle.year_model }} · {{ formatKm(vehicle.mileage) }} · {{ vehicle.city }} -
              {{ vehicle.state }}
            </div>

            <div class="text-h6 text-weight-bold text-positive">
              {{ formatPrice(vehicle.price_cents) }}
            </div>

            <div v-if="!vehicle.photos?.length" class="text-caption text-orange-9">
              Sem fotos: o anúncio precisa de pelo menos 1 para ser publicado.
            </div>
          </div>

          <div class="actions">
            <q-btn
              v-if="vehicle.status !== 'sold'"
              flat
              dense
              no-caps
              color="primary"
              icon="edit"
              label="Editar"
              :to="`/minha-conta/anuncios/${vehicle.id}/editar`"
            />
            <q-btn
              v-if="vehicle.status === 'active'"
              flat
              dense
              no-caps
              color="primary"
              icon="visibility"
              label="Ver"
              :to="`/veiculos/${vehicle.id}`"
            />

            <q-btn
              v-if="vehicle.status === 'draft' || vehicle.status === 'paused'"
              unelevated
              dense
              no-caps
              color="primary"
              :label="vehicle.status === 'paused' ? 'Reativar' : 'Publicar'"
              :loading="busyId === vehicle.id"
              :disable="busyId !== null"
              @click="run('publish', vehicle)"
            />

            <q-btn
              v-if="vehicle.status === 'active'"
              outline
              dense
              no-caps
              color="orange-8"
              label="Pausar"
              :loading="busyId === vehicle.id"
              :disable="busyId !== null"
              @click="run('pause', vehicle)"
            />

            <q-btn
              v-if="vehicle.status === 'active' || vehicle.status === 'paused'"
              outline
              dense
              no-caps
              color="blue-grey-7"
              label="Vendido"
              :disable="busyId !== null"
              @click="run('sold', vehicle)"
            />

            <q-btn
              v-if="vehicle.status !== 'active'"
              flat
              dense
              color="negative"
              icon="delete_outline"
              aria-label="Excluir anúncio"
              :disable="busyId !== null"
              @click="askDelete(vehicle)"
            />
          </div>
        </q-card>
      </div>

      <div v-else class="text-center text-grey-7 q-py-xl">
        <q-icon name="directions_car" size="56px" />
        <div class="text-h6 q-mt-sm">
          {{ filter === 'all' ? 'Você ainda não tem anúncios' : 'Nenhum anúncio neste filtro' }}
        </div>
        <q-btn
          v-if="filter === 'all'"
          unelevated
          no-caps
          color="primary"
          icon="add"
          label="Criar meu primeiro anúncio"
          class="q-mt-md"
          to="/minha-conta/anuncios/novo"
        />
      </div>
    </div>

    <q-dialog v-model="confirmOpen">
      <q-card style="min-width: 320px; max-width: 440px">
        <q-card-section class="text-h6">Excluir anúncio?</q-card-section>
        <q-card-section class="q-pt-none">
          "{{ title(toDelete) }}" será removido junto com as fotos. Essa ação não pode ser desfeita.
        </q-card-section>
        <q-card-actions align="right">
          <q-btn v-close-popup flat no-caps label="Cancelar" />
          <q-btn
            v-close-popup
            unelevated
            no-caps
            color="negative"
            label="Excluir"
            @click="confirmDelete"
          />
        </q-card-actions>
      </q-card>
    </q-dialog>
  </q-page>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { Notify } from 'quasar'
import {
  ApiError,
  deleteVehicle,
  getCurrentUser,
  getMyVehicles,
  markVehicleSold,
  pauseVehicle,
  publishVehicle,
} from '../api'
import { useAuth } from '../stores/auth'
import { formatKm, formatPrice } from '../utils/labels.js'

const auth = useAuth()

const STATUS = {
  draft: { label: 'Rascunho', color: 'grey-7' },
  active: { label: 'Ativo', color: 'positive' },
  paused: { label: 'Pausado', color: 'orange-8' },
  sold: { label: 'Vendido', color: 'blue-grey-7' },
}

const tabs = [
  { value: 'all', label: 'Todos' },
  { value: 'active', label: 'Ativos' },
  { value: 'draft', label: 'Rascunhos' },
  { value: 'paused', label: 'Pausados' },
  { value: 'sold', label: 'Vendidos' },
]

const ACTIONS = {
  publish: publishVehicle,
  pause: pauseVehicle,
  sold: markVehicleSold,
}

const vehicles = ref([])
const summary = ref(null)
const account = computed(() => summary.value?.user || auth.user.value)
const accountName = computed(() =>
  account.value?.type === 'store'
    ? account.value.company_name || account.value.name
    : account.value?.name || 'Minha conta',
)
const loading = ref(true)
const error = ref('')
const filter = ref('all')
const busyId = ref(null)
const toDelete = ref(null)
const confirmOpen = ref(false)

const counts = computed(() => {
  const result = { all: vehicles.value.length, active: 0, draft: 0, paused: 0, sold: 0 }
  for (const vehicle of vehicles.value) result[vehicle.status] += 1
  return result
})

const visible = computed(() =>
  filter.value === 'all'
    ? vehicles.value
    : vehicles.value.filter((vehicle) => vehicle.status === filter.value),
)

const planName = computed(() => {
  const plan = summary.value?.plan
  if (!plan) return ''
  return plan.slug.includes('gratis') ? 'Grátis' : plan.name
})

const usage = computed(() => {
  const limit = summary.value?.plan?.vehicle_limit
  return limit ? Math.min(summary.value.active_vehicles / limit, 1) : 0
})

function title(vehicle) {
  if (!vehicle) return ''
  return [vehicle.brand, vehicle.model, vehicle.version].filter(Boolean).join(' ')
}

// A API entrega 20 por página; busca todas as páginas (limite de segurança: 20).
async function fetchAllVehicles() {
  const all = []
  let page = 1
  let lastPage

  do {
    const response = await getMyVehicles(auth.token.value, { page })
    all.push(...response.data)
    lastPage = response.last_page
    page += 1
  } while (page <= lastPage && page <= 20)

  return all
}

async function load({ silent = false } = {}) {
  if (!silent) loading.value = true
  error.value = ''

  try {
    const [list, me] = await Promise.all([fetchAllVehicles(), getCurrentUser(auth.token.value)])
    vehicles.value = list
    summary.value = me
  } catch (e) {
    // Em caso de 401 o tratamento global já limpou a sessão e levou ao login.
    if (!(e instanceof ApiError && e.status === 401)) {
      error.value = 'Não foi possível carregar seus anúncios. Tente novamente em instantes.'
    }
  } finally {
    loading.value = false
  }
}

function notifyError(e) {
  if (e instanceof ApiError) {
    if (e.status === 401) return
    const first = Object.values(e.data?.errors || {}).flat()[0]
    Notify.create({ type: 'negative', message: first || e.message })
  } else {
    Notify.create({
      type: 'negative',
      message: 'Não foi possível concluir a ação. Verifique a conexão e tente novamente.',
    })
  }
}

async function run(action, vehicle) {
  busyId.value = vehicle.id

  try {
    const response = await ACTIONS[action](auth.token.value, vehicle.id)
    Notify.create({ type: 'positive', message: response.message })
    await load({ silent: true })
  } catch (e) {
    notifyError(e)
  } finally {
    busyId.value = null
  }
}

function askDelete(vehicle) {
  toDelete.value = vehicle
  confirmOpen.value = true
}

async function confirmDelete() {
  const vehicle = toDelete.value
  if (!vehicle) return

  busyId.value = vehicle.id

  try {
    const response = await deleteVehicle(auth.token.value, vehicle.id)
    Notify.create({ type: 'positive', message: response.message })
    await load({ silent: true })
  } catch (e) {
    notifyError(e)
  } finally {
    busyId.value = null
    toDelete.value = null
  }
}

onMounted(() => {
  document.title = 'Meus anúncios | Tá na Garagem'
  load()
})
</script>

<style scoped>
.page-title {
  font-size: clamp(1.6rem, 4vw, 2.2rem);
  font-weight: 800;
  line-height: 1.1;
  margin: 0 0 4px;
}

.vehicle-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.account-card {
  display: flex;
  align-items: center;
  gap: 16px;
}

.account-info {
  min-width: 0;
  flex: 1;
}

.vehicle-row {
  display: grid;
  grid-template-columns: 150px minmax(0, 1fr) auto;
  gap: 16px;
  align-items: center;
  padding: 12px;
}

.thumb {
  border-radius: 4px;
  overflow: hidden;
}

.no-photo {
  aspect-ratio: 4 / 3;
  background: #f1f1f1;
}

.actions {
  display: flex;
  flex-wrap: wrap;
  justify-content: flex-end;
  gap: 8px;
}

@media (max-width: 700px) {
  .account-card {
    flex-wrap: wrap;
  }

  .account-info {
    flex-basis: calc(100% - 80px);
  }

  .account-card > .q-btn {
    margin-left: 80px;
  }

  .vehicle-row {
    grid-template-columns: 110px minmax(0, 1fr);
    gap: 12px;
  }

  .actions {
    grid-column: 1 / -1;
    justify-content: flex-start;
  }
}
</style>
