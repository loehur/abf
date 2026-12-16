<script setup>
import { computed, onMounted, ref } from 'vue'
import {
  browseMedia,
  createFolder,
  deleteFile,
  deleteFolder,
  renameFile,
  renameFolder,
  uploadMediaWithProgress,
} from '../services/mediaApi'

const folderId = ref(0)
const breadcrumb = ref([{ id: 0, name: 'Media' }])
const folders = ref([])
const files = ref([])
const loading = ref(false)
const uploading = ref(false)
const error = ref('')
const notice = ref('')
const selected = ref(null)
const viewMode = ref('grid')

// ---- Upload modal ----
const uploadOpen = ref(false)
const queue = ref([])
const dragOver = ref(false)
const fileInput = ref(null)
let seq = 0

const isEmpty = computed(
  () => !loading.value && folders.value.length === 0 && files.value.length === 0,
)
const currentFolderName = computed(
  () => breadcrumb.value[breadcrumb.value.length - 1]?.name || 'Media',
)
const pendingCount = computed(
  () => queue.value.filter((i) => i.status === 'queued' || i.status === 'error').length,
)
const doneCount = computed(() => queue.value.filter((i) => i.status === 'done').length)
const overallProgress = computed(() => {
  if (!queue.value.length) return 0
  const sum = queue.value.reduce(
    (n, i) => n + (i.status === 'done' ? 1 : i.status === 'uploading' ? i.progress : 0),
    0,
  )
  return Math.round((sum / queue.value.length) * 100)
})

function ext(name) {
  const part = String(name || '').split('.').pop()
  return part && part !== name ? part.toUpperCase() : 'FILE'
}

function formatBytes(bytes) {
  const b = Number(bytes) || 0
  if (b < 1024) return `${b} B`
  if (b < 1048576) return `${(b / 1024).toFixed(1)} KB`
  return `${(b / 1048576).toFixed(1)} MB`
}

function toast(msg, isError = false) {
  if (isError) {
    error.value = msg
    notice.value = ''
  } else {
    notice.value = msg
    error.value = ''
  }
  setTimeout(() => {
    if (notice.value === msg) notice.value = ''
    if (error.value === msg) error.value = ''
  }, 3200)
}

async function load(id = folderId.value) {
  loading.value = true
  error.value = ''
  selected.value = null
  try {
    const data = await browseMedia(id)
    folderId.value = data.folderId ?? id
    breadcrumb.value = data.breadcrumb || [{ id: 0, name: 'Media' }]
    folders.value = data.folders || []
    files.value = data.files || []
  } catch (e) {
    toast(e.message || 'Gagal memuat media', true)
  } finally {
    loading.value = false
  }
}

function openFolder(id) {
  load(id)
}

async function onCreateFolder() {
  const name = window.prompt('Nama folder baru:')
  if (!name?.trim()) return
  try {
    await createFolder(name.trim(), folderId.value)
    toast('Folder dibuat')
    await load()
  } catch (e) {
    toast(e.message || 'Gagal membuat folder', true)
  }
}

async function onRenameFolder(folder) {
  const name = window.prompt('Rename folder:', folder.name)
  if (!name?.trim() || name.trim() === folder.name) return
  try {
    await renameFolder(folder.id, name.trim())
    toast('Folder diubah')
    await load()
  } catch (e) {
    toast(e.message || 'Gagal rename folder', true)
  }
}

async function onDeleteFolder(folder) {
  if (!window.confirm(`Hapus folder “${folder.name}”? Folder harus kosong.`)) return
  try {
    await deleteFolder(folder.id)
    toast('Folder dihapus')
    await load()
  } catch (e) {
    toast(e.message || 'Gagal hapus folder', true)
  }
}

// ---- Upload queue ----
function addFiles(list) {
  const items = Array.from(list || [])
  items.forEach((file) => {
    queue.value.push({
      id: ++seq,
      file,
      name: file.name,
      sizeLabel: formatBytes(file.size),
      previewUrl:
        file.type && file.type.startsWith('image/') ? URL.createObjectURL(file) : '',
      status: 'queued',
      progress: 0,
      error: '',
    })
  })
}

function pickFiles() {
  if (uploading.value) return
  fileInput.value?.click()
}

function onPickFiles(event) {
  addFiles(event.target.files)
  event.target.value = ''
}

function onDrop(event) {
  dragOver.value = false
  if (uploading.value) return
  addFiles(event.dataTransfer?.files)
}

function removeQueued(item) {
  if (item.previewUrl) URL.revokeObjectURL(item.previewUrl)
  queue.value = queue.value.filter((i) => i.id !== item.id)
}

function openUpload() {
  if (uploading.value) return
  queue.value.forEach((i) => {
    if (i.previewUrl) URL.revokeObjectURL(i.previewUrl)
  })
  queue.value = []
  dragOver.value = false
  uploadOpen.value = true
}

function closeUpload() {
  if (uploading.value) return
  queue.value.forEach((i) => {
    if (i.previewUrl) URL.revokeObjectURL(i.previewUrl)
  })
  queue.value = []
  uploadOpen.value = false
}

async function startUpload() {
  const pending = queue.value.filter((i) => i.status === 'queued' || i.status === 'error')
  if (!pending.length) return

  uploading.value = true
  let ok = 0
  let fail = 0

  for (const item of pending) {
    item.status = 'uploading'
    item.progress = 0
    item.error = ''
    try {
      await uploadMediaWithProgress(item.file, folderId.value, (p) => {
        item.progress = p
      })
      item.status = 'done'
      item.progress = 1
      ok++
    } catch (e) {
      item.status = 'error'
      item.error = e.message || 'Gagal'
      fail++
    }
  }

  uploading.value = false
  await load()

  if (ok && !fail) toast(`${ok} file berhasil diupload`)
  else if (ok && fail) toast(`${ok} berhasil, ${fail} gagal`, true)
  else if (fail) toast(`${fail} file gagal diupload`, true)
}

function selectFile(file) {
  selected.value = file
}

async function onRenameFile(file) {
  const name = window.prompt('Rename file:', file.name)
  if (!name?.trim() || name.trim() === file.name) return
  try {
    await renameFile(file.id, name.trim())
    toast('File diubah')
    await load()
  } catch (e) {
    toast(e.message || 'Gagal rename file', true)
  }
}

async function onDeleteFile(file) {
  if (!window.confirm(`Hapus file “${file.name}”?`)) return
  try {
    await deleteFile(file.id)
    if (selected.value?.id === file.id) selected.value = null
    toast('File dihapus')
    await load()
  } catch (e) {
    toast(e.message || 'Gagal hapus file', true)
  }
}

async function copyUrl(file) {
  try {
    await navigator.clipboard.writeText(file.fullUrl)
    toast('URL disalin')
  } catch {
    window.prompt('Salin URL:', file.fullUrl)
  }
}

onMounted(() => load(0))
</script>

<template>
  <div class="media-page">
    <p v-if="notice" class="toast">{{ notice }}</p>
    <p v-if="error" class="toast toast-error">{{ error }}</p>

    <div class="media-toolbar card-panel">
      <div class="media-toolbar-left">
        <nav class="media-breadcrumb">
          <button
            v-for="(crumb, idx) in breadcrumb"
            :key="crumb.id"
            type="button"
            class="crumb"
            :class="{ current: idx === breadcrumb.length - 1 }"
            @click="openFolder(crumb.id)"
          >
            {{ crumb.name }}
            <span v-if="idx < breadcrumb.length - 1" class="crumb-sep">/</span>
          </button>
        </nav>
        <p class="media-hint">
          {{ folders.length }} folder · {{ files.length }} file
        </p>
      </div>

      <div class="media-toolbar-actions">
        <div class="view-toggle">
          <button
            type="button"
            :class="{ active: viewMode === 'grid' }"
            @click="viewMode = 'grid'"
          >Grid</button>
          <button
            type="button"
            :class="{ active: viewMode === 'list' }"
            @click="viewMode = 'list'"
          >List</button>
        </div>
        <button type="button" class="btn-secondary" @click="onCreateFolder">+ Folder</button>
        <button type="button" class="btn-primary" @click="openUpload">Upload</button>
      </div>
    </div>

    <div class="media-layout">
      <div class="media-browser card-panel">
        <p v-if="loading" class="form-hint">Memuat media...</p>

        <div v-else-if="isEmpty" class="media-empty">
          <p>Folder kosong.</p>
          <p class="form-hint">Buat folder atau upload file media (kompatibel Botble).</p>
        </div>

        <div v-else :class="viewMode === 'grid' ? 'media-grid' : 'media-list'">
          <article
            v-for="folder in folders"
            :key="`f-${folder.id}`"
            class="media-item folder"
            @dblclick="openFolder(folder.id)"
          >
            <button type="button" class="media-thumb folder-thumb" @click="openFolder(folder.id)">
              <span>📁</span>
            </button>
            <div class="media-item-body">
              <button type="button" class="media-name" @click="openFolder(folder.id)">
                {{ folder.name }}
              </button>
              <div class="media-item-actions">
                <button type="button" @click="onRenameFolder(folder)">Rename</button>
                <button type="button" class="danger" @click="onDeleteFolder(folder)">Hapus</button>
              </div>
            </div>
          </article>

          <article
            v-for="file in files"
            :key="`file-${file.id}`"
            class="media-item file"
            :class="{ selected: selected?.id === file.id }"
            @click="selectFile(file)"
          >
            <div class="media-thumb">
              <img v-if="file.isImage" :src="file.fullUrl" :alt="file.alt || file.name" />
              <span v-else class="file-icon">📄</span>
            </div>
            <div class="media-item-body">
              <p class="media-name" :title="file.name">{{ file.name }}</p>
              <p class="media-meta">{{ file.sizeLabel }}</p>
              <div class="media-item-actions">
                <button type="button" @click.stop="copyUrl(file)">URL</button>
                <button type="button" @click.stop="onRenameFile(file)">Rename</button>
                <button type="button" class="danger" @click.stop="onDeleteFile(file)">Hapus</button>
              </div>
            </div>
          </article>
        </div>
      </div>

      <aside class="media-preview card-panel">
        <h3>Detail</h3>
        <div v-if="!selected" class="form-hint">Pilih file untuk melihat detail.</div>
        <template v-else>
          <div class="preview-box">
            <img v-if="selected.isImage" :src="selected.fullUrl" :alt="selected.name" />
            <div v-else class="preview-file">📄</div>
          </div>
          <dl class="preview-meta">
            <div><dt>Nama</dt><dd>{{ selected.name }}</dd></div>
            <div><dt>Tipe</dt><dd>{{ selected.mimeType || '-' }}</dd></div>
            <div><dt>Ukuran</dt><dd>{{ selected.sizeLabel }}</dd></div>
            <div><dt>Path</dt><dd class="mono">{{ selected.url }}</dd></div>
            <div><dt>URL</dt><dd class="mono break">{{ selected.fullUrl }}</dd></div>
          </dl>
          <div class="preview-actions">
            <button type="button" class="btn-secondary" @click="copyUrl(selected)">Salin URL</button>
            <a class="btn-secondary" :href="selected.fullUrl" target="_blank" rel="noopener">Buka</a>
            <button type="button" class="btn-danger" @click="onDeleteFile(selected)">Hapus</button>
          </div>
        </template>
      </aside>
    </div>

    <!-- Modal Upload -->
    <div
      v-if="uploadOpen"
      class="product-modal-overlay"
      @mousedown.self="!uploading && closeUpload()"
    >
      <section class="media-upload-modal" role="dialog" aria-modal="true" aria-label="Upload media">
        <header class="product-modal-head">
          <div>
            <p>Upload media</p>
            <h2>Upload File</h2>
          </div>
          <button type="button" aria-label="Tutup" :disabled="uploading" @click="closeUpload">x</button>
        </header>

        <div class="media-upload-body">
          <div
            class="mu-drop"
            :class="{ 'is-drag': dragOver, 'is-busy': uploading }"
            @click="pickFiles"
            @dragover.prevent="dragOver = true"
            @dragleave.prevent="dragOver = false"
            @drop.prevent="onDrop"
          >
            <span class="mu-drop-icon">⬆</span>
            <p class="mu-drop-title">Tarik &amp; lepas file di sini</p>
            <p class="mu-drop-sub">
              atau klik untuk memilih · JPG, PNG, WEBP, GIF, PDF, ZIP, RAR, DOC, XLS
            </p>
            <input
              ref="fileInput"
              type="file"
              multiple
              accept="image/*,.pdf,.zip,.rar,.doc,.docx,.xls,.xlsx"
              hidden
              @change="onPickFiles"
            />
          </div>

          <p class="mu-dest">Tujuan: <strong>{{ currentFolderName }}</strong></p>

          <div v-if="queue.length" class="mu-queue">
            <div v-for="item in queue" :key="item.id" class="mu-item" :class="`is-${item.status}`">
              <span class="mu-thumb">
                <img v-if="item.previewUrl" :src="item.previewUrl" :alt="item.name" />
                <span v-else class="mu-ext">{{ ext(item.name) }}</span>
              </span>
              <span class="mu-meta">
                <span class="mu-name" :title="item.name">{{ item.name }}</span>
                <span class="mu-size">{{ item.sizeLabel }}</span>
                <span v-if="item.status === 'uploading'" class="mu-bar">
                  <span :style="{ width: Math.round(item.progress * 100) + '%' }" />
                </span>
                <span v-else-if="item.status === 'error'" class="mu-err">{{ item.error }}</span>
              </span>
              <span class="mu-state">
                <span v-if="item.status === 'queued'" class="mu-badge">menunggu</span>
                <span v-else-if="item.status === 'uploading'" class="mu-badge is-info">
                  {{ Math.round(item.progress * 100) }}%
                </span>
                <span v-else-if="item.status === 'done'" class="mu-badge is-ok">✓ selesai</span>
                <span v-else class="mu-badge is-err">gagal</span>
              </span>
              <button
                v-if="!uploading"
                type="button"
                class="mu-remove"
                aria-label="Hapus dari daftar"
                @click="removeQueued(item)"
              >×</button>
            </div>
          </div>
          <p v-else class="mu-empty">Belum ada file dipilih.</p>

          <div v-if="uploading" class="mu-overall">
            <div class="mu-overall-bar">
              <span :style="{ width: overallProgress + '%' }" />
            </div>
            <span class="mu-overall-text">{{ doneCount }}/{{ queue.length }} · {{ overallProgress }}%</span>
          </div>
        </div>

        <footer class="product-modal-actions">
          <button type="button" class="btn-secondary" :disabled="uploading" @click="closeUpload">
            {{ !uploading && doneCount ? 'Selesai' : 'Batal' }}
          </button>
          <button
            type="button"
            class="btn-primary"
            :disabled="uploading || !pendingCount"
            @click="startUpload"
          >
            {{ uploading ? 'Mengupload…' : `Upload ${pendingCount} file` }}
          </button>
        </footer>
      </section>
    </div>
  </div>
</template>
