<template>
  <q-page padding class="flex justify-center">
    <div style="max-width: 800px; width: 100%;">
      <h1 class="text-h3">{{ $t('landing.contactsTitle') }}</h1>
      <p class="text-h6 q-mt-md">{{ $t('landing.contactsSubtitle') }}</p>
      
      <q-card flat bordered class="q-mt-xl bg-grey-1">
        <q-card-section>
          <div class="row items-center q-mb-md">
            <q-icon name="support_agent" size="2em" color="primary" class="q-mr-sm" />
            <div class="text-h6">{{ $t('landing.supportTitle') }}</div>
          </div>
          <p>{{ $t('landing.supportDesc') }}</p>
          <q-btn outline color="primary" :label="$t('app.profileData')" to="/app/user" />
        </q-card-section>
      </q-card>

      <div class="q-mt-xl">
        <q-btn color="primary" :label="$t('landing.backToHome')" to="/" />
      </div>
    </div>
  </q-page>
</template>

<script setup>
</script>
