import { ref, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import { useQuasar } from 'quasar'
import { useUserStore } from 'stores/user-store'
import { useMeasurementStore } from 'stores/measurement-store'
import { format } from 'date-fns'
import * as XLSX from 'xlsx'
import { jsPDF } from 'jspdf'
import html2canvas from 'html2canvas'

export function useHistoryImportExport() {
  const { t } = useI18n()
  const $q = useQuasar()
  const userStore = useUserStore()
  const measurementStore = useMeasurementStore()
  
  const activeUser = computed(() => userStore.activeUser)
  const measurements = computed(() => measurementStore.activeUserMeasurements)
  const fileInput = ref(null)

  const sortedMeasurements = computed(() => {
    return [...measurements.value].sort((a, b) => new Date(a.date) - new Date(b.date))
  })

  const parseCSVDate = (dateStr) => {
    if (!dateStr) return null
    const cleaned = dateStr.replace(/^"|"$/g, '').trim()
    
    // Match DD.MM.YYYY HH:mm or DD/MM/YYYY HH:mm
    const dmyMatch = cleaned.match(/^(\d{1,2})[./-](\d{1,2})[./-](\d{4})(?:\s+(\d{1,2}):(\d{1,2}))?(?::(\d{1,2}))?$/)
    if (dmyMatch) {
      const day = parseInt(dmyMatch[1], 10)
      const month = parseInt(dmyMatch[2], 10) - 1
      const year = parseInt(dmyMatch[3], 10)
      const hour = dmyMatch[4] ? parseInt(dmyMatch[4], 10) : 0
      const minute = dmyMatch[5] ? parseInt(dmyMatch[5], 10) : 0
      const second = dmyMatch[6] ? parseInt(dmyMatch[6], 10) : 0
      
      const d = new Date(year, month, day, hour, minute, second)
      if (!isNaN(d.getTime())) {
        return d
      }
    }

    // Match YYYY-MM-DD HH:mm:ss
    const ymdMatch = cleaned.match(/^(\d{4})[./-](\d{1,2})[./-](\d{1,2})(?:\s+T?(\d{1,2}):(\d{1,2}))?(?::(\d{1,2}))?$/)
    if (ymdMatch) {
      const year = parseInt(ymdMatch[1], 10)
      const month = parseInt(ymdMatch[2], 10) - 1
      const day = parseInt(ymdMatch[3], 10)
      const hour = ymdMatch[4] ? parseInt(ymdMatch[4], 10) : 0
      const minute = ymdMatch[5] ? parseInt(ymdMatch[5], 10) : 0
      const second = ymdMatch[6] ? parseInt(ymdMatch[6], 10) : 0
      
      const d = new Date(year, month, day, hour, minute, second)
      if (!isNaN(d.getTime())) {
        return d
      }
    }
    
    const fallback = new Date(cleaned)
    if (!isNaN(fallback.getTime())) {
      return fallback
    }
    
    return null
  }

  const showImportDialog = () => {
    $q.dialog({
      title: t('app.importFormatTitle'),
      message: t('app.importFormatDesc'),
      html: true,
      cancel: t('app.cancel'),
      ok: t('app.selectFile')
    }).onOk(() => {
      fileInput.value.click()
    })
  }

  const processImportCSV = (event) => {
    const file = event.target.files[0]
    if (!file) return

    const reader = new FileReader()
    reader.onload = (e) => {
      const text = e.target.result
      const lines = text.split('\n')
      let imported = 0
      for (let i = 1; i < lines.length; i++) {
        const line = lines[i].trim()
        if (!line) continue
        const parts = line.split(',')
        if (parts.length >= 4) {
          const rawDateStr = parts[0]
          const sys = parseInt(parts[1])
          const dia = parseInt(parts[2])
          const pulse = parseInt(parts[3])
          const note = parts[4] ? parts[4].replace(/^"|"$/g, '') : ''
          
          const date = parseCSVDate(rawDateStr)
          
          if (!isNaN(sys) && !isNaN(dia) && !isNaN(pulse) && date && !isNaN(date.getTime())) {
            measurementStore.addMeasurement({ sys, dia, pulse, date: date.toISOString(), note })
            imported++
          }
        }
      }
      $q.notify({ type: 'positive', message: t('app.importedCount', { count: imported }) })
    }
    reader.readAsText(file)
    event.target.value = null
  }

  const prepareExportData = () => {
    return measurements.value.map(m => ({
      [t('app.dateTime')]: format(new Date(m.date), 'dd.MM.yyyy HH:mm'),
      [t('app.sys')]: m.sys,
      [t('app.dia')]: m.dia,
      [t('app.pulse')]: m.pulse,
      [t('app.note')]: m.note || ''
    }))
  }

  const exportCSV = () => {
    const ws = XLSX.utils.json_to_sheet(prepareExportData())
    const csv = XLSX.utils.sheet_to_csv(ws)
    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' })
    const link = document.createElement("a")
    const url = URL.createObjectURL(blob)
    link.setAttribute("href", url)
    link.setAttribute("download", `${t('app.bpExportFilename')}_${activeUser.value.name}_${format(new Date(), 'dd_MM_yyyy')}.csv`)
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  }

  const exportXLSX = () => {
    const ws = XLSX.utils.json_to_sheet(prepareExportData())
    const wb = XLSX.utils.book_new()
    XLSX.utils.book_append_sheet(wb, ws, t('app.measurements'))
    XLSX.writeFile(wb, `${t('app.bpExportFilename')}_${activeUser.value.name}_${format(new Date(), 'dd_MM_yyyy')}.xlsx`)
  }

  const chartOptions = computed(() => {
    return {
      chart: {
        id: 'pdf-bp-chart',
        toolbar: { show: false },
        zoom: { enabled: false },
        animations: { enabled: false }
      },
      colors: ['#c10015', '#1976d2', '#21ba45'],
      stroke: { curve: 'smooth', width: 2 },
      xaxis: {
        categories: sortedMeasurements.value.map(m => format(new Date(m.date), 'dd.MM HH:mm')),
        labels: { rotate: -45, style: { fontSize: '10px' } }
      },
      yaxis: { min: 40, max: 200 },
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
      }
    }
  })

  const chartSeries = computed(() => {
    if (sortedMeasurements.value.length === 0) return []
    return [
      { name: t('app.sys'), data: sortedMeasurements.value.map(m => m.sys) },
      { name: t('app.dia'), data: sortedMeasurements.value.map(m => m.dia) },
      { name: t('app.pulse'), data: sortedMeasurements.value.map(m => m.pulse) }
    ]
  })

  const exportPDF = async () => {
    $q.loading.show({ message: t('app.generatingReport') })
    try {
      await new Promise(r => setTimeout(r, 500)) 
      
      const element = document.getElementById('pdf-report-container')
      const canvas = await html2canvas(element, { scale: 2 })
      const imgData = canvas.toDataURL('image/jpeg', 1.0)
      
      const doc = new jsPDF('p', 'mm', 'a4')
      const pdfWidth = doc.internal.pageSize.getWidth()
      const pdfHeight = (canvas.height * pdfWidth) / canvas.width
      
      doc.addImage(imgData, 'JPEG', 0, 0, pdfWidth, pdfHeight)
      doc.save(`${t('app.bpReportFilename')}_${activeUser.value.name}.pdf`)
    } catch (e) {
      console.error(e)
      $q.notify({ type: 'negative', message: t('app.exportError') })
    } finally {
      $q.loading.hide()
    }
  }

  return {
    fileInput,
    showImportDialog,
    processImportCSV,
    exportCSV,
    exportXLSX,
    exportPDF,
    sortedMeasurements,
    chartOptions,
    chartSeries
  }
}
