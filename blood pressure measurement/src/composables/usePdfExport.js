import html2canvas from 'html2canvas'
import { jsPDF } from 'jspdf'
import { format } from 'date-fns'
import { useI18n } from 'vue-i18n'
import { useQuasar } from 'quasar'
import { ref, nextTick } from 'vue'

export function usePdfExport(activeUser, reportRanges) {
  const { t } = useI18n()
  const $q = useQuasar()
  const isPrinting = ref(false)

  const printReport = () => {
    const total = reportRanges.value.reduce((sum, r) => sum + r.measurements.length, 0)
    if (total > 40) {
      $q.dialog({
        title: t('app.largeDataWarningTitle'),
        message: t('app.exportPdfWarning'),
        persistent: true,
        ok: { label: t('app.continuePdf'), color: 'negative', flat: true },
        cancel: { label: t('app.cancel'), color: 'primary' }
      }).onOk(() => {
        executePdfExport()
      })
    } else {
      executePdfExport()
    }
  }

  const executePdfExport = async () => {
    isPrinting.value = true
    $q.loading.show({ message: t('app.generatingReport') })
    try {
      await nextTick()
      await new Promise(r => setTimeout(r, 1500))

      const pdf = new jsPDF('p', 'mm', 'a4')
      const pdfWidth = pdf.internal.pageSize.getWidth()
      const pdfHeight = pdf.internal.pageSize.getHeight()
      const margin = 10
      const contentWidth = pdfWidth - margin * 2

      const headerEl = document.getElementById('pdf-header-template')
      const headerCanvas = await html2canvas(headerEl, { scale: 2, backgroundColor: '#ffffff', useCORS: true })
      const headerImg = headerCanvas.toDataURL('image/jpeg', 1.0)
      const headerPdfHeight = (headerCanvas.height * contentWidth) / headerCanvas.width

      const drawHeader = () => {
        pdf.setFillColor(255, 255, 255)
        pdf.rect(0, 0, pdfWidth, margin + headerPdfHeight + 5, 'F')
        pdf.addImage(headerImg, 'JPEG', margin, margin, contentWidth, headerPdfHeight)
      }

      let currentY = margin + headerPdfHeight + 10
      drawHeader()

      const cards = document.querySelectorAll('.pdf-card')

      for (let i = 0; i < cards.length; i++) {
        const cardCanvas = await html2canvas(cards[i], { scale: 2, backgroundColor: '#ffffff', useCORS: true })
        const cardImg = cardCanvas.toDataURL('image/jpeg', 1.0)
        const cardPdfHeight = (cardCanvas.height * contentWidth) / cardCanvas.width

        if (currentY + cardPdfHeight > pdfHeight - margin && currentY > margin + headerPdfHeight + 20) {
          pdf.addPage()
          drawHeader()
          currentY = margin + headerPdfHeight + 10
        }

        if (cardPdfHeight > pdfHeight - (margin + headerPdfHeight + 10 + margin)) {
          let heightLeft = cardPdfHeight
          let position = currentY

          pdf.addImage(cardImg, 'JPEG', margin, position, contentWidth, cardPdfHeight)
          heightLeft -= (pdfHeight - position - margin)

          while (heightLeft > 0) {
            pdf.addPage()
            let shift = cardPdfHeight - heightLeft
            position = (margin + headerPdfHeight + 10) - shift

            pdf.addImage(cardImg, 'JPEG', margin, position, contentWidth, cardPdfHeight)
            drawHeader()

            heightLeft -= (pdfHeight - (margin + headerPdfHeight + 10) - margin)
          }
          currentY = pdfHeight
        } else {
          pdf.addImage(cardImg, 'JPEG', margin, currentY, contentWidth, cardPdfHeight)
          currentY += cardPdfHeight + 10
        }
      }

      const safeName = activeUser.value?.name ? activeUser.value.name.replace(/[^a-z0-9]/gi, '_') : 'user'
      pdf.save(`BP_Report_${safeName}_${format(new Date(), 'dd_MM_yyyy')}.pdf`)
    } catch (e) {
      console.error(e)
      $q.notify({ type: 'negative', message: t('app.exportError') })
    } finally {
      isPrinting.value = false
      $q.loading.hide()
    }
  }

  return {
    printReport,
    isPrinting
  }
}
