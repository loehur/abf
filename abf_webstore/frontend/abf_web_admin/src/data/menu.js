export const adminMenus = [
  {
    section: 'Utama',
    items: [
      { id: 'dashboard', label: 'Dashboard', icon: '◫' },
    ],
  },
  {
    section: 'Toko',
    items: [
      { id: 'store', label: 'Data Toko', icon: '◎' },
      { id: 'media', label: 'Media', icon: '🖼' },
      { id: 'products', label: 'Produk', icon: '▣' },
      { id: 'categories', label: 'Kategori', icon: '▤' },
    ],
  },
  {
    section: 'Pengaturan',
    items: [
      { id: 'banners', label: 'Banner & Promo', icon: '◇' },
      { id: 'orders', label: 'Pesanan', icon: '◈', soon: true },
    ],
  },
  {
    section: 'Arsip',
    items: [
      {
        id: 'archive',
        label: 'Archive',
        icon: '🗄',
        children: [
          { id: 'discontinued', label: 'Produk Discontinued' },
        ],
      },
    ],
  },
]

export const pageTitles = {
  dashboard: 'Dashboard',
  store: 'Data Toko',
  media: 'Media',
  products: 'Produk',
  categories: 'Kategori',
  banners: 'Banner & Promo',
  orders: 'Pesanan',
  discontinued: 'Produk Discontinued',
}
