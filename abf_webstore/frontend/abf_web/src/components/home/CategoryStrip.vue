<script setup>
import { onMounted } from 'vue'
import { useCatalog } from '../../composables/useCatalog'
import { usePage } from '../../composables/usePage'
import { onImageError } from '../../utils/placeholderImage'

const { stripCategories, loadCategories } = useCatalog()
const { navigate } = usePage()

onMounted(() => {
  loadCategories()
})

function goCategory() {
  navigate('shop')
}
</script>

<template>
  <section class="category-strip">
    <div class="container">
      <div class="section-head">
        <h2>Kategori</h2>
        <a href="#" @click.prevent="navigate('shop')">Lihat Semua</a>
      </div>
      <div class="category-grid">
        <a
          v-for="cat in stripCategories"
          :key="cat.id"
          href="#"
          class="category-item"
          @click.prevent="goCategory"
        >
          <span class="category-icon">
            <img
              v-if="cat.image"
              :src="cat.image"
              :alt="cat.name"
              @error="onImageError"
            />
            <template v-else>{{ cat.icon }}</template>
          </span>
          <span class="category-name">{{ cat.name }}</span>
        </a>
      </div>
    </div>
  </section>
</template>
