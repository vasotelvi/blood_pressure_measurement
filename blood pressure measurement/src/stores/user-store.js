import { defineStore } from 'pinia'

const generateUUID = () => {
  if (typeof crypto !== 'undefined' && crypto.randomUUID) {
    return crypto.randomUUID()
  }
  return Date.now().toString() + '-' + Math.random().toString(36).substring(2, 9)
}

export const useUserStore = defineStore('user', {
  state: () => ({
    users: [],
    activeUserId: null,
    isServerOffline: false,
    hasUnreadMessages: false,
  }),
  getters: {
    activeUser: (state) => state.users.find(u => String(u.id) === String(state.activeUserId)) || null,
  },
  actions: {
    addUser(userData) {
      const newUser = {
        id: generateUUID(),
        passphrase: '',
        cloudId: '',
        encryptionSalt: '',
        lastSync: '2000-01-01T00:00:00.000Z',
        ...userData,
        createdAt: new Date().toISOString()
      }
      this.users.push(newUser)
      if (!this.activeUserId) {
        this.activeUserId = newUser.id
      }
      return newUser
    },
    updateUser(id, userData) {
      const index = this.users.findIndex(u => String(u.id) === String(id))
      if (index !== -1) {
        this.users[index] = { ...this.users[index], ...userData }
      }
    },
    setActiveUser(id) {
      this.activeUserId = id
    },
    deleteUser(id) {
      this.users = this.users.filter(u => String(u.id) !== String(id))
      if (String(this.activeUserId) === String(id)) {
        this.activeUserId = this.users.length > 0 ? this.users[0].id : null
      }
    }
  },
  persist: true
})
