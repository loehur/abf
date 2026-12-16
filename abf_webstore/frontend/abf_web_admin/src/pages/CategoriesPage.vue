<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { fetchAdminCategories, fetchAdminCategory, saveAdminCategory } from '../services/categoriesApi'
import { browseMedia } from '../services/mediaApi'

const blank = () => ({ id: null, name: '', parentId: 0, description: '', status: 'draft', image: '', isFeatured: false, order: 0 })
const items = ref([]); const loading = ref(false); const saving = ref(false); const open = ref(false); const form = ref(blank()); const error = ref(''); const notice = ref('')
const pickerOpen = ref(false); const pickerLoading = ref(false); const pickerError = ref(''); const folders = ref([]); const files = ref([]); const breadcrumb = ref([{ id: 0, name: 'Media' }])
const parentQuery = ref(''); const parentMenuOpen = ref(false)
const parentCombo = ref(null)
const parentOptions = computed(() => items.value.filter((item) => item.id !== form.value.id))
const filteredParentOptions = computed(() => {
  const query = parentQuery.value.trim().toLowerCase()
  return (query ? parentOptions.value.filter((item) => item.name.toLowerCase().includes(query) || String(item.id).includes(query)) : parentOptions.value).slice(0, 250)
})
function toast(msg, fail = false) { if (fail) { error.value = msg; notice.value = '' } else { notice.value = msg; error.value = '' }; setTimeout(() => { if (error.value === msg) error.value = ''; if (notice.value === msg) notice.value = '' }, 3200) }
async function load() { loading.value = true; try { items.value = (await fetchAdminCategories()).data?.items || [] } catch (e) { toast(e.message, true) } finally { loading.value = false } }
function syncParentQuery() { const parent = parentOptions.value.find((item) => Number(item.id) === Number(form.value.parentId)); parentQuery.value = parent ? parent.name : '' }
function create() { form.value = blank(); parentQuery.value = ''; parentMenuOpen.value = false; open.value = true }
async function edit(item) { open.value = true; try { form.value = (await fetchAdminCategory(item.id)).data; syncParentQuery() } catch (e) { toast(e.message, true); open.value = false } }
async function save() { saving.value = true; try { const result = await saveAdminCategory(form.value); toast(result.message); open.value = false; await load() } catch (e) { toast(e.message, true) } finally { saving.value = false } }
async function loadMedia(folderId = 0) { pickerLoading.value = true; pickerError.value = ''; try { const data = await browseMedia(folderId); folders.value = data.folders || []; files.value = data.files || []; breadcrumb.value = data.breadcrumb || [{ id: 0, name: 'Media' }] } catch (e) { pickerError.value = e.message || 'Gagal memuat media.' } finally { pickerLoading.value = false } }
function openPicker() { pickerOpen.value = true; loadMedia(0) }
function selectImage(file) { form.value.image = file.url; pickerOpen.value = false }
function openParentMenu(event) { parentMenuOpen.value = true; if (form.value.parentId) event?.target?.select() }
function selectParent(item) { form.value.parentId = Number(item.id); parentQuery.value = item.name; parentMenuOpen.value = false }
function clearParent() { form.value.parentId = 0; parentQuery.value = ''; parentMenuOpen.value = false }
function closeParentOutside(event) { if (parentCombo.value && !parentCombo.value.contains(event.target)) parentMenuOpen.value = false }
onMounted(() => { load(); document.addEventListener('mousedown', closeParentOutside) })
onBeforeUnmount(() => document.removeEventListener('mousedown', closeParentOutside))
</script>

<template>
  <section class="categories-page">
    <p v-if="notice" class="toast">{{ notice }}</p><p v-if="error" class="toast toast-error">{{ error }}</p>
    <div class="products-toolbar card-panel"><div><h2>Kategori Produk</h2><p class="form-hint">Susun kategori dan subkategori yang muncul di katalog.</p></div><button class="btn-primary" type="button" @click="create">+ Tambah Kategori</button></div>
    <div class="category-list card-panel">
      <p v-if="loading" class="product-state">Memuat kategori...</p>
      <p v-else-if="!items.length" class="product-state">Belum ada kategori.</p>
      <article v-for="item in items" v-else :key="item.id" class="category-item" :class="{ child: item.parentId }">
        <img v-if="item.imageUrl" :src="item.imageUrl" :alt="item.name" /><span v-else class="category-image-empty">▤</span>
        <div class="category-main"><strong>{{ item.name }}</strong><small>{{ item.parentId ? 'Subkategori' : 'Kategori utama' }} · {{ item.productCount || 0 }} produk</small><p v-if="item.description">{{ item.description.replace(/<[^>]*>/g, '') }}</p></div>
        <span class="product-status" :class="item.status">{{ item.status }}</span><button class="btn-ghost" type="button" @click="edit(item)">Edit</button>
      </article>
    </div>
    <div v-if="open" class="product-modal-overlay" @mousedown.self="!saving && (open = false)">
      <form class="category-modal" @submit.prevent="save"><header class="product-modal-head"><div><p>{{ form.id ? `Kategori #${form.id}` : 'Kategori baru' }}</p><h2>{{ form.id ? 'Edit Kategori' : 'Tambah Kategori' }}</h2></div><button type="button" @click="open = false">×</button></header>
        <div class="product-form-grid"><label class="field full"><span>Nama kategori *</span><input v-model.trim="form.name" required /></label><div class="field"><span>Kategori induk</span><div ref="parentCombo" class="orins-combobox"><input v-model.trim="parentQuery" type="search" placeholder="Cari kategori induk..." @focus="openParentMenu" @keydown.esc="parentMenuOpen = false" /><button v-if="form.parentId" type="button" class="orins-clear" aria-label="Jadikan kategori utama" @click="clearParent">×</button><div v-if="parentMenuOpen" class="orins-options"><button type="button" class="orins-option orins-none" @mousedown.prevent="clearParent">— Kategori utama —</button><button v-for="parent in filteredParentOptions" :key="parent.id" type="button" class="orins-option" :class="{ selected: Number(form.parentId) === Number(parent.id) }" @mousedown.prevent="selectParent(parent)"><strong>{{ parent.name }}</strong><small>ID: {{ parent.id }}</small></button><p v-if="!filteredParentOptions.length" class="orins-empty">Kategori tidak ditemukan.</p></div></div></div><label class="field"><span>Status</span><select v-model="form.status"><option value="draft">Draft</option><option value="pending">Pending</option><option value="published">Published</option></select></label><label class="field"><span>Urutan</span><input v-model.number="form.order" type="number" min="0" /></label><label class="field product-check"><input v-model="form.isFeatured" type="checkbox" /><span>Kategori unggulan</span></label><div class="field full"><span>Gambar kategori</span><div class="product-image-control"><input :value="form.image || 'Belum ada gambar dipilih'" readonly /><button type="button" class="btn-secondary" @click="openPicker">Pilih gambar</button><button v-if="form.image" type="button" class="btn-ghost" @click="form.image = ''">Hapus</button></div><small>Pilih gambar yang sudah diunggah dari Media.</small></div><div v-if="form.image" class="product-form-preview full"><img :src="form.image.startsWith('http') ? form.image : `https://asiabarufoto.com/storage/${form.image.replace(/^\/+/, '')}`" alt="Preview kategori" /><span>{{ form.image }}</span></div><label class="field full"><span>Deskripsi</span><textarea v-model="form.description" rows="4"></textarea></label></div>
        <footer class="product-modal-actions"><button type="button" class="btn-secondary" :disabled="saving" @click="open = false">Batal</button><button class="btn-primary" :disabled="saving">{{ saving ? 'Menyimpan...' : 'Simpan Kategori' }}</button></footer>
      </form>
    </div>
    <div v-if="pickerOpen" class="media-picker-overlay" @mousedown.self="pickerOpen = false"><section class="media-picker" role="dialog" aria-modal="true" aria-label="Pilih gambar kategori"><header class="media-picker-head"><div><p>Pilih gambar kategori</p><nav><button v-for="(crumb, index) in breadcrumb" :key="crumb.id" type="button" :disabled="index === breadcrumb.length - 1" @click="loadMedia(crumb.id)">{{ crumb.name }}</button></nav></div><button type="button" aria-label="Tutup" @click="pickerOpen = false">×</button></header><p v-if="pickerLoading" class="product-state">Memuat media...</p><p v-else-if="pickerError" class="media-picker-error">{{ pickerError }}</p><div v-else class="media-picker-grid"><button v-for="folder in folders" :key="`folder-${folder.id}`" type="button" class="media-picker-folder" @click="loadMedia(folder.id)"><span>📁</span>{{ folder.name }}</button><button v-for="file in files.filter((item) => item.isImage)" :key="`file-${file.id}`" type="button" class="media-picker-file" @click="selectImage(file)"><img :src="file.fullUrl" :alt="file.name" /><span>{{ file.name }}</span></button></div><footer class="media-picker-actions"><button type="button" class="btn-secondary" @click="pickerOpen = false">Batal</button></footer></section></div>
  </section>
</template>
