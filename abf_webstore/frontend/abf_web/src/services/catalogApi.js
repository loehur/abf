const API_BASE = 'https://api.asiabarufoto.com'

async function parseResponse(response) {
  const payload = await response.json().catch(() => null)

  if (!response.ok || !payload?.status) {
    throw new Error(payload?.message || 'Request gagal diproses.')
  }

  return payload.data
}

function toQuery(params = {}) {
  const search = new URLSearchParams()
  Object.entries(params).forEach(([key, value]) => {
    if (value === undefined || value === null || value === '') return
    search.set(key, String(value))
  })
  const qs = search.toString()
  return qs ? `?${qs}` : ''
}

export async function fetchProducts(params = {}) {
  const response = await fetch(`${API_BASE}/Store/Products${toQuery(params)}`, {
    method: 'GET',
    headers: { Accept: 'application/json' },
  })

  return parseResponse(response)
}

export async function fetchProduct(id) {
  const response = await fetch(`${API_BASE}/Store/Products/show/${id}`, {
    method: 'GET',
    headers: { Accept: 'application/json' },
  })

  return parseResponse(response)
}

export async function fetchCategories() {
  const response = await fetch(`${API_BASE}/Store/Categories`, {
    method: 'GET',
    headers: { Accept: 'application/json' },
  })

  return parseResponse(response)
}

export async function fetchBanners() {
  const response = await fetch(`${API_BASE}/Store/Banners`, { method: 'GET', headers: { Accept: 'application/json' } })
  return parseResponse(response)
}
