<script setup>
import { computed, ref, watch } from 'vue'

const props = defineProps({
  categories: { type: Array, default: () => [] },
  activeCategory: { type: [Number, String], default: null },
  activeChild: { type: [Number, String], default: null },
})

const emit = defineEmits(['select'])

const openCategories = ref([])

watch(
  () => props.categories,
  (cats) => {
    if (!openCategories.value.length && cats.length) {
      const firstWithChildren = cats.find((c) => c.children?.length)
      openCategories.value = firstWithChildren ? [firstWithChildren.id] : []
    }
  },
  { immediate: true },
)

function toggleCategory(id) {
  const cat = props.categories.find((c) => c.id === id)
  if (!cat || !cat.children?.length) {
    emit('select', { categoryId: id, childId: null })
    return
  }
  const idx = openCategories.value.indexOf(id)
  if (idx >= 0) {
    openCategories.value.splice(idx, 1)
  } else {
    openCategories.value.push(id)
  }
  emit('select', { categoryId: id, childId: null })
}

function selectChild(categoryId, childId) {
  emit('select', { categoryId, childId })
}

function isOpen(id) {
  return openCategories.value.includes(id)
}
</script>

<template>
  <aside class="shop-sidebar">
    <div class="sidebar-heading">
      <span class="sidebar-icon">▤</span>
      PRODUCTS
    </div>

    <ul class="sidebar-menu">
      <li
        v-for="cat in categories"
        :key="cat.id"
        class="sidebar-item"
        :class="{ active: activeCategory === cat.id }"
      >
        <button
          class="sidebar-cat-btn"
          :class="{ open: isOpen(cat.id) }"
          @click="toggleCategory(cat.id)"
        >
          <span>{{ cat.name }}</span>
          <span v-if="cat.children?.length" class="chevron">
            {{ isOpen(cat.id) ? '∧' : '∨' }}
          </span>
        </button>

        <ul v-if="cat.children?.length && isOpen(cat.id)" class="sidebar-children">
          <li
            v-for="child in cat.children"
            :key="child.id"
            :class="{ active: activeChild === child.id && activeCategory === cat.id }"
            @click="selectChild(cat.id, child.id)"
          >
            {{ child.name }}
          </li>
        </ul>
      </li>
    </ul>
  </aside>
</template>
