<template>
  <q-page padding>
    <div v-if="!activeUser" class="text-center q-pa-xl">
      <q-icon name="warning" size="4rem" color="warning" />
      <div class="text-h6 q-mt-md">{{ $t('app.noProfileSelected') }}</div>
      <q-btn color="primary" to="/app/user" :label="$t('app.goToProfiles')" class="q-mt-md" />
    </div>

    <div v-else>
      <div class="row q-col-gutter-md">
        <!-- Summary Cards -->
        <div class="col-12 col-md-4">
          <q-card class="bg-primary text-white">
            <q-card-section>
              <div class="text-subtitle2">{{ $t('app.latestMeasurement') }}</div>
              <div class="text-h4 q-mt-sm q-mb-xs" v-if="latestMeasurement">
                {{ latestMeasurement.sys }} / {{ latestMeasurement.dia }}
                <span class="text-subtitle1">{{ $t('app.mmHg') }}</span>
              </div>
              <div v-else class="text-h6 q-mt-sm">{{ $t('app.noData') }}</div>
              <div class="text-subtitle2" v-if="latestMeasurement">{{ $t('app.pulseBpm', { pulse: latestMeasurement.pulse }) }}</div>
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-md-4">
          <q-card class="bg-secondary text-white">
            <q-card-section>
              <div class="text-subtitle2">{{ $t('app.average7Days') }}</div>
              <div class="text-h4 q-mt-sm q-mb-xs" v-if="averageSysDia">
                {{ averageSysDia.sys }} / {{ averageSysDia.dia }}
              </div>
              <div v-else class="text-h6 q-mt-sm">{{ $t('app.noData') }}</div>
            </q-card-section>
          </q-card>
        </div>

        <div class="col-12 col-md-4">
          <q-card class="bg-accent text-white">
            <q-card-section>
              <div class="text-subtitle2">{{ $t('app.bpCategoryTitle') }}</div>
              <div class="text-h5 q-mt-sm q-mb-xs" v-if="bpCategory">
                {{ bpCategory }}
              </div>
              <div v-else class="text-h6 q-mt-sm">{{ $t('app.noData') }}</div>
            </q-card-section>
          </q-card>
        </div>

        <!-- Chart -->
        <div class="col-12 q-mt-md">
          <q-card>
            <q-card-section>
              <div class="text-h6">{{ $t('app.bpTrend') }}</div>
            </q-card-section>
            <q-card-section>
              <apexchart v-if="chartOptions && chartSeries.length" type="line" height="350" :options="chartOptions" :series="chartSeries"></apexchart>
              <div v-else class="text-center q-pa-md text-grey">{{ $t('app.addMeasurementsForChart') }}</div>
            </q-card-section>
          </q-card>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { computed } from 'vue'
import { useUserStore } from 'stores/user-store'
import { useMeasurementStore } from 'stores/measurement-store'
import VueApexCharts from 'vue3-apexcharts'
import { format, subDays, isAfter } from 'date-fns'
import { useI18n } from 'vue-i18n'

const { t } = useI18n()
const apexchart = VueApexCharts
const userStore = useUserStore()
const measurementStore = useMeasurementStore()

const activeUser = computed(() => userStore.activeUser)
const measurements = computed(() => {
  return [...measurementStore.activeUserMeasurements].sort((a, b) => new Date(a.date) - new Date(b.date))
})

const latestMeasurement = computed(() => {
  if (measurements.value.length === 0) return null
  return measurements.value[measurements.value.length - 1]
})

const averageSysDia = computed(() => {
  if (measurements.value.length === 0) return null
  const sevenDaysAgo = subDays(new Date(), 7)
  const recent = measurements.value.filter(m => isAfter(new Date(m.date), sevenDaysAgo))
  if (recent.length === 0) return null

  const sumSys = recent.reduce((sum, m) => sum + m.sys, 0)
  const sumDia = recent.reduce((sum, m) => sum + m.dia, 0)
  return {
    sys: Math.round(sumSys / recent.length),
    dia: Math.round(sumDia / recent.length)
  }
})

const bpCategory = computed(() => {
  if (!latestMeasurement.value) return null
  const { sys, dia } = latestMeasurement.value
  if (sys < 120 && dia < 80) return t('app.catNormal')
  if (sys >= 120 && sys <= 129 && dia < 80) return t('app.catElevated')
  if ((sys >= 130 && sys <= 139) || (dia >= 80 && dia <= 89)) return t('app.catStage1')
  if (sys >= 140 || dia >= 90) return t('app.catStage2')
  if (sys > 180 || dia > 120) return t('app.catCrisis')
  return t('app.catUnknown')
})

// Chart Logic
const chartOptions = computed(() => {
  return {
    chart: {
      id: 'bp-chart',
      toolbar: { show: false },
      zoom: { enabled: false }
    },
    colors: ['#c10015', '#1976d2', '#21ba45'], // sys, dia, pulse
    dataLabels: { enabled: false },
    stroke: { curve: 'smooth', width: 3 },
    xaxis: {
      type: 'datetime',
      labels: {
        datetimeUTC: false,
        rotate: -45,
        style: { fontSize: '10px' }
      }
    },
    yaxis: {
      min: 40,
      max: 200
    },
    annotations: {
      yaxis: [
        {
          y: 120,
          borderColor: '#21ba45',
          strokeDashArray: 4,
          label: {
            borderColor: '#21ba45',
            style: {
              color: '#fff',
              background: '#21ba45',
              fontSize: '10px',
              padding: { left: 4, right: 4, top: 2, bottom: 2 }
            },
            text: 'SYS: 120',
            position: 'left',
            offsetX: 10
          }
        },
        {
          y: 80,
          borderColor: '#21ba45',
          strokeDashArray: 4,
          label: {
            borderColor: '#21ba45',
            style: {
              color: '#fff',
              background: '#21ba45',
              fontSize: '10px',
              padding: { left: 4, right: 4, top: 2, bottom: 2 }
            },
            text: 'DIA: 80',
            position: 'left',
            offsetX: 10
          }
        }
      ]
    },
    legend: {
      position: 'top'
    }
  }
})

const chartSeries = computed(() => {
  const sorted = [...measurements.value].sort((a,b) => new Date(a.date) - new Date(b.date))
  const limited = sorted.slice(-20)
  return [
    {
      name: t('app.sys'),
      data: limited.map(m => [new Date(m.date).getTime(), m.sys])
    },
    {
      name: t('app.dia'),
      data: limited.map(m => [new Date(m.date).getTime(), m.dia])
    },
    {
      name: t('app.pulse'),
      data: limited.map(m => [new Date(m.date).getTime(), m.pulse])
    }
  ]
})
</script>
