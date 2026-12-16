<script setup>
import { computed, ref } from 'vue'
import { useAuth } from '../../composables/useAuth'

defineProps({
  pageTitle: { type: String, default: 'Dashboard' },
  onMenuToggle: { type: Function, default: null },
})

const { user, logout, changePassword } = useAuth()

const displayName = computed(() => user.value?.name || user.value?.username || 'Admin')
const avatarLetter = computed(() => (displayName.value.trim()[0] || 'A').toUpperCase())

const showPasswordModal = ref(false)
const currentPassword = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const saving = ref(false)
const formError = ref('')
const formSuccess = ref('')

function openPasswordModal() {
  currentPassword.value = ''
  newPassword.value = ''
  confirmPassword.value = ''
  formError.value = ''
  formSuccess.value = ''
  showPasswordModal.value = true
}

function closePasswordModal() {
  if (saving.value) return
  showPasswordModal.value = false
}

async function onLogout() {
  await logout()
}

async function onChangePassword() {
  formError.value = ''
  formSuccess.value = ''

  if (newPassword.value.length < 8) {
    formError.value = 'Password baru minimal 8 karakter.'
    return
  }

  if (newPassword.value !== confirmPassword.value) {
    formError.value = 'Konfirmasi password tidak cocok.'
    return
  }

  saving.value = true
  try {
    await changePassword(currentPassword.value, newPassword.value, confirmPassword.value)
    formSuccess.value = 'Password berhasil diganti.'
    currentPassword.value = ''
    newPassword.value = ''
    confirmPassword.value = ''
  } catch (err) {
    formError.value = err?.message || 'Gagal ganti password.'
  } finally {
    saving.value = false
  }
}
</script>

<template>
  <header class="admin-header">
    <button type="button" class="menu-btn" aria-label="Menu" @click="onMenuToggle?.()">
      <span></span>
      <span></span>
      <span></span>
    </button>

    <div class="header-title">
      <h1>{{ pageTitle }}</h1>
      <p class="header-sub">Kelola data toko dan konten website</p>
    </div>

    <div class="header-actions">
      <div class="user-chip">
        <span class="user-avatar">{{ avatarLetter }}</span>
        <span class="user-name">{{ displayName }}</span>
      </div>
      <button type="button" class="logout-btn" @click="openPasswordModal">Ganti password</button>
      <button type="button" class="logout-btn" @click="onLogout">Keluar</button>
    </div>
  </header>

  <div
    v-if="showPasswordModal"
    class="password-modal-overlay"
    @click.self="closePasswordModal"
  >
    <form class="password-modal" @submit.prevent="onChangePassword">
      <div class="password-modal-head">
        <h2>Ganti password</h2>
        <button type="button" class="password-modal-close" @click="closePasswordModal">×</button>
      </div>

      <label class="field">
        <span>Password lama</span>
        <input
          v-model="currentPassword"
          type="password"
          autocomplete="current-password"
          required
        >
      </label>

      <label class="field">
        <span>Password baru</span>
        <input
          v-model="newPassword"
          type="password"
          autocomplete="new-password"
          required
          minlength="8"
        >
      </label>

      <label class="field">
        <span>Konfirmasi password baru</span>
        <input
          v-model="confirmPassword"
          type="password"
          autocomplete="new-password"
          required
          minlength="8"
        >
      </label>

      <p v-if="formError" class="login-error">{{ formError }}</p>
      <p v-if="formSuccess" class="password-success">{{ formSuccess }}</p>

      <div class="password-modal-actions">
        <button type="button" class="logout-btn" :disabled="saving" @click="closePasswordModal">
          Batal
        </button>
        <button type="submit" class="login-btn password-save-btn" :disabled="saving">
          {{ saving ? 'Menyimpan…' : 'Simpan' }}
        </button>
      </div>
    </form>
  </div>
</template>
