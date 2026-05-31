<template>
  <q-page padding>
    <div class="row q-mb-md justify-between items-center">
      <div class="text-h6">{{ $t('app.reportsPageTitle') }}</div>
    </div>

    <div v-if="!activeUser" class="text-center q-pa-xl">
      <q-icon name="warning" size="4rem" color="warning" />
      <div class="text-h6 q-mt-md">{{ $t('app.noProfileSelected') }}</div>
      <q-btn color="primary" to="/app/user" :label="$t('app.goToProfiles')" class="q-mt-md" />
    </div>

    <div v-else>
      <q-card class="q-mb-md">
        <q-card-section>
          <div class="row q-col-gutter-md items-center">
            <!-- Date Range -->
            <div class="col-12 col-md-6">
              <q-input v-model="dateRangeDisplay" :label="$t('app.dateRange')" outlined readonly>
                <template v-slot:append>
                  <q-icon name="event" class="cursor-pointer">
                    <q-popup-proxy cover transition-show="scale" transition-hide="scale">
                      <q-date v-model="dateRange" range mask="YYYY-MM-DD">
                        <div class="row items-center justify-end">
                          <q-btn v-close-popup :label="$t('app.close')" color="primary" flat />
                        </div>
                      </q-date>
                    </q-popup-proxy>
                  </q-icon>
                  <q-icon v-if="dateRange" name="clear" class="cursor-pointer" @click.stop="handleClearDateRange" />
                </template>
              </q-input>
            </div>

            <!-- Grouping -->
            <div class="col-12 col-md-6">
              <q-select
                :model-value="grouping"
                @update:model-value="handleGroupingChange"
                :options="groupingOptions"
                :label="$t('app.grouping')"
                outlined
                emit-value
                map-options
              />
            </div>

            <!-- Detail Toggle -->
            <div class="col-12">
              <q-separator class="q-mb-sm" />
              <div class="text-subtitle2 q-mb-sm text-grey-8">{{ $t('app.chartInformations') }}</div>
              <div class="row q-gutter-x-lg">
                <q-toggle v-model="showDetails" :label="$t('app.showDiaryDetails')" color="primary" />
                <q-toggle v-model="showChartNotes" :label="$t('app.showChartNotesToggle')" color="secondary" />
                <q-toggle v-model="showTimeOfDay" :label="$t('app.showTimeOfDayToggle')" color="secondary" />
                <q-toggle v-model="onlyEnteredData" :label="$t('app.onlyEnteredData')" color="secondary" />
              </div>
            </div>
          </div>
        </q-card-section>
        <q-card-actions align="right">
           <q-btn color="secondary" icon="table_chart" :label="$t('app.exportCsv')" @click="exportToCsv" :disable="reportRanges.length === 0" class="q-mr-sm" />
           <q-btn color="primary" icon="print" :label="$t('app.printReport')" @click="printReport" :disable="reportRanges.length === 0" />
        </q-card-actions>
      </q-card>

      <!-- Print area -->
      <div id="print-area">
        <div v-if="reportRanges.length === 0" class="text-center q-pa-xl text-grey bg-white rounded-borders">
          {{ $t('app.noDataForPeriod') }}
        </div>

        <div v-else class="row q-col-gutter-md">
          <div 
            v-for="(range, idx) in reportRanges" 
            :key="idx" 
            :class="reportRanges.length === 1 ? 'col-12' : 'col-12 col-md-6 col-lg-4'"
          >
            <q-card class="full-height flex column print-break-inside-avoid shadow-1">
              <q-card-section class="bg-grey-2 q-py-sm">
                <div class="text-subtitle1 text-bold">{{ range.label }}</div>
              </q-card-section>
              
              <q-card-section class="col">
                <div v-if="range.measurements.length > 1">
                  <apexchart type="line" height="250" :options="getVisibleChartOptions(range.label, range.measurements)" :series="getChartSeries(range.measurements)"></apexchart>
                </div>
                <div v-else class="text-center text-grey q-py-lg">
                  {{ $t('app.notEnoughDataForChart') }}
                </div>

                <div v-if="showDetails" class="q-mt-md">
                  <q-separator class="q-mb-sm" />
                  <div class="text-subtitle2 q-mb-sm">{{ $t('app.diaryDetails') }}</div>
                  <q-list dense bordered class="rounded-borders">
                    <q-item v-for="m in getVisibleMeasurements(range.measurements, range.label)" :key="m.id">
                      <q-item-section>
                        <q-item-label>
                          <span class="text-bold text-red">{{ m.sys }}</span> / <span class="text-bold text-blue">{{ m.dia }}</span> 
                          ({{ $t('app.pulse') }}: {{ m.pulse }})
                        </q-item-label>
                        <q-item-label caption>{{ format(new Date(m.date), 'dd.MM.yyyy HH:mm') }} <span v-if="m.note">- {{ m.note }}</span></q-item-label>
                      </q-item-section>
                    </q-item>
                  </q-list>
                </div>
              </q-card-section>
            </q-card>
          </div>
        </div>
      </div>
    </div>

    <!-- Hidden PDF Report Template -->
    <div v-if="isPrinting" style="position: absolute; left: -9999px; top: 0; width: 1000px;">
      <!-- The Header to clone -->
      <div id="pdf-header-template" style="padding: 20px; background: white; border-bottom: 2px solid #333; margin-bottom: 20px; font-family: sans-serif;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
          <div>
            <h2 style="margin: 0; font-size: 24px; color: #333;">{{ $t('app.bpReport') }}</h2>
            <div style="font-size: 16px; margin-top: 5px; color: #666;">
              {{ dateRangeDisplay || $t('app.groupOverall') }}
            </div>
          </div>
          <div style="text-align: right; font-size: 16px; color: #333; line-height: 1.5;">
            <strong>{{ $t('app.patient') }}:</strong> {{ activeUser?.name }}<br/>
            <strong>{{ $t('app.dob') }}:</strong> {{ activeUser?.dob || $t('app.notSpecified') }}<br/>
            <strong>{{ $t('app.reportDate') }}:</strong> {{ format(new Date(), 'dd.MM.yyyy') }}
          </div>
        </div>
      </div>

      <!-- The Cards -->
      <div id="pdf-cards-container" style="background: white; padding: 10px;">
        <div 
          v-for="(range, idx) in reportRanges" 
          :key="'pdf-'+idx" 
          class="pdf-card" 
          style="margin-bottom: 30px; background: white; font-family: sans-serif;"
        >
          <div style="font-size: 20px; font-weight: bold; margin-bottom: 15px; background: #f0f0f0; padding: 10px; border-radius: 4px;">{{ range.label }}</div>
          
          <!-- Chart -->
          <div v-if="range.measurements.length > 1" style="margin-bottom: 20px;">
            <apexchart type="line" height="300" :options="getPdfChartOptions('pdf-'+idx, range.label, range.measurements)" :series="getChartSeries(range.measurements)"></apexchart>
          </div>
          <div v-else style="font-size: 16px; color: #999; text-align: center; margin-bottom: 20px;">
            {{ $t('app.notEnoughDataForChart') }}
          </div>

          <!-- Diary -->
          <div v-if="showDetails">
            <div style="font-size: 18px; font-weight: bold; border-bottom: 2px solid #ddd; padding-bottom: 5px; margin-bottom: 10px;">{{ $t('app.diaryDetails') }}</div>
            <table style="width: 100%; border-collapse: collapse; font-size: 16px;">
              <thead>
                <tr style="background-color: #f9f9f9;">
                  <th style="padding: 10px 8px; border: 1px solid #ddd; text-align: left;">{{ $t('app.dateTime') }}</th>
                  <th style="padding: 10px 8px; border: 1px solid #ddd; text-align: center;">{{ $t('app.sysUpper') }}</th>
                  <th style="padding: 10px 8px; border: 1px solid #ddd; text-align: center;">{{ $t('app.diaLower') }}</th>
                  <th style="padding: 10px 8px; border: 1px solid #ddd; text-align: center;">{{ $t('app.pulse') }}</th>
                  <th style="padding: 10px 8px; border: 1px solid #ddd; text-align: left;">{{ $t('app.note') }}</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="m in getVisibleMeasurements(range.measurements, range.label)" :key="m.id">
                  <td style="padding: 8px; border: 1px solid #ddd;">{{ format(new Date(m.date), 'dd.MM.yyyy HH:mm') }}</td>
                  <td style="padding: 8px; border: 1px solid #ddd; text-align: center; color: #c10015; font-weight: bold;">{{ m.sys }}</td>
                  <td style="padding: 8px; border: 1px solid #ddd; text-align: center; color: #1976d2; font-weight: bold;">{{ m.dia }}</td>
                  <td style="padding: 8px; border: 1px solid #ddd; text-align: center;">{{ m.pulse }}</td>
                  <td style="padding: 8px; border: 1px solid #ddd; word-break: break-word;">{{ m.note || '' }}</td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { format } from 'date-fns'
import VueApexCharts from 'vue3-apexcharts'
import { useReportData } from 'src/composables/useReportData'
import { useReportCharts } from 'src/composables/useReportCharts'
import { usePdfExport } from 'src/composables/usePdfExport'
import { useCsvExport } from 'src/composables/useCsvExport'

const apexchart = VueApexCharts

const {
  activeUser,
  dateRange,
  grouping,
  showDetails,
  showChartNotes,
  showTimeOfDay,
  onlyEnteredData,
  zoomState,
  groupingOptions,
  dateRangeDisplay,
  reportRanges,
  getVisibleMeasurements,
  handleGroupingChange,
  handleClearDateRange
} = useReportData()

const {
  getVisibleChartOptions,
  getPdfChartOptions,
  getChartSeries
} = useReportCharts(showTimeOfDay, showChartNotes, zoomState, onlyEnteredData)

const { printReport, isPrinting } = usePdfExport(activeUser, reportRanges)
const { exportToCsv } = useCsvExport(activeUser, reportRanges)
</script>

<style scoped>
.print-break-inside-avoid {
  page-break-inside: avoid;
}
</style>
