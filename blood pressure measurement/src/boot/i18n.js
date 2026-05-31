import { boot } from 'quasar/wrappers'
import { createI18n } from 'vue-i18n'
import messages from 'src/i18n'
import { watch } from 'vue'

export default boot(({ app }) => {
  const savedLocale = localStorage.getItem('locale') || 'ua'
  const i18n = createI18n({
    locale: savedLocale,
    fallbackLocale: 'ru',
    messages,
    legacy: false, // use Vue 3 Composition API
    warnHtmlMessage: false
  })

  // Watch for locale changes to persist in localStorage
  watch(
    () => i18n.global.locale.value,
    (newLocale) => {
      localStorage.setItem('locale', newLocale)
    }
  )

  app.use(i18n)
})
