<template>
  <q-page class="q-py-xl">
    <div class="container q-px-md">
      <div class="narrow">
        <q-btn
          flat
          no-caps
          color="primary"
          icon="arrow_back"
          label="Meus anúncios"
          to="/minha-conta/anuncios"
          class="q-mb-md"
        />

        <div class="row items-center q-mb-lg">
          <h1 class="page-title">{{ isEdit ? 'Editar anúncio' : 'Novo anúncio' }}</h1>
          <q-chip
            v-if="vehicle"
            dense
            square
            size="sm"
            text-color="white"
            class="q-ml-md"
            :color="STATUS[vehicle.status].color"
          >
            {{ STATUS[vehicle.status].label }}
          </q-chip>
        </div>

        <q-skeleton v-if="loading" height="420px" />

        <div v-else-if="notFound" class="text-center text-grey-7 q-py-xl">
          <q-icon name="search_off" size="56px" />
          <div class="text-h6 q-mt-sm">Anúncio não encontrado</div>
          <q-btn
            flat
            no-caps
            color="primary"
            label="Voltar aos meus anúncios"
            to="/minha-conta/anuncios"
            class="q-mt-md"
          />
        </div>

        <q-banner v-else-if="loadError" rounded class="bg-red-1 text-red-9">
          {{ loadError }}
          <template #action>
            <q-btn flat no-caps label="Tentar novamente" @click="loadVehicle" />
          </template>
        </q-banner>

        <template v-else>
          <q-banner v-if="readOnly" rounded class="bg-blue-grey-1 text-blue-grey-9 q-mb-md">
            Este anúncio foi marcado como vendido e não pode mais ser editado.
          </q-banner>

          <q-banner v-if="errorMessage" rounded class="bg-red-1 text-negative q-mb-md">
            <template #avatar><q-icon name="error_outline" /></template>
            {{ errorMessage }}
          </q-banner>

          <q-form ref="formRef" @submit.prevent="save(false)">
            <q-card flat bordered class="form-card">
              <div class="section-title">Veículo</div>

              <q-select
                v-model="form.category"
                outlined
                emit-value
                map-options
                label="Tipo de veículo"
                class="q-mb-sm"
                :options="categoryOptions"
                :disable="saving || readOnly"
                :rules="[required('Escolha o tipo de veículo.')]"
                lazy-rules
                @update:model-value="onCategoryChange"
              />

              <q-banner
                v-if="brandError || modelError"
                rounded
                class="bg-orange-1 text-orange-10 q-mb-sm"
              >
                <template #avatar><q-icon name="warning" /></template>
                {{
                  brandError
                    ? 'Não foi possível carregar as marcas.'
                    : 'Não foi possível carregar os modelos desta marca.'
                }}
                <template #action>
                  <q-btn
                    flat
                    no-caps
                    label="Tentar novamente"
                    @click="
                      brandError ? loadBrands(Boolean(form.brand)) : loadModels(Boolean(form.model))
                    "
                  />
                </template>
              </q-banner>

              <div class="grid-2">
                <q-select
                  v-model="form.brand"
                  outlined
                  label="Marca"
                  emit-value
                  map-options
                  use-input
                  input-debounce="0"
                  clearable
                  clear-value=""
                  class="q-mb-sm"
                  :disable="saving || readOnly || brandLoading"
                  :loading="brandLoading"
                  :options="brandChoices"
                  :rules="[required('Informe a marca.')]"
                  lazy-rules
                  @filter="filterBrands"
                  @update:model-value="onBrandChange"
                />
                <q-input
                  v-if="form.brand === 'Outro'"
                  v-model.trim="form.model"
                  outlined
                  label="Modelo"
                  maxlength="100"
                  class="q-mb-sm"
                  :disable="saving || readOnly"
                  :rules="[required('Informe o modelo.')]"
                  lazy-rules
                />
                <q-select
                  v-else
                  v-model="form.model"
                  outlined
                  label="Modelo"
                  emit-value
                  map-options
                  use-input
                  input-debounce="0"
                  clearable
                  clear-value=""
                  class="q-mb-sm"
                  :disable="saving || readOnly || !form.brand || modelLoading"
                  :loading="modelLoading"
                  :options="modelChoices"
                  :hint="!form.brand ? 'Selecione a marca primeiro.' : ''"
                  :rules="[required('Informe o modelo.')]"
                  lazy-rules
                  @filter="filterModels"
                  @update:model-value="onModelChange"
                />
              </div>

              <q-select
                v-if="hasModelVersions && !manualVersion"
                :model-value="form.version"
                outlined
                label="Versão (opcional)"
                emit-value
                map-options
                class="q-mb-sm"
                :options="versionChoices"
                :disable="saving || readOnly"
                @update:model-value="onVersionChange"
              />
              <q-input
                v-else
                v-model.trim="form.version"
                outlined
                label="Versão (opcional)"
                hint="Ex.: GL 1.8, LTZ 1.0, Freedom 1.3"
                maxlength="150"
                class="q-mb-sm"
                :disable="saving || readOnly"
              />

              <div class="grid-2">
                <q-input
                  v-model="form.year_manufacture"
                  outlined
                  label="Ano de fabricação"
                  mask="####"
                  unmasked-value
                  inputmode="numeric"
                  class="q-mb-sm"
                  :disable="saving || readOnly"
                  :rules="[
                    required('Informe o ano de fabricação.'),
                    rangeInt(1900, maxYear, `Informe um ano entre 1900 e ${maxYear}.`),
                  ]"
                  lazy-rules
                />
                <q-input
                  v-model="form.year_model"
                  outlined
                  label="Ano do modelo"
                  mask="####"
                  unmasked-value
                  inputmode="numeric"
                  class="q-mb-sm"
                  :disable="saving || readOnly"
                  :rules="[
                    required('Informe o ano do modelo.'),
                    rangeInt(1900, maxYear, `Informe um ano entre 1900 e ${maxYear}.`),
                    (value) =>
                      Number(value) >= Number(form.year_manufacture) ||
                      'O ano do modelo não pode ser menor que o de fabricação.',
                  ]"
                  lazy-rules
                />
              </div>

              <div class="grid-2">
                <q-input
                  v-model="form.mileage"
                  outlined
                  label="Quilometragem"
                  suffix="km"
                  mask="#.###.###"
                  reverse-fill-mask
                  unmasked-value
                  inputmode="numeric"
                  class="q-mb-sm"
                  :disable="saving || readOnly"
                  :rules="[
                    required('Informe a quilometragem.'),
                    rangeInt(0, 2000000, 'Informe uma quilometragem de até 2.000.000 km.'),
                  ]"
                  lazy-rules
                />
                <q-input
                  v-model.trim="form.color"
                  outlined
                  label="Cor (opcional)"
                  maxlength="50"
                  class="q-mb-sm"
                  :disable="saving || readOnly"
                />
              </div>

              <div class="grid-2">
                <q-select
                  v-model="form.fuel"
                  outlined
                  emit-value
                  map-options
                  label="Combustível"
                  class="q-mb-sm"
                  :options="fuelOptions"
                  :disable="saving || readOnly"
                  :rules="[required('Escolha o combustível.')]"
                  lazy-rules
                />
                <q-select
                  v-model="form.transmission"
                  outlined
                  emit-value
                  map-options
                  label="Câmbio"
                  class="q-mb-sm"
                  :options="transmissionOptions"
                  :disable="saving || readOnly"
                  :rules="[required('Escolha o câmbio.')]"
                  lazy-rules
                />
              </div>

              <q-toggle
                v-model="form.single_owner"
                color="primary"
                label="Único dono"
                :disable="saving || readOnly"
              />
            </q-card>

            <q-card flat bordered class="form-card q-mt-lg">
              <div class="section-title">Preço e localização</div>

              <q-input
                v-model="form.price"
                outlined
                label="Preço"
                prefix="R$"
                hint="Em reais, sem centavos. Ex.: 74.900"
                mask="#.###.###"
                reverse-fill-mask
                unmasked-value
                inputmode="numeric"
                class="q-mb-md"
                :disable="saving || readOnly"
                :rules="[
                  required('Informe o preço.'),
                  rangeInt(1, 5000000, 'Informe um preço entre R$ 1 e R$ 5.000.000.'),
                ]"
                lazy-rules
              />

              <div class="grid-2">
                <q-select
                  v-model="form.state"
                  outlined
                  emit-value
                  map-options
                  label="Estado"
                  class="q-mb-sm"
                  :options="STATES"
                  :disable="saving || readOnly"
                  :rules="[required('Selecione o estado.')]"
                  lazy-rules
                  @update:model-value="onStateChange"
                />
                <q-select
                  v-model="form.city"
                  outlined
                  use-input
                  input-debounce="0"
                  label="Cidade"
                  class="q-mb-sm"
                  :options="cityChoices"
                  :loading="cityLoading"
                  :disable="saving || readOnly || !form.state"
                  :hint="!form.state ? 'Selecione o estado primeiro.' : ''"
                  :rules="[required('Selecione a cidade.')]"
                  lazy-rules
                  @filter="filterCities"
                >
                  <template #no-option>
                    <q-item>
                      <q-item-section class="text-grey">
                        {{ cityLoading ? 'Carregando cidades...' : 'Nenhuma cidade encontrada.' }}
                      </q-item-section>
                    </q-item>
                  </template>
                </q-select>
              </div>

              <q-banner v-if="cityError" rounded class="bg-orange-1 text-orange-10">
                <template #avatar><q-icon name="warning" /></template>
                Não foi possível carregar as cidades.
                <template #action>
                  <q-btn flat no-caps label="Tentar novamente" @click="loadCities" />
                </template>
              </q-banner>
            </q-card>

            <q-card flat bordered class="form-card q-mt-lg">
              <div class="section-title">Descrição</div>
              <q-input
                v-model="form.description"
                outlined
                type="textarea"
                autogrow
                counter
                maxlength="5000"
                label="Descrição (opcional)"
                hint="Conte o estado do veículo, revisões, opcionais e o que mais ajudar quem vai comprar."
                :disable="saving || readOnly"
              />
            </q-card>

            <div v-if="!readOnly" class="row q-gutter-sm q-mt-md">
              <q-btn
                type="submit"
                unelevated
                no-caps
                color="primary"
                :label="isEdit ? 'Salvar alterações' : 'Salvar rascunho'"
                :loading="saving && !publishing"
                :disable="saving"
              />
              <q-btn
                v-if="isEdit && vehicle && vehicle.status !== 'active'"
                type="button"
                outline
                no-caps
                color="primary"
                label="Salvar e publicar"
                :loading="saving && publishing"
                :disable="saving"
                @click="save(true)"
              />
              <q-btn flat no-caps label="Cancelar" to="/minha-conta/anuncios" />
            </div>

            <div v-if="!isEdit" class="text-caption text-grey-7 q-mt-sm">
              Depois de salvar o rascunho você poderá adicionar as fotos e publicar.
            </div>
          </q-form>

          <q-card v-if="isEdit && vehicle" flat bordered class="form-card q-mt-lg">
            <div class="row items-center justify-between q-mb-xs">
              <div class="section-title q-mb-none">Fotos</div>
              <div class="text-caption text-grey-7">{{ photos.length }} de {{ MAX_PHOTOS }}</div>
            </div>
            <div class="text-caption text-grey-7 q-mb-md">
              A primeira foto é a capa do anúncio. JPG, PNG ou WebP, até 8 MB cada. Para publicar é
              preciso ter pelo menos 1 foto.
            </div>

            <q-file
              v-if="!readOnly"
              v-model="pending"
              outlined
              multiple
              label="Adicionar fotos"
              accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
              :max-file-size="MAX_PHOTO_BYTES"
              :loading="uploading"
              :disable="uploading || photos.length >= MAX_PHOTOS"
              @rejected="onRejected"
              @update:model-value="upload"
            >
              <template #prepend><q-icon name="add_a_photo" /></template>
            </q-file>

            <div v-if="photos.length" class="photo-grid q-mt-md">
              <div v-for="(photo, index) in photos" :key="photo.id" class="photo-item">
                <q-img :src="photo.url" :ratio="4 / 3" class="rounded-borders" />
                <q-badge v-if="index === 0" color="primary" class="cover-badge">Capa</q-badge>

                <div v-if="!readOnly" class="photo-actions row items-center">
                  <q-btn
                    flat
                    dense
                    round
                    size="sm"
                    icon="chevron_left"
                    aria-label="Mover para trás"
                    :disable="index === 0 || photoBusy"
                    @click="movePhoto(index, -1)"
                  />
                  <q-btn
                    flat
                    dense
                    round
                    size="sm"
                    icon="chevron_right"
                    aria-label="Mover para frente"
                    :disable="index === photos.length - 1 || photoBusy"
                    @click="movePhoto(index, 1)"
                  />
                  <q-space />
                  <q-btn
                    flat
                    dense
                    round
                    size="sm"
                    color="negative"
                    icon="delete_outline"
                    aria-label="Remover foto"
                    :disable="photoBusy"
                    @click="removePhoto(photo)"
                  />
                </div>
              </div>
            </div>

            <div v-else class="text-grey-7 q-mt-md">Nenhuma foto enviada ainda.</div>
          </q-card>
        </template>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Notify } from 'quasar'
import {
  ApiError,
  createVehicle,
  deleteVehiclePhoto,
  getMyVehicle,
  orderVehiclePhotos,
  publishVehicle,
  updateVehicle,
  uploadVehiclePhotos,
} from '../api'
import { useAuth } from '../stores/auth'
import { CATEGORY_LABELS, FUEL_LABELS, TRANSMISSION_LABELS } from '../utils/labels.js'
import { STATES, fetchCities } from '../utils/ibge.js'
import { fetchVehicleBrands, fetchVehicleModels } from '../utils/vehicleCatalog.js'

const route = useRoute()
const router = useRouter()
const auth = useAuth()

const STATUS = {
  draft: { label: 'Rascunho', color: 'grey-7' },
  active: { label: 'Ativo', color: 'positive' },
  paused: { label: 'Pausado', color: 'orange-8' },
  sold: { label: 'Vendido', color: 'blue-grey-7' },
}

const MAX_PHOTOS = 10
const MAX_PHOTO_BYTES = 8 * 1024 * 1024
const maxYear = new Date().getFullYear() + 1

const toOptions = (labels) => Object.entries(labels).map(([value, label]) => ({ value, label }))
const categoryOptions = toOptions(CATEGORY_LABELS)
const fuelOptions = toOptions(FUEL_LABELS)
const transmissionOptions = toOptions(TRANSMISSION_LABELS)

const vehicleId = computed(() => (route.params.id ? Number(route.params.id) : null))
const isEdit = computed(() => vehicleId.value !== null)

const formRef = ref(null)
const loading = ref(false)
const notFound = ref(false)
const loadError = ref('')
const errorMessage = ref('')
const saving = ref(false)
const publishing = ref(false)
const uploading = ref(false)
const photoBusy = ref(false)
const pending = ref(null)

const vehicle = ref(null)
const photos = computed(() => vehicle.value?.photos ?? [])
const readOnly = computed(() => vehicle.value?.status === 'sold')

const form = reactive({
  category: 'car',
  brand: '',
  model: '',
  version: '',
  year_manufacture: '',
  year_model: '',
  mileage: '',
  fuel: 'flex',
  transmission: 'manual',
  color: '',
  single_owner: false,
  price: '',
  state: '',
  city: '',
  description: '',
})

const brands = ref([])
const brandChoices = ref([])
const models = ref([])
const modelChoices = ref([])
const brandLoading = ref(false)
const modelLoading = ref(false)
const brandError = ref(false)
const modelError = ref(false)
const manualVersion = ref(false)
let brandRequest = 0
let modelRequest = 0

// ----- Regras de validação -----

const required = (message) => (value) =>
  (value !== '' && value !== null && value !== undefined) || message

const rangeInt = (min, max, message) => (value) => {
  const number = Number(value)
  return (Number.isInteger(number) && number >= min && number <= max) || message
}

// ----- Cidades (IBGE) -----

const cityOptions = ref([])
const cityLoading = ref(false)
const cityError = ref(false)
const cityFilter = ref('')
let cityRequest = 0

const normalize = (text) =>
  String(text)
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .toLowerCase()

function filterBrands(value, update) {
  update(() => {
    const term = normalize(value)
    brandChoices.value = term
      ? brands.value.filter((brand) => normalize(brand.label).includes(term))
      : brands.value
  })
}

function filterModels(value, update) {
  update(() => {
    const term = normalize(value)
    modelChoices.value = term
      ? models.value.filter((model) => normalize(model.label).includes(term))
      : models.value
  })
}

function keepCurrentOption(options, value) {
  if (value && !options.some((option) => option.value === value)) {
    return [{ label: value, value }, ...options]
  }
  return options
}

const selectedModel = computed(() => models.value.find((model) => model.value === form.model))
const hasModelVersions = computed(() => Boolean(selectedModel.value?.versions.length))
const versionChoices = computed(() => {
  const options = selectedModel.value?.versions || []
  const choices = keepCurrentOption(options, form.version)
  return [...choices, { label: 'Outro', value: '__other__' }]
})

async function loadBrands(preserveSelection = false) {
  const current = ++brandRequest
  ++modelRequest
  brandError.value = false
  modelError.value = false
  modelLoading.value = false
  brands.value = []
  brandChoices.value = []
  models.value = []
  modelChoices.value = keepCurrentOption([], preserveSelection ? form.model : '')
  brandChoices.value = keepCurrentOption([], preserveSelection ? form.brand : '')
  brandLoading.value = true

  try {
    const options = await fetchVehicleBrands(form.category)
    if (current !== brandRequest) return

    brands.value = options
    brandChoices.value = keepCurrentOption(options, preserveSelection ? form.brand : '')

    if (preserveSelection && form.brand) {
      await loadModels(true)
    }
  } catch {
    if (current === brandRequest) brandError.value = true
  } finally {
    if (current === brandRequest) brandLoading.value = false
  }
}

async function loadModels(preserveSelection = false) {
  const current = ++modelRequest
  const brand = brands.value.find((option) => option.value === form.brand)
  models.value = []
  modelChoices.value = keepCurrentOption([], preserveSelection ? form.model : '')
  modelError.value = false
  modelLoading.value = false
  if (!brand || brand.value === 'Outro') return

  modelLoading.value = true

  try {
    const options = await fetchVehicleModels(form.category, brand.code)
    if (current !== modelRequest) return

    models.value = options
    modelChoices.value = keepCurrentOption(options, preserveSelection ? form.model : '')
  } catch {
    if (current === modelRequest) modelError.value = true
  } finally {
    if (current === modelRequest) modelLoading.value = false
  }
}

function onCategoryChange() {
  form.brand = ''
  form.model = ''
  form.version = ''
  manualVersion.value = false
  loadBrands()
}

function onBrandChange() {
  form.model = ''
  form.version = ''
  manualVersion.value = false
  loadModels()
}

function onModelChange() {
  form.version = ''
  manualVersion.value = false
  modelChoices.value = models.value
}

function onVersionChange(value) {
  manualVersion.value = value === '__other__'
  form.version = manualVersion.value ? '' : value
}

const cityChoices = computed(() => {
  // Mantém a cidade já gravada na lista, mesmo que o IBGE não a devolva.
  const all =
    form.city && !cityOptions.value.includes(form.city)
      ? [form.city, ...cityOptions.value]
      : cityOptions.value

  const term = normalize(cityFilter.value)
  return term ? all.filter((name) => normalize(name).includes(term)) : all
})

function filterCities(value, update) {
  update(() => {
    cityFilter.value = value
  })
}

async function loadCities() {
  cityOptions.value = []
  cityError.value = false
  if (!form.state) return

  const current = ++cityRequest
  cityLoading.value = true

  try {
    const names = await fetchCities(form.state)
    if (current === cityRequest) cityOptions.value = names
  } catch {
    if (current === cityRequest) cityError.value = true
  } finally {
    if (current === cityRequest) cityLoading.value = false
  }
}

function onStateChange() {
  form.city = ''
  loadCities()
}

// ----- Mensagens -----

function messageFrom(error) {
  if (error instanceof ApiError) {
    // 401: o tratamento global já limpou a sessão e levou ao login.
    if (error.status === 401) return ''
    if (error.status === 429) return 'Muitas tentativas. Aguarde um minuto e tente novamente.'
    return Object.values(error.data?.errors || {}).flat()[0] || error.message
  }

  return 'Não foi possível conectar ao servidor. Tente novamente em instantes.'
}

function notifyError(error) {
  const message = messageFrom(error)
  if (message) Notify.create({ type: 'negative', message })
}

// ----- Carregar e preencher -----

function applyVehicle(data) {
  vehicle.value = data

  form.category = data.category
  form.brand = data.brand
  form.model = data.model
  form.version = data.version || ''
  manualVersion.value = false
  form.year_manufacture = String(data.year_manufacture)
  form.year_model = String(data.year_model)
  form.mileage = String(data.mileage)
  form.fuel = data.fuel
  form.transmission = data.transmission
  form.color = data.color || ''
  form.single_owner = Boolean(data.single_owner)
  form.price = String(Math.round(data.price_cents / 100))
  form.state = data.state
  form.city = data.city
  form.description = data.description || ''
  loadBrands(true)
}

async function loadVehicle() {
  loading.value = true
  notFound.value = false
  loadError.value = ''

  try {
    const response = await getMyVehicle(auth.token.value, vehicleId.value)
    applyVehicle(response.vehicle)
    document.title = 'Editar anúncio | Tá na Garagem'
    loadCities()
  } catch (error) {
    if (error instanceof ApiError && error.status === 404) {
      notFound.value = true
    } else if (!(error instanceof ApiError && error.status === 401)) {
      loadError.value = 'Não foi possível carregar o anúncio. Tente novamente em instantes.'
    }
  } finally {
    loading.value = false
  }
}

async function prepareNew() {
  document.title = 'Novo anúncio | Tá na Garagem'
  loadBrands()

  // Sugere a cidade e o estado do cadastro da conta.
  if (!auth.user.value) {
    try {
      await auth.loadUser()
    } catch {
      // Sem a sugestão a pessoa escolhe a cidade; não é um erro.
    }
  }

  form.state = auth.user.value?.state || ''
  form.city = auth.user.value?.city || ''
  loadCities()
}

onMounted(() => {
  if (isEdit.value) loadVehicle()
  else prepareNew()
})

// ----- Salvar e publicar -----

function buildPayload() {
  return {
    category: form.category,
    brand: form.brand.trim(),
    model: form.model.trim(),
    version: form.version.trim() || null,
    year_manufacture: Number(form.year_manufacture),
    year_model: Number(form.year_model),
    mileage: Number(form.mileage),
    fuel: form.fuel,
    transmission: form.transmission,
    color: form.color.trim() || null,
    single_owner: form.single_owner,
    price_cents: Math.round(Number(form.price) * 100),
    city: form.city,
    state: form.state,
    description: form.description.trim() || null,
  }
}

async function save(publishAfter = false) {
  errorMessage.value = ''

  const valid = await formRef.value.validate()
  if (!valid) return

  saving.value = true
  publishing.value = publishAfter

  try {
    if (!isEdit.value) {
      const response = await createVehicle(auth.token.value, buildPayload())
      Notify.create({
        type: 'positive',
        message: 'Rascunho criado! Agora adicione as fotos do veículo.',
      })
      await router.replace(`/minha-conta/anuncios/${response.vehicle.id}/editar`)
      return
    }

    const response = await updateVehicle(auth.token.value, vehicleId.value, buildPayload())
    applyVehicle(response.vehicle)

    if (publishAfter) {
      try {
        await publishVehicle(auth.token.value, vehicleId.value)
        Notify.create({ type: 'positive', message: 'Anúncio publicado!' })
        await router.push('/minha-conta/anuncios')
      } catch (error) {
        const message = messageFrom(error)
        if (message) {
          errorMessage.value = `Alterações salvas, mas o anúncio não foi publicado: ${message}`
          window.scrollTo({ top: 0, behavior: 'smooth' })
        }
      }
      return
    }

    Notify.create({ type: 'positive', message: 'Alterações salvas.' })
  } catch (error) {
    errorMessage.value = messageFrom(error)
    if (errorMessage.value) window.scrollTo({ top: 0, behavior: 'smooth' })
  } finally {
    saving.value = false
    publishing.value = false
  }
}

// ----- Fotos -----

function setPhotos(list) {
  vehicle.value = { ...vehicle.value, photos: list }
}

function onRejected() {
  Notify.create({
    type: 'warning',
    message: 'Algumas fotos foram recusadas. Use JPG, PNG ou WebP de até 8 MB.',
  })
}

async function upload(files) {
  if (!files || !files.length) return

  const list = Array.from(files)

  if (photos.value.length + list.length > MAX_PHOTOS) {
    Notify.create({
      type: 'warning',
      message: `Cada anúncio aceita até ${MAX_PHOTOS} fotos (este já tem ${photos.value.length}).`,
    })
    pending.value = null
    return
  }

  uploading.value = true

  try {
    const response = await uploadVehiclePhotos(auth.token.value, vehicleId.value, list)
    setPhotos(response.photos)
    Notify.create({ type: 'positive', message: 'Fotos enviadas.' })
  } catch (error) {
    notifyError(error)
  } finally {
    uploading.value = false
    pending.value = null
  }
}

async function removePhoto(photo) {
  photoBusy.value = true

  try {
    const response = await deleteVehiclePhoto(auth.token.value, vehicleId.value, photo.id)
    setPhotos(response.photos)
  } catch (error) {
    notifyError(error)
  } finally {
    photoBusy.value = false
  }
}

async function movePhoto(index, step) {
  const target = index + step
  const ids = photos.value.map((photo) => photo.id)
  if (target < 0 || target >= ids.length) return

  const [moved] = ids.splice(index, 1)
  ids.splice(target, 0, moved)

  photoBusy.value = true

  try {
    const response = await orderVehiclePhotos(auth.token.value, vehicleId.value, ids)
    setPhotos(response.photos)
  } catch (error) {
    notifyError(error)
  } finally {
    photoBusy.value = false
  }
}
</script>

<style scoped>
.narrow {
  max-width: 860px;
  margin: 0 auto;
}

.page-title {
  font-size: clamp(1.6rem, 4vw, 2.2rem);
  font-weight: 800;
  line-height: 1.1;
  margin: 0;
}

.form-card {
  padding: 20px;
}

.section-title {
  font-size: 1.1rem;
  font-weight: 700;
  margin-bottom: 14px;
}

.grid-2 {
  display: grid;
  grid-template-columns: repeat(2, minmax(0, 1fr));
  gap: 0 12px;
}

.photo-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
  gap: 12px;
}

.photo-item {
  position: relative;
}

.cover-badge {
  position: absolute;
  top: 6px;
  left: 6px;
  z-index: 1;
}

.photo-actions {
  margin-top: 2px;
}

@media (max-width: 600px) {
  .grid-2 {
    grid-template-columns: 1fr;
  }
}
</style>
