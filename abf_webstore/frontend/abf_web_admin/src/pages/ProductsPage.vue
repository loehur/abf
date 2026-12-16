<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { fetchAdminProduct, fetchAdminProducts, fetchOrinsItems, saveAdminProduct } from '../services/productsApi'
import { browseMedia } from '../services/mediaApi'
import RichTextEditor from '../components/form/RichTextEditor.vue'
import { fetchAdminCategories } from '../services/categoriesApi'

const emptyForm = () => ({ id: null, name: '', sku: '', image: '', images: [], categoryIds: [], orinsId: null, price: 0, salePrice: null, saleStart: '', saleEnd: '', quantity: 0, status: 'draft', isFeatured: false, isPreorder: false, isPopular: false, description: '', content: '', weight: 0, length: 0, width: 0, height: 0 })
const products = ref([])
const loading = ref(false)
const saving = ref(false)
const formLoading = ref(false)
const error = ref('')
const notice = ref('')
const search = ref('')
const status = ref('all')
const pagination = ref({ page: 1, perPage: 20, total: 0, lastPage: 1 })
const editorOpen = ref(false)
const form = ref(emptyForm())
const editingId = ref(null)
const inlineForm = ref({ price: 0, salePrice: '', saleStart: '', saleEnd: '' })
const inlineSaving = ref(false)
const inlineError = ref('')
const inlineBase = ref(null)
const pickerOpen = ref(false)
const pickerLoading = ref(false)
const pickerError = ref('')
const pickerMode = ref('main')
const mediaFolderId = ref(0)
const mediaFolders = ref([])
const mediaFiles = ref([])
const mediaBreadcrumb = ref([{ id: 0, name: 'Media' }])
const categories = ref([])
const orinsItems = ref([])
const orinsLoading = ref(false)
const orinsQuery = ref('')
const orinsMenuOpen = ref(false)
const orinsCombo = ref(null)
const filteredOrinsItems = computed(() => {
  const query = orinsQuery.value.trim().toLowerCase()
  const items = !query
    ? orinsItems.value
    : orinsItems.value.filter((item) => String(item.nama_barang || '').toLowerCase().includes(query) || String(item.id).includes(query))
  return items.slice(0, 250)
})
let searchTimer

function formatPrice(value) {
  return new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value || 0))
}

function formatDate(value) {
  if (!value) return '—'
  const date = new Date(String(value).replace(' ', 'T'))
  return Number.isNaN(date.getTime()) ? value : new Intl.DateTimeFormat('id-ID', { dateStyle: 'medium', timeStyle: 'short' }).format(date)
}

function toDateInput(value) {
  if (!value) return ''
  return String(value).slice(0, 10)
}

function imagePreview(path) {
  const value = String(path || '').trim()
  if (!value) return ''
  if (/^(https?:|data:)/i.test(value)) return value
  return `https://asiabarufoto.com/${value.replace(/^\/+/, '').startsWith('storage/') ? '' : 'storage/'}${value.replace(/^\/+/, '')}`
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
    const data = await fetchAdminProducts({ page, per_page: pagination.value.perPage, search: search.value.trim(), status: status.value })
    products.value = data.items || []
    pagination.value = data.pagination || pagination.value
  } catch (e) { toast(e.message || 'Gagal memuat produk.', true) } finally { loading.value = false }
}

function onSearch() {
  clearTimeout(searchTimer)
  searchTimer = setTimeout(() => load(1), 350)
}

function openCreate() {
  form.value = emptyForm()
  orinsQuery.value = ''
  orinsMenuOpen.value = false
  editorOpen.value = true
  loadCategories()
  loadOrinsItems()
}

async function openEdit(product) {
  editorOpen.value = true
  formLoading.value = true
  form.value = emptyForm()
  orinsQuery.value = ''
  try { const productData = await fetchAdminProduct(product.id); form.value = { ...emptyForm(), ...productData, images: productData.images || [], saleStart: toDateInput(productData.saleStart), saleEnd: toDateInput(productData.saleEnd) }; await Promise.all([loadCategories(), loadOrinsItems()]); syncOrinsQuery() } catch (e) { toast(e.message, true); editorOpen.value = false } finally { formLoading.value = false }
}

function closeEditor() {
  if (!saving.value) editorOpen.value = false
}

async function loadMedia(folderId = 0) {
  pickerLoading.value = true
  pickerError.value = ''
  try {
    const data = await browseMedia(folderId)
    mediaFolders.value = data.folders || []
    mediaFiles.value = data.files || []
    mediaBreadcrumb.value = data.breadcrumb || [{ id: 0, name: 'Media' }]
    mediaFolderId.value = data.folderId ?? folderId
  } catch (e) {
    pickerError.value = e.message || 'Gagal memuat media.'
  } finally { pickerLoading.value = false }
}

function openPicker(mode) {
  pickerMode.value = mode
  pickerOpen.value = true
  loadMedia(0)
}

function selectImage(file) {
  if (pickerMode.value === 'gallery') {
    if (!form.value.images.includes(file.url)) form.value.images.push(file.url)
    if (!form.value.image) form.value.image = file.url
  } else {
    form.value.image = file.url
  }
  pickerOpen.value = false
}

function removeGalleryImage(index) {
  const removed = form.value.images[index]
  form.value.images.splice(index, 1)
  if (form.value.image === removed) form.value.image = form.value.images[0] || ''
}

function makePrimaryImage(path) { form.value.image = path }

async function loadCategories() {
  if (categories.value.length) return
  try { categories.value = (await fetchAdminCategories()).data?.items || [] } catch (e) { toast(e.message || 'Gagal memuat kategori.', true) }
}

async function loadOrinsItems() {
  if (orinsItems.value.length || orinsLoading.value) return
  orinsLoading.value = true
  try { orinsItems.value = await fetchOrinsItems() } catch (e) { toast(e.message || 'Gagal memuat barang ORINS.', true) } finally { orinsLoading.value = false }
}

function syncOrinsQuery() {
  const selected = orinsItems.value.find((item) => Number(item.id) === Number(form.value.orinsId))
  orinsQuery.value = selected ? `${selected.nama_barang} (ID: ${selected.id})` : ''
}

function selectOrinsItem(item) {
  form.value.orinsId = Number(item.id)
  orinsQuery.value = `${item.nama_barang} (ID: ${item.id})`
  orinsMenuOpen.value = false
}

function clearOrinsItem() {
  form.value.orinsId = null
  orinsQuery.value = ''
  orinsMenuOpen.value = false
}

function openOrinsMenu(event) {
  orinsMenuOpen.value = true
  if (form.value.orinsId) event?.target?.select()
}

async function submit() {
  saving.value = true
  try {
    const wasEditing = Boolean(form.value.id)
    const result = await saveAdminProduct(form.value)
    editorOpen.value = false
    toast(result.message || 'Produk berhasil disimpan.')
    await load(wasEditing ? pagination.value.page : 1)
  } catch (e) { toast(e.message || 'Gagal menyimpan produk.', true) } finally { saving.value = false }
}

function inlineValuesFrom(source) {
  return {
    price: Number(source.price) || 0,
    salePrice: source.salePrice === null || source.salePrice === undefined ? '' : Number(source.salePrice),
    saleStart: toDateInput(source.saleStart),
    saleEnd: toDateInput(source.saleEnd),
  }
}

async function startInlineEdit(product) {
  editingId.value = product.id
  inlineError.value = ''
  inlineBase.value = null
  inlineForm.value = inlineValuesFrom(product)
  try {
    const full = await fetchAdminProduct(product.id)
    if (editingId.value !== product.id) return
    inlineBase.value = full
    inlineForm.value = inlineValuesFrom(full)
  } catch (e) {
    inlineError.value = e.message || 'Gagal memuat detail produk.'
  }
}

function cancelInlineEdit() {
  if (inlineSaving.value) return
  editingId.value = null
  inlineError.value = ''
  inlineBase.value = null
}

async function saveInlineEdit(product) {
  if (inlineSaving.value) return
  inlineError.value = ''

  const price = Number(inlineForm.value.price)
  if (!Number.isFinite(price) || price <= 0) {
    inlineError.value = 'Harga normal wajib diisi dan lebih dari 0.'
    return
  }

  const rawSale = inlineForm.value.salePrice
  const salePrice = rawSale === '' || rawSale === null || rawSale === undefined ? null : Number(rawSale)
  if (salePrice !== null && (!Number.isFinite(salePrice) || salePrice < 0)) {
    inlineError.value = 'Harga promo tidak valid.'
    return
  }
  if (salePrice !== null && salePrice >= price) {
    inlineError.value = 'Harga promo harus lebih kecil dari harga normal.'
    return
  }

  const saleStart = inlineForm.value.saleStart || ''
  const saleEnd = inlineForm.value.saleEnd || ''
  if (saleStart && saleEnd && new Date(saleStart) > new Date(saleEnd)) {
    inlineError.value = 'Tanggal promo mulai harus sebelum tanggal selesai.'
    return
  }

  inlineSaving.value = true
  try {
    // Pakai data lengkap agar field lain (kategori, deskripsi, gambar, dll)
    // tidak ikut terhapus saat menyimpan perubahan harga.
    const base = inlineBase.value || await fetchAdminProduct(product.id)
    const result = await saveAdminProduct({
      ...base,
      price,
      salePrice,
      saleStart,
      saleEnd,
    })
    toast(result.message || 'Harga produk diperbarui.')
    await load(pagination.value.page)
    editingId.value = null
  } catch (e) {
    inlineError.value = e.message || 'Gagal menyimpan harga.'
  } finally {
    inlineSaving.value = false
  }
}

function closeOrinsOutside(event) {
  if (orinsCombo.value && !orinsCombo.value.contains(event.target)) orinsMenuOpen.value = false
}

onMounted(() => { load(1); document.addEventListener('mousedown', closeOrinsOutside) })
onBeforeUnmount(() => document.removeEventListener('mousedown', closeOrinsOutside))
</script>

<template>
  <section class="products-page">
    <p v-if="notice" class="toast">{{ notice }}</p>
    <p v-if="error" class="toast toast-error">{{ error }}</p>

    <div class="products-toolbar card-panel">
      <div><h2>Daftar Produk</h2><p class="form-hint">Kelola informasi dasar katalog. Varian produk akan ditambahkan bertahap.</p></div>
      <button type="button" class="btn-primary" @click="openCreate">+ Tambah Produk</button>
    </div>

    <div class="product-filters card-panel">
      <label class="product-search"><span>Cari produk</span><input v-model="search" type="search" placeholder="Nama atau SKU produk" @input="onSearch" /></label>
      <label><span>Status</span><select v-model="status" @change="load(1)"><option value="all">Semua status</option><option value="published">Published</option><option value="draft">Draft</option><option value="pending">Pending</option></select></label>
    </div>

    <div class="product-table-wrap card-panel">
      <p v-if="loading" class="product-state">Memuat produk...</p>
      <p v-else-if="products.length === 0" class="product-state">Belum ada produk yang sesuai.</p>
      <table v-else class="product-table">
        <thead><tr><th>Produk</th><th>SKU</th><th class="col-price">Harga</th><th>Stok</th><th>Status</th><th>Terakhir diubah</th><th>Aksi</th></tr></thead>
        <tbody>
          <template v-for="product in products" :key="product.id">
            <tr>
              <td><div class="product-identity"><img v-if="product.image" :src="product.image" :alt="product.name" /><span v-else class="product-image-empty">▣</span><div><strong>{{ product.name }}</strong><small>{{ product.brand || `ID #${product.id}` }}</small></div></div></td>
              <td>{{ product.sku || '—' }}</td>
              <td class="col-price">
                <strong>{{ formatPrice(product.salePrice ?? product.price) }}</strong>
                <del v-if="product.salePrice !== null && product.salePrice < product.price">{{ formatPrice(product.price) }}</del>
                <small v-if="product.saleStart || product.saleEnd" class="form-hint" style="display: block; margin-top: 0.35rem;">
                  <template v-if="product.salePrice !== null">Promo: {{ formatDate(product.saleStart) }} – {{ formatDate(product.saleEnd) }}</template>
                  <template v-else>Promo nonaktif: {{ formatDate(product.saleStart) }} – {{ formatDate(product.saleEnd) }}</template>
                </small>
              </td>
              <td>{{ product.quantity }}</td>
              <td><span class="product-status" :class="product.status">{{ product.status }}</span> <span v-if="product.isPreorder" class="product-status">Pre Order</span> <span v-if="product.isPopular" class="product-status">Populer</span></td>
              <td>{{ formatDate(product.updatedAt) }}</td>
              <td><div class="row-actions"><button type="button" class="btn-ghost" :disabled="editingId === product.id" @click="startInlineEdit(product)">Edit harga</button><button type="button" class="btn-ghost" @click="openEdit(product)">Edit</button></div></td>
            </tr>
            <tr v-if="editingId === product.id" class="inline-edit-row">
              <td colspan="7">
                <div class="inline-edit">
                  <div class="inline-edit-head">
                    <strong>Edit harga &amp; promo — {{ product.name }}</strong>
                    <span class="form-hint">Kosongkan harga promo bila produk tidak sedang promo.</span>
                  </div>
                  <div class="inline-edit-grid">
                    <label class="field"><span>Harga normal</span><input v-model.number="inlineForm.price" type="number" min="0" /></label>
                    <label class="field"><span>Harga promo</span><input v-model.number="inlineForm.salePrice" type="number" min="0" placeholder="Kosong = tanpa promo" /></label>
                    <label class="field"><span>Promo mulai</span><input v-model="inlineForm.saleStart" type="date" /></label>
                    <label class="field"><span>Promo selesai</span><input v-model="inlineForm.saleEnd" type="date" /></label>
                  </div>
                  <p v-if="inlineError" class="inline-edit-error">{{ inlineError }}</p>
                  <div class="inline-edit-actions">
                    <button type="button" class="btn-secondary" :disabled="inlineSaving" @click="cancelInlineEdit">Batal</button>
                    <button type="button" class="btn-primary" :disabled="inlineSaving" @click="saveInlineEdit(product)">{{ inlineSaving ? 'Menyimpan...' : 'Simpan' }}</button>
                  </div>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    <footer class="product-pagination">
      <p>Menampilkan {{ products.length }} dari {{ pagination.total }} produk</p>
      <div><button class="btn-secondary" :disabled="loading || pagination.page <= 1" @click="load(pagination.page - 1)">Sebelumnya</button><span>Halaman {{ pagination.page }} / {{ pagination.lastPage }}</span><button class="btn-secondary" :disabled="loading || pagination.page >= pagination.lastPage" @click="load(pagination.page + 1)">Berikutnya</button></div>
    </footer>

    <div v-if="editorOpen" class="product-modal-overlay" @mousedown.self="closeEditor">
      <form class="product-modal" @submit.prevent="submit">
        <header class="product-modal-head"><div><p>{{ form.id ? `Produk #${form.id}` : 'Produk baru' }}</p><h2>{{ form.id ? 'Edit Produk' : 'Tambah Produk' }}</h2></div><button type="button" aria-label="Tutup" @click="closeEditor">×</button></header>
        <p v-if="formLoading" class="product-state">Memuat data produk...</p>
        <div v-else class="product-form-grid">
          <label class="field full"><span>Nama produk *</span><input v-model.trim="form.name" required /></label>
          <label class="field"><span>SKU</span><input v-model.trim="form.sku" placeholder="Contoh: ABF-001" /></label>
          <label class="field"><span>Status</span><select v-model="form.status"><option value="draft">Draft</option><option value="pending">Pending</option><option value="published">Published</option><option value="discontinued">Discontinued</option></select></label>
          <div class="field full"><span>Kategori produk</span><div class="product-category-options"><label v-for="category in categories" :key="category.id"><input v-model="form.categoryIds" type="checkbox" :value="category.id" /><span>{{ category.name }}</span><small v-if="category.parentId">Subkategori</small></label><p v-if="!categories.length" class="form-hint">Belum ada kategori. Tambahkan dulu dari menu Kategori.</p></div><small>Satu produk dapat masuk ke beberapa kategori.</small></div>
          <div class="field full"><span>Barang ORINS</span><div class="orins-select"><div ref="orinsCombo" class="orins-combobox"><input v-model.trim="orinsQuery" type="search" :disabled="orinsLoading" placeholder="Cari atau pilih barang ORINS..." @focus="openOrinsMenu" @keydown.esc="orinsMenuOpen = false" /><button v-if="form.orinsId" type="button" class="orins-clear" aria-label="Lepas barang ORINS" @click="clearOrinsItem">×</button><div v-if="orinsMenuOpen && !orinsLoading" class="orins-options"><button v-if="form.orinsId" type="button" class="orins-option orins-none" @mousedown.prevent="clearOrinsItem">Tidak terhubung ke ORINS</button><button v-for="item in filteredOrinsItems" :key="item.id" type="button" class="orins-option" :class="{ selected: Number(form.orinsId) === Number(item.id) }" @mousedown.prevent="selectOrinsItem(item)"><strong>{{ item.nama_barang }}</strong><small>ID: {{ item.id }}</small></button><p v-if="!filteredOrinsItems.length" class="orins-empty">Barang ORINS tidak ditemukan.</p></div></div></div><small>{{ orinsLoading ? 'Memuat daftar barang ORINS...' : `${filteredOrinsItems.length}${orinsQuery ? ' hasil pencarian' : ' barang tersedia'}. Harga dan stok storefront akan mengikuti ORINS.` }}</small></div>
          <label class="field"><span>Harga normal *</span><input v-model.number="form.price" required type="number" min="0" /></label>
          <label class="field"><span>Harga promo</span><input v-model.number="form.salePrice" type="number" min="0" placeholder="Kosongkan jika tidak promo" /></label>
          <label class="field"><span>Promo mulai</span><input v-model="form.saleStart" type="date" /><small class="form-hint">Opsional. Kosong = aktif sejak sekarang.</small></label>
          <label class="field"><span>Promo selesai</span><input v-model="form.saleEnd" type="date" /><small class="form-hint">Opsional. Kosong = tanpa batas waktu.</small></label>
          <label class="field"><span>Jumlah stok</span><input v-model.number="form.quantity" type="number" min="0" /></label>
          <label class="field product-check"><input v-model="form.isFeatured" type="checkbox" /><span>Unggulan</span></label>
          <label class="field product-check"><input v-model="form.isPreorder" type="checkbox" /><span>Pre Order</span></label>
          <label class="field product-check"><input v-model="form.isPopular" type="checkbox" /><span>Populer</span></label>
          <div class="field full"><span>Gambar utama (kartu produk)</span><div class="product-image-control"><input :value="form.image || 'Belum ada gambar dipilih'" readonly /><button type="button" class="btn-secondary" @click="openPicker('main')">Pilih gambar</button><button v-if="form.image" type="button" class="btn-ghost" @click="form.image = ''">Hapus</button></div><small>Gambar utama tampil pada kartu katalog. Bila kosong, gambar galeri pertama akan digunakan.</small></div>
          <div v-if="form.image" class="product-form-preview full"><img :src="imagePreview(form.image)" alt="Preview produk" /><span>{{ form.image }}</span></div>
          <div class="field full"><span>Galeri gambar produk</span><div class="product-image-control"><input :value="form.images.length ? `${form.images.length} gambar dipilih` : 'Belum ada gambar galeri'" readonly /><button type="button" class="btn-secondary" @click="openPicker('gallery')">Tambah gambar</button></div><small>Pilih gambar satu per satu dari Media. Klik “Jadikan utama” bila gambar tersebut juga ingin dipakai di kartu produk.</small><div v-if="form.images.length" class="product-gallery-editor"><article v-for="(path, index) in form.images" :key="path"><img :src="imagePreview(path)" :alt="`Gambar ${index + 1}`" /><footer><span>{{ form.image === path ? 'Gambar utama' : `Gambar ${index + 1}` }}</span><button v-if="form.image !== path" type="button" class="btn-ghost" @click="makePrimaryImage(path)">Jadikan utama</button><button type="button" class="btn-ghost" @click="removeGalleryImage(index)">Hapus</button></footer></article></div></div>
          <div class="field full"><span>Deskripsi singkat</span><RichTextEditor v-model="form.description" :min-height="110" placeholder="Ringkasan produk yang muncul sebelum detail." /><small>Gunakan toolbar atau tombol <code>&lt;/&gt;</code> untuk menulis HTML langsung.</small></div>
          <div class="field full"><span>Konten detail</span><RichTextEditor v-model="form.content" :min-height="220" placeholder="Detail produk, spesifikasi, panduan, dan informasi lainnya." /><small>Konten HTML ini ditampilkan pada bagian Detail Produk di storefront.</small></div>
          <fieldset class="product-dimensions full"><legend>Berat dan dimensi</legend><label class="field"><span>Berat</span><input v-model.number="form.weight" type="number" min="0" step="0.01" /></label><label class="field"><span>Panjang</span><input v-model.number="form.length" type="number" min="0" step="0.01" /></label><label class="field"><span>Lebar</span><input v-model.number="form.width" type="number" min="0" step="0.01" /></label><label class="field"><span>Tinggi</span><input v-model.number="form.height" type="number" min="0" step="0.01" /></label></fieldset>
        </div>
        <footer class="product-modal-actions"><button type="button" class="btn-secondary" :disabled="saving" @click="closeEditor">Batal</button><button type="submit" class="btn-primary" :disabled="saving || formLoading">{{ saving ? 'Menyimpan...' : 'Simpan Produk' }}</button></footer>
      </form>
    </div>

    <div v-if="pickerOpen" class="media-picker-overlay" @mousedown.self="pickerOpen = false">
      <section class="media-picker" role="dialog" aria-modal="true" aria-label="Pilih gambar produk">
        <header class="media-picker-head"><div><p>{{ pickerMode === 'gallery' ? 'Tambah gambar galeri' : 'Pilih gambar utama' }}</p><nav><button v-for="(crumb, index) in mediaBreadcrumb" :key="crumb.id" type="button" :disabled="index === mediaBreadcrumb.length - 1" @click="loadMedia(crumb.id)">{{ crumb.name }}</button></nav></div><button type="button" aria-label="Tutup" @click="pickerOpen = false">×</button></header>
        <p v-if="pickerLoading" class="product-state">Memuat media...</p>
        <p v-else-if="pickerError" class="media-picker-error">{{ pickerError }}</p>
        <div v-else class="media-picker-grid">
          <button v-for="folder in mediaFolders" :key="`folder-${folder.id}`" type="button" class="media-picker-folder" @click="loadMedia(folder.id)"><span>📁</span>{{ folder.name }}</button>
          <button v-for="file in mediaFiles.filter((item) => item.isImage)" :key="`file-${file.id}`" type="button" class="media-picker-file" @click="selectImage(file)"><img :src="file.fullUrl" :alt="file.name" /><span>{{ file.name }}</span></button>
          <p v-if="mediaFolders.length === 0 && mediaFiles.filter((item) => item.isImage).length === 0" class="product-state">Folder ini belum memiliki gambar.</p>
        </div>
        <footer class="media-picker-actions"><button type="button" class="btn-secondary" @click="pickerOpen = false">Batal</button></footer>
      </section>
    </div>
  </section>
</template>
