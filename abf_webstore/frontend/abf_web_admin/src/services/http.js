import { useAuth } from '../composables/useAuth'

/**
 * Interceptor global: bila ada request ke /Admin/* yang mengembalikan 401
 * (sesi habis), tandai sesi berakhir sehingga aplikasi otomatis kembali ke
 * halaman login. Endpoint login diabaikan agar tidak memicu saat salah login.
 */
export function installAuthInterceptor() {
  if (typeof window === 'undefined' || window.__adminAuthInterceptor) return
  window.__adminAuthInterceptor = true

  const { expireSession } = useAuth()
  const originalFetch = window.fetch.bind(window)

  window.fetch = async (...args) => {
    const response = await originalFetch(...args)

    try {
      const input = args[0]
      const url = typeof input === 'string' ? input : (input && input.url) || ''
      const isAdminApi = url.includes('/Admin/')
      const isLogin = url.includes('/Admin/Auth/login')
      if (response.status === 401 && isAdminApi && !isLogin) {
        expireSession()
      }
    } catch {
      // abaikan; tetap kembalikan respons asli
    }

    return response
  }
}
