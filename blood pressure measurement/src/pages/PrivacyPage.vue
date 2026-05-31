<template>
  <q-page padding>
    <div style="max-width: 800px; margin: 0 auto">
      <div v-if="loading" class="text-center q-pa-xl">
        <q-spinner color="primary" size="3em" />
      </div>
      <div v-else-if="error" class="text-center text-negative q-pa-xl">
        {{ $t('app.pageLoadError') || 'Ошибка загрузки страницы' }}
      </div>
      <div v-else>
        <h1 class="text-h4 q-mb-lg">{{ pageTitle }}</h1>
        <!-- Контент страницы подтягивается из базы данных и поддерживает HTML -->
        <div class="text-body1 page-content" v-html="pageContent"></div>
      </div>
    </div>
  </q-page>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import { useI18n } from 'vue-i18n'
import axios from 'axios'
import DOMPurify from 'dompurify'

const { locale } = useI18n({ useScope: 'global' })
const loading = ref(true)
const error = ref(false)
const pageData = ref(null)

const pageTitle = computed(() => {
  if (!pageData.value) return ''
  return pageData.value[`title_${locale.value}`] || pageData.value['title_ru'] || ''
})

const pageContent = computed(() => {
  if (!pageData.value) return ''
  const rawHTML = pageData.value[`content_${locale.value}`] || pageData.value['content_ru'] || ''
  return DOMPurify.sanitize(rawHTML)
})

onMounted(async () => {
  try {
    const apiUrl = '/api/pages/privacy'
    const { data } = await axios.get(apiUrl)
    pageData.value = data
  } catch (err) {
    console.error(err)
    error.value = true
  } finally {
    loading.value = false
  }
})
</script>
