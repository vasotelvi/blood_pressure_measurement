<template>
  <q-page class="q-pa-md flex flex-center bg-gradient">
    <div class="wizard-container text-white">
      <!-- Title -->
      <div class="text-center q-mb-lg">
        <h1 class="text-h4 font-weight-bold title-text">
          <q-icon name="sync" class="q-mr-sm animated-icon" />
          {{ $t('app.syncWizard') }}
        </h1>
        <p class="text-subtitle1 opacity-80">
          {{ $t('wizard.subtitle') }}
        </p>
      </div>

      <!-- Main Stepper Card -->
      <q-card class="stepper-card shadow-15">
        <q-card-section class="q-pa-none">
          <q-stepper
            v-model="step"
            ref="stepper"
            color="primary"
            animated
            header-nav
            class="bg-transparent stepper-custom"
          >
            <!-- Step 1: Limits Checker -->
            <q-step
              :name="1"
              :title="$t('wizard.stepLimits')"
              icon="analytics"
              :done="step > 1"
            >
              <div v-if="isLoadingLimits" class="text-center q-py-xl">
                <q-spinner-dots size="40px" color="primary" />
                <div class="q-mt-md text-grey-8">{{ $t('wizard.loadingCloud') }}</div>
              </div>
              
              <div v-else-if="limitsError" class="text-center q-py-lg text-negative">
                <q-icon name="error" size="48px" />
                <div class="q-mt-sm text-subtitle1">{{ limitsError }}</div>
                <q-btn :label="$t('wizard.retry')" color="primary" class="q-mt-md" @click="fetchLimits" />
              </div>

              <div v-else class="text-grey-9">
                <div class="row q-col-gutter-md q-mb-md">
                  <div class="col-12 col-md-6">
                    <q-card flat class="bg-grey-2 q-pa-sm text-center">
                      <div class="text-caption text-grey-7">{{ $t('wizard.localRecords') }}</div>
                      <div class="text-h4 text-primary font-weight-bold">{{ localRecordsCount }}</div>
                    </q-card>
                  </div>
                  <div class="col-12 col-md-6">
                    <q-card flat class="bg-grey-2 q-pa-sm text-center">
                      <div class="text-caption text-grey-7">{{ $t('wizard.cloudSpace') }}</div>
                      <div class="text-h4 text-secondary font-weight-bold">
                        {{ currentCloudCount }} / {{ maxTotalRecords }}
                      </div>
                    </q-card>
                  </div>
                </div>

                <!-- Analysis Summary -->
                <div class="q-my-md q-pa-md bg-blue-1 rounded-borders text-blue-9">
                  <q-icon name="info" class="q-mr-sm" size="sm" />
                  <strong>{{ $t('wizard.dataAnalysis') }}</strong> 
                  <span v-if="localRecordsCount + currentCloudCount <= maxTotalRecords">
                    {{ $t('wizard.allFit') }}
                  </span>
                  <span v-else>
                    {{ $t('wizard.overLimit', { count: (localRecordsCount + currentCloudCount) - maxTotalRecords }) }}
                  </span>
                </div>

                <!-- Data Discrepancy (e.g. database wiped on server, but local records are marked synced) -->
                <div v-if="localRecordsCount > currentCloudCount && unsyncedCount === 0" class="q-my-md q-pa-md bg-amber-1 rounded-borders text-amber-9 border-amber">
                  <div class="row no-wrap items-center">
                    <q-icon name="warning" size="sm" class="q-mr-sm text-warning" />
                    <div>
                      <strong>{{ $t('wizard.dbMismatchTitle') }}</strong>
                      <p class="text-caption q-ma-none text-grey-8 q-mt-xs">
                        {{ $t('wizard.dbMismatchDesc') }}
                      </p>
                    </div>
                  </div>
                  <div class="row justify-end q-mt-sm">
                    <q-btn size="sm" color="warning" unelevated :label="$t('wizard.resetSyncStatus')" @click="resetSyncStatus" />
                  </div>
                </div>
              </div>

              <!-- Navigation -->
              <q-stepper-navigation class="row justify-end q-mt-md">
                <q-btn @click="step = 2" color="primary" :label="$t('wizard.next')" :disable="isLoadingLimits || !!limitsError" />
              </q-stepper-navigation>
            </q-step>

            <!-- Step 2: Settings & Range -->
            <q-step
              :name="2"
              :title="$t('wizard.stepPeriod')"
              icon="settings"
              :done="step > 2"
            >
              <div class="text-grey-9">
                <p class="text-body2 text-grey-7">
                  {{ $t('wizard.periodDesc') }}
                </p>
                
                <div class="row q-col-gutter-md q-mb-md">
                  <div class="col-6">
                    <q-input v-model="filterStart" type="date" :label="$t('wizard.startDate')" outlined dense clearable />
                  </div>
                  <div class="col-6">
                    <q-input v-model="filterEnd" type="date" :label="$t('wizard.endDate')" outlined dense clearable />
                  </div>
                </div>

                <q-separator class="q-my-md" />

                <!-- Overwrite Checkbox -->
                <div class="q-py-sm">
                  <q-checkbox v-model="overwriteOldest" :label="$t('wizard.overwriteCheckbox')" />
                  <p class="text-caption text-grey-7 q-pl-lg q-mt-xs">
                    {{ $t('wizard.overwriteDesc', { limit: maxTotalRecords }) }}
                  </p>
                </div>
              </div>

              <!-- Navigation -->
              <q-stepper-navigation class="row justify-between q-mt-md">
                <q-btn flat color="primary" @click="step = 1" :label="$t('wizard.back')" class="q-mr-sm" />
                <q-btn @click="analyzeQueue" color="primary" :label="$t('wizard.next')" />
              </q-stepper-navigation>
            </q-step>

            <!-- Step 3: Queue Configuration -->
            <q-step
              :name="3"
              :title="$t('wizard.stepQueue')"
              icon="hourglass_empty"
              :done="step > 3"
            >
              <div class="text-grey-9">
                <h6 class="q-mv-sm text-subtitle1 font-weight-bold">{{ $t('wizard.pushPlan') }}</h6>
                
                <div class="q-pa-md bg-grey-2 rounded-borders q-mb-md">
                  <div class="row justify-between q-py-xs">
                    <span>{{ $t('wizard.sendNow') }}</span>
                    <strong class="text-primary">{{ pushImmediateCount }}</strong>
                  </div>
                  <div class="row justify-between q-py-xs">
                    <span>{{ $t('wizard.localQueue') }}</span>
                    <strong class="text-orange-9">{{ pushQueuedCount }}</strong>
                  </div>
                  <div v-if="pushQueuedCount > 0" class="row justify-between q-py-xs border-top q-mt-xs q-pt-xs">
                    <span>{{ $t('wizard.estTime') }}</span>
                    <strong class="text-grey-8">{{ $t('wizard.days', { count: Math.ceil(pushQueuedCount / maxDailySyncs) }) }}</strong>
                  </div>
                </div>

                <div v-if="pushQueuedCount > 0" class="q-pa-md bg-amber-1 rounded-borders text-amber-9 text-caption">
                  <q-icon name="warning" class="q-mr-sm" />
                  {{ $t('wizard.freeLimitNotice', { limit: maxDailySyncs }) }}
                </div>
                <div v-else class="q-pa-md bg-green-1 rounded-borders text-green-9 text-caption">
                  <q-icon name="check_circle" class="q-mr-sm" />
                  {{ $t('wizard.instantNotice') }}
                </div>
              </div>

              <!-- Navigation -->
              <q-stepper-navigation class="row justify-between q-mt-md">
                <q-btn flat color="primary" @click="step = 2" :label="$t('wizard.back')" class="q-mr-sm" />
                <q-btn @click="startSyncWizard" color="primary" :label="$t('wizard.startSync')" />
              </q-stepper-navigation>
            </q-step>

            <!-- Step 4: Run & Progress -->
            <q-step
              :name="4"
              :title="$t('wizard.stepRun')"
              icon="cloud_queue"
            >
              <div class="text-grey-9 text-center q-py-lg">
                <div v-if="isSyncing" class="q-py-md">
                  <q-spinner-gears size="64px" color="primary" />
                  <div class="text-h6 q-mt-md">{{ $t('wizard.syncing') }}</div>
                  <div class="text-subtitle2 text-grey-7 q-mt-sm">
                    {{ $t('wizard.chunkProgress', { current: currentChunk, total: totalChunks }) }}
                  </div>
                  <q-linear-progress :value="totalChunks > 0 ? (currentChunk / totalChunks) : 0" color="primary" class="q-mt-md" style="height: 10px; border-radius: 5px;" />
                </div>

                <div v-else-if="syncFinished" class="q-py-md">
                  <q-icon name="check_circle" size="64px" color="positive" />
                  <div class="text-h6 q-mt-md">{{ $t('wizard.syncFinished') }}</div>
                  <p class="text-body2 text-grey-7 q-mt-sm">
                    {{ $t('wizard.syncFinishedDesc') }}
                  </p>
                  
                  <div v-if="leftInQueue > 0" class="q-pa-sm bg-orange-1 text-orange-9 rounded-borders q-mt-md text-left">
                    <q-icon name="info" class="q-mr-sm" />
                    {{ $t('wizard.leftInQueue') }} <strong>{{ leftInQueue }} {{ $t('wizard.recordsUnit') }}</strong>.
                  </div>
                </div>
              </div>

              <!-- Navigation -->
              <q-stepper-navigation class="row justify-end q-mt-md">
                <q-btn v-if="syncFinished" @click="$router.push('/app')" color="primary" :label="$t('wizard.toDashboard')" />
              </q-stepper-navigation>
            </q-step>
          </q-stepper>
        </q-card-section>
      </q-card>

      <!-- Bottom Disclaimer Info Banner -->
      <div class="disclaimer-banner q-mt-lg q-pa-md rounded-borders shadow-3">
        <div class="row no-wrap items-center">
          <q-icon name="warning" color="warning" size="md" class="q-mr-md" />
          <div>
            <div class="text-subtitle2 font-weight-bold text-warning">{{ $t('wizard.disclaimerTitle') }}</div>
            <div class="text-caption text-grey-4">
              {{ $t('wizard.disclaimerDesc') }}
            </div>
          </div>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useUserStore } from 'stores/user-store'
import { useMeasurementStore } from 'stores/measurement-store'
import { useQuasar } from 'quasar'
import { useI18n } from 'vue-i18n'
import axios from 'axios'

const $q = useQuasar()
const { t } = useI18n()
const userStore = useUserStore()
const measurementStore = useMeasurementStore()

const step = ref(1)

// Limits states
const isLoadingLimits = ref(true)
const limitsError = ref('')
const currentCloudCount = ref(0)
const maxTotalRecords = ref(5000)
const maxDailySyncs = ref(5)

// Settings states
const filterStart = ref('')
const filterEnd = ref('')
const overwriteOldest = ref(false)

// Queue Analysis States
const pushImmediateCount = ref(0)
const pushQueuedCount = ref(0)

// Progress States
const isSyncing = ref(false)
const syncFinished = ref(false)
const currentChunk = computed(() => measurementStore.syncProgress.current)
const totalChunks = computed(() => measurementStore.syncProgress.total)
const leftInQueue = ref(0)

const activeUser = computed(() => userStore.activeUser)
const localRecords = computed(() => {
  const userId = userStore.activeUserId
  if (!userId) return []
  return measurementStore.userMeasurements[userId] || []
})

const localRecordsCount = computed(() => {
  return localRecords.value.filter(m => !m.isDeleted).length
})

const unsyncedCount = computed(() => {
  return localRecords.value.filter(m => !m.isSynced && !m.isDeleted).length
})

const resetSyncStatus = () => {
  const userId = userStore.activeUserId
  if (!userId) return
  
  measurementStore.userMeasurements[userId].forEach(m => {
    m.isSynced = false
  })
  
  userStore.updateUser(userId, {
    lastSync: null
  })
  
  fetchLimits()
  
  $q.notify({
    type: 'positive',
    message: t('wizard.syncStatusResetSuccess'),
    position: 'top',
    timeout: 3000
  })
}

const fetchLimits = async () => {
  if (!activeUser.value || !activeUser.value.cloudId) {
    limitsError.value = t('wizard.setupProfileFirst')
    isLoadingLimits.value = false
    return
  }
  
  isLoadingLimits.value = true
  limitsError.value = ''
  try {
    const res = await axios.get(`/api/sync_records/${activeUser.value.cloudId}`)
    currentCloudCount.value = res.data.account.total_cloud_records || 0
    maxTotalRecords.value = res.data.account.max_total_records || 5000
    maxDailySyncs.value = res.data.account.max_daily_syncs || 5
  } catch (e) {
    limitsError.value = t('wizard.connectionError')
  } finally {
    isLoadingLimits.value = false
  }
}

const analyzeQueue = () => {
  // Save filters & overwrite settings to user store first
  if (activeUser.value) {
    userStore.updateUser(activeUser.value.id, {
      replaceOldestOnLimit: overwriteOldest.value,
      syncFilterStart: filterStart.value,
      syncFilterEnd: filterEnd.value
    })
  }

  const userId = userStore.activeUserId
  const unsynced = localRecords.value.filter(m => !m.isSynced && !m.isDeleted)
  
  let targeted = [...unsynced]
  if (filterStart.value) {
    targeted = targeted.filter(m => m.date >= filterStart.value)
  }
  if (filterEnd.value) {
    targeted = targeted.filter(m => m.date <= filterEnd.value)
  }

  // Quota allocation
  const spaceLeftInCloud = Math.max(0, maxTotalRecords.value - currentCloudCount.value)
  
  if (overwriteOldest.value) {
    // If overwrite is enabled, we sync all targeted records directly
    pushImmediateCount.value = targeted.length
    pushQueuedCount.value = 0
  } else {
    // If not, we can only insert up to spaceLeftInCloud
    if (targeted.length <= spaceLeftInCloud) {
      pushImmediateCount.value = targeted.length
      pushQueuedCount.value = 0
    } else {
      pushImmediateCount.value = spaceLeftInCloud
      pushQueuedCount.value = targeted.length - spaceLeftInCloud
    }
  }

  step.value = 3
}

const startSyncWizard = async () => {
  step.value = 4
  isSyncing.value = true
  syncFinished.value = false
  
  try {
    // If there is queue config, handle it by prioritizing newest items and enabling/disabling syncEnabled flag
    const userId = userStore.activeUserId
    const unsynced = localRecords.value.filter(m => !m.isSynced && !m.isDeleted)
    
    let targeted = [...unsynced]
    if (filterStart.value) {
      targeted = targeted.filter(m => m.date >= filterStart.value)
    }
    if (filterEnd.value) {
      targeted = targeted.filter(m => m.date <= filterEnd.value)
    }

    // Sort targeted records by date descending (newest first)
    targeted.sort((a, b) => new Date(b.date) - new Date(a.date))

    if (!overwriteOldest.value) {
      // Mark records that exceed the immediate cloud capacity as syncEnabled = false (queued for later)
      const spaceLeftInCloud = Math.max(0, maxTotalRecords.value - currentCloudCount.value)
      
      targeted.forEach((m, index) => {
        if (index < spaceLeftInCloud) {
          m.syncEnabled = true
          m.syncError = null
        } else {
          m.syncEnabled = false
          m.syncError = 'limit_exceeded' // marked as queued due to limit
        }
      })
      leftInQueue.value = targeted.length - spaceLeftInCloud
    } else {
      targeted.forEach(m => {
        m.syncEnabled = true
        m.syncError = null
      })
      leftInQueue.value = 0
    }

    // Trigger store sync
    await measurementStore.syncWithServer(overwriteOldest.value)
    
    syncFinished.value = true
  } catch (e) {
    $q.notify({ type: 'negative', message: t('wizard.syncError') })
  } finally {
    isSyncing.value = false
  }
}

onMounted(() => {
  // Prepopulate filter fields from current user store
  if (activeUser.value) {
    overwriteOldest.value = activeUser.value.replaceOldestOnLimit || false
    filterStart.value = activeUser.value.syncFilterStart || ''
    filterEnd.value = activeUser.value.syncFilterEnd || ''
  }
  fetchLimits()
})
</script>

<style scoped>
.bg-gradient {
  background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
  min-height: 100vh;
}

.wizard-container {
  width: 100%;
  max-width: 700px;
}

.title-text {
  text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
}

.stepper-card {
  border-radius: 16px;
  overflow: hidden;
  background: white;
}

.stepper-custom {
  box-shadow: none;
}

.disclaimer-banner {
  background: rgba(255, 255, 255, 0.1);
  backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.2);
}

.animated-icon {
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0% { transform: scale(1); }
  50% { transform: scale(1.1); }
  100% { transform: scale(1); }
}

.border-top {
  border-top: 1px solid #ddd;
}
</style>
