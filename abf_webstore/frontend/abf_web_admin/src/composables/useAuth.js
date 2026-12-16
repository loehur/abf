import { computed, ref } from 'vue'
import { changeAdminPassword, fetchAdminMe, loginAdmin, logoutAdmin } from '../services/authApi'

const user = ref(null)
const booting = ref(true)
const authError = ref('')
let bootPromise = null

export function useAuth() {
  const isAuthenticated = computed(() => !!user.value)

  async function boot() {
    if (bootPromise) return bootPromise

    bootPromise = (async () => {
      booting.value = true
      authError.value = ''
      try {
        user.value = await fetchAdminMe()
      } catch {
        user.value = null
      } finally {
        booting.value = false
      }
    })()

    return bootPromise
  }

  async function login(username, password) {
    authError.value = ''
    const data = await loginAdmin(username, password)
    user.value = data
    return data
  }

  async function logout() {
    try {
      await logoutAdmin()
    } catch {
      // clear local session even if API fails
    }
    user.value = null
  }

  async function changePassword(currentPassword, newPassword, confirmPassword) {
    await changeAdminPassword(currentPassword, newPassword, confirmPassword)
  }

  // Dipanggil oleh interceptor saat sesi habis (HTTP 401) agar UI kembali ke login.
  function expireSession() {
    user.value = null
  }

  return {
    user,
    booting,
    authError,
    isAuthenticated,
    boot,
    login,
    logout,
    changePassword,
    expireSession,
  }
}
