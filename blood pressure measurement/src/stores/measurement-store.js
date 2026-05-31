import { defineStore } from 'pinia'
import { useUserStore } from './user-store'
import CryptoJS from 'crypto-js'
import axios from 'axios'

const generateUUID = () => {
  if (typeof crypto !== 'undefined' && crypto.randomUUID) {
    return crypto.randomUUID()
  }
  return Date.now().toString() + '-' + Math.random().toString(36).substring(2, 9)
}

export const useMeasurementStore = defineStore('measurement', {
  state: () => ({
    // measurements keyed by userId
    // { userId: [ { id, sys, dia, pulse, date, note, isSynced, syncEnabled, syncError }, ... ] }
    userMeasurements: {},
    isSyncing: false,
    syncProgress: { current: 0, total: 0 }
  }),
  getters: {
    activeUserMeasurements: (state) => {
      const userStore = useUserStore()
      if (!userStore.activeUserId) return []
      return (state.userMeasurements[userStore.activeUserId] || []).filter(m => !m.isDeleted)
    },
    syncedTodayCount: (state) => {
      const userStore = useUserStore()
      if (!userStore.activeUserId) return 0
      const today = new Date().toISOString().substring(0, 10)
      return (state.userMeasurements[userStore.activeUserId] || []).filter(m => 
        !m.isDeleted && m.syncEnabled !== false && m.date.startsWith(today)
      ).length
    }
  },
  actions: {
    deduplicateMeasurements(userId) {
      if (!this.userMeasurements[userId]) return
      
      const unique = {}
      const records = this.userMeasurements[userId]
      
      // Sort by updatedAt ascending so that the latest one overwrites older ones in our map
      const sorted = [...records].sort((a, b) => {
        const da = a.updatedAt ? new Date(a.updatedAt).getTime() : 0
        const db = b.updatedAt ? new Date(b.updatedAt).getTime() : 0
        return da - db
      })
      
      sorted.forEach(m => {
        const key = String(m.id)
        unique[key] = m
      })
      
      this.userMeasurements[userId] = Object.values(unique)
    },
    addMeasurement(measurement, explicitSync = true) {
      const userStore = useUserStore()
      const userId = userStore.activeUserId
      if (!userId) throw new Error('No active user selected')
        
      if (!this.userMeasurements[userId]) {
        this.userMeasurements[userId] = []
      }
      
      this.deduplicateMeasurements(userId)
      
      const datePrefix = measurement.date.substring(0, 10)
      const countSyncedToday = this.userMeasurements[userId].filter(m => !m.isDeleted && m.syncEnabled !== false && m.date.startsWith(datePrefix)).length
      
      const activeUser = userStore.users.find(u => u.id === userId)
      const limit = activeUser?.accountLimits?.max_daily_syncs || 5
      
      const syncEnabled = explicitSync ? (countSyncedToday < limit) : false
      const syncError = syncEnabled ? null : (explicitSync ? 'daily_limit' : null)
      
      this.userMeasurements[userId].push({
        id: generateUUID(),
        ...measurement,
        syncEnabled,
        syncError,
        updatedAt: new Date().toISOString(),
        isDeleted: false,
        isSynced: false
      })
    },
    updateMeasurement(id, newData) {
      const userStore = useUserStore()
      const userId = userStore.activeUserId
      if (!userId || !this.userMeasurements[userId]) return
      
      this.deduplicateMeasurements(userId)
      
      const index = this.userMeasurements[userId].findIndex(m => String(m.id) === String(id))
      if (index !== -1) {
        this.userMeasurements[userId][index] = {
          ...this.userMeasurements[userId][index],
          ...newData,
          updatedAt: new Date().toISOString(),
          isSynced: false
        }
      }
    },
    deleteMeasurement(id) {
      const userStore = useUserStore()
      const userId = userStore.activeUserId
      if (!userId || !this.userMeasurements[userId]) return
      
      this.deduplicateMeasurements(userId)
      
      const index = this.userMeasurements[userId].findIndex(m => String(m.id) === String(id))
      if (index !== -1) {
        this.userMeasurements[userId][index].isDeleted = true
        this.userMeasurements[userId][index].updatedAt = new Date().toISOString()
        this.userMeasurements[userId][index].isSynced = false
      }
    },
    markAllAsDirty(userId) {
      if (!this.userMeasurements[userId]) return
      this.deduplicateMeasurements(userId)
      this.userMeasurements[userId].forEach(m => {
        m.isSynced = false
        m.updatedAt = new Date().toISOString()
      })
    },
    async syncWithServer(overwriteOldestOverride = null) {
      const userStore = useUserStore()
      const activeUser = userStore.activeUser
      if (!activeUser || !activeUser.cloudId || !activeUser.encryptionSalt) throw new Error('Cannot sync without active user, cloud ID and salt')
      
      const lastSyncDate = activeUser.lastSync || '2000-01-01 00:00:00'
      const userId = activeUser.id
      if (!this.userMeasurements[userId]) {
        this.userMeasurements[userId] = []
      }
      
      this.deduplicateMeasurements(userId)
      this.isSyncing = true
      this.syncProgress = { current: 0, total: 0 }
      
      try {
        // 1. PULL
        const response = await axios.get(`/api/sync_records/${activeUser.cloudId}?last_sync=${lastSyncDate}`)
        const serverRecords = response.data.records || []
        const serverTime = response.data.server_time
        
        serverRecords.forEach(rec => {
          try {
            const bytes = CryptoJS.AES.decrypt(rec.encrypted_payload, activeUser.encryptionSalt)
            const decryptedData = JSON.parse(bytes.toString(CryptoJS.enc.Utf8))
            
            const existingIndex = this.userMeasurements[userId].findIndex(m => String(m.id) === String(rec.id))
            
            if (rec.is_deleted) {
              if (existingIndex !== -1) {
                this.userMeasurements[userId][existingIndex].isDeleted = true
                this.userMeasurements[userId][existingIndex].updatedAt = rec.client_updated_at
                this.userMeasurements[userId][existingIndex].isSynced = true
              } else {
                this.userMeasurements[userId].push({ id: rec.id, isDeleted: true, updatedAt: rec.client_updated_at, isSynced: true })
              }
            } else {
              if (existingIndex !== -1) {
                if (this.userMeasurements[userId][existingIndex].updatedAt < rec.client_updated_at) {
                  this.userMeasurements[userId][existingIndex] = { ...decryptedData, updatedAt: rec.client_updated_at, isSynced: true }
                }
              } else {
                this.userMeasurements[userId].push({ ...decryptedData, updatedAt: rec.client_updated_at, isSynced: true })
              }
            }
          } catch (e) {
            console.error('Failed to decrypt record', rec.id)
          }
        })
        
        // Self-healing check: if the server says it has fewer active records than the client thinks are synced,
        // it means the server DB was cleared or lost data.
        const totalCloudRecords = (response.data.account && response.data.account.total_cloud_records) !== undefined 
          ? response.data.account.total_cloud_records 
          : null
        
        if (totalCloudRecords !== null) {
          const localSyncedActiveCount = this.userMeasurements[userId].filter(m => m.isSynced && !m.isDeleted).length
          if (localSyncedActiveCount > totalCloudRecords) {
            console.warn(`Data discrepancy detected. Local synced active records: ${localSyncedActiveCount}, server has: ${totalCloudRecords}. Resetting sync status for all local records to self-heal.`)
            this.userMeasurements[userId].forEach(m => {
              m.isSynced = false
            })
            // Reset lastSync date in user profile
            userStore.updateUser(userId, { lastSync: null })
          }
        }
        
        // 2. PUSH
        const overwriteOldest = overwriteOldestOverride !== null ? overwriteOldestOverride : (activeUser.replaceOldestOnLimit || false)
        
        let localRecordsToPush = this.userMeasurements[userId].filter(m => 
          (!m.isSynced || !m.updatedAt || m.updatedAt > lastSyncDate) && 
          m.syncEnabled !== false
        )
        
        // Apply date range filters if set
        if (activeUser.syncFilterStart) {
          localRecordsToPush = localRecordsToPush.filter(m => m.date >= activeUser.syncFilterStart)
        }
        if (activeUser.syncFilterEnd) {
          localRecordsToPush = localRecordsToPush.filter(m => m.date <= activeUser.syncFilterEnd)
        }

        const maxPayloadChunk = response.data.account.max_payload_chunk || 1000
        
        // Chunk records
        const chunks = []
        for (let i = 0; i < localRecordsToPush.length; i += maxPayloadChunk) {
          chunks.push(localRecordsToPush.slice(i, i + maxPayloadChunk))
        }
        
        this.syncProgress.total = chunks.length
        this.syncProgress.current = 0
        
        let accountLimits = response.data.account
        
        for (const chunk of chunks) {
          const encryptedPush = chunk.map(m => {
            const payloadObj = { ...m }
            delete payloadObj.isSynced
            delete payloadObj.syncEnabled
            delete payloadObj.syncError
            
            if (!m.updatedAt) {
              m.updatedAt = new Date().toISOString()
            }
            
            return {
              id: m.id,
              encrypted_payload: CryptoJS.AES.encrypt(JSON.stringify(payloadObj), activeUser.encryptionSalt).toString(),
              client_updated_at: m.updatedAt,
              is_deleted: m.isDeleted || false
            }
          })
          
          const pushResponse = await axios.post(`/api/sync_records/${activeUser.cloudId}`, {
            records: encryptedPush,
            overwrite_oldest: overwriteOldest
          })
          
          if (pushResponse.data.account) {
            accountLimits = pushResponse.data.account
          }
          
          const savedIds = pushResponse.data.saved_ids || []
          const skippedIds = pushResponse.data.skipped_ids || []
          
          chunk.forEach(m => {
            if (savedIds.includes(m.id)) {
              m.isSynced = true
              m.syncError = null
            } else if (skippedIds.includes(m.id)) {
              m.isSynced = false
              m.syncError = 'limit_exceeded'
            }
          })
          
          this.syncProgress.current++
        }
        
        this.deduplicateMeasurements(userId)
        
        userStore.updateUser(userId, { 
          accountLimits,
          lastSync: serverTime 
        })
        userStore.isServerOffline = false
        this.isSyncing = false
        
        return true
      } catch (e) {
        this.isSyncing = false
        console.error('Sync failed', e)
        userStore.isServerOffline = true
        if (e.response && e.response.status === 403 && e.response.data.error) {
          throw e.response.data
        }
        throw new Error('Failed to sync with backend')
      }
    },
    clearLocalMeasurements() {
      const userStore = useUserStore()
      const userId = userStore.activeUserId
      if (userId) {
        this.userMeasurements[userId] = []
      }
    }
  },
  persist: true
})
