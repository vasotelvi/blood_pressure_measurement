<template>
  <q-page class="bg-grey-2">
    <!-- Hero Section -->
    <div class="q-pa-xl text-center flex flex-center" style="min-height: 70vh;">
      <div style="max-width: 800px;">
        <q-icon name="monitor_heart" size="100px" color="primary" />
        <h1 class="text-h2 q-mt-md text-weight-bold text-primary">{{ $t('app.landingTitle') }}</h1>
        <p class="text-h5 q-mt-md text-grey-8">
          {{ $t('app.landingSubtitle') }}
        </p>
        <div class="q-mt-xl">
          <q-btn size="lg" color="primary" :label="$t('app.startFree')" to="/app" />
          <q-btn size="lg" outline color="primary" class="q-ml-sm" :label="$t('app.learnAboutPlans')" to="/pricing" />
        </div>
      </div>
    </div>

    <!-- Features Section (SEO rich) -->
    <div class="bg-white q-pa-xl">
      <div class="row q-col-gutter-xl justify-center" style="max-width: 1200px; margin: 0 auto;">
        <div class="col-12 col-md-4">
          <q-card flat class="text-center h-full">
            <q-icon name="security" size="50px" color="secondary" />
            <h3 class="text-h6 q-mt-md">{{ $t('app.zeroKnowledge') }}</h3>
            <p class="text-body1 text-grey-7">{{ $t('app.zeroKnowledgeDesc') }}</p>
          </q-card>
        </div>
        <div class="col-12 col-md-4">
          <q-card flat class="text-center h-full">
            <q-icon name="analytics" size="50px" color="secondary" />
            <h3 class="text-h6 q-mt-md">{{ $t('app.analytics') }}</h3>
            <p class="text-body1 text-grey-7">{{ $t('app.analyticsDesc') }}</p>
          </q-card>
        </div>
        <div class="col-12 col-md-4">
          <q-card flat class="text-center h-full">
            <q-icon name="picture_as_pdf" size="50px" color="secondary" />
            <h3 class="text-h6 q-mt-md">{{ $t('app.reports') }}</h3>
            <p class="text-body1 text-grey-7">{{ $t('app.reportsDesc') }}</p>
          </q-card>
        </div>
      </div>
    </div>

    <!-- FAQ Section -->
    <div class="q-pa-xl bg-grey-1 flex justify-center">
      <div style="max-width: 800px; width: 100%;">
        <h2 class="text-h4 text-center q-mb-lg">{{ $t('landing.faqTitle') }}</h2>
        <q-list bordered class="rounded-borders bg-white">
          <q-expansion-item
            group="faq"
            icon="help_outline"
            :label="$t('landing.faq1Q')"
            header-class="text-weight-bold"
          >
            <q-card>
              <q-card-section>
                {{ $t('landing.faq1A') }}
              </q-card-section>
            </q-card>
          </q-expansion-item>

          <q-separator />

          <q-expansion-item
            group="faq"
            icon="devices"
            :label="$t('landing.faq2Q')"
            header-class="text-weight-bold"
          >
            <q-card>
              <q-card-section>
                {{ $t('landing.faq2A') }}
              </q-card-section>
            </q-card>
          </q-expansion-item>

          <q-separator />

          <q-expansion-item
            group="faq"
            icon="vpn_key"
            :label="$t('landing.faq3Q')"
            header-class="text-weight-bold"
          >
            <q-card>
              <q-card-section>
                {{ $t('landing.faq3A') }}
              </q-card-section>
            </q-card>
          </q-expansion-item>

          <q-separator />

          <q-expansion-item
            group="faq"
            icon="cloud_queue"
            :label="$t('landing.faq4Q')"
            header-class="text-weight-bold"
          >
            <q-card>
              <q-card-section>
                {{ $t('landing.faq4A') }}
              </q-card-section>
            </q-card>
          </q-expansion-item>
        </q-list>
      </div>
    </div>

  </q-page>
</template>

<script setup>
import { onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useUserStore } from 'stores/user-store'

const router = useRouter()
const userStore = useUserStore()

onMounted(() => {
  // Auto-redirect if user already has an active profile
  if (userStore.activeUserId) {
    router.push('/app')
  }
})
</script>
