<template>
  <q-page padding class="column" style="height: 100vh;">
    <div class="row items-center q-mb-md">
      <div class="text-h6">{{ $t('app.supportChat') }}</div>
    </div>

    <q-card class="col column bg-grey-2" style="flex: 1; display: flex; flex-direction: column;">
      <q-card-section class="col overflow-auto q-pa-md" style="flex: 1;">
        <div v-if="!activeUser" class="text-center text-grey-6 q-mt-xl">
           {{ $t('app.noProfileSelected') }}
        </div>
        <div v-else-if="loadingMessages" class="text-center q-pa-md"><q-spinner color="primary" size="2em" /></div>
        <div v-else class="q-px-sm">
          <q-chat-message
            v-for="msg in supportMessages"
            :key="msg.created_at"
            :text="[msg.message]"
            :sent="msg.sender_role === 'user'"
            :bg-color="msg.sender_role === 'user' ? 'primary' : 'grey-4'"
            :text-color="msg.sender_role === 'user' ? 'white' : 'black'"
            :stamp="formatChatDate(msg.created_at)"
          />
          <div v-if="supportMessages.length === 0" class="text-center text-grey-6 q-mt-xl">
            {{ $t('app.noMessagesYet') }}<br>
            <span class="text-caption">{{ $t('app.supportLimitWarning', { limit: dailyLimit }) }}</span>
          </div>
        </div>
      </q-card-section>

      <q-separator />

      <q-card-section class="q-pa-sm bg-white" v-if="activeUser">
        <div class="text-caption text-negative q-mb-xs text-center">
          <q-icon name="warning" /> {{ $t('app.chatSecurityWarning') }}
        </div>
        <div class="text-caption text-grey-7 q-mb-xs text-center">
          {{ $t('app.dailyMessageLimitInfo', { current: messagesToday, limit: dailyLimit }) }}
        </div>
        <q-form @submit="sendSupportMessage" class="row q-col-gutter-sm items-end">
          <div class="col">
            <q-input 
              v-model="newMessage" 
              type="textarea" 
              rows="2" 
              outlined 
              dense 
              autogrow 
              :placeholder="$t('app.typeMessage')" 
              maxlength="1000" 
              counter 
            />
          </div>
          <div class="col-auto q-pb-sm">
            <q-btn color="primary" round icon="send" type="submit" :disable="!newMessage.trim() || sendingMessage" :loading="sendingMessage" />
          </div>
        </q-form>
      </q-card-section>
    </q-card>
  </q-page>
</template>

<script setup>
import { ref, onMounted, onUnmounted, computed } from 'vue'
import { useUserStore } from 'stores/user-store'
import { useI18n } from 'vue-i18n'
import { format } from 'date-fns'
import { useQuasar } from 'quasar'
import axios from 'axios'

const { t } = useI18n()
const $q = useQuasar()
const userStore = useUserStore()
const activeUser = computed(() => userStore.activeUser)

const supportMessages = ref([])
const loadingMessages = ref(false)
const sendingMessage = ref(false)
const newMessage = ref('')

const dailyLimit = ref(10)
const messagesToday = ref(0)

let pollingInterval = null

const formatChatDate = (dateString) => {
  if (!dateString) return ''
  return format(new Date(dateString), 'dd.MM.yy HH:mm')
}

const fetchMessages = async () => {
  if (!activeUser.value || !activeUser.value.cloudId) return
  loadingMessages.value = true
  try {
    const res = await axios.post('/api/support/messages', { cloud_id: activeUser.value.cloudId })
    supportMessages.value = res.data
    userStore.hasUnreadMessages = false

    if (res.headers) {
      if (res.headers['x-daily-message-limit']) {
        dailyLimit.value = parseInt(res.headers['x-daily-message-limit'])
      }
      if (res.headers['x-messages-today']) {
        messagesToday.value = parseInt(res.headers['x-messages-today'])
      }
    }
  } catch (e) {
    console.error(e)
  } finally {
    loadingMessages.value = false
  }
}

const sendSupportMessage = async () => {
  if (!newMessage.value.trim() || !activeUser.value || !activeUser.value.cloudId) return
  sendingMessage.value = true
  try {
    const res = await axios.post('/api/support/send', {
      cloud_id: activeUser.value.cloudId,
      message: newMessage.value.trim()
    })
    supportMessages.value.push(res.data)
    newMessage.value = ''
    messagesToday.value++
  } catch (e) {
    if (e.response && e.response.status === 429) {
      $q.notify({ type: 'negative', message: t('app.messageLimitReached', { limit: dailyLimit.value }) })
    } else {
      $q.notify({ type: 'negative', message: t('app.sendError') })
    }
  } finally {
    sendingMessage.value = false
  }
}

const pollMessages = async () => {
  if (!activeUser.value || !activeUser.value.cloudId) return
  try {
    const res = await axios.post('/api/support/unread', { cloud_id: activeUser.value.cloudId })
    if (res.data.unread > 0) {
      await fetchMessages()
    }
  } catch (e) {
    // ignore
  }
}

onMounted(() => {
  fetchMessages()
  pollingInterval = setInterval(pollMessages, 10000)
})

onUnmounted(() => {
  if (pollingInterval) clearInterval(pollingInterval)
})
</script>
