<script setup>
import { ref } from 'vue'
import { useAuth } from '../composables/useAuth'

const { login } = useAuth()

const username = ref('admin')
const password = ref('')
const loading = ref(false)
const error = ref('')

async function onSubmit() {
  error.value = ''
  loading.value = true
  try {
    await login(username.value.trim(), password.value)
  } catch (err) {
    error.value = err?.message || 'Login gagal.'
  } finally {
    loading.value = false
  }
}
</script>

<template>
  <div class="login-page">
    <form class="login-card" @submit.prevent="onSubmit">
      <div class="login-brand">
        <span class="brand-icon">⚙</span>
        <div>
          <strong>Admin Panel</strong>
          <small>Asia Baru Foto</small>
        </div>
      </div>

      <h1>Masuk</h1>
      <p class="login-lead">Gunakan akun admin untuk mengelola toko.</p>

      <label class="field">
        <span>Username</span>
        <input
          v-model="username"
          type="text"
          autocomplete="username"
          required
          placeholder="admin"
        >
      </label>

      <label class="field">
        <span>Password</span>
        <input
          v-model="password"
          type="password"
          autocomplete="current-password"
          required
          placeholder="••••••••"
        >
      </label>

      <p v-if="error" class="login-error">{{ error }}</p>

      <button type="submit" class="login-btn" :disabled="loading">
        {{ loading ? 'Masuk…' : 'Masuk' }}
      </button>
    </form>
  </div>
</template>
