const API_BASE = 'https://api.asiabarufoto.com/Admin/Categories'
async function request(path = '', options = {}) {
  const response = await fetch(`${API_BASE}${path}`, { credentials: 'include', headers: { Accept: 'application/json', ...(options.headers || {}) }, ...options })
  const payload = await response.json().catch(() => null)
  if (!response.ok || !payload?.status) throw new Error(payload?.message || 'Request gagal diproses.')
  return payload
}
export const fetchAdminCategories = () => request()
export const fetchAdminCategory = (id) => request(`/show/${id}`)
export const saveAdminCategory = (item) => request(`/save${item.id ? `/${item.id}` : ''}`, { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(item) })
