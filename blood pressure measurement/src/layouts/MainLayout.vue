<template>
  <q-layout view="lHh Lpr lFf">
    <q-header elevated class="bg-primary text-white">
      <q-toolbar>
        <q-btn
          flat
          dense
          round
          icon="menu"
          aria-label="Menu"
          @click="toggleLeftDrawer"
        />

        <q-toolbar-title>
          <router-link to="/app" class="text-white" style="text-decoration: none;">
            {{ $t('app.title') }}
          </router-link>
        </q-toolbar-title>

        <q-select
          v-model="$i18n.locale"
          :options="['ru', 'en', 'ua']"
          dense
          borderless
          emit-value
          map-options
          options-dense
          style="min-width: 60px; color: white;"
          class="text-white bg-primary q-mr-md"
        />

        <q-icon
          v-if="userStore.isServerOffline"
          name="cloud_off"
          color="negative"
          size="sm"
          class="q-mr-sm"
          :title="$t('app.serverOfflineTitle')"
        />
        <q-icon
          v-else-if="userStore.hasUnreadMessages"
          name="mail"
          color="warning"
          size="sm"
          class="q-mr-sm"
          @click="$router.push('/app/support')"
          style="cursor: pointer;"
        >
          <q-badge color="red" floating rounded />
        </q-icon>

        <!-- Dynamic Sync Icon in Toolbar -->
        <q-btn
          v-if="activeUser && activeUser.cloudId"
          flat
          round
          dense
          icon="sync"
          :class="{ 'rotate-spin': measurementStore.isSyncing }"
          @click="onSyncClick"
          class="q-mr-sm"
        >
          <q-tooltip>
            {{ $t('app.syncTooltip') }}
          </q-tooltip>
        </q-btn>

        <div v-if="activeUser" class="q-mr-sm">
          {{ activeUser.name }}
        </div>
      </q-toolbar>
    </q-header>

    <q-drawer
      v-model="leftDrawerOpen"
      show-if-above
      bordered
    >
      <q-list>
        <q-item-label header>
          {{ $t('app.menu') }}
        </q-item-label>

        <q-item clickable to="/app" exact>
          <q-item-section avatar>
            <q-icon name="dashboard" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.dashboard') }}</q-item-label>
          </q-item-section>
        </q-item>

        <q-item clickable to="/app/history" exact>
          <q-item-section avatar>
            <q-icon name="list" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.history') }}</q-item-label>
          </q-item-section>
        </q-item>

        <q-item clickable to="/app/reports" exact>
          <q-item-section avatar>
            <q-icon name="analytics" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.reportsPageTitle') }}</q-item-label>
          </q-item-section>
        </q-item>

        <q-item clickable to="/app/user" exact>
          <q-item-section avatar>
            <q-icon name="person" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.profile') }}</q-item-label>
          </q-item-section>
        </q-item>

        <q-item clickable to="/app/sync-wizard" exact>
          <q-item-section avatar>
            <q-icon name="sync_problem" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.syncWizard') }}</q-item-label>
          </q-item-section>
        </q-item>

        <q-item clickable to="/app/support" exact>
          <q-item-section avatar>
            <q-icon name="chat" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.supportChat') }}</q-item-label>
          </q-item-section>
          <q-item-section side v-if="userStore.hasUnreadMessages">
            <q-badge color="red" rounded label="!" />
          </q-item-section>
        </q-item>

        <q-separator class="q-my-md" />

        <q-item clickable v-ripple to="/privacy" class="text-grey-7">
          <q-item-section avatar>
            <q-icon name="privacy_tip" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.privacyPolicy') }}</q-item-label>
          </q-item-section>
        </q-item>

        <q-item clickable v-ripple to="/terms" class="text-grey-7">
          <q-item-section avatar>
            <q-icon name="gavel" />
          </q-item-section>
          <q-item-section>
            <q-item-label>{{ $t('app.termsOfService') }}</q-item-label>
          </q-item-section>
        </q-item>

      </q-list>
    </q-drawer>

    <q-page-container>
      <router-view />
    </q-page-container>

    <!-- Global Floating Action Button for New Measurement -->
    <q-page-sticky position="bottom-right" :offset="[18, 18]" v-if="$route.path !== '/app/user' && $route.path !== '/app/support' && activeUser">
      <q-btn fab icon="add" color="accent" @click="showAddModal = true" />
    </q-page-sticky>

    <!-- Add Measurement Modal -->
    <q-dialog v-model="showAddModal">
      <q-card style="min-width: 350px">
        <q-card-section>
          <div class="text-h6">{{ $t('app.newMeasurement') }}</div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-form @submit="addMeasurement">
            <div class="row q-col-gutter-sm">
              <div class="col-6">
                <q-input v-model.number="form.sys" type="number" :label="$t('app.sys')" outlined required min="20" max="300" />
              </div>
              <div class="col-6">
                <q-input v-model.number="form.dia" type="number" :label="$t('app.dia')" outlined required min="10" max="250" />
              </div>
            </div>
            <q-input v-model.number="form.pulse" type="number" :label="$t('app.pulse')" outlined required min="20" max="300" class="q-mt-md" />
            
            <q-input v-model="form.date" :label="$t('app.dateTime')" outlined required class="q-mt-md">
              <template v-slot:prepend>
                <q-icon name="event" class="cursor-pointer">
                  <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                    <q-date v-model="form.date" mask="YYYY-MM-DD HH:mm">
                      <div class="row items-center justify-end">
                        <q-btn v-close-popup :label="$t('app.close')" color="primary" flat />
                      </div>
                    </q-date>
                  </q-popup-proxy>
                </q-icon>
              </template>

              <template v-slot:append>
                <q-icon name="access_time" class="cursor-pointer">
                  <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                    <q-time v-model="form.date" mask="YYYY-MM-DD HH:mm" format24h>
                      <div class="row items-center justify-end">
                        <q-btn v-close-popup :label="$t('app.close')" color="primary" flat />
                      </div>
                    </q-time>
                  </q-popup-proxy>
                </q-icon>
                <q-btn flat round dense icon="my_location" @click="setNow" :title="$t('app.now')" />
              </template>
            </q-input>
            
            <q-input v-model="form.note" type="textarea" :label="$t('app.noteOptional')" outlined class="q-mt-md" maxlength="500" counter />

            <q-checkbox v-model="form.sync" :label="$t('app.syncData', 'Синхронизировать')" class="q-mt-sm" />

            <div class="row justify-end q-mt-md">
              <q-btn flat :label="$t('app.cancel')" v-close-popup />
              <q-btn color="primary" type="submit" :label="$t('app.add')" />
            </div>
          </q-form>
        </q-card-section>
      </q-card>
    </q-dialog>

    <!-- Sync Progress Dialog -->
    <q-dialog v-model="showProgressDialog" persistent>
      <q-card style="min-width: 300px">
        <q-card-section class="row items-center q-pb-none">
          <div class="text-h6">{{ $t('app.syncStatusTitle') || 'Синхронизация данных' }}</div>
          <q-space />
          <q-btn icon="close" flat round dense v-close-popup :disable="measurementStore.isSyncing" />
        </q-card-section>
        
        <q-card-section class="q-pt-md">
          <div v-if="measurementStore.isSyncing">
            <div class="text-subtitle2 q-mb-sm">
              {{ $t('app.sendingChunk', { current: measurementStore.syncProgress.current, total: measurementStore.syncProgress.total }) }}
            </div>
            <q-linear-progress :value="measurementStore.syncProgress.total > 0 ? (measurementStore.syncProgress.current / measurementStore.syncProgress.total) : 0" color="primary" class="q-mt-sm" />
          </div>
          <div v-else>
            <div class="text-subtitle2 text-positive">
              {{ $t('app.syncComplete') || 'Синхронизация завершена успешно!' }}
            </div>
          </div>
        </q-card-section>

        <q-card-actions align="right" class="text-primary">
          <q-btn flat :label="$t('app.close')" v-close-popup :disable="measurementStore.isSyncing" />
        </q-card-actions>
      </q-card>
    </q-dialog>

  </q-layout>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useUserStore } from 'stores/user-store'
import { useMeasurementStore } from 'stores/measurement-store'
import { useQuasar } from 'quasar'
import { format, parse } from 'date-fns'
import { useI18n } from 'vue-i18n'
import axios from 'axios'

const { t } = useI18n({ useScope: 'global' })
const $q = useQuasar()
const userStore = useUserStore()
const measurementStore = useMeasurementStore()

const leftDrawerOpen = ref(false)
const showAddModal = ref(false)
const showProgressDialog = ref(false)

const activeUser = computed(() => userStore.activeUser)

const onSyncClick = async () => {
  showProgressDialog.value = true
  if (!measurementStore.isSyncing) {
    try {
      await measurementStore.syncWithServer()
    } catch (e) {
      $q.notify({ type: 'negative', message: t('app.syncError') || 'Ошибка синхронизации' })
    }
  }
}

const form = ref({
  sys: 120,
  dia: 80,
  pulse: 70,
  date: format(new Date(), 'yyyy-MM-dd HH:mm'),
  note: '',
  sync: true
})

const setNow = () => {
  form.value.date = format(new Date(), 'yyyy-MM-dd HH:mm')
}

watch(showAddModal, (val) => {
  if (val && !form.value.date) {
    setNow()
  }
})

const toggleLeftDrawer = () => {
  leftDrawerOpen.value = !leftDrawerOpen.value
}

let pollInterval = null
onMounted(() => {
  pollInterval = setInterval(async () => {
    if (!activeUser.value || !activeUser.value.cloudId) return
    try {
      const res = await axios.post('/api/support/unread', { cloud_id: activeUser.value.cloudId })
      if (res.data.unread > 0) {
        userStore.hasUnreadMessages = true
      } else {
        userStore.hasUnreadMessages = false
      }
    } catch (e) {
      // ignore
    }
  }, 15000)
})

const addMeasurement = async () => {
  const today = form.value.date.substring(0, 10)
  const countToday = measurementStore.activeUserMeasurements.filter(m => {
    try {
      return format(new Date(m.date), 'yyyy-MM-dd') === today
    } catch (e) {
      return false
    }
  }).length
  const syncedToday = measurementStore.activeUserMeasurements.filter(m => {
    try {
      return format(new Date(m.date), 'yyyy-MM-dd') === today && m.syncEnabled !== false
    } catch (e) {
      return false
    }
  }).length
  const limit = activeUser.value?.accountLimits?.max_daily_syncs || 5

  if (countToday >= 20) {
    $q.notify({ type: 'negative', message: t('app.dailyLimitReached') })
    return
  }

  measurementStore.addMeasurement({
    sys: form.value.sys,
    dia: form.value.dia,
    pulse: form.value.pulse,
    date: parse(form.value.date, 'yyyy-MM-dd HH:mm', new Date()).toISOString(),
    note: form.value.note
  }, form.value.sync)
  
  showAddModal.value = false
  $q.notify({ type: 'positive', message: t('app.measurementAdded') })

  if (form.value.sync) {
    if (syncedToday >= limit) {
      $q.notify({ type: 'warning', timeout: 6000, multiLine: true, message: t('app.autoSyncLimitWarning') })
    } else {
      try {
        await measurementStore.syncWithServer()
      } catch (e) {
        // isServerOffline is handled by store
      }
    }
  }

  // Reset form but keep current date and sync preference
  form.value = { sys: 120, dia: 80, pulse: 70, date: format(new Date(), 'yyyy-MM-dd HH:mm'), note: '', sync: form.value.sync }
}

onMounted(() => {
  // Check for unread messages on init
  if (activeUser.value && activeUser.value.cloudId) {
    axios.post('/api/support/unread', { cloud_id: activeUser.value.cloudId })
      .then(res => {
        if (res.data.unread > 0) {
          userStore.hasUnreadMessages = true
        }
      }).catch(err => {
        // ignore errors on init check
      })
  }
})
</script>

<style scoped>
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}
.rotate-spin {
  animation: spin 1.5s linear infinite;
}
</style>
