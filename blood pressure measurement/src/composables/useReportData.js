import { ref, computed } from 'vue'
import { useUserStore } from 'stores/user-store'
import { useMeasurementStore } from 'stores/measurement-store'
import { format, isWithinInterval, startOfDay, endOfDay, parseISO, startOfWeek, startOfMonth } from 'date-fns'
import { useI18n } from 'vue-i18n'
import { useQuasar } from 'quasar'

export function useReportData() {
  const { t } = useI18n()
  const $q = useQuasar()
  const userStore = useUserStore()
  const measurementStore = useMeasurementStore()

  const activeUser = computed(() => userStore.activeUser)

  const dateRange = ref(format(new Date(), 'yyyy-MM-dd'))
  const grouping = ref('overall')
  const showDetails = ref(true)
  const showChartNotes = ref(true)
  const showTimeOfDay = ref(true)
  const zoomState = ref({})
  const onlyEnteredData = ref(false)

  const groupingOptions = computed(() => [
    { label: t('app.groupOverall'), value: 'overall' },
    { label: t('app.groupDay'), value: 'day' },
    { label: t('app.groupWeek'), value: 'week' },
    { label: t('app.groupMonth'), value: 'month' }
  ])

  const dateRangeDisplay = computed(() => {
    if (!dateRange.value) return ''
    if (typeof dateRange.value === 'string') return dateRange.value
    if (dateRange.value.from && dateRange.value.to) {
      return `${dateRange.value.from} - ${dateRange.value.to}`
    }
    return ''
  })

  const filteredMeasurements = computed(() => {
    let ms = measurementStore.activeUserMeasurements.filter(m => !m.isDeleted)
    
    if (dateRange.value) {
      let start, end
      if (typeof dateRange.value === 'string') {
        start = startOfDay(parseISO(dateRange.value))
        end = endOfDay(parseISO(dateRange.value))
      } else if (dateRange.value.from && dateRange.value.to) {
        start = startOfDay(parseISO(dateRange.value.from))
        end = endOfDay(parseISO(dateRange.value.to))
      }
      
      if (start && end) {
        ms = ms.filter(m => {
          const d = new Date(m.date)
          return isWithinInterval(d, { start, end })
        })
      }
    }
    
    return ms.sort((a, b) => new Date(a.date) - new Date(b.date))
  })

  const reportRanges = computed(() => {
    const ms = filteredMeasurements.value
    if (ms.length === 0) return []
    
    if (grouping.value === 'overall') {
      let label = t('app.groupOverall')
      if (dateRangeDisplay.value) {
        label += ` (${dateRangeDisplay.value})`
      }
      return [{ label, measurements: ms }]
    }
    
    const groups = {}
    ms.forEach(m => {
      const d = new Date(m.date)
      let key, label
      
      if (grouping.value === 'day') {
        key = format(d, 'yyyy-MM-dd')
        label = format(d, 'dd.MM.yyyy')
      } else if (grouping.value === 'week') {
        const sw = startOfWeek(d, { weekStartsOn: 1 })
        key = format(sw, 'yyyy-MM-dd')
        label = t('app.groupWeek') + ' ' + format(sw, 'dd.MM.yyyy')
      } else if (grouping.value === 'month') {
        const sm = startOfMonth(d)
        key = format(sm, 'yyyy-MM')
        label = format(sm, 'MM.yyyy')
      }
      
      if (!groups[key]) {
        groups[key] = { label, measurements: [] }
      }
      groups[key].measurements.push(m)
    })
    
    return Object.keys(groups).sort().map(k => groups[k])
  })

  const getVisibleMeasurements = (measurements, idLabel) => {
    const safeId = idLabel ? idLabel.replace(/[^a-zA-Z0-9-]/g, '-') : 'default'
    const state = zoomState.value[safeId]
    if (!state || !state.min || !state.max) return measurements
    
    return measurements.filter(m => {
      const time = new Date(m.date).getTime()
      return time >= state.min && time <= state.max
    })
  }

  const handleGroupingChange = (val) => {
    if (val === 'overall' && (!dateRange.value || (typeof dateRange.value === 'object' && !dateRange.value.from))) {
      const total = measurementStore.activeUserMeasurements.filter(m => !m.isDeleted).length
      if (total > 40) {
        $q.dialog({
          title: t('app.largeDataWarningTitle'),
          message: t('app.largeDataWarningMessage'),
          cancel: true,
          persistent: true
        }).onOk(() => {
          grouping.value = val
        })
        return
      }
    }
    grouping.value = val
  }

  const handleClearDateRange = () => {
    if (grouping.value === 'overall') {
      const total = measurementStore.activeUserMeasurements.filter(m => !m.isDeleted).length
      if (total > 40) {
        $q.dialog({
          title: t('app.largeDataWarningTitle'),
          message: t('app.largeDataWarningMessage'),
          cancel: true,
          persistent: true
        }).onOk(() => {
          dateRange.value = null
        })
        return
      }
    }
    dateRange.value = null
  }

  return {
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
  }
}
