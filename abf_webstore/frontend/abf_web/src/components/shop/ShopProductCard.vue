<script setup>
import { computed } from 'vue'
import { calcDiscount, formatPrice, promoCaption } from '../../data/store'
import { usePage } from '../../composables/usePage'
import { onImageError, productImageSrc } from '../../utils/placeholderImage'

const props = defineProps({
  product: { type: Object, required: true },
})

const { openProduct } = usePage()
const caption = computed(() => promoCaption(props.product))
const discount = computed(() =>
  calcDiscount(props.product.price, props.product.originalPrice),
)

function goDetail() {
  openProduct(props.product.id)
}
</script>

<template>
  <article class="sp-card" @click="goDetail">
    <a href="#" class="sp-image-wrap" @click.prevent="goDetail">
      <img
        :src="productImageSrc(product.image)"
        :alt="product.name"
        loading="lazy"
        @error="onImageError"
      />
      <div v-if="product.stock === false" class="sp-out-of-stock">OUT OF STOCK</div>
      <span v-if="product.badge" class="sp-badge">{{ product.badge }}</span>
      <span v-if="discount" class="sp-discount-dot">-{{ discount }}%</span>
    </a>

    <div class="sp-body">
      <p class="sp-category">{{ (product.categoryLabel || product.category || '').toString().toUpperCase() }}</p>
      <a href="#" class="sp-name" @click.prevent="goDetail">{{ product.name }}</a>
      <div class="sp-price-row">
        <strong>{{ formatPrice(product.price) }}</strong>
        <del v-if="product.originalPrice">{{ formatPrice(product.originalPrice) }}</del>
      </div>
      <p v-if="caption" class="sp-promo-cap">{{ caption }}</p>
      <div v-if="product.rating" class="sp-meta">
        <span class="sp-rating">⭐ {{ product.rating }}</span>
      </div>
    </div>
  </article>
</template>
