<script setup>
import { computed } from 'vue'
import { calcDiscount, formatPrice, promoCaption } from '../../data/store'
import { usePage } from '../../composables/usePage'
import { onImageError, productImageSrc } from '../../utils/placeholderImage'

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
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
  <article class="product-card" @click="goDetail">
    <a href="#" class="product-image-wrap" @click.prevent="goDetail">
      <img
        :src="productImageSrc(product.image)"
        :alt="product.name"
        loading="lazy"
        @error="onImageError"
      />
      <span v-if="product.badge" class="product-badge">{{ product.badge }}</span>
      <span v-if="discount" class="discount-badge">{{ discount }}%</span>
    </a>

    <div class="product-body">
      <a href="#" class="product-name" @click.prevent="goDetail">{{ product.name }}</a>

      <div class="product-price">
        <strong>{{ formatPrice(product.price) }}</strong>
        <del v-if="product.originalPrice">{{ formatPrice(product.originalPrice) }}</del>
      </div>

      <p v-if="caption" class="product-promo-cap">{{ caption }}</p>

      <div v-if="product.rating" class="product-meta">
        <span class="rating">⭐ {{ product.rating }}</span>
      </div>
    </div>
  </article>
</template>
