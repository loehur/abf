<script setup>
import { onMounted, ref, watch } from 'vue'
import { adminMenus } from '../../data/menu'
import { usePage } from '../../composables/usePage'
import { defaultStoreForm } from '../../data/storeForm'
import { fetchStoreProfile } from '../../services/storeProfileApi'

defineProps({
  sidebarOpen: { type: Boolean, default: false },
})

const emit = defineEmits(['close'])

const { currentPage, navigate } = usePage()
const storeName = ref(defaultStoreForm.name)
const expanded = ref({})

onMounted(async () => {
  try {
    const profile = await fetchStoreProfile()
    if (profile?.name?.trim()) storeName.value = profile.name.trim()
  } catch {
    // Nama fallback tetap tampil bila profil toko sementara tidak dapat dimuat.
  }
})

watch(
  currentPage,
  (page) => {
    for (const group of adminMenus) {
      for (const item of group.items) {
        if (item.children?.some((child) => child.id === page)) {
          expanded.value[item.id] = true
        }
      }
    }
  },
  { immediate: true },
)

function goTo(page, soon) {
  if (soon) return
  navigate(page)
  emit('close')
}

function toggleGroup(id) {
  expanded.value[id] = !expanded.value[id]
}
</script>

<template>
  <aside class="admin-sidebar" :class="{ open: sidebarOpen }">
    <div class="sidebar-brand">
      <span class="brand-icon">⚙</span>
      <div>
        <strong>{{ storeName }}</strong>
        <small>Admin Panel</small>
      </div>
    </div>

    <nav class="sidebar-nav">
      <div v-for="group in adminMenus" :key="group.section" class="nav-group">
        <p class="nav-section">{{ group.section }}</p>
        <template v-for="item in group.items" :key="item.id">
          <button
            class="nav-item"
            :class="{
              active: item.children ? item.children.some((child) => child.id === currentPage) : currentPage === item.id,
              disabled: item.soon,
            }"
            :disabled="item.soon"
            @click="item.children ? toggleGroup(item.id) : goTo(item.id, item.soon)"
          >
            <span class="nav-icon">{{ item.icon }}</span>
            <span class="nav-label">{{ item.label }}</span>
            <span v-if="item.children" class="nav-caret">{{ expanded[item.id] ? '▾' : '▸' }}</span>
            <span v-if="item.soon" class="nav-soon">Soon</span>
          </button>
          <div v-if="item.children && expanded[item.id]" class="nav-submenu">
            <button
              v-for="child in item.children"
              :key="child.id"
              class="nav-item nav-subitem"
              :class="{ active: currentPage === child.id, disabled: child.soon }"
              :disabled="child.soon"
              @click="goTo(child.id, child.soon)"
            >
              <span class="nav-label">{{ child.label }}</span>
            </button>
          </div>
        </template>
      </div>
    </nav>

    <div class="sidebar-foot">
      <a href="https://asiabarufoto.com/" target="_blank" rel="noopener" class="view-store-link">
        ↗ Lihat Toko
      </a>
    </div>
  </aside>

  <div
    v-if="sidebarOpen"
    class="sidebar-overlay"
    @click="emit('close')"
  />
</template>
