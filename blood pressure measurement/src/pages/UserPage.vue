<template>
  <q-page padding>
    <div class="row q-col-gutter-md">
      <div class="col-12 col-md-6">
        <q-card>
          <q-card-section>
            <div class="text-h6">{{ $t('app.manageProfiles') }}</div>
            <div class="text-subtitle2">{{ $t('app.selectOrCreateProfile') }}</div>
          </q-card-section>

          <q-card-section>
            <q-select v-model="activeUserId" :options="userOptions" :label="$t('app.activeProfile')" emit-value
              map-options @update:model-value="onUserChange" outlined />
          </q-card-section>

          <q-card-actions align="right">
            <q-btn color="primary" :label="$t('app.createNewProfile')" @click="showCreateForm = true" />
          </q-card-actions>
        </q-card>

        <q-card class="q-mt-md" v-if="activeUser && activeUser.accountLimits">
          <q-card-section>
            <div class="text-h6">{{ $t('app.yourPlan') }}: <span class="text-uppercase text-primary">{{
              activeUser.accountLimits.role }}</span></div>
            <div class="text-subtitle2 text-grey-8">
              {{ $t('app.dailyQuota') }}: {{ activeUser.accountLimits.max_daily_syncs }}<br>
              {{ $t('app.syncedToday', { count: measurementStore.syncedTodayCount }) }}<br>
              {{ $t('app.totalQuota') }}: {{ activeUser.accountLimits.max_total_records }}
            </div>
            <div class="q-mt-md bg-grey-2 q-pa-sm rounded-borders">
              <div class="text-caption text-grey-6">{{ $t('app.supportId') }}:</div>
              <div class="row items-center cursor-pointer" @click="copySupportId">
                <div class="col text-caption font-mono text-grey-8" style="word-break: break-all;">{{ activeUser.cloudId
                  }}</div>
                <div class="col-auto"><q-icon name="content_copy" class="q-ml-sm" size="xs" color="primary" /></div>
              </div>
              <div class="q-mt-sm">
                <q-btn outline size="sm" color="primary" icon="chat" :label="$t('app.contactSupport')"
                  @click="$router.push('/app/support')" />
              </div>
            </div>
          </q-card-section>
          <q-card-actions>
            <q-btn outline color="primary" :label="$t('app.learnAboutPlans')" to="/pricing" />
          </q-card-actions>
        </q-card>

        <q-card v-if="activeUser" class="q-mt-md">
          <q-card-section>
            <div class="text-h6">{{ $t('app.profileData') }}</div>
          </q-card-section>

          <q-card-section>
            <q-form @submit="saveActiveUser">
              <q-input v-model="editForm.name" :label="$t('app.fio')" outlined class="q-mb-md" />
              <q-input v-model="editForm.dob" :label="$t('app.dob')" type="date" outlined class="q-mb-md" />

              <q-input v-model="editForm.passphrase" :label="$t('app.passphraseField')"
                :type="showPassphrase ? 'text' : 'password'" outlined readonly class="q-mb-md"
                :hint="$t('app.passphraseHint')">
                <template v-slot:append>
                  <q-icon :name="showPassphrase ? 'visibility_off' : 'visibility'" class="cursor-pointer q-mr-sm"
                    @click="showPassphrase = !showPassphrase" />
                  <q-icon name="qr_code" class="cursor-pointer" @click="showQrModal = true"
                    :title="$t('app.qrCodePhrase')" />
                </template>
              </q-input>

              <q-btn flat color="warning" icon="vpn_key" :label="$t('app.changePassphrase')" class="q-mb-md full-width"
                @click="initiatePassphraseChange" />

              <div class="row justify-between items-center">
                <div>
                  <q-btn outline color="primary" icon="sync" :label="$t('app.syncButton')" @click="syncData" />
                </div>
                <q-btn color="primary" type="submit" :label="$t('app.saveChanges')" />
              </div>
            </q-form>
          </q-card-section>
        </q-card>

        <!-- Sync Settings Card -->
        <q-card v-if="activeUser" class="q-mt-md">
          <q-expansion-item
            icon="sync"
            :label="$t('app.syncSettingsTitle')"
            header-class="text-h6"
          >
            <q-card-section>
              <div class="q-mb-md">
                <q-checkbox 
                  v-model="editForm.replaceOldestOnLimit" 
                  :label="$t('app.replaceOldestOnLimitLabel')" 
                />
              </div>

              <div class="row q-col-gutter-sm q-mb-md">
                <div class="col-12 text-subtitle2">{{ $t('app.syncFilterLabel') }}:</div>
                <div class="col-6">
                  <q-input v-model="editForm.syncFilterStart" type="date" :label="$t('app.startDate')" outlined dense clearable />
                </div>
                <div class="col-6">
                  <q-input v-model="editForm.syncFilterEnd" type="date" :label="$t('app.endDate')" outlined dense clearable />
                </div>
              </div>

              <q-separator class="q-my-md" />

              <div class="text-subtitle2 q-mb-sm">{{ $t('app.emergencyActions') }}:</div>
              
              <div class="row q-col-gutter-sm">
                <div class="col-12 col-sm-6">
                  <q-btn outline color="warning" class="full-width" @click="showDeleteRangeModal = true" :label="$t('app.deleteRangeServer')" />
                </div>
                <div class="col-12 col-sm-6">
                  <q-btn color="negative" class="full-width" @click="confirmClearCloud" :label="$t('app.clearCloud')" />
                </div>
              </div>
            </q-card-section>
          </q-expansion-item>
        </q-card>
      </div>
    </div>

    <!-- Delete Range Dialog -->
    <q-dialog v-model="showDeleteRangeModal">
      <q-card style="min-width: 320px">
        <q-card-section>
          <div class="text-h6">{{ $t('app.deleteRangeServer') }}</div>
        </q-card-section>
        <q-card-section class="q-pt-none">
          <div class="row q-col-gutter-md">
            <div class="col-6">
              <q-input v-model="deleteRangeForm.start" type="date" :label="$t('app.startDate')" outlined dense />
            </div>
            <div class="col-6">
              <q-input v-model="deleteRangeForm.end" type="date" :label="$t('app.endDate')" outlined dense />
            </div>
          </div>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat :label="$t('app.cancel')" v-close-popup />
          <q-btn color="warning" @click="deleteRangeOnServer" :label="$t('app.delete') || 'Удалить'" />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Create User Dialog -->
    <q-dialog v-model="showCreateForm">
      <q-card style="min-width: 350px">
        <q-card-section>
          <div class="text-h6">{{ $t('app.newProfile') }}</div>
        </q-card-section>

        <q-card-section class="q-pt-none">
          <q-form @submit="createNewUser">
            <q-input v-model="createForm.name" :label="$t('app.fioLabel')" outlined class="q-mb-md" required />
            <q-input v-model="createForm.dob" :label="$t('app.dob')" type="date" outlined class="q-mb-md" />

            <q-input v-model="createForm.passphrase" :label="$t('app.passphraseField')"
              :type="showPassphrase ? 'text' : 'password'" outlined class="q-mb-md" required>
              <template v-slot:append>
                <q-icon :name="showPassphrase ? 'visibility_off' : 'visibility'" class="cursor-pointer q-mr-sm"
                  @click="showPassphrase = !showPassphrase" />
                <q-icon name="qr_code_scanner" class="cursor-pointer q-mr-sm" @click="showScanModal = true"
                  :title="$t('app.scanQrTitle')" />
                <q-icon name="autorenew" class="cursor-pointer" @click="createForm.passphrase = generatePassphrase()" />
              </template>
            </q-input>

            <div class="row justify-end q-mt-md">
              <q-btn flat :label="$t('app.cancel')" v-close-popup />
              <q-btn color="primary" type="submit" :label="$t('app.create')" />
            </div>
          </q-form>
        </q-card-section>
      </q-card>
    </q-dialog>

    <!-- QR Code Modal -->
    <q-dialog v-model="showQrModal">
      <q-card style="min-width: 300px" class="text-center">
        <q-card-section>
          <div class="text-h6">{{ $t('app.qrCodePhrase') }}</div>
          <p class="text-caption">{{ $t('app.scanQrDesc') }}</p>
        </q-card-section>
        <q-card-section class="flex flex-center">
          <qrcode-vue :value="editForm.passphrase" :size="200" level="H" v-if="editForm.passphrase" />
        </q-card-section>
        <q-card-actions align="center">
          <q-btn flat :label="$t('app.copyPhrase')" color="primary" @click="copyPassphrase" />
          <q-btn flat :label="$t('app.close')" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Scan Modal -->
    <q-dialog v-model="showScanModal">
      <q-card style="min-width: 300px">
        <q-card-section>
          <div class="text-h6">{{ $t('app.scanQrTitle') }}</div>
        </q-card-section>
        <q-card-section>
          <qrcode-stream @detect="onDecode" />
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat :label="$t('app.cancel')" v-close-popup />
        </q-card-actions>
      </q-card>
    </q-dialog>

    <!-- Change Phrase Dialog -->
    <q-dialog v-model="showChangePhraseDialog" persistent>
      <q-card style="min-width: 350px">
        <q-card-section class="bg-warning text-white">
          <div class="text-h6">{{ $t('app.warningChangePhrase') }}</div>
        </q-card-section>
        <q-card-section class="q-pt-md">
          <p>{{ $t('app.phraseChangeP1') }}</p>
          <p v-html="$t('app.phraseChangeP2')"></p>
          <p class="text-negative text-bold">{{ $t('app.phraseChangeP3') }}</p>
          <p>{{ $t('app.phraseChangeP4') }}</p>
        </q-card-section>
        <q-card-actions align="right">
          <q-btn flat :label="$t('app.cancel')" v-close-popup />
          <q-btn color="warning" :label="$t('app.yesChangePhrase')" @click="confirmPassphraseChange" />
        </q-card-actions>
      </q-card>
    </q-dialog>

  </q-page>
</template>

<script setup>
import { ref, computed, watch, onMounted } from 'vue'
import { useUserStore } from 'stores/user-store'
import { useMeasurementStore } from 'stores/measurement-store'
import { useQuasar, copyToClipboard } from 'quasar'
import QrcodeVue from 'qrcode.vue'
import { QrcodeStream } from 'vue-qrcode-reader'
import CryptoJS from 'crypto-js'
import { useI18n } from 'vue-i18n'
import { useRouter } from 'vue-router'
import axios from 'axios'

const { t, locale } = useI18n({ useScope: 'global' })
const $q = useQuasar()
const router = useRouter()
const userStore = useUserStore()
const measurementStore = useMeasurementStore()

const activeUserId = ref(userStore.activeUserId)
const showCreateForm = ref(false)

const createForm = ref({
  name: '',
  dob: '',
  passphrase: '',
  replaceOldestOnLimit: false,
  syncFilterStart: '',
  syncFilterEnd: ''
})

const editForm = ref({
  name: '',
  dob: '',
  passphrase: '',
  replaceOldestOnLimit: false,
  syncFilterStart: '',
  syncFilterEnd: ''
})

const showPassphrase = ref(false)
const showQrModal = ref(false)
const showScanModal = ref(false)
const showChangePhraseDialog = ref(false)
const showDeleteRangeModal = ref(false)

const deleteRangeForm = ref({
  start: '',
  end: ''
})

const deleteRangeOnServer = async () => {
  if (!deleteRangeForm.value.start || !deleteRangeForm.value.end) {
    $q.notify({ type: 'warning', message: t('app.selectDateRangeWarning') })
    return
  }
  try {
    $q.loading.show()
    const res = await axios.post(`/api/sync_records/${activeUser.value.cloudId}/delete_range`, {
      start_date: new Date(deleteRangeForm.value.start).toISOString(),
      end_date: new Date(deleteRangeForm.value.end).toISOString()
    })
    $q.notify({ type: 'positive', message: t('app.deletedRangeSuccess', { count: res.data.updated_count }) })
    showDeleteRangeModal.value = false
    await measurementStore.syncWithServer()
  } catch (e) {
    $q.notify({ type: 'negative', message: t('app.deleteRangeError') })
  } finally {
    $q.loading.hide()
  }
}

const confirmClearCloud = () => {
  $q.dialog({
    title: t('app.clearCloudConfirmTitle'),
    message: t('app.clearCloudConfirmMessage'),
    ok: { label: t('app.delete'), color: 'warning' },
    cancel: { label: t('app.cancel'), color: 'primary', flat: true },
    persistent: true
  }).onOk(async () => {
    try {
      $q.loading.show()
      const res = await axios.post(`/api/sync_records/${activeUser.value.cloudId}/clear_all`)
      $q.notify({ type: 'positive', message: t('app.clearCloudSuccess', { count: res.data.updated_count }) })
      await measurementStore.syncWithServer()
    } catch (e) {
      $q.notify({ type: 'negative', message: t('app.clearCloudError') })
    } finally {
      $q.loading.hide()
    }
  })
}

const WORDS = {
  ru: [
    'яблоко', 'кот', 'дерево', 'машина', 'солнце', 'книга', 'река', 'гора', 'ветер', 'вода',
    'песок', 'небо', 'лес', 'поле', 'трава', 'звезда', 'птица', 'рыба', 'медведь', 'дом',
    'стол', 'стул', 'окно', 'дверь', 'ключ', 'море', 'луна', 'цветок', 'лист', 'гриб',
    'дождь', 'снег', 'зима', 'лето', 'осень', 'весна', 'огонь', 'земля', 'камень', 'лодка',
    'мост', 'дорога', 'город', 'стена', 'чашка', 'ложка', 'вилка', 'тарелка', 'хлеб', 'молоко',
    'сыр', 'рыбак', 'отель', 'сад', 'парк', 'озеро', 'берег', 'утро', 'день', 'вечер',
    'ночь', 'время', 'друг', 'песня', 'игра', 'мяч', 'ручка', 'карандаш', 'бумага', 'письмо',
    'школа', 'класс', 'парта', 'доска', 'звонок', 'карта', 'сумка', 'часы', 'зонт', 'шляпа',
    'пальто', 'шарф', 'сапог', 'туфля', 'корабль', 'остров', 'облако', 'гром', 'молния', 'радуга',
    'перо', 'крыло', 'хвост', 'зверь', 'слон', 'тигр', 'лев', 'волк', 'лиса', 'заяц'
  ],
  ua: [
    'яблуко', 'кіт', 'дерево', 'машина', 'сонце', 'книга', 'річка', 'гора', 'вітер', 'вода',
    'пісок', 'небо', 'ліс', 'поле', 'трава', 'зірка', 'птах', 'риба', 'ведмідь', 'будинок',
    'стіл', 'стілець', 'вікно', 'двері', 'ключ', 'море', 'місяць', 'квітка', 'листок', 'гриб',
    'дощ', 'сніг', 'зима', 'літо', 'осінь', 'весна', 'вогонь', 'земля', 'камінь', 'човен',
    'міст', 'дорога', 'місто', 'стіна', 'чашка', 'ложка', 'виделка', 'тарілка', 'хліб', 'молоко',
    'сир', 'рибалка', 'готель', 'сад', 'парк', 'озеро', 'берег', 'ранок', 'день', 'вечір',
    'ніч', 'час', 'друг', 'пісня', 'гра', 'іграшка', 'ручка', 'олівець', 'папір', 'лист',
    'школа', 'клас', 'парта', 'дошка', 'дзвоник', 'карта', 'сумка', 'годинник', 'парасолька', 'капелюх',
    'пальто', 'шарф', 'чобіт', 'черевик', 'корабель', 'острів', 'хмара', 'грім', 'блискавка', 'веселка',
    'перо', 'крило', 'хвост', 'звір', 'слон', 'тигр', 'лев', 'вовк', 'лисиця', 'заєць'
  ],
  en: [
    'apple', 'cat', 'tree', 'car', 'sun', 'book', 'river', 'mountain', 'wind', 'water',
    'sand', 'sky', 'forest', 'field', 'grass', 'star', 'bird', 'fish', 'bear', 'house',
    'table', 'chair', 'window', 'door', 'key', 'sea', 'moon', 'flower', 'leaf', 'mushroom',
    'rain', 'snow', 'winter', 'summer', 'autumn', 'spring', 'fire', 'earth', 'stone', 'boat',
    'bridge', 'road', 'city', 'wall', 'cup', 'spoon', 'fork', 'plate', 'bread', 'milk',
    'cheese', 'fisher', 'hotel', 'garden', 'park', 'lake', 'shore', 'morning', 'day', 'evening',
    'night', 'time', 'friend', 'song', 'game', 'ball', 'pen', 'pencil', 'paper', 'letter',
    'school', 'class', 'desk', 'board', 'bell', 'map', 'bag', 'clock', 'umbrella', 'hat',
    'coat', 'scarf', 'boot', 'shoe', 'ship', 'island', 'cloud', 'thunder', 'lightning', 'rainbow',
    'feather', 'wing', 'tail', 'animal', 'elephant', 'tiger', 'lion', 'wolf', 'fox', 'hare'
  ]
}

const generatePassphrase = () => {
  const currentLocale = locale.value || 'ua'
  const wordsList = WORDS[currentLocale] || WORDS['en'] || WORDS['ua']
  let phrase = []
  for (let i = 0; i < 6; i++) {
    phrase.push(wordsList[Math.floor(Math.random() * wordsList.length)])
  }
  return phrase.join('-')
}

const deriveKeys = (phrase) => {
  const hash = CryptoJS.SHA256(phrase || '').toString()
  return {
    cloudId: hash.substring(0, 16),
    encryptionSalt: hash
  }
}

const onDecode = (detectedCodes) => {
  if (detectedCodes.length > 0) {
    const code = detectedCodes[0].rawValue
    if (showCreateForm.value) {
      createForm.value.passphrase = code
    } else {
      editForm.value.passphrase = code
    }
    showScanModal.value = false
    $q.notify({ type: 'positive', message: t('app.qrScanned') })
  }
}

const copyPassphrase = async () => {
  try {
    await copyToClipboard(editForm.value.passphrase)
    $q.notify({ type: 'positive', message: t('app.phraseCopied') })
  } catch (e) {
    $q.notify({ type: 'negative', message: t('app.copyFailed') })
  }
}

const activeUser = computed(() => userStore.activeUser)

const userOptions = computed(() => {
  return userStore.users.map(u => ({ label: u.name, value: u.id }))
})

const populateEditForm = () => {
  if (activeUser.value) {
    editForm.value = { ...activeUser.value }
  }
}

watch(showCreateForm, (val) => {
  if (val && !createForm.value.passphrase) {
    createForm.value.passphrase = generatePassphrase()
  }
})

watch(locale, () => {
  if (showCreateForm.value) {
    createForm.value.passphrase = generatePassphrase()
  }
})

watch(activeUser, () => {
  populateEditForm()
})

onMounted(() => {
  populateEditForm()
})

const onUserChange = (val) => {
  userStore.setActiveUser(val)
}

const createNewUser = () => {
  const keys = deriveKeys(createForm.value.passphrase)
  userStore.addUser({
    ...createForm.value,
    cloudId: keys.cloudId,
    encryptionSalt: keys.encryptionSalt
  })
  showCreateForm.value = false
  createForm.value = { name: '', dob: '', passphrase: '' }
  activeUserId.value = userStore.activeUserId
  $q.notify({ type: 'positive', message: t('app.profileCreated') })
}

const copySupportId = () => {
  if (activeUser.value && activeUser.value.cloudId) {
    copyToClipboard(activeUser.value.cloudId)
      .then(() => {
        $q.notify({ type: 'positive', message: t('app.supportIdCopied') })
      })
      .catch(() => {
        $q.notify({ type: 'negative', message: t('app.copyFailed') })
      })
  }
}

const saveActiveUser = () => {
  if (activeUser.value) {
    const keys = deriveKeys(editForm.value.passphrase)
    userStore.updateUser(activeUser.value.id, {
      ...editForm.value,
      cloudId: keys.cloudId,
      encryptionSalt: keys.encryptionSalt
    })
    $q.notify({ type: 'positive', message: t('app.profileUpdated') })
  }
}

const syncData = async () => {
  if (!activeUser.value.cloudId || !activeUser.value.encryptionSalt) {
    $q.notify({ type: 'warning', message: t('app.fillKeysWarning') })
    return
  }

  try {
    $q.loading.show({ message: t('app.syncing') })
    await measurementStore.syncWithServer()
    $q.notify({ type: 'positive', message: t('app.syncSuccess') })
  } catch (e) {
    if (e.error && e.error.includes('banned')) {
      const reason = e.ban_reason || t('landing.banReason') + ' - ' + t('app.notSpecified');
      const until = e.banned_until ? new Date(e.banned_until).toLocaleString() : t('app.permanently');
      $q.notify({
        type: 'negative',
        timeout: 10000,
        multiLine: true,
        message: `${t('landing.bannedMessage')}\n${t('landing.banReason')}: ${reason}\n${t('landing.bannedUntil')}: ${until}`,
        actions: [
          { label: t('app.supportChat'), color: 'white', handler: () => { router.push('/app/support') } }
        ]
      })
    } else {
      $q.notify({ type: 'negative', message: t('app.syncError') })
    }
  } finally {
    $q.loading.hide()
  }
}

const initiatePassphraseChange = async () => {
  if (!activeUser.value.passphrase) return

  try {
    $q.loading.show({ message: t('app.checkingServer') })
    await measurementStore.syncWithServer()
    $q.loading.hide()
    showChangePhraseDialog.value = true
  } catch (e) {
    $q.loading.hide()
    $q.notify({ type: 'negative', message: t('app.serverUnavailable') })
  }
}

const confirmPassphraseChange = async () => {
  showChangePhraseDialog.value = false

  const newPhrase = generatePassphrase()
  const keys = deriveKeys(newPhrase)

  // 1. Update user store immediately
  userStore.updateUser(activeUser.value.id, {
    ...activeUser.value,
    passphrase: newPhrase,
    cloudId: keys.cloudId,
    encryptionSalt: keys.encryptionSalt,
    lastSync: '2000-01-01T00:00:00.000Z'
  })

  // 2. Update edit form UI
  editForm.value.passphrase = newPhrase

  // 3. Mark all measurements as dirty so they re-push
  measurementStore.markAllAsDirty(activeUser.value.id)

  // 4. Force sync to the new cloud slot
  await syncData()

  $q.notify({ type: 'positive', message: t('app.phraseChanged') })
}

</script>
