const API_BASE = 'https://api.asiabarufoto.com/Admin/Products'

export async function fetchAdminProducts(params = {}) {
  const query = new URLSearchParams()

  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') query.set(key, String(value))
  })

  const response = await fetch(`${API_BASE}?${query.toString()}`, {
    method: 'GET',
    credentials: 'include',
    headers: { Accept: 'application/json' },
  })
  const payload = await response.json().catch(() => null)

  if (!response.ok || !payload?.status) {
    const message = payload?.message || 'Gagal memuat produk.'
    const detail = payload?.data?.detail
    throw new Error(import.meta.env.DEV && detail ? `${message}: ${detail}` : message)
  }

  return payload.data
}

async function parseResponse(response) {
  const payload = await response.json().catch(() => null)
  if (!response.ok || !payload?.status) {
    const message = payload?.message || 'Request gagal diproses.'
    const detail = payload?.data?.detail
    throw new Error(import.meta.env.DEV && detail ? `${message}: ${detail}` : message)
  }
  return payload
}

export async function fetchAdminProduct(id) {
  const response = await fetch(`${API_BASE}/show/${id}`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  })
  return (await parseResponse(response)).data
}

export async function fetchOrinsItems(query = '') {
  const response = await fetch(`${API_BASE}/orins_items?q=${encodeURIComponent(query)}`, {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  })
  return (await parseResponse(response)).data?.items || []
}

export async function saveAdminProduct(product) {
  const id = Number(product.id || 0)
  const response = await fetch(`${API_BASE}/save${id ? `/${id}` : ''}`, {
    method: 'POST',
    credentials: 'include',
    headers: { Accept: 'application/json', 'Content-Type': 'application/json' },
    body: JSON.stringify(product),
  })
  return parseResponse(response)
}
