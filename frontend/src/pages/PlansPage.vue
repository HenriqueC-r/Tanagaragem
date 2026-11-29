<template>
  <q-page class="q-py-xl">
    <div class="container q-px-md">
      <div class="text-center q-mb-lg">
        <h1 class="page-title">Planos e preços</h1>
        <p class="page-sub text-grey-7">
          Comece de graça e contrate mais anúncios quando precisar. Valores por mês.
        </p>
      </div>

      <div class="row justify-center items-center q-col-gutter-md q-mb-xs">
        <div class="col-12 col-sm-auto flex flex-center">
          <q-btn-toggle
            v-model="type"
            no-caps
            unelevated
            toggle-color="primary"
            color="grey-2"
            text-color="dark"
            :options="[
              { label: 'Pessoa física', value: 'person', icon: 'person' },
              { label: 'Loja', value: 'store', icon: 'storefront' },
            ]"
          />
        </div>
        <div class="col-12 col-sm-auto flex flex-center">
          <q-toggle v-model="withFeatured" color="primary" label="Incluir destaques" />
        </div>
      </div>
      <p class="text-caption text-grey-7 text-center q-mb-xl">
        Anúncios em destaque aparecem primeiro na seção "Destaques da Semana" da página inicial.
      </p>

      <q-banner v-if="error" rounded class="bg-red-1 text-red-9">
        {{ error }}
        <template #action>
          <q-btn flat no-caps label="Tentar novamente" @click="load" />
        </template>
      </q-banner>

      <div v-else-if="loading" class="row q-col-gutter-md justify-center">
        <div v-for="n in 3" :key="n" class="col-12 col-sm-6 col-md-4">
          <q-skeleton height="340px" />
        </div>
      </div>

      <div v-else class="row q-col-gutter-md justify-center">
        <div
          v-for="tier in tiers"
          :key="tier.key"
          :class="tiers.length > 3 ? 'col-12 col-sm-6 col-md-3' : 'col-12 col-sm-6 col-md-4'"
        >
          <q-card flat bordered class="plan-card column no-wrap">
            <q-card-section>
              <div class="plan-name">{{ tier.name }}</div>
              <div class="plan-price">
                <template v-if="tier.isFree">R$ 0</template>
                <template v-else>
                  {{ formatMoney(tier.price) }}<span class="per-month"> /mês</span>
                </template>
              </div>
              <div
                v-if="!withFeatured && tier.featuredOption"
                class="text-caption text-grey-7 q-mt-xs"
              >
                Com {{ tier.featuredOption.limit }}
                {{ plural(tier.featuredOption.limit, 'destaque', 'destaques') }}:
                {{ formatMoney(tier.featuredOption.price) }}/mês
              </div>
            </q-card-section>

            <q-separator />

            <q-card-section class="col">
              <q-list dense>
                <q-item class="q-px-none">
                  <q-item-section avatar>
                    <q-icon name="check_circle" color="positive" size="20px" />
                  </q-item-section>
                  <q-item-section>
                    Até {{ tier.vehicleLimit }}
                    {{ plural(tier.vehicleLimit, 'anúncio ativo', 'anúncios ativos') }}
                  </q-item-section>
                </q-item>

                <q-item class="q-px-none">
                  <q-item-section avatar>
                    <q-icon name="check_circle" color="positive" size="20px" />
                  </q-item-section>
                  <q-item-section>Até 10 fotos por anúncio</q-item-section>
                </q-item>

                <q-item v-if="tier.featuredLimit > 0" class="q-px-none">
                  <q-item-section avatar>
                    <q-icon name="local_fire_department" color="primary" size="20px" />
                  </q-item-section>
                  <q-item-section>
                    {{ tier.featuredLimit }}
                    {{ plural(tier.featuredLimit, 'anúncio em destaque', 'anúncios em destaque') }}
                  </q-item-section>
                </q-item>

                <q-item v-if="tier.isFree && type === 'store'" class="q-px-none">
                  <q-item-section avatar>
                    <q-icon name="info" color="grey-7" size="20px" />
                  </q-item-section>
                  <q-item-section>Requer CNPJ aprovado</q-item-section>
                </q-item>
              </q-list>
            </q-card-section>

            <q-card-actions class="q-pa-md">
              <q-btn
                v-if="tier.isFree"
                unelevated
                no-caps
                color="primary"
                label="Criar conta grátis"
                class="full-width"
                :to="{ path: '/cadastrar', query: { tipo: type === 'store' ? 'loja' : 'pessoa' } }"
              />
              <q-btn
                v-else
                outline
                no-caps
                disable
                color="primary"
                label="Contratação em breve"
                class="full-width"
              />
            </q-card-actions>
          </q-card>
        </div>
      </div>

      <div class="faq q-mt-xl">
        <h2 class="section-title">Dúvidas comuns</h2>

        <q-list bordered separator class="rounded-borders">
          <q-expansion-item label="O que conta como anúncio ativo?">
            <q-card>
              <q-card-section>
                Só os anúncios publicados contam no limite do plano. Rascunhos, anúncios pausados e
                anúncios vendidos não ocupam vaga.
              </q-card-section>
            </q-card>
          </q-expansion-item>

          <q-expansion-item label="O que são os destaques?">
            <q-card>
              <q-card-section>
                Anúncios em destaque aparecem primeiro na seção "Destaques da Semana", na página
                inicial, e ganham um selo de destaque nos cards.
              </q-card-section>
            </q-card>
          </q-expansion-item>

          <q-expansion-item label="Como a loja ganha os 5 anúncios grátis?">
            <q-card>
              <q-card-section>
                A loja precisa ter um CNPJ ativo na Receita Federal e passar pela análise do
                cadastro. Depois de aprovada, pode manter até 5 anúncios ativos sem pagar.
              </q-card-section>
            </q-card>
          </q-expansion-item>
        </q-list>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { useRoute } from 'vue-router'
import { getPlans } from '../api'
import { useAuth } from '../stores/auth'

const route = useRoute()
const { user } = useAuth()

const plans = ref([])
const loading = ref(true)
const error = ref('')

function accountPlanType(account) {
  return account?.type === 'store' ? 'store' : 'person'
}

// /planos?tipo=loja abre na aba de lojas; sem tipo explícito, usa o perfil da conta.
const type = ref(route.query.tipo === 'loja' ? 'store' : accountPlanType(user.value))
const withFeatured = ref(false)

watch(user, (account) => {
  if (!route.query.tipo) type.value = accountPlanType(account)
})

watch(
  () => route.query.tipo,
  (requestedType) => {
    type.value = requestedType === 'loja' ? 'store' : accountPlanType(user.value)
  },
)

const money = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' })

function formatMoney(cents) {
  return money.format(cents / 100)
}

function plural(count, one, many) {
  return count === 1 ? one : many
}

async function load() {
  loading.value = true
  error.value = ''

  try {
    const response = await getPlans()
    plans.value = response.data
  } catch {
    error.value = 'Não foi possível carregar os planos. Tente novamente em instantes.'
  } finally {
    loading.value = false
  }
}

onMounted(() => {
  document.title = 'Planos | Tá na Garagem'
  load()
})

// Junta as variantes do mesmo plano (ex.: "Starter" e "Starter com destaques")
// e mostra uma ou outra conforme o interruptor "Incluir destaques".
const tiers = computed(() => {
  const groups = new Map()

  for (const plan of plans.value.filter((item) => item.for_type === type.value)) {
    const group = groups.get(plan.tier) || { tier: plan.tier, base: null, featured: null }

    if (plan.featured_limit > 0) group.featured = plan
    else group.base = plan

    groups.set(plan.tier, group)
  }

  return [...groups.values()]
    .filter((group) => group.base)
    .sort((a, b) => a.base.vehicle_limit - b.base.vehicle_limit)
    .map((group) => {
      const plan = withFeatured.value && group.featured ? group.featured : group.base

      return {
        key: group.tier,
        name: plan.price_cents === 0 ? 'Grátis' : group.base.name,
        isFree: plan.price_cents === 0,
        price: plan.price_cents,
        vehicleLimit: plan.vehicle_limit,
        featuredLimit: plan.featured_limit,
        featuredOption: group.featured
          ? { limit: group.featured.featured_limit, price: group.featured.price_cents }
          : null,
      }
    })
})
</script>

<style scoped>
.page-title {
  font-size: clamp(1.8rem, 4vw, 2.6rem);
  font-weight: 800;
  line-height: 1.1;
  margin: 0 0 8px;
}

.page-sub {
  font-size: 1.05rem;
  margin: 0;
}

.section-title {
  font-size: 1.4rem;
  font-weight: 700;
  margin: 0 0 16px;
}

.plan-card {
  height: 100%;
}

.plan-name {
  font-size: 1.1rem;
  font-weight: 700;
}

.plan-price {
  font-size: 2rem;
  font-weight: 800;
  line-height: 1.2;
}

.per-month {
  font-size: 0.95rem;
  font-weight: 400;
  color: #757575;
}

.faq {
  max-width: 760px;
  margin-left: auto;
  margin-right: auto;
}
</style>
