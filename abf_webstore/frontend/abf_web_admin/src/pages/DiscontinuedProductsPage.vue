<script setup>
import { onMounted, ref } from 'vue'
import { fetchAdminProduct, fetchAdminProducts, saveAdminProduct } from '../services/productsApi'

const items = ref([])
const loading = ref(false)
const error = ref('')
const notice = ref('')
const restoringId = ref(null)
const pagination = ref({ page: 1, perPage: 20, total: 0, lastPage: 1 })

function formatPrice(value) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0))
}

function formatDate(value) {
  if (!value) return '—'
  const date = new Date(String(value).replace(' ', 'T'))
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date)
}

function toast(message, isError = false) {
  if (isError) { error.value = message; notice.value = '' } else { notice.value = message; error.value = '' }
  setTimeout(() => {
    if (error.value === message) error.value = ''
    if (notice.value === message) notice.value = ''
  }, 3500)
}

async function load(page = pagination.value.page) {
  loading.value = true
  try {
    const data = await fetchAdminProducts({ page, per_page: pagination.value.perPage, status: 'discontinued' })
    items.value = data.items || []
    pagination.value = data.pagination || pagination.value
  } catch (e) {
    toast(e.message || 'Gagal memuat produk discontinued.', true)
  } finally {
    loading.value = false
  }
}

async function restore(product) {
  if (restoringId.value) return
  restoringId.value = product.id
  try {
    // Ambil data lengkap dulu agar field lain tidak terhapus saat mengubah status.
    const full = await fetchAdminProduct(product.id)
    const result = await saveAdminProduct({ ...full, status: 'draft' })
    toast(result.message || 'Produk diaktifkan kembali sebagai Draft.')
    await load(pagination.value.page)
  } catch (e) {
    toast(e.message || 'Gagal mengaktifkan kembali produk.', true)
  } finally {
    restoringId.value = null
  }
}

onMounted(() => load(1))
</script>

<template>
  <section class="products-page">
    <p v-if="notice" class="toast">{{ notice }}</p>
    <p v-if="error" class="toast toast-error">{{ error }}</p>

    <div class="products-toolbar card-panel">
      <div>
        <h2>Produk Discontinued</h2>
        <p class="form-hint">Produk berstatus <strong>Discontinued</strong> tidak tampil di katalog maupun daftar Produk. Klik “Aktifkan kembali” untuk mengembalikannya sebagai Draft.</p>
      </div>
    </div>

    <div class="product-table-wrap card-panel">
      <p v-if="loading" class="product-state">Memuat produk...</p>
      <p v-else-if="items.length === 0" class="product-state">Tidak ada produk discontinued.</p>
      <table v-else class="product-table">
        <thead><tr><th>Produk</th><th>SKU</th><th class="col-price">Harga</th><th>Status</th><th>Terakhir diubah</th><th>Aksi</th></tr></thead>
        <tbody>
          <tr v-for="product in items" :key="product.id">
            <td><div class="product-identity"><img v-if="product.image" :src="product.image" :alt="product.name" /><span v-else class="product-image-empty">▣</span><div><strong>{{ product.name }}</strong><small>{{ product.brand || `ID #${product.id}` }}</small></div></div></td>
            <td>{{ product.sku || '—' }}</td>
            <td class="col-price"><strong>{{ formatPrice(product.salePrice ?? product.price) }}</strong></td>
            <td><span class="product-status discontinued">{{ product.status }}</span></td>
            <td>{{ formatDate(product.updatedAt) }}</td>
            <td><div class="row-actions"><button type="button" class="btn-ghost" :disabled="restoringId === product.id" @click="restore(product)">{{ restoringId === product.id ? 'Memproses...' : 'Aktifkan kembali' }}</button></div></td>
          </tr>
        </tbody>
      </table>
    </div>

    <footer class="product-pagination">
      <p>Menampilkan {{ items.length }} dari {{ pagination.total }} produk</p>
      <div><button class="btn-secondary" :disabled="loading || pagination.page <= 1" @click="load(pagination.page - 1)">Sebelumnya</button><span>Halaman {{ pagination.page }} / {{ pagination.lastPage }}</span><button class="btn-secondary" :disabled="loading || pagination.page >= pagination.lastPage" @click="load(pagination.page + 1)">Berikutnya</button></div>
    </footer>
  </section>
</template>
