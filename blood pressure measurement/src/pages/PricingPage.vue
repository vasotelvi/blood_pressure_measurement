<template>
  <q-page padding class="flex flex-center bg-gradient">
    <div style="max-width: 1000px; width: 100%" class="q-py-xl">
      <h1 class="text-h3 text-center q-mb-md text-white font-weight-bold text-shadow">
        {{ pageTitle }}
      </h1>
      <p class="text-subtitle1 text-center q-mb-xl text-grey-3 max-width-600 mx-auto">
        {{ pageSubtitle }}
      </p>

      <div class="row q-col-gutter-xl justify-center items-stretch relative-position">
        <q-inner-loading :showing="isLoading" color="white" class="bg-transparent" size="50px" />

        <div v-if="!isLoading" class="row q-col-gutter-xl justify-center items-stretch w-100">
          <template v-if="activeCards && activeCards.length">
            <!-- Dynamic Cards from CMS -->
            <div v-for="(card, index) in activeCards" :key="index" class="col-12 col-md-5">
              <q-card :class="['column full-height text-center q-pa-lg glass-card text-white hover-scale', { 'premium-card': index > 0 }]" flat bordered>
                <q-card-section class="q-pb-none">
                  <div :class="['text-h5 text-weight-bold', index > 0 ? 'text-warning' : 'text-grey-2']">
                    <q-icon v-if="index > 0" name="star" class="q-mr-xs" />
                    {{ card.name }}
                  </div>
                  <div class="text-h2 q-my-md font-weight-black" :class="{ 'text-warning': index > 0 }">{{ card.price }}</div>
                </q-card-section>
                <q-separator inset dark class="q-my-md opacity-30" />
                <q-card-section class="col q-pt-none">
                  <q-list class="text-left q-mt-md">
                    <q-item v-for="(feat, fIdx) in card.features" :key="fIdx">
                      <q-item-section avatar>
                        <q-icon :name="feat.icon || 'check'" :color="index > 0 ? 'warning' : 'green-4'" />
                      </q-item-section>
                      <q-item-section>{{ feat.desc }}</q-item-section>
                    </q-item>
                  </q-list>
                </q-card-section>
                <q-card-actions align="center" class="q-pb-md">
                  <q-btn v-if="index > 0" color="warning" text-color="dark" :label="$t('app.upgradePremium')" @click="buyPremium(card)" class="px-lg py-sm rounded-btn text-weight-bold shadow-5" />
                  <q-btn v-else outline color="white" :label="$t('app.startFreePlan')" to="/app" class="px-lg py-sm rounded-btn" />
                </q-card-actions>
              </q-card>
            </div>
          </template>
          <template v-else>
            <!-- Fallback Static Cards (Free & Premium) -->
            <!-- Free Tier -->
            <div class="col-12 col-md-5">
              <q-card class="column full-height text-center q-pa-lg glass-card text-white hover-scale" flat bordered>
                <q-card-section class="q-pb-none">
                  <div class="text-h5 text-weight-bold text-grey-2">{{ $t('app.planFree') }}</div>
                  <div class="text-h2 q-my-md font-weight-black">$0</div>
                  <div class="text-subtitle2 text-grey-4">{{ $t('app.forever') }}</div>
                </q-card-section>
                <q-separator inset dark class="q-my-md opacity-30" />
                <q-card-section class="col q-pt-none">
                  <q-list class="text-left q-mt-md">
                    <q-item>
                      <q-item-section avatar><q-icon name="check" color="green-4" /></q-item-section>
                      <q-item-section>{{ $t('app.featureLocalUnlimited') }}</q-item-section>
                    </q-item>
                    <q-item>
                      <q-item-section avatar><q-icon name="sync" color="green-4" /></q-item-section>
                      <q-item-section>{{ $t('app.featureSyncDynamic', { count: freePlan.max_daily_syncs }) }}</q-item-section>
                    </q-item>
                    <q-item>
                      <q-item-section avatar><q-icon name="cloud" color="green-4" /></q-item-section>
                      <q-item-section>{{ $t('app.featureStorageDynamic', { count: freePlan.max_total_records.toLocaleString() }) }}</q-item-section>
                    </q-item>
                    <q-item>
                      <q-item-section avatar><q-icon name="security" color="green-4" /></q-item-section>
                      <q-item-section>{{ $t('app.featureE2E') }}</q-item-section>
                    </q-item>
                  </q-list>
                </q-card-section>
                <q-card-actions align="center" class="q-pb-md">
                  <q-btn outline color="white" :label="$t('app.startFreePlan')" to="/app" class="px-lg py-sm rounded-btn" />
                </q-card-actions>
              </q-card>
            </div>

            <!-- Premium Tier -->
            <div class="col-12 col-md-5">
              <q-card class="column full-height text-center q-pa-lg glass-card premium-card text-white hover-scale" flat bordered>
                <q-card-section class="q-pb-none">
                  <div class="text-h5 text-weight-bold text-warning flex items-center justify-center">
                    <q-icon name="star" class="q-mr-xs" />
                    {{ $t('app.planPremium') }}
                  </div>
                  <div class="text-h2 q-my-md font-weight-black text-warning">$2</div>
                  <div class="text-subtitle2 text-grey-3">{{ $t('app.billedAnnually') }}</div>
                </q-card-section>
                <q-separator inset dark class="q-my-md opacity-30" />
                <q-card-section class="col q-pt-none">
                  <q-list class="text-left q-mt-md">
                    <q-item>
                      <q-item-section avatar><q-icon name="check" color="warning" /></q-item-section>
                      <q-item-section>{{ $t('app.featureLocalUnlimited') }}</q-item-section>
                    </q-item>
                    <q-item>
                      <q-item-section avatar><q-icon name="sync" color="warning" /></q-item-section>
                      <q-item-section class="text-weight-bold text-warning">{{ $t('app.featureSyncDynamic', { count: premiumPlan.max_daily_syncs }) }}</q-item-section>
                    </q-item>
                    <q-item>
                      <q-item-section avatar><q-icon name="cloud" color="warning" /></q-item-section>
                      <q-item-section class="text-weight-bold text-warning">{{ $t('app.featureStorageDynamic', { count: premiumPlan.max_total_records.toLocaleString() }) }}</q-item-section>
                    </q-item>
                    <q-item>
                      <q-item-section avatar><q-icon name="security" color="warning" /></q-item-section>
                      <q-item-section>{{ $t('app.featureE2E') }}</q-item-section>
                    </q-item>
                    <q-item>
                      <q-item-section avatar><q-icon name="contact_support" color="warning" /></q-item-section>
                      <q-item-section>{{ $t('app.featureSupport') }}</q-item-section>
                    </q-item>
                  </q-list>
                </q-card-section>
                <q-card-actions align="center" class="q-pb-md">
                  <q-btn color="warning" text-color="dark" :label="$t('app.upgradePremium')" @click="buyPremium()" class="px-lg py-sm rounded-btn text-weight-bold shadow-5" />
                </q-card-actions>
              </q-card>
            </div>
          </template>
        </div>
      </div>
      
      <div class="text-center q-mt-xl text-caption text-grey-4 max-width-600 mx-auto">
        <div v-if="pageBottomBlock" v-html="pageBottomBlock"></div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useQuasar } from 'quasar'
import { useI18n } from 'vue-i18n'
import { useUserStore } from 'stores/user-store'
import axios from 'axios'
import DOMPurify from 'dompurify'

const { t, locale } = useI18n({ useScope: 'global' })
const $q = useQuasar()
const userStore = useUserStore()

const plans = ref([])
const isLoading = ref(true)
const pageData = ref(null)

const fetchPlans = async () => {
  isLoading.value = true
  try {
    const { data } = await axios.get('/api/plans')
    plans.value = data.plans || []
  } catch (e) {
    console.error('Failed to fetch plans', e)
  } finally {
    isLoading.value = false
  }
}

const fetchPageData = async () => {
  try {
    const { data } = await axios.get('/api/pages/pricing')
    pageData.value = data
  } catch (err) {
    console.error('Failed to fetch pricing page data', err)
  }
}

onMounted(async () => {
  await Promise.all([
    fetchPlans(),
    fetchPageData()
  ])
})

const freePlan = computed(() => {
  return plans.value.find(p => p.slug === 'free') || { max_daily_syncs: 5, max_total_records: 5000 }
})

const premiumPlan = computed(() => {
  return plans.value.find(p => p.slug === 'premium') || { max_daily_syncs: 50, max_total_records: 20000 }
})

const pricingPageData = computed(() => {
  if (!pageData.value) return null
  const contentStr = pageData.value[`content_${locale.value}`] || pageData.value['content_ru'] || ''
  try {
    return JSON.parse(contentStr)
  } catch (e) {
    console.error('Failed to parse pricing content JSON', e)
    return null
  }
})

const pageTitle = computed(() => {
  if (pageData.value) {
    return pageData.value[`title_${locale.value}`] || pageData.value['title_ru'] || t('app.pricingTitle')
  }
  return t('app.pricingTitle')
})

const pageSubtitle = computed(() => {
  if (pricingPageData.value && pricingPageData.value.header) {
    return pricingPageData.value.header
  }
  return t('app.pricingSubtitle')
})

const pageBottomBlock = computed(() => {
  if (pricingPageData.value && pricingPageData.value.bottom_block) {
    return DOMPurify.sanitize(pricingPageData.value.bottom_block)
  }
  return t('app.pricingDisclaimer')
})

const activeCards = computed(() => {
  if (!pricingPageData.value || !pricingPageData.value.cards || !plans.value.length) return []
  
  return pricingPageData.value.cards
    .map(card => {
      // Find matching plan/role from database roles
      const matchingPlan = plans.value.find(p => p.slug === card.slug)
      if (!matchingPlan) return null
      
      // Make a deep clone to avoid mutating the original reactive state
      const processedCard = JSON.parse(JSON.stringify(card))
      
      // Replace name variable
      if (processedCard.name === '{name}') {
        processedCard.name = matchingPlan.name
      }
      
      // Replace variables in features
      if (processedCard.features && Array.isArray(processedCard.features)) {
        processedCard.features = processedCard.features.map(feat => {
          let desc = feat.desc || ''
          desc = desc.replace(/{name}/g, matchingPlan.name)
          desc = desc.replace(/{max_daily_syncs}/g, matchingPlan.max_daily_syncs.toString())
          desc = desc.replace(/{max_total_records}/g, matchingPlan.max_total_records.toLocaleString())
          return { ...feat, desc }
        })
      }
      
      return processedCard
    })
    .filter(Boolean)
})

const buyPremium = async (card) => {
  if (!userStore.activeUser || !userStore.activeUser.cloudId) {
    $q.notify({
      type: 'warning',
      message: t('profile.selectOrRegisterFirst')
    })
    return
  }

  try {
    $q.loading.show()
    const apiUrl = '/api/payment/create' 
    
    const planSlug = card ? (card.slug || 'premium') : 'premium'

    const { data } = await axios.post(apiUrl, {
      cloud_id: userStore.activeUser.cloudId,
      plan: planSlug
    })
    
    if (data.pageUrl) {
      window.location.href = data.pageUrl // redirect to Monobank
    }
  } catch (e) {
    console.error(e)
    $q.notify({
      type: 'negative',
      message: t('payment.errorCreate')
    })
  } finally {
    $q.loading.hide()
  }
}
</script>

<style scoped>
.bg-gradient {
  background: linear-gradient(135deg, #0f2027 0%, #203a43 50%, #2c5364 100%);
  min-height: 100vh;
}

.text-shadow {
  text-shadow: 0 4px 10px rgba(0, 0, 0, 0.4);
}

.max-width-600 {
  max-width: 600px;
}

.mx-auto {
  margin-left: auto;
  margin-right: auto;
}

.w-100 {
  width: 100%;
}

.glass-card {
  background: rgba(255, 255, 255, 0.05);
  backdrop-filter: blur(12px);
  border: 1px solid rgba(255, 255, 255, 0.1);
  border-radius: 20px;
  transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
}

.premium-card {
  background: rgba(25, 118, 210, 0.15);
  border: 1px solid rgba(25, 118, 210, 0.3);
  box-shadow: 0 10px 30px rgba(25, 118, 210, 0.2);
}

.hover-scale:hover {
  transform: translateY(-6px);
  box-shadow: 0 15px 35px rgba(0, 0, 0, 0.3);
  border-color: rgba(255, 255, 255, 0.2);
}

.premium-card.hover-scale:hover {
  border-color: rgba(25, 118, 210, 0.5);
  box-shadow: 0 15px 35px rgba(25, 118, 210, 0.3);
}

.rounded-btn {
  border-radius: 30px;
  font-weight: 600;
  letter-spacing: 0.5px;
}
</style>
