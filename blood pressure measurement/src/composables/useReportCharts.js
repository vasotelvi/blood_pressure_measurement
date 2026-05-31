import { format } from 'date-fns'
import { useI18n } from 'vue-i18n'
import { watch } from 'vue'

export function useReportCharts(showTimeOfDay, showChartNotes, zoomState, onlyEnteredData) {
  const { t } = useI18n()
  
  const visibleOptionsCache = {}

  watch([showTimeOfDay, showChartNotes, onlyEnteredData], () => {
    Object.keys(visibleOptionsCache).forEach(k => delete visibleOptionsCache[k])
  })

  const getTimeOfDayEmoji = (dateStr) => {
    const h = new Date(dateStr).getHours()
    if (h >= 0 && h < 6) return '🌙'
    if (h >= 6 && h < 12) return '🌅'
    if (h >= 12 && h < 18) return '☀️'
    return '🌆'
  }

  const getTimeOfDay = (dateStr) => {
    const h = new Date(dateStr).getHours()
    if (h >= 0 && h < 6) return t('app.night')
    if (h >= 6 && h < 12) return t('app.morning')
    if (h >= 12 && h < 18) return t('app.dayTime')
    return t('app.evening')
  }

  const getCommonChartOptions = () => ({
    colors: ['#c10015', '#1976d2', '#21ba45'],
    stroke: { curve: 'smooth', width: 2 },
    xaxis: {
      type: 'datetime',
      labels: { datetimeUTC: false, style: { fontSize: '10px' } }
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
    },
    dataLabels: { 
      enabled: showTimeOfDay.value,
      formatter: function (val, opt) {
        if (opt.seriesIndex === 0) {
          const data = opt.w.config.series[0].data[opt.dataPointIndex]
          return data.emoji || ''
        }
        return ''
      },
      offsetY: -10,
      background: { enabled: false },
      style: { fontSize: '14px', colors: ['#000'] }
    },
    tooltip: {
      shared: true,
      custom: function({series, seriesIndex, dataPointIndex, w}) {
        const data = w.config.series[0].data[dataPointIndex]
        if (!data) return ''
        let html = `<div style="padding: 10px; font-size: 13px;">`
        html += `<strong style="font-size: 14px;">${format(new Date(data.x), 'dd.MM.yyyy HH:mm')}</strong>`
        if (showTimeOfDay.value && data.timeOfDay) {
          html += ` <span style="margin-left: 5px;">${data.emoji} ${data.timeOfDay}</span>`
        }
        html += `<div style="margin-top: 8px;">`
        w.config.series.forEach((s, i) => {
          html += `<div style="color: ${w.config.colors[i]}; margin-bottom: 2px;"><strong>${s.name}:</strong> ${s.data[dataPointIndex].y}</div>`
        })
        html += `</div>`
        
        if (showChartNotes.value && data.note) {
          html += `<div style="margin-top: 8px; padding-top: 8px; border-top: 1px solid #eee; color: #555; max-width: 200px; white-space: normal;"><i>${data.note}</i></div>`
        }
        html += `</div>`
        return html
      }
    },
    legend: { position: 'top' }
  })

  const getVisibleChartOptions = (idLabel, measurements) => {
    const safeId = idLabel ? idLabel.replace(/[^a-zA-Z0-9-]/g, '-') : 'default'
    if (visibleOptionsCache[safeId]) {
      return visibleOptionsCache[safeId]
    }
    
    const opts = {
      chart: {
        id: 'chart-visible-' + safeId,
        toolbar: { 
          show: true,
          tools: {
            download: false,
            selection: true,
            zoom: true,
            zoomin: true,
            zoomout: true,
            pan: true,
            reset: true
          },
          autoSelected: 'zoom'
        },
        zoom: { 
          enabled: true,
          type: 'x'
        },
        events: {
          zoomed: function(chartContext, { xaxis }) {
            zoomState.value[safeId] = { min: xaxis.min, max: xaxis.max }
          },
          scrolled: function(chartContext, { xaxis }) {
            zoomState.value[safeId] = { min: xaxis.min, max: xaxis.max }
          }
        },
        animations: { enabled: false }
      },
      ...getCommonChartOptions()
    }

    if (!onlyEnteredData.value && measurements && measurements.length > 0) {
      const firstDay = format(new Date(measurements[0].date), 'yyyy-MM-dd')
      const isSingleDay = measurements.every(m => format(new Date(m.date), 'yyyy-MM-dd') === firstDay)
      if (isSingleDay) {
        const firstDate = new Date(measurements[0].date)
        opts.xaxis.min = new Date(firstDate.getFullYear(), firstDate.getMonth(), firstDate.getDate(), 0, 0, 0, 0).getTime()
        opts.xaxis.max = new Date(firstDate.getFullYear(), firstDate.getMonth(), firstDate.getDate(), 23, 59, 59, 999).getTime()
      }
    }
    
    visibleOptionsCache[safeId] = opts
    return opts
  }

  const getPdfChartOptions = (pdfId, sourceIdLabel, measurements) => {
    const safePdfId = pdfId ? pdfId.replace(/[^a-zA-Z0-9-]/g, '-') : 'default'
    const safeSourceId = sourceIdLabel ? sourceIdLabel.replace(/[^a-zA-Z0-9-]/g, '-') : 'default'
    
    const opts = {
      chart: {
        id: 'chart-pdf-' + safePdfId,
        toolbar: { show: false },
        zoom: { enabled: false },
        animations: { enabled: false }
      },
      ...getCommonChartOptions()
    }

    if (!onlyEnteredData.value && measurements && measurements.length > 0) {
      const firstDay = format(new Date(measurements[0].date), 'yyyy-MM-dd')
      const isSingleDay = measurements.every(m => format(new Date(m.date), 'yyyy-MM-dd') === firstDay)
      if (isSingleDay) {
        const firstDate = new Date(measurements[0].date)
        opts.xaxis.min = new Date(firstDate.getFullYear(), firstDate.getMonth(), firstDate.getDate(), 0, 0, 0, 0).getTime()
        opts.xaxis.max = new Date(firstDate.getFullYear(), firstDate.getMonth(), firstDate.getDate(), 23, 59, 59, 999).getTime()
      }
    }
    
    const state = zoomState.value[safeSourceId]
    if (state && state.min && state.max) {
      opts.xaxis.min = state.min
      opts.xaxis.max = state.max
    }
    
    return opts
  }

  const getChartSeries = (measurements) => {
    return [
      { 
        name: t('app.sys'), 
        data: measurements.map(m => ({ 
          x: new Date(m.date).getTime(), 
          y: m.sys, 
          note: m.note, 
          timeOfDay: getTimeOfDay(m.date),
          emoji: getTimeOfDayEmoji(m.date)
        })) 
      },
      { 
        name: t('app.dia'), 
        data: measurements.map(m => ({ 
          x: new Date(m.date).getTime(), 
          y: m.dia, 
          note: m.note, 
          timeOfDay: getTimeOfDay(m.date),
          emoji: getTimeOfDayEmoji(m.date)
        })) 
      },
      { 
        name: t('app.pulse'), 
        data: measurements.map(m => ({ 
          x: new Date(m.date).getTime(), 
          y: m.pulse, 
          note: m.note, 
          timeOfDay: getTimeOfDay(m.date),
          emoji: getTimeOfDayEmoji(m.date)
        })) 
      }
    ]
  }

  return {
    getVisibleChartOptions,
    getPdfChartOptions,
    getChartSeries
  }
}
