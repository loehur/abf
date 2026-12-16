<script setup>
import { computed, onMounted, ref, watch } from 'vue'
import { calcDiscount, formatPrice, formatPromoDate, promoCaption } from '../data/store'
import { fetchProduct } from '../services/catalogApi'
import { usePage } from '../composables/usePage'
import { onImageError, productImageSrc } from '../utils/placeholderImage'

const { productId, navigate, openProduct } = usePage()

const loading = ref(false)
const error = ref('')
const product = ref(null)
const activeImage = ref('')
const qty = ref(1)
const notice = ref('')

async function loadDetail(id) {
  if (!id) {
    error.value = 'Produk tidak ditemukan.'
    product.value = null
    return
  }

  loading.value = true
  error.value = ''
  notice.value = ''

  try {
    const data = await fetchProduct(id)
    product.value = data
    const images = data.images?.length ? data.images : [data.image]
    activeImage.value = images.find(Boolean) || ''
    qty.value = 1
    if (data?.name) {
      document.title = `${data.name} — Asia Baru Foto`
    }
  } catch (e) {
    error.value = e.message || 'Gagal memuat detail produk.'
    product.value = null
  } finally {
    loading.value = false
  }
}

onMounted(() => loadDetail(productId.value))
watch(productId, (id) => loadDetail(id))

const gallery = computed(() => {
  if (!product.value) return []
  const list = product.value.images?.length
    ? product.value.images
    : [product.value.image]
  return [...new Set(list.filter(Boolean))]
})

const discount = computed(() =>
  product.value
    ? calcDiscount(product.value.price, product.value.originalPrice)
    : 0,
)

const caption = computed(() => (product.value ? promoCaption(product.value) : ''))

const showPromoBox = computed(() =>
  Boolean(product.value?.isOnSale || product.value?.originalPrice || product.value?.flashSale),
)

const hasSpecs = computed(() => {
  const s = product.value?.specs || {}
  return Boolean(s.weight || s.length || s.width || s.height)
})

function comingSoon(feature) {
  notice.value = `${feature} belum diaktifkan. Data produk tetap bisa dilihat.`
  window.setTimeout(() => {
    if (notice.value.startsWith(feature)) notice.value = ''
  }, 2800)
}

function incQty() {
  qty.value += 1
}

function decQty() {
  if (qty.value > 1) qty.value -= 1
}

function goRelated(id) {
  openProduct(id)
}

function shareUrl() {
  if (!product.value) return ''
  const base = window.location.href.split('#')[0]
  return `${base}#/product/${product.value.id}`
}

function flashNotice(msg) {
  notice.value = msg
  window.setTimeout(() => {
    if (notice.value === msg) notice.value = ''
  }, 2800)
}

async function shareProduct() {
  if (!product.value) return
  const url = shareUrl()
  const data = { title: product.value.name, text: product.value.name, url }
  if (navigator.share) {
    try {
      await navigator.share(data)
      return
    } catch (e) {
      if (e && e.name === 'AbortError') return
    }
  }
  try {
    await navigator.clipboard.writeText(url)
    flashNotice('Link produk disalin.')
  } catch (e) {
    window.prompt('Salin link produk:', url)
  }
}

function shareWhatsApp() {
  if (!product.value) return
  const url = shareUrl()
  const text = `${product.value.name}\n${url}`
  window.open('https://wa.me/?text=' + encodeURIComponent(text), '_blank', 'noopener')
}
</script>

<template>
  <div class="pd-page">
    <div class="container">
      <nav class="pd-breadcrumb">
        <button type="button" @click="navigate('home')">Home</button>
        <span>/</span>
        <button type="button" @click="navigate('shop')">Shop</button>
        <template v-if="product">
          <span>/</span>
          <span class="pd-crumb-current">{{ product.name }}</span>
        </template>
      </nav>

      <div v-if="loading" class="pd-state">Memuat detail produk...</div>
      <div v-else-if="error" class="pd-state pd-error">
        <p>{{ error }}</p>
        <button type="button" class="pd-back-btn" @click="navigate('shop')">Kembali ke Shop</button>
      </div>

      <template v-else-if="product">
        <div class="pd-hero">
          <div class="pd-gallery">
            <div class="pd-main-image">
              <img
                :src="productImageSrc(activeImage || product.image)"
                :alt="product.name"
                @error="onImageError"
              />
              <span v-if="product.badge" class="pd-badge">{{ product.badge }}</span>
              <span v-if="discount" class="pd-discount">-{{ discount }}%</span>
            </div>
            <div v-if="gallery.length > 1" class="pd-thumbs">
              <button
                v-for="(img, idx) in gallery"
                :key="`${img}-${idx}`"
                type="button"
                class="pd-thumb"
                :class="{ active: activeImage === img }"
                @click="activeImage = img"
              >
                <img :src="productImageSrc(img)" :alt="`${product.name} ${idx + 1}`" @error="onImageError" />
              </button>
            </div>
          </div>

          <div class="pd-info">
            <p v-if="product.categoryLabel" class="pd-category">{{ product.categoryLabel }}</p>
            <h1 class="pd-title">{{ product.name }}</h1>

            <div class="pd-meta-row">
              <span v-if="product.sku">SKU: {{ product.sku }}</span>
              <span v-if="product.brand">Brand: {{ product.brand }}</span>
              <span v-if="product.rating">⭐ {{ product.rating }} ({{ product.reviewCount || 0 }} ulasan)</span>
            </div>

            <div class="pd-price-box">
              <strong>{{ formatPrice(product.price) }}</strong>
              <del v-if="product.originalPrice">{{ formatPrice(product.originalPrice) }}</del>
            </div>

            <div v-if="showPromoBox" class="pd-promo-box">
              <div class="pd-promo-head">
                <span class="pd-promo-tag">{{ product.flashSale?.name || product.badge || 'Promo' }}</span>
                <span v-if="discount" class="pd-promo-save">Hemat {{ discount }}%</span>
              </div>
              <p v-if="caption" class="pd-promo-cap">{{ caption }}</p>
              <ul class="pd-promo-dates">
                <li v-if="product.saleStart">
                  Mulai: <strong>{{ formatPromoDate(product.saleStart) }}</strong>
                </li>
                <li v-if="product.saleEnd">
                  Sampai: <strong>{{ formatPromoDate(product.saleEnd) }}</strong>
                </li>
                <li v-if="product.flashSale?.endDate && product.flashSale.endDate !== product.saleEnd">
                  Flash sale berakhir: <strong>{{ formatPromoDate(product.flashSale.endDate) }}</strong>
                </li>
              </ul>
            </div>

            <p class="pd-stock" :class="{ out: !product.stock }">
              {{ product.stock ? 'Stok tersedia' : 'Stok habis' }}
              <template v-if="product.quantity"> · {{ product.quantity }} unit</template>
            </p>

            <div v-if="product.description" class="pd-short-desc" v-html="product.description"></div>

            <div v-if="product.attributes?.length" class="pd-attrs">
              <div v-for="attr in product.attributes" :key="attr.name" class="pd-attr-group">
                <p class="pd-attr-label">{{ attr.name }}</p>
                <div class="pd-attr-values">
                  <span v-for="val in attr.values" :key="val.id" class="pd-attr-chip">
                    {{ val.name }}
                  </span>
                </div>
              </div>
            </div>

            <div class="pd-actions">
              <div class="pd-qty">
                <button type="button" @click="decQty" aria-label="Kurangi">−</button>
                <input v-model.number="qty" type="number" min="1" />
                <button type="button" @click="incQty" aria-label="Tambah">+</button>
              </div>

              <button
                type="button"
                class="pd-btn pd-btn-cart"
                @click="comingSoon('Keranjang')"
              >
                + Keranjang
              </button>
              <button
                type="button"
                class="pd-btn pd-btn-fav"
                @click="comingSoon('Favorit')"
              >
                ♡ Favorit
              </button>
            </div>

            <div class="pd-share">
              <button type="button" class="pd-share-btn" @click="shareProduct">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/></svg>
                <span>Bagikan</span>
              </button>
              <button type="button" class="pd-share-btn pd-share-btn-wa" @click="shareWhatsApp">
                <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413Z"/></svg>
                <span>WhatsApp</span>
              </button>
            </div>

            <p v-if="notice" class="pd-notice">{{ notice }}</p>

            <div class="pd-chips">
              <span
                v-for="cat in product.categories || []"
                :key="`c-${cat.id}`"
                class="pd-chip"
              >{{ cat.name }}</span>
              <span
                v-for="tag in product.tags || []"
                :key="`t-${tag.id}`"
                class="pd-chip pd-chip-tag"
              >#{{ tag.name }}</span>
            </div>
          </div>
        </div>

        <section v-if="product.content || hasSpecs || product.orinsId" class="pd-section">
          <h2>Detail Produk</h2>
          <div v-if="product.content" class="pd-content" v-html="product.content"></div>
          <table v-if="hasSpecs || product.orinsId" class="pd-specs">
            <tbody>
              <tr v-if="product.orinsId"><th>Orins ID</th><td>{{ product.orinsId }}</td></tr>
              <tr v-if="product.specs.weight"><th>Berat</th><td>{{ product.specs.weight }}</td></tr>
              <tr v-if="product.specs.length"><th>Panjang</th><td>{{ product.specs.length }}</td></tr>
              <tr v-if="product.specs.width"><th>Lebar</th><td>{{ product.specs.width }}</td></tr>
              <tr v-if="product.specs.height"><th>Tinggi</th><td>{{ product.specs.height }}</td></tr>
            </tbody>
          </table>
        </section>

        <section v-if="product.related?.length" class="pd-section">
          <h2>Produk Terkait</h2>
          <div class="pd-related-grid">
            <article
              v-for="item in product.related"
              :key="item.id"
              class="pd-related-card"
              @click="goRelated(item.id)"
            >
              <img :src="productImageSrc(item.image)" :alt="item.name" @error="onImageError" />
              <h3>{{ item.name }}</h3>
              <p>
                <strong>{{ formatPrice(item.price) }}</strong>
                <del v-if="item.originalPrice">{{ formatPrice(item.originalPrice) }}</del>
              </p>
            </article>
          </div>
        </section>
      </template>
    </div>
  </div>
</template>
