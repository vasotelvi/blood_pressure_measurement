<template>
  <q-page padding>
    <div class="row q-mb-md justify-between items-center">
      <div class="text-h6">{{ $t('app.history') }}</div>
      <div v-if="activeUser">
        <q-btn flat color="primary" icon="download" :label="$t('app.export')" class="q-ml-sm">
          <q-menu>
            <q-list style="min-width: 150px">
              <q-item clickable v-close-popup @click="exportCSV">
                <q-item-section>{{ $t('app.exportCSV') }}</q-item-section>
              </q-item>
              <q-item clickable v-close-popup @click="exportXLSX">
                <q-item-section>{{ $t('app.exportXLSX') }}</q-item-section>
              </q-item>
              <q-item clickable v-close-popup @click="exportPDF">
                <q-item-section>{{ $t('app.exportPDF') }}</q-item-section>
              </q-item>
            </q-list>
          </q-menu>
        </q-btn>
        <q-btn flat color="primary" icon="upload" :label="$t('app.import')" class="q-ml-sm" @click="showImportDialog" />
        <input type="file" ref="fileInput" style="display: none" accept=".csv" @change="processImportCSV" />
      </div>
    </div>

    <div v-if="!activeUser" class="text-center q-pa-xl">
      <q-icon name="warning" size="4rem" color="warning" />
      <div class="text-h6 q-mt-md">{{ $t('app.noProfileSelected') }}</div>
      <q-btn color="primary" to="/app/user" :label="$t('app.goToProfiles')" class="q-mt-md" />
    </div>

    <div v-else>
      <div class="row justify-end q-mb-md">
        <q-btn-group flat>
          <q-btn :color="viewMode === 'table' ? 'primary' : 'grey'" icon="table_chart" @click="viewMode = 'table'"
            :title="$t('app.table')" />
          <q-btn :color="viewMode === 'grouped' ? 'primary' : 'grey'" icon="view_agenda" @click="viewMode = 'grouped'"
            :title="$t('app.groupedList')" />
        </q-btn-group>
      </div>

      <q-table v-if="viewMode === 'table'" :rows="measurements" :columns="columns" row-key="id"
        v-model:pagination="pagination" flat bordered>
        <template v-slot:body="props">
          <q-tr :props="props" :class="{ 'bg-green-1': props.row.isSynced && props.row.syncEnabled !== false }">
            <q-td v-for="col in props.cols" :key="col.name" :props="props">
              <template v-if="col.name === 'actions'">
                <q-btn flat round color="primary" icon="edit" size="sm" @click="openEditModal(props.row)" />
                <q-btn flat round color="negative" icon="delete" size="sm" @click="deleteMeasurement(props.row.id)" />
              </template>
              <template v-else-if="col.name === 'sync'">
                <q-btn flat round dense
                  :icon="props.row.syncEnabled === false ? 'cloud_off' : (props.row.isSynced ? 'cloud_done' : (props.row.syncError ? 'sync_problem' : 'cloud_queue'))"
                  :color="props.row.syncEnabled === false ? 'grey' : (props.row.isSynced ? 'positive' : (props.row.syncError ? 'negative' : 'warning'))"
                  @click="toggleSync(props.row)">
                  <q-tooltip>
                    {{
                      props.row.syncEnabled === false
                        ? $t('app.syncDisabledMsg')
                        : (props.row.isSynced
                          ? $t('app.syncedWithCloud')
                          : (props.row.syncError === 'limit_exceeded'
                            ? $t('app.cloudQuotaExceededMsg')
                            : (props.row.syncError === 'daily_limit'
                              ? $t('app.dailyLimitExceededMsg', { date: props.row.date.substring(0, 10), count: 5, limit: 5 })
                              : $t('app.syncingNotify'))))
                    }}
                  </q-tooltip>
                </q-btn>
              </template>
              <template v-else>
                {{ col.value }}
              </template>
            </q-td>
          </q-tr>
        </template>
      </q-table>

      <div v-else-if="viewMode === 'grouped'">
        <q-list bordered class="rounded-borders">
          <template v-for="group in groupedMeasurements" :key="group.date">
            <q-item-label header class="bg-grey-2 text-weight-bold q-py-xs">
              {{ group.displayDate }}
            </q-item-label>

            <q-item v-for="row in group.measurements" :key="row.id"
              :class="{ 'bg-green-1': row.isSynced && row.syncEnabled !== false }" clickable>
              <q-item-section>
                <q-item-label>
                  <span class="text-bold text-red">{{ row.sys }}</span> /
                  <span class="text-bold text-blue">{{ row.dia }}</span>
                  <span class="q-ml-sm text-grey">({{ $t('app.pulse') }}: {{ row.pulse }})</span>
                </q-item-label>
                <q-item-label caption>
                  {{ format(new Date(row.date), 'HH:mm') }}
                  <span v-if="row.note"> - {{ row.note }}</span>
                </q-item-label>
              </q-item-section>

              <q-item-section side>
                <div class="row items-center q-gutter-xs">
                  <q-btn flat round dense
                    :icon="row.syncEnabled === false ? 'cloud_off' : (row.isSynced ? 'cloud_done' : (row.syncError ? 'sync_problem' : 'cloud_queue'))"
                    :color="row.syncEnabled === false ? 'grey' : (row.isSynced ? 'positive' : (row.syncError ? 'negative' : 'warning'))"
                    @click.stop="toggleSync(row)">
                    <q-tooltip>
                      {{
                        row.syncEnabled === false
                          ? $t('app.syncDisabledMsg')
                          : (row.isSynced
                            ? $t('app.syncedWithCloud')
                            : (row.syncError === 'limit_exceeded'
                              ? $t('app.cloudQuotaExceededMsg')
                              : (row.syncError === 'daily_limit'
                                ? $t('app.dailyLimitExceededMsg', { date: row.date.substring(0, 10), count: 5, limit: 5 })
                                : $t('app.syncingNotify'))))
                      }}
                    </q-tooltip>
                  </q-btn>

                  <q-btn flat round color="primary" icon="edit" size="sm" @click.stop="openEditModal(row)" />
                  <q-btn flat round color="negative" icon="delete" size="sm" @click.stop="deleteMeasurement(row.id)" />
                </div>
              </q-item-section>
            </q-item>
          </template>
        </q-list>

        <!-- Grouped List Pagination Controls -->
        <div class="row justify-between items-center q-mt-md q-px-sm">
          <div class="row items-center text-grey-7 text-caption">
            <span class="q-mr-sm">{{ $t('app.recordsPerPage') }}</span>
            <q-select
              v-model="pagination.rowsPerPage"
              :options="[5, 10, 20, 50, 100, { label: $t('app.all'), value: 0 }]"
              emit-value
              map-options
              dense
              options-dense
              borderless
              style="width: 75px;"
            />
          </div>
          <q-pagination
            v-model="pagination.page"
            :max="maxPages"
            :max-pages="6"
            boundary-links
            direction-links
            dense
            color="primary"
          />
        </div>
      </div>
      <div class="row justify-center">
        <q-btn flat color="negative" icon="delete_sweep" :label="$t('app.clearLocalData')" class="q-ml-sm"
          @click="confirmClearLocalData" />

      </div>
    </div>

    <!-- Edit Measurement Modal -->
    <q-dialog v-model="showEditModal">
      <q-card style="min-width: 350px">
        <q-card-section>
          <div class="text-h6">{{ $t('app.editMeasurement') }}</div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-form @submit="saveMeasurement">
            <div class="row q-col-gutter-sm">
              <div class="col-6">
                <q-input v-model.number="editForm.sys" type="number" :label="$t('app.sys')" outlined required min="20"
                  max="300" />
              </div>
              <div class="col-6">
                <q-input v-model.number="editForm.dia" type="number" :label="$t('app.dia')" outlined required min="10"
                  max="250" />
              </div>
            </div>
            <q-input v-model.number="editForm.pulse" type="number" :label="$t('app.pulse')" outlined required min="20"
              max="300" class="q-mt-md" />

            <q-input v-model="editForm.date" :label="$t('app.dateTime')" outlined required class="q-mt-md">
              <template v-slot:prepend>
                <q-icon name="event" class="cursor-pointer">
                  <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                    <q-date v-model="editForm.date" mask="YYYY-MM-DD HH:mm">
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
                    <q-time v-model="editForm.date" mask="YYYY-MM-DD HH:mm" format24h>
                      <div class="row items-center justify-end">
                        <q-btn v-close-popup :label="$t('app.close')" color="primary" flat />
                      </div>
                    </q-time>
                  </q-popup-proxy>
                </q-icon>
                <q-btn flat round dense icon="my_location" @click="setNow" :title="$t('app.now')" />
              </template>
            </q-input>

            <q-input v-model="editForm.note" type="textarea" :label="$t('app.noteOptional')" outlined class="q-mt-md"
              maxlength="500" counter />

            <div class="row justify-end q-mt-md">
              <q-btn flat :label="$t('app.cancel')" v-close-popup />
              <q-btn color="primary" type="submit" :label="$t('app.save')" />
            </div>
          </q-form>
        </q-card-section>
      </q-card>
    </q-dialog>

    <!-- Hidden PDF Report Template -->
    <div style="position: absolute; left: -9999px; top: 0;">
      <div id="pdf-report-container"
        style="width: 800px; padding: 40px; background: white; color: black; font-family: sans-serif;">
        <h2
          style="text-align: center; color: #333; margin-bottom: 20px; font-size: 24px; font-weight: bold; line-height: 1.2;">
          {{ $t('app.bpReport') }}</h2>
        <div style="margin-bottom: 20px; font-size: 16px;">
          <strong>{{ $t('app.patient') }}:</strong> {{ activeUser?.name }}<br />
          <strong>{{ $t('app.dob') }}:</strong> {{ activeUser?.dob || $t('app.notSpecified') }}<br />
          <strong>{{ $t('app.reportDate') }}:</strong> {{ format(new Date(), 'dd.MM.yyyy') }}
        </div>

        <div style="margin-bottom: 30px;" v-if="chartSeries.length">
          <apexchart type="line" height="300" :options="chartOptions" :series="chartSeries"></apexchart>
        </div>

        <table style="width: 100%; border-collapse: collapse; text-align: center;">
          <thead>
            <tr style="background-color: #f5f5f5; border-bottom: 2px solid #ddd;">
              <th style="padding: 10px; border: 1px solid #ddd;">{{ $t('app.dateTime') }}</th>
              <th style="padding: 10px; border: 1px solid #ddd;">{{ $t('app.sys') }}</th>
              <th style="padding: 10px; border: 1px solid #ddd;">{{ $t('app.dia') }}</th>
              <th style="padding: 10px; border: 1px solid #ddd;">{{ $t('app.pulse') }}</th>
              <th style="padding: 10px; border: 1px solid #ddd; text-align: left;">{{ $t('app.note') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="m in sortedMeasurements" :key="m.id">
              <td style="padding: 8px; border: 1px solid #ddd;">{{ format(new Date(m.date), 'dd.MM.yyyy HH:mm') }}</td>
              <td style="padding: 8px; border: 1px solid #ddd;">{{ m.sys }}</td>
              <td style="padding: 8px; border: 1px solid #ddd;">{{ m.dia }}</td>
              <td style="padding: 8px; border: 1px solid #ddd;">{{ m.pulse }}</td>
              <td style="padding: 8px; border: 1px solid #ddd; text-align: left;">{{ m.note || '' }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

  </q-page>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import { useUserStore } from 'stores/user-store'
import { useMeasurementStore } from 'stores/measurement-store'
import { useQuasar } from 'quasar'
import VueApexCharts from 'vue3-apexcharts'
import { format, parse } from 'date-fns'
import { useI18n } from 'vue-i18n'
import { useHistoryImportExport } from 'src/composables/useHistoryImportExport'

const { t } = useI18n()
const apexchart = VueApexCharts

const $q = useQuasar()
const userStore = useUserStore()
const measurementStore = useMeasurementStore()

const activeUser = computed(() => userStore.activeUser)
const measurements = computed(() => measurementStore.activeUserMeasurements)

const {
  fileInput,
  showImportDialog,
  processImportCSV,
  exportCSV,
  exportXLSX,
  exportPDF,
  sortedMeasurements,
  chartOptions,
  chartSeries
} = useHistoryImportExport()

const confirmClearLocalData = () => {
  $q.dialog({
    title: t('app.confirmClearLocalDataTitle'),
    message: t('app.confirmClearLocalDataDesc'),
    cancel: t('app.cancel'),
    ok: { label: t('app.delete'), color: 'negative', flat: true },
    persistent: true
  }).onOk(() => {
    measurementStore.clearLocalMeasurements()
    $q.notify({ type: 'positive', message: t('app.localDataCleared') })
  })
}

const viewMode = ref(localStorage.getItem('bp_history_view') || 'table')
watch(viewMode, (val) => { localStorage.setItem('bp_history_view', val) })

const pagination = ref(
  JSON.parse(localStorage.getItem('bp_history_pagination')) || {
    sortBy: 'date',
    descending: true,
    page: 1,
    rowsPerPage: 10
  }
)
watch(
  pagination,
  (val) => {
    localStorage.setItem('bp_history_pagination', JSON.stringify(val))
  },
  { deep: true }
)

const paginatedMeasurements = computed(() => {
  const rpp = pagination.value.rowsPerPage
  if (rpp <= 0) {
    return [...measurements.value].sort((a, b) => new Date(b.date) - new Date(a.date))
  }
  const start = (pagination.value.page - 1) * rpp
  const end = start + rpp
  
  const sorted = [...measurements.value].sort((a, b) => new Date(b.date) - new Date(a.date))
  return sorted.slice(start, end)
})

const maxPages = computed(() => {
  const rpp = pagination.value.rowsPerPage
  if (rpp <= 0) return 1
  return Math.ceil(measurements.value.length / rpp) || 1
})

watch(
  [measurements, () => pagination.value.rowsPerPage],
  () => {
    const max = maxPages.value
    if (pagination.value.page > max) {
      pagination.value.page = max || 1
    }
  }
)

const groupedMeasurements = computed(() => {
  const groups = {}
  paginatedMeasurements.value.forEach(m => {
    const dateStr = format(new Date(m.date), 'yyyy-MM-dd')
    if (!groups[dateStr]) {
      groups[dateStr] = []
    }
    groups[dateStr].push(m)
  })

  return Object.keys(groups)
    .sort((a, b) => new Date(b) - new Date(a))
    .map(dateKey => ({
      date: dateKey,
      displayDate: format(new Date(dateKey), 'dd.MM.yyyy'),
      measurements: groups[dateKey].sort((a, b) => new Date(b.date) - new Date(a.date))
    }))
})

const columns = computed(() => [
  { name: 'date', required: true, label: t('app.dateTime'), align: 'left', field: row => format(new Date(row.date), 'dd.MM.yyyy HH:mm'), sortable: true, sort: (a, b, rowA, rowB) => new Date(rowA.date) - new Date(rowB.date) },
  { name: 'sys', align: 'center', label: t('app.sysUpper'), field: 'sys', sortable: true },
  { name: 'dia', align: 'center', label: t('app.diaLower'), field: 'dia', sortable: true },
  { name: 'pulse', align: 'center', label: t('app.pulse'), field: 'pulse', sortable: true },
  { name: 'sync', align: 'center', label: t('app.syncStatus'), field: 'syncEnabled', sortable: true },
  { name: 'note', align: 'left', label: t('app.note'), field: 'note' },
  { name: 'actions', align: 'right', label: t('app.actions') }
])

const toggleSync = async (row) => {
  const currentSync = row.syncEnabled !== false
  if (currentSync) {
    measurementStore.updateMeasurement(row.id, { syncEnabled: false })
  } else {
    const day = format(new Date(row.date), 'yyyy-MM-dd')
    const count = measurements.value.filter(m => {
      try {
        return !m.isDeleted && format(new Date(m.date), 'yyyy-MM-dd') === day && m.syncEnabled !== false && m.id !== row.id
      } catch (e) {
        return false
      }
    }).length

    const limit = activeUser.value?.accountLimits?.max_daily_syncs || 5

    if (count >= limit) {
      $q.notify({ type: 'warning', message: t('app.syncLimitReached', { limit }) })
      return
    }
    measurementStore.updateMeasurement(row.id, { syncEnabled: true })
  }

  try {
    await measurementStore.syncWithServer()
  } catch (e) {
    console.warn('Sync failed after toggle:', e)
  }
}

const deleteMeasurement = (id) => {
  $q.dialog({
    title: t('app.confirm'),
    message: t('app.confirmDelete'),
    cancel: true,
    persistent: true
  }).onOk(async () => {
    measurementStore.deleteMeasurement(id)
    $q.notify({ type: 'positive', message: t('app.deleted') })
    try {
      await measurementStore.syncWithServer()
    } catch (e) {
      console.warn('Sync failed after delete:', e)
    }
  })
}

// Edit functionality
const showEditModal = ref(false)
const editForm = ref({
  id: null,
  sys: 120,
  dia: 80,
  pulse: 70,
  date: format(new Date(), 'yyyy-MM-dd HH:mm'),
  note: ''
})

const openEditModal = (row) => {
  editForm.value = {
    id: row.id,
    sys: row.sys,
    dia: row.dia,
    pulse: row.pulse,
    date: format(new Date(row.date), 'yyyy-MM-dd HH:mm'),
    note: row.note || ''
  }
  showEditModal.value = true
}

const setNow = () => {
  editForm.value.date = format(new Date(), 'yyyy-MM-dd HH:mm')
}

const saveMeasurement = async () => {
  measurementStore.updateMeasurement(editForm.value.id, {
    sys: editForm.value.sys,
    dia: editForm.value.dia,
    pulse: editForm.value.pulse,
    date: parse(editForm.value.date, 'yyyy-MM-dd HH:mm', new Date()).toISOString(),
    note: editForm.value.note
  })
  showEditModal.value = false
  $q.notify({ type: 'positive', message: t('app.updated') })

  try {
    await measurementStore.syncWithServer()
  } catch (e) {
    console.warn('Sync failed after update:', e)
  }
}

// Export/Import logic is loaded via useHistoryImportExport composable
</script>
