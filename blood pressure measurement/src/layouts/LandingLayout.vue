<template>
  <q-layout view="hHh lpR fFf">
    <q-header elevated class="bg-primary text-white">
      <q-toolbar>
        <q-toolbar-title>
          <router-link to="/" class="text-white text-decoration-none" style="text-decoration: none;">
            <q-icon name="favorite" />
            BP Tracker
          </router-link>
        </q-toolbar-title>
        <q-btn flat :label="$t('landing.openApp')" to="/app" />
        <q-select
          v-model="$i18n.locale"
          :options="['ru', 'en', 'ua']"
          dense
          borderless
          emit-value
          map-options
          options-dense
          style="min-width: 60px; margin-left: 10px; color: white;"
          class="text-white bg-primary"
        />
      </q-toolbar>
    </q-header>

    <q-page-container>
      <router-view />
    </q-page-container>

    <div class="bg-grey-10 text-white">
      <div class="column items-center q-pa-lg">
        <div class="row q-gutter-md q-mb-md">
          <q-btn flat size="sm" :label="$t('landing.backToHome')" to="/" />
          <q-btn flat size="sm" :label="$t('app.pricingTitle')" to="/pricing" />
          <q-btn flat size="sm" :label="$t('landing.privacy')" to="/privacy" />
          <q-btn flat size="sm" :label="$t('landing.terms')" to="/terms" />
          <q-btn flat size="sm" :label="$t('landing.contacts')" to="/contacts" />
        </div>
        <div class="text-caption text-grey-5">
          © {{ new Date().getFullYear() }} BP Tracker. {{ $t('landing.allRightsReserved') }}
        </div>
      </div>
    </div>
  </q-layout>
</template>

<script setup>
</script>
