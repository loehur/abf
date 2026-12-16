/** Placeholder SVG — dipakai jika gambar produk/kategori 404 atau kosong. */
export const PLACEHOLDER_IMAGE =
  "data:image/svg+xml," +
  encodeURIComponent(`
<svg xmlns="http://www.w3.org/2000/svg" width="400" height="400" viewBox="0 0 400 400">
  <rect width="400" height="400" fill="#f3f0ec"/>
  <rect x="40" y="40" width="320" height="320" rx="16" fill="#e8e2db" stroke="#d4ccc2" stroke-width="2"/>
  <circle cx="150" cy="150" r="36" fill="#cfc5ba"/>
  <path d="M72 300 L160 210 L210 255 L270 180 L328 300 Z" fill="#cfc5ba"/>
  <text x="200" y="350" text-anchor="middle" fill="#9a8f84" font-family="system-ui,sans-serif" font-size="18">Tidak ada gambar</text>
</svg>
`.trim())

export function productImageSrc(url) {
  return url && String(url).trim() ? url : PLACEHOLDER_IMAGE
}

/** Pasang di @error pada <img> — ganti src ke placeholder sekali saja. */
export function onImageError(event) {
  const img = event?.target
  if (!img || img.dataset.fallback === '1') return
  img.dataset.fallback = '1'
  img.src = PLACEHOLDER_IMAGE
}
