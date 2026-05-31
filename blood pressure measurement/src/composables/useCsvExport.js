import { format } from 'date-fns'
import { useI18n } from 'vue-i18n'

export function useCsvExport(activeUser, reportRanges) {
  const { t } = useI18n()

  const exportToCsv = () => {
    let csvContent = '\uFEFF' // BOM for Excel UTF-8 support
    
    // Header
    csvContent += `${t('app.dateTime')};${t('app.sysUpper')};${t('app.diaLower')};${t('app.pulse')};${t('app.note')}\n`
    
    reportRanges.value.forEach(range => {
      // Add a row for the range label to separate groups if needed
      if (reportRanges.value.length > 1) {
        csvContent += `"${range.label}";;;;\n`
      }
      
      range.measurements.forEach(m => {
        const date = format(new Date(m.date), 'dd.MM.yyyy HH:mm')
        const sys = m.sys
        const dia = m.dia
        const pulse = m.pulse
        const note = m.note ? m.note.replace(/"/g, '""') : ''
        
        csvContent += `"${date}";${sys};${dia};${pulse};"${note}"\n`
      })
    })

    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' })
    const link = document.createElement('a')
    const url = URL.createObjectURL(blob)
    
    const safeName = activeUser.value?.name ? activeUser.value.name.replace(/[^a-z0-9]/gi, '_') : 'user'
    
    link.setAttribute('href', url)
    link.setAttribute('download', `BP_Data_${safeName}_${format(new Date(), 'dd_MM_yyyy')}.csv`)
    link.style.visibility = 'hidden'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  }

  return { exportToCsv }
}
